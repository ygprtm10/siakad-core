<?php

namespace App\Services\Gate;

use App\Models\Reference\RefWorkUnit;
use App\Models\User;
use App\Settings\CampusSettings;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\File;
use Spatie\Permission\Models\Role;
use Throwable;

/**
 * Builds filtered user datasets, print-ready ViewModel payloads, and CSV exports
 * for the Admin User Report (Laporan > Daftar User).
 */
class UserReportService
{
    public function __construct(
        private readonly UnitScopeService $unitScopeService,
    ) {}

    /**
     * Query users matching the optional role, work unit, and active status filters.
     *
     * @return Collection<int, User>
     */
    public function queryUsers(?int $roleId = null, ?int $workUnitId = null, ?string $status = null): Collection
    {
        $query = User::query()
            ->with(['roles', 'unitScopes.studyProgram'])
            ->orderBy('name')
            ->orderBy('id');

        if ($roleId !== null) {
            $query->whereHas('roles', static fn (Builder $roleQuery): Builder => $roleQuery->where('id', $roleId));
        }

        if ($workUnitId !== null) {
            $this->unitScopeService->filterUsersByWorkUnit($query, $workUnitId);
        }

        if ($status === 'active') {
            $query->where('is_active', true);
        } elseif ($status === 'inactive') {
            $query->where('is_active', false);
        }

        return $query->get();
    }

    /**
     * Build a logic-free ViewModel payload for Livewire preview, print-ready HTML, and DomPDF views.
     *
     * @return array{
     *     use_letterhead: bool,
     *     campus: array<string, string|null>,
     *     document_title: string,
     *     document_subtitle: string,
     *     filters: array{role: string, work_unit: string, status: string},
     *     rows: list<array{
     *         number: int,
     *         username: string,
     *         name: string,
     *         email: string,
     *         phone: string,
     *         is_active: bool,
     *         status_label: string,
     *         roles_label: string,
     *         work_units_label: string,
     *         last_login_at: string,
     *         last_login_ip: string
     *     }>,
     *     total_count: int,
     *     active_count: int,
     *     inactive_count: int
     * }
     */
    public function buildReportPayload(
        ?int $roleId = null,
        ?int $workUnitId = null,
        ?string $status = null,
        bool $useLetterhead = true,
    ): array {
        $users = $this->queryUsers($roleId, $workUnitId, $status);

        $workUnitMap = RefWorkUnit::query()
            ->whereNotNull('ref_study_program_id')
            ->pluck('name', 'ref_study_program_id')
            ->all();

        $rootUnitName = app(WorkUnitSyncService::class)->getRootUnit()?->name
            ?? __('gate.launcher.all_units');

        $rows = [];
        $index = 1;
        $activeCount = 0;
        $inactiveCount = 0;

        foreach ($users as $user) {
            if ($user->is_active) {
                $activeCount++;
            } else {
                $inactiveCount++;
            }

            $rolesLabel = $user->roles
                ->pluck('name')
                ->implode(', ');

            $unitNames = $user->unitScopes
                ->map(static fn ($scope): ?string => $workUnitMap[$scope->study_program_id] ?? $scope->studyProgram?->name)
                ->filter()
                ->unique()
                ->values();

            $workUnitsLabel = $unitNames->isNotEmpty()
                ? $unitNames->implode(', ')
                : ($user->hasFullUnitAccess() ? $rootUnitName : '-');

            $rows[] = [
                'number' => $index++,
                'username' => $user->username ?: '-',
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone ?: '-',
                'is_active' => (bool) $user->is_active,
                'status_label' => $user->is_active
                    ? __('gate.users.statuses.active')
                    : __('gate.users.statuses.inactive'),
                'roles_label' => $rolesLabel !== '' ? $rolesLabel : '-',
                'work_units_label' => $workUnitsLabel,
                'last_login_at' => $user->last_login_at?->format('d M Y H:i') ?? '-',
                'last_login_ip' => $user->last_login_ip ?: '-',
            ];
        }

        $roleLabel = $roleId !== null
            ? (Role::query()->find($roleId)?->name ?? '-')
            : __('gate.user_report.filters.all_roles');

        $workUnitLabel = $workUnitId !== null
            ? (RefWorkUnit::query()->find($workUnitId)?->name ?? '-')
            : __('gate.user_report.filters.all_work_units');

        $statusLabel = match ($status) {
            'active' => __('gate.users.statuses.active'),
            'inactive' => __('gate.users.statuses.inactive'),
            default => __('gate.user_report.filters.all_statuses'),
        };

        return [
            'use_letterhead' => $useLetterhead,
            'campus' => $this->buildCampusHeader(),
            'document_title' => __('gate.user_report.document_title'),
            'document_subtitle' => __('gate.user_report.document_subtitle'),
            'filters' => [
                'role' => $roleLabel,
                'work_unit' => $workUnitLabel,
                'status' => $statusLabel,
            ],
            'rows' => $rows,
            'total_count' => count($rows),
            'active_count' => $activeCount,
            'inactive_count' => $inactiveCount,
        ];
    }

