<?php

namespace App\Services\Gate;

use App\Models\Gate\AdminLoginLog;
use App\Models\Gate\Role;
use App\Settings\CampusSettings;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\File;
use Throwable;

/**
 * Builds filtered login audit datasets, logic-free ViewModel payloads, and CSV exports
 * for the Admin User Login Log Report (Laporan > Log Login User).
 */
class LoginLogReportService
{
    /**
     * Query login logs matching the optional role and inclusive date range filters.
     *
     * @return Collection<int, AdminLoginLog>
     */
    public function queryLoginLogs(?int $roleId = null, ?string $startDate = null, ?string $endDate = null): Collection
    {
        $query = AdminLoginLog::query()
            ->with(['user.roles'])
            ->orderByDesc('logged_at')
            ->orderByDesc('id');

        if ($roleId !== null) {
            $query->whereHas(
                'user.roles',
                static fn (Builder $roleQuery): Builder => $roleQuery->where('roles.id', $roleId),
            );
        }

        if (filled($startDate)) {
            $query->whereDate('logged_at', '>=', (string) $startDate);
        }

        if (filled($endDate)) {
            $query->whereDate('logged_at', '<=', (string) $endDate);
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
     *     filters: array{role: string, date_range: string},
     *     rows: list<array{
     *         number: int,
     *         logged_at: string,
     *         username: string,
     *         user_name: string,
     *         activity: string,
     *         is_logout: bool,
     *         activity_sequence: int,
     *         ip_address: string
     *     }>,
     *     total_count: int,
     *     login_count: int,
     *     logout_count: int
     * }
     */
    public function buildReportPayload(
        ?int $roleId = null,
        ?string $startDate = null,
        ?string $endDate = null,
        bool $useLetterhead = true,
    ): array {
        $logs = $this->queryLoginLogs($roleId, $startDate, $endDate);

        $rows = [];
        $index = 1;
        $loginCount = 0;
        $logoutCount = 0;

        foreach ($logs as $log) {
            $isLogout = strtolower((string) $log->activity) === 'logout';

            if ($isLogout) {
                $logoutCount++;
            } else {
                $loginCount++;
            }

            $rows[] = [
                'number' => $index++,
                'logged_at' => $log->logged_at?->format('d M Y, H:i:s') ?? '-',
                'username' => $log->username ?: '-',
                'user_name' => $log->user_name ?: '-',
                'activity' => (string) $log->activity,
                'is_logout' => $isLogout,
                'activity_sequence' => (int) $log->activity_sequence,
                'ip_address' => $log->ip_address ?: '-',
            ];
        }

        $roleLabel = $roleId !== null
            ? (Role::query()->find($roleId)?->display_label ?? '-')
            : __('gate.login_log_report.filters.all_roles');

        $dateRangeLabel = match (true) {
            filled($startDate) && filled($endDate) => sprintf('%s — %s', $startDate, $endDate),
            filled($startDate) => sprintf('>= %s', $startDate),
            filled($endDate) => sprintf('<= %s', $endDate),
            default => __('gate.login_log_report.filters.all_dates'),
        };

        return [
            'use_letterhead' => $useLetterhead,
            'campus' => $this->buildCampusHeader(),
            'document_title' => __('gate.login_log_report.document_title'),
            'document_subtitle' => __('gate.login_log_report.document_subtitle'),
            'filters' => [
                'role' => $roleLabel,
                'date_range' => $dateRangeLabel,
            ],
            'rows' => $rows,
            'total_count' => count($rows),
            'login_count' => $loginCount,
            'logout_count' => $logoutCount,
        ];
    }

    /**
     * Render a UTF-8 CSV export from a pre-built login log report payload.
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
            __('gate.login_log_report.columns.number'),
            __('gate.login_logs.columns.logged_at'),
            __('gate.login_logs.columns.username'),
            __('gate.login_logs.columns.user_name'),
            __('gate.login_logs.columns.activity'),
            __('gate.login_logs.columns.activity_sequence'),
            __('gate.login_logs.columns.ip_address'),
        ]);

        foreach ($payload['rows'] as $row) {
            fputcsv($handle, [
                $row['number'],
                $row['logged_at'],
                $row['username'],
                $row['user_name'],
                $row['activity'],
                $row['activity_sequence'],
                $row['ip_address'],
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
