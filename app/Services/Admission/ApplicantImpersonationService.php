<?php

namespace App\Services\Admission;

use App\Enums\UserRole;
use App\Models\Admission\AdmissionApplicantChoice;
use App\Models\Admission\AdmissionApplicantRequirement;
use App\Models\Admission\Applicant;
use App\Models\Admission\ApplicantDocument;
use App\Models\Reference\StudyProgram;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Handles applicant search, SEVIMA Login As preview presentation, and secure session
 * impersonation between the /spmb staff panel and the /spmbfront applicant portal.
 */
class ApplicantImpersonationService
{
    public const SESSION_KEY = 'spmb_impersonator_id';

    public const APPLICANT_SESSION_KEY = 'spmb_impersonated_applicant_id';

    /**
     * Search applicants by registration number, full name, or email for the searchable Select.
     *
     * @return array<int, string>
     */
    public function searchApplicants(string $search, int $limit = 20): array
    {
        $term = trim($search);

        if ($term === '') {
            return [];
        }

        $like = '%'.$term.'%';

        return Applicant::query()
            ->where(static function (Builder $query) use ($like): void {
                $query->where('registration_number', 'like', $like)
                    ->orWhere('full_name', 'like', $like)
                    ->orWhere('email', 'like', $like);
            })
            ->orderBy('full_name')
            ->limit($limit)
            ->get(['id', 'registration_number', 'full_name'])
            ->mapWithKeys(fn (Applicant $applicant): array => [
                $applicant->getKey() => $this->formatOptionLabel($applicant),
            ])
            ->all();
    }

    /**
     * Format a single applicant option label for the searchable Select field.
     */
    public function getOptionLabel(int|string|null $applicantId): ?string
    {
        if (blank($applicantId)) {
            return null;
        }

        $applicant = Applicant::query()
            ->select(['id', 'registration_number', 'full_name'])
            ->find((int) $applicantId);

        if ($applicant === null) {
            return null;
        }

        return $this->formatOptionLabel($applicant);
    }

    /**
     * Load an applicant with all relationships required for the SEVIMA preview card.
     */
    public function findApplicantForPreview(int|string|null $applicantId): ?Applicant
    {
        if (blank($applicantId)) {
            return null;
        }

        return Applicant::query()
            ->with([
                'user',
                'wave.academicPeriod',
                'track.wave.academicPeriod',
                'track.refAdmissionWave',
                'track.refAdmissionTrack',
                'track.refLearningSystem',
                'firstChoiceProgram',
                'secondChoiceProgram',
                'choices.studyProgram',
                'documents.documentType',
                'applicantRequirements.selectionRequirement',
            ])
            ->find((int) $applicantId);
    }

    /**
     * Build structured, view-ready preview card data for the selected applicant.
     *
     * @return array{
     *     has_applicant: bool,
     *     applicant_id: int|null,
     *     registration_number: string,
     *     full_name: string,
     *     initials: string,
     *     photo_url: string|null,
     *     program_choices: list<string>,
     *     information: string,
     *     status_label: string|null,
     *     status_color: string|array<int|string, string>|null,
     *     email: string|null,
     *     phone: string|null,
     * }
     */
    public function buildPreviewData(?Applicant $applicant): array
    {
        if ($applicant === null) {
            return [
                'has_applicant' => false,
                'applicant_id' => null,
                'registration_number' => '',
                'full_name' => '',
                'initials' => '',
                'photo_url' => null,
                'program_choices' => [],
                'information' => '- - -',
                'status_label' => null,
                'status_color' => 'gray',
                'email' => null,
                'phone' => null,
            ];
        }

        return [
            'has_applicant' => true,
            'applicant_id' => $applicant->getKey(),
            'registration_number' => (string) $applicant->registration_number,
            'full_name' => (string) $applicant->full_name,
            'initials' => $applicant->initials,
            'photo_url' => $this->resolveApplicantPhotoUrl($applicant),
            'program_choices' => $this->formatProgramChoices($applicant),
            'information' => $this->formatInformationLine($applicant),
            'status_label' => $applicant->status?->getLabel(),
            'status_color' => $applicant->status?->getColor() ?? 'gray',
            'email' => filled($applicant->email) ? (string) $applicant->email : null,
            'phone' => filled($applicant->phone) ? (string) $applicant->phone : null,
        ];
    }