    /**
     * Render a UTF-8 CSV export from a pre-built report payload.
     *
     * @param  array<string, mixed>  $payload
     */
    public function buildCsv(array $payload): string
    {
        $handle = fopen('php://temp', 'r+');

        if ($handle === false) {
            return '';
        }

        fputcsv($handle, [
            __('gate.user_report.columns.number'),
            __('gate.users.fields.username_short'),
            __('gate.users.fields.display_name'),
            __('gate.users.fields.email'),
            __('gate.users.fields.phone'),
            __('gate.users.fields.status'),
            __('gate.users.fields.role_user'),
            __('gate.work_units.label'),
            __('gate.users.fields.last_login_at'),
            __('gate.users.fields.last_login_ip'),
        ]);

        foreach ($payload['rows'] as $row) {
            fputcsv($handle, [
                $row['number'],
                $row['username'],
                $row['name'],
                $row['email'],
                $row['phone'],
                $row['status_label'],
                $row['roles_label'],
                $row['work_units_label'],
                $row['last_login_at'],
                $row['last_login_ip'],
            ]);
        }

        rewind($handle);
        $csv = (string) stream_get_contents($handle);
        fclose($handle);

        return $csv;
    }

    /**
     * Build campus letterhead metadata from CampusSettings.
     *
     * @return array<string, string|null>
     */
    private function buildCampusHeader(): array
    {
        try {
            $settings = app(CampusSettings::class);
            $contactParts = array_filter([
                filled($settings->phone) ? __('gate.user_report.labels.phone').': '.$settings->phone : null,
                filled($settings->email) ? __('gate.users.fields.email').': '.$settings->email : null,
                filled($settings->website) ? $settings->website : null,
            ]);

            return [
                'institution_name' => $settings->institution_name,
                'institution_code' => $settings->institution_code,
                'foundation_name' => filled($settings->foundation_name) ? (string) $settings->foundation_name : null,
                'letterhead_title' => filled($settings->letterhead_title)
                    ? (string) $settings->letterhead_title
                    : $settings->institution_name,
                'letterhead_subtitle' => filled($settings->letterhead_subtitle)
                    ? (string) $settings->letterhead_subtitle
                    : null,
                'address' => filled($settings->address) ? (string) $settings->address : null,
                'contact_line' => implode(' | ', $contactParts),
                'logo_data_uri' => $this->resolveLogoDataUri($settings->logo_path),
                'printed_date' => now()->translatedFormat('d F Y H:i'),
            ];
        } catch (Throwable) {
            return [
                'institution_name' => 'SIAKAD Core University',
                'institution_code' => '001001',
                'foundation_name' => null,
                'letterhead_title' => 'SIAKAD Core University',
                'letterhead_subtitle' => null,
                'address' => null,
                'contact_line' => '',
                'logo_data_uri' => null,
                'printed_date' => now()->translatedFormat('d F Y H:i'),
            ];
        }
    }

    /**
     * Resolve a configured local campus logo path into an inline data URI for DomPDF and HTML print views.
     */
    private function resolveLogoDataUri(?string $logoPath): ?string
    {
        if (! filled($logoPath)) {
            return null;
        }

        $candidates = [
            $logoPath,
            public_path($logoPath),
            storage_path('app/public/'.ltrim($logoPath, '/')),
        ];

        foreach ($candidates as $candidate) {
            if (is_string($candidate) && File::exists($candidate) && File::isFile($candidate)) {
                $mime = File::mimeType($candidate) ?: 'image/png';

                return sprintf('data:%s;base64,%s', $mime, base64_encode(File::get($candidate)));
            }
        }

        return null;
    }
}
