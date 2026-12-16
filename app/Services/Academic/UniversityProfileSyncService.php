<?php

namespace App\Services\Academic;

use App\Enums\WorkUnitLevel;
use App\Models\Academic\UniversityProfile;
use App\Models\Gate\SystemSetting;
use App\Models\Reference\AcademicPeriod;
use App\Models\Reference\RefSupervisingInstitution;
use App\Models\Reference\RefWorkUnit;
use App\Services\Gate\SystemSettingService;
use App\Settings\CampusSettings;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Resolves the singleton UniversityProfile record and keeps root RefWorkUnit,
 * SystemSetting, and CampusSettings synchronized whenever the profile is saved.
 */
class UniversityProfileSyncService
{
    private static bool $syncing = false;

    /**
     * Resolve the current UniversityProfile record, initializing one from institutional settings if absent.
     */
    public function resolveOrCreateProfile(): UniversityProfile
    {
        $profile = UniversityProfile::query()
            ->with(['supervisingInstitution', 'establishedPeriod'])
            ->orderBy('id')
            ->first();

        if ($profile instanceof UniversityProfile) {
            return $profile;
        }

        $defaults = $this->resolveDefaultsFromInstitutionalSettings();

        $created = UniversityProfile::query()->create($defaults);

        return $created->load(['supervisingInstitution', 'establishedPeriod']);
    }

    /**
     * Synchronize root RefWorkUnit (unit_level = 'university'), SystemSetting keys
     * (university_name, university_address, university_email, university_fax), and CampusSettings.
     */
    public function syncFromProfile(UniversityProfile $profile): void
    {
        if (self::$syncing) {
            return;
        }

        self::$syncing = true;

        try {
            $this->syncRootWorkUnit($profile);
            $this->syncSystemSettings($profile);
            $this->syncCampusSettings($profile);
        } finally {
            self::$syncing = false;
        }
    }

    /**
     * Keep the root university row in ref_work_units synchronized with UniversityProfile.
     */
    private function syncRootWorkUnit(UniversityProfile $profile): void
    {
        if (! Schema::hasTable('ref_work_units')) {
            return;
        }

        $rootCode = trim((string) $profile->unit_code);

        if ($rootCode === '') {
            return;
        }

        /** @var RefWorkUnit|null $rootUnit */
        $rootUnit = RefWorkUnit::query()
            ->where('unit_level', WorkUnitLevel::University->value)
            ->first();

        $previousRootCode = $rootUnit?->code;

        if ($rootUnit === null) {
            $rootUnit = RefWorkUnit::query()->firstOrNew(['code' => $rootCode]);
        }

        $rootUnit->fill([
            'code' => $rootCode,
            'name' => trim((string) $profile->name),
            'short_name' => filled($profile->short_name)
                ? trim((string) $profile->short_name)
                : ($rootUnit->short_name ?: $rootCode),
            'name_en' => filled($profile->name_en) ? trim((string) $profile->name_en) : null,
            'parent_code' => null,
            'unit_level' => WorkUnitLevel::University->value,
            'ref_faculty_id' => null,
            'ref_study_program_id' => null,
            'is_academic' => true,
            'is_active' => true,
            'sort_order' => $rootUnit->exists ? (int) $rootUnit->sort_order : 1,
        ]);
        $rootUnit->save();

        if ($previousRootCode !== null && $previousRootCode !== $rootCode) {
            RefWorkUnit::query()
                ->where('parent_code', $previousRootCode)
                ->update(['parent_code' => $rootCode]);
        }
    }

    /**
     * Synchronize university_* keys in system_settings via SystemSettingService when present.
     */
    private function syncSystemSettings(UniversityProfile $profile): void
    {
        if (! Schema::hasTable('system_settings')) {
            return;
        }

        $settingService = app(SystemSettingService::class);

        $mapping = [
            'university_name' => $profile->name,
            'university_address' => $profile->address,
            'university_email' => $profile->email,
            'university_fax' => $profile->fax,
        ];

        $existingKeys = SystemSetting::query()
            ->whereIn('key', array_keys($mapping))
            ->pluck('key')
            ->all();

        foreach ($mapping as $key => $value) {
            if (! in_array($key, $existingKeys, true)) {
                continue;
            }

            $settingService->set($key, $value);
        }
    }

    /**
     * Mirror institutional identity and contact fields into Spatie CampusSettings when available.
     */
    private function syncCampusSettings(UniversityProfile $profile): void
    {
        if (! Schema::hasTable('settings')) {
            return;
        }

        try {
            $campus = app(CampusSettings::class);
            $campus->institution_code = trim((string) $profile->unit_code) ?: $campus->institution_code;
            $campus->institution_name = trim((string) $profile->name) ?: $campus->institution_name;
            $campus->address = $profile->address;
            $campus->phone = $profile->phone;
            $campus->email = $profile->email;
            $campus->website = $profile->website;
            $campus->save();
        } catch (Throwable) {
            // Spatie settings table or group may be unavailable in isolated unit tests.
        }
    }

    /**
     * Build initial UniversityProfile defaults from existing SystemSetting and CampusSettings data.
     *
     * @return array<string, mixed>
     */
    private function resolveDefaultsFromInstitutionalSettings(): array
    {
        $unitCode = '001001';
        $name = 'SIAKAD Core University';
        $address = null;
        $phone = null;
        $email = null;
        $website = null;
        $fax = null;
        $rectorName = null;

        try {
            $campus = app(CampusSettings::class);
            $unitCode = trim((string) ($campus->institution_code ?: $unitCode));
            $name = trim((string) ($campus->institution_name ?: $name));
            $address = $campus->address;
            $phone = $campus->phone;
            $email = $campus->email;
            $website = $campus->website;
            $rectorName = $campus->signatory_name;
        } catch (Throwable) {
            // Fall back cleanly when Spatie settings have not been seeded yet.
        }

        if (Schema::hasTable('system_settings')) {
            $settingService = app(SystemSettingService::class);
            $name = (string) ($settingService->get('university_name') ?: $name);
            $address = $settingService->get('university_address') ?? $address;
            $email = $settingService->get('university_email') ?? $email;
            $fax = $settingService->get('university_fax') ?? $fax;
        }

        $defaultSupervisingId = Schema::hasTable('ref_supervising_institutions')
            ? RefSupervisingInstitution::query()->where('code', 'LLDIKTI-03')->value('id')
                ?? RefSupervisingInstitution::query()->active()->orderBy('id')->value('id')
            : null;

        $defaultEstablishedPeriodId = Schema::hasTable('ref_academic_periods')
            ? AcademicPeriod::query()->orderBy('code')->value('id')
            : null;

        return [
            'unit_code' => $unitCode !== '' ? $unitCode : '001001',
            'name' => $name !== '' ? $name : 'SIAKAD Core University',
            'name_en' => $name !== '' ? $name : 'SIAKAD Core University',
            'short_name' => 'SIAKAD',
            'institution_type' => UniversityProfile::TYPE_UNIVERSITAS,
            'ref_supervising_institution_id' => $defaultSupervisingId,
            'established_period_id' => $defaultEstablishedPeriodId,
            'rector_name' => $rectorName,
            'accreditation_agency' => 'BAN-PT',
            'accreditation_rank' => UniversityProfile::RANK_BAIK_SEKALI,
            'address' => $address,
            'phone' => $phone,
            'email' => $email,
            'website' => $website,
            'fax' => $fax,
        ];
    }
}