    /**
     * Start impersonating the selected applicant into the /spmbfront panel without requiring their PIN.
     *
     * @throws AuthorizationException
     */
    public function impersonateApplicant(User $impersonator, Applicant $applicant): User
    {
        if (! $impersonator->canImpersonate()) {
            throw new AuthorizationException(__('spmb.login_as.errors.unauthorized'));
        }

        $applicantUser = $this->ensureApplicantUser($applicant, $impersonator);

        $guardName = $this->resolveSpmbfrontGuardName();
        $session = session();

        $session->put(self::SESSION_KEY, $impersonator->getKey());
        $session->put(self::APPLICANT_SESSION_KEY, $applicant->getKey());
        $session->forget($this->passwordHashSessionKeys($guardName));

        Auth::guard($guardName)->login($applicantUser);

        activity('admission')
            ->causedBy($impersonator)
            ->performedOn($applicant)
            ->event('spmb_login_as_enter')
            ->withProperties([
                'impersonator_id' => $impersonator->getKey(),
                'impersonated_user_id' => $applicantUser->getKey(),
                'applicant_id' => $applicant->getKey(),
                'registration_number' => $applicant->registration_number,
            ])
            ->log('Started SPMB Login As applicant impersonation');

        return $applicantUser;
    }

    /**
     * Exit applicant impersonation, clear applicant session markers, and restore the admin session.
     */
    public function leaveImpersonation(): ?User
    {
        $session = session();
        $impersonatorId = $session->get(self::SESSION_KEY);
        $applicantId = $session->get(self::APPLICANT_SESSION_KEY);

        if (blank($impersonatorId)) {
            return null;
        }

        $impersonator = User::query()->find((int) $impersonatorId);

        if ($impersonator === null || ! $impersonator->is_active || ! $impersonator->canImpersonate()) {
            $session->forget([self::SESSION_KEY, self::APPLICANT_SESSION_KEY]);

            return null;
        }

        $guardName = $this->resolveSpmbfrontGuardName();
        $currentUser = Auth::guard($guardName)->user();
        $applicant = filled($applicantId)
            ? Applicant::query()->find((int) $applicantId)
            : ($currentUser instanceof User ? $currentUser->applicant : null);

        $session->forget([
            self::SESSION_KEY,
            self::APPLICANT_SESSION_KEY,
            ...$this->passwordHashSessionKeys($guardName),
        ]);

        Auth::guard($guardName)->login($impersonator);

        $logger = activity('admission')
            ->causedBy($impersonator)
            ->event('spmb_login_as_leave')
            ->withProperties([
                'impersonator_id' => $impersonator->getKey(),
                'impersonated_user_id' => $currentUser instanceof User ? $currentUser->getKey() : null,
                'applicant_id' => $applicant?->getKey(),
                'registration_number' => $applicant?->registration_number,
            ]);

        if ($applicant !== null) {
            $logger->performedOn($applicant);
        } elseif ($currentUser instanceof User) {
            $logger->performedOn($currentUser);
        }

        $logger->log('Ended SPMB Login As applicant impersonation');

        return $impersonator;
    }

    /**
     * Determine whether an active SPMB Login As impersonation session is in progress.
     */
    public function isImpersonating(): bool
    {
        return session()->has(self::SESSION_KEY);
    }

    /**
     * Build view data for the safe return notice banner on /spmbfront.
     *
     * @return array{
     *     is_impersonating: bool,
     *     applicant_name: string,
     *     registration_number: string,
     *     impersonator_name: string,
     *     leave_url: string,
     * }
     */
    public function getBannerData(): array
    {
        if (! $this->isImpersonating()) {
            return [
                'is_impersonating' => false,
                'applicant_name' => '',
                'registration_number' => '',
                'impersonator_name' => '',
                'leave_url' => route('spmbfront.impersonation.leave'),
            ];
        }

        $impersonator = User::query()
            ->select(['id', 'name'])
            ->find((int) session()->get(self::SESSION_KEY));

        $currentUser = Auth::user();
        $applicantId = session()->get(self::APPLICANT_SESSION_KEY);
        $applicant = filled($applicantId)
            ? Applicant::query()->select(['id', 'registration_number', 'full_name'])->find((int) $applicantId)
            : ($currentUser instanceof User ? $currentUser->applicant()->select(['id', 'registration_number', 'full_name'])->first() : null);

        return [
            'is_impersonating' => true,
            'applicant_name' => $applicant?->full_name ?? ($currentUser instanceof User ? $currentUser->name : ''),
            'registration_number' => (string) ($applicant?->registration_number ?? ''),
            'impersonator_name' => (string) ($impersonator?->name ?? ''),
            'leave_url' => route('spmbfront.impersonation.leave'),
        ];
    }

    /**
     * Ensure the target applicant has an active User account with the applicant role.
     *
     * @throws AuthorizationException
     */
    protected function ensureApplicantUser(Applicant $applicant, User $impersonator): User
    {
        return DB::transaction(function () use ($applicant, $impersonator): User {
            $user = $applicant->user;

            if ($user !== null) {
                if ($user->hasRole(UserRole::SuperAdmin->value)) {
                    throw new AuthorizationException(__('spmb.login_as.errors.cannot_impersonate_super_admin'));
                }

                if (! $user->is_active) {
                    throw new AuthorizationException(__('spmb.login_as.errors.inactive_account'));
                }

                if (! $user->hasRole(UserRole::Applicant->value)) {
                    $user->assignRole(UserRole::Applicant->value);
                }

                return $user;
            }

            $username = $this->resolveUniqueUsername((string) $applicant->registration_number);
            $email = $this->resolveUniqueEmail($applicant->email, $username);
            $pin = $applicant->birth_date !== null
                ? $applicant->birth_date->format('dmY')
                : Str::random(16);

            /** @var User $created */
            $created = User::query()->create([
                'name' => (string) $applicant->full_name,
                'username' => $username,
                'email' => $email,
                'password' => Hash::make($pin),
                'locale' => in_array($impersonator->locale, ['id', 'en'], true) ? $impersonator->locale : 'id',
                'is_active' => true,
                'email_verified_at' => now(),
            ]);

            $created->assignRole(UserRole::Applicant->value);

            $applicant->forceFill(['user_id' => $created->getKey()])->save();

            return $created;
        });
    }

    /**
     * Format the searchable dropdown option as "{registration_number} - {full_name}".
     */
    protected function formatOptionLabel(Applicant $applicant): string
    {
        return sprintf('%s - %s', (string) $applicant->registration_number, (string) $applicant->full_name);
    }

    /**
     * Format study program choices from AdmissionApplicantChoice or fallback program columns.
     *
     * @return list<string>
     */
    protected function formatProgramChoices(Applicant $applicant): array
    {
        $choices = $applicant->choices;

        if ($choices->isNotEmpty()) {
            return $choices
                ->sortBy('choice_number')
                ->values()
                ->map(static fn (AdmissionApplicantChoice $choice): string => __('spmb.login_as.preview.choice_item', [
                    'number' => $choice->choice_number,
                    'program' => $choice->formatted_program_name,
                ]))
                ->all();
        }

        $formatted = [];

        if ($applicant->firstChoiceProgram !== null) {
            $formatted[] = __('spmb.login_as.preview.choice_item', [
                'number' => 1,
                'program' => $this->formatStudyProgramName($applicant->firstChoiceProgram),
            ]);
        }

        $secondProgram = $applicant->secondChoiceProgram;

        if ($secondProgram === null && filled($applicant->second_study_program_id)) {
            $secondProgram = StudyProgram::query()
                ->withoutUnitScope()
                ->find((int) $applicant->second_study_program_id);
        }

        if ($secondProgram !== null) {
            $formatted[] = __('spmb.login_as.preview.choice_item', [
                'number' => 2,
                'program' => $this->formatStudyProgramName($secondProgram),
            ]);
        }

        return $formatted;
    }

    /**
     * Format a study program display label consistently with AdmissionApplicantChoice.
     */
    protected function formatStudyProgramName(StudyProgram $program): string
    {
        return filled($program->degree_level)
            ? sprintf('%s - %s', $program->degree_level, $program->name)
            : (string) $program->name;
    }

    /**
     * Build the SEVIMA information summary "{Period} - {Track} - {Wave} - {Learning System}".
     */
    protected function formatInformationLine(Applicant $applicant): string
    {
        $period = $applicant->wave?->academicPeriod?->name
            ?? $applicant->track?->wave?->academicPeriod?->name
            ?? '-';

        $track = $applicant->track?->refAdmissionTrack?->name
            ?? $applicant->track?->name
            ?? '-';

        $wave = $applicant->track?->refAdmissionWave?->name
            ?? $applicant->wave?->name
            ?? '-';

        $learningSystem = $applicant->track?->refLearningSystem?->name
            ?? (filled($applicant->track?->learning_system) ? (string) $applicant->track->learning_system : '-');

        return sprintf('%s - %s - %s - %s', $period, $track, $wave, $learningSystem);
    }

    /**
     * Resolve a displayable photo URL from photo_path or an uploaded image photo document.
     */
    protected function resolveApplicantPhotoUrl(Applicant $applicant): ?string
    {
        $photoPath = $applicant->getAttribute('photo_path');

        if (is_string($photoPath) && filled($photoPath)) {
            return $this->normalizeMediaUrl($photoPath);
        }

        $photoDocument = $applicant->documents->first(static function (ApplicantDocument $document): bool {
            $code = strtoupper((string) ($document->documentType?->code ?? ''));

            return in_array($code, ['FOTO', 'PAS_FOTO', 'PHOTO'], true) && filled($document->file_path);
        });

        if ($photoDocument !== null && $this->isPublicImagePath((string) $photoDocument->file_path)) {
            return $this->normalizeMediaUrl((string) $photoDocument->file_path);
        }

        $photoRequirement = $applicant->applicantRequirements->first(static function (AdmissionApplicantRequirement $requirement): bool {
            $code = strtoupper((string) ($requirement->selectionRequirement?->code ?? ''));

            return in_array($code, ['FOTO', 'PAS_FOTO', 'PHOTO'], true) && filled($requirement->file_path);
        });

        if ($photoRequirement !== null && $this->isPublicImagePath((string) $photoRequirement->file_path)) {
            return $this->normalizeMediaUrl((string) $photoRequirement->file_path);
        }

        return null;
    }

    /**
     * Check whether a stored path points to an existing public image asset.
     */
    protected function isPublicImagePath(string $path): bool
    {
        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));

        if (! in_array($extension, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true)) {
            return false;
        }

        return Str::startsWith($path, ['http://', 'https://', '/'])
            || Storage::disk('public')->exists($path);
    }

    /**
     * Convert a relative storage path or absolute URL into a browser-accessible URL.
     */
    protected function normalizeMediaUrl(string $path): string
    {
        if (Str::startsWith($path, ['http://', 'https://', '/'])) {
            return $path;
        }

        return Storage::disk('public')->url($path);
    }

    /**
     * Resolve the authentication guard configured for the /spmbfront panel.
     */
    protected function resolveSpmbfrontGuardName(): string
    {
        return Filament::getPanel('spmbfront')->getAuthGuard() ?: (string) config('auth.defaults.guard', 'web');
    }

    /**
     * Collect Laravel AuthenticateSession password hash keys that must be cleared on user switch.
     *
     * @return list<string>
     */
    protected function passwordHashSessionKeys(string $guardName): array
    {
        $defaultGuard = (string) config('auth.defaults.guard', 'web');

        return array_values(array_unique([
            'password_hash_'.$guardName,
            'password_hash_'.$defaultGuard,
        ]));
    }

    /**
     * Generate a unique username for an auto-provisioned applicant User account.
     */
    protected function resolveUniqueUsername(string $registrationNumber): string
    {
        $base = trim($registrationNumber) !== '' ? trim($registrationNumber) : 'PMB-'.Str::random(8);
        $candidate = $base;
        $suffix = 1;

        while (User::query()->where('username', $candidate)->exists()) {
            $candidate = $base.'-'.$suffix;
            $suffix++;
        }

        return $candidate;
    }

    /**
     * Generate a unique email for an auto-provisioned applicant User account.
     */
    protected function resolveUniqueEmail(?string $applicantEmail, string $username): string
    {
        $normalized = Str::lower(trim((string) $applicantEmail));

        if ($normalized !== '' && ! User::query()->where('email', $normalized)->exists()) {
            return $normalized;
        }

        $base = Str::slug($username, '.');
        $candidate = $base.'@applicant.siakad.local';
        $suffix = 1;

        while (User::query()->where('email', $candidate)->exists()) {
            $candidate = $base.'.'.$suffix.'@applicant.siakad.local';
            $suffix++;
        }

        return $candidate;
    }
}
