<?php

namespace Database\Seeders;

use App\Models\Academic\UniversityProfile;
use App\Models\Reference\AcademicPeriod;
use App\Models\Reference\RefSupervisingInstitution;
use App\Services\Academic\UniversityProfileSyncService;
use App\Services\Gate\SystemSettingService;
use App\Settings\CampusSettings;
use Illuminate\Database\Seeder;
use Throwable;

/**
 * Idempotently seeds PDDikti/SEVIMA supervising institutions (Ministries, LPNK, LLDIKTI I–XVI)
 * and the default UniversityProfile record initialized from institutional settings.
 */
class UniversityProfileSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->seedSupervisingInstitutions();
        $this->seedDefaultUniversityProfile();
    }

    /**
     * Populate PDDikti/SEVIMA supervising institutions idempotently.
     */
    private function seedSupervisingInstitutions(): void
    {
        $institutions = [
            // Ministries
            ['code' => 'KEMDIKTISAINTEK', 'name' => 'Kementerian Pendidikan Tinggi, Sains, dan Teknologi', 'category' => RefSupervisingInstitution::CATEGORY_MINISTRY],
            ['code' => 'KEMENAG', 'name' => 'Kementerian Agama', 'category' => RefSupervisingInstitution::CATEGORY_MINISTRY],
            ['code' => 'KEMENKES', 'name' => 'Kementerian Kesehatan', 'category' => RefSupervisingInstitution::CATEGORY_MINISTRY],
            ['code' => 'KEMENKEU', 'name' => 'Kementerian Keuangan', 'category' => RefSupervisingInstitution::CATEGORY_MINISTRY],
            ['code' => 'KEMENDAGRI', 'name' => 'Kementerian Dalam Negeri', 'category' => RefSupervisingInstitution::CATEGORY_MINISTRY],
            ['code' => 'KEMENHUB', 'name' => 'Kementerian Perhubungan', 'category' => RefSupervisingInstitution::CATEGORY_MINISTRY],
            ['code' => 'KEMENTAN', 'name' => 'Kementerian Pertanian', 'category' => RefSupervisingInstitution::CATEGORY_MINISTRY],
            ['code' => 'KEMENPERIN', 'name' => 'Kementerian Perindustrian', 'category' => RefSupervisingInstitution::CATEGORY_MINISTRY],
            ['code' => 'KEMENHAN', 'name' => 'Kementerian Pertahanan', 'category' => RefSupervisingInstitution::CATEGORY_MINISTRY],
            ['code' => 'KEMENKUM', 'name' => 'Kementerian Hukum', 'category' => RefSupervisingInstitution::CATEGORY_MINISTRY],
            ['code' => 'KKP', 'name' => 'Kementerian Kelautan dan Perikanan', 'category' => RefSupervisingInstitution::CATEGORY_MINISTRY],
            ['code' => 'KEMENPAR', 'name' => 'Kementerian Pariwisata', 'category' => RefSupervisingInstitution::CATEGORY_MINISTRY],
            ['code' => 'KEMENSOS', 'name' => 'Kementerian Sosial', 'category' => RefSupervisingInstitution::CATEGORY_MINISTRY],
            ['code' => 'KEMENATRBPN', 'name' => 'Kementerian Agraria dan Tata Ruang / BPN', 'category' => RefSupervisingInstitution::CATEGORY_MINISTRY],
            ['code' => 'KEMENLHK', 'name' => 'Kementerian Kehutanan', 'category' => RefSupervisingInstitution::CATEGORY_MINISTRY],
            ['code' => 'KEMENKOMDIGI', 'name' => 'Kementerian Komunikasi dan Digital', 'category' => RefSupervisingInstitution::CATEGORY_MINISTRY],

            // Non-Ministerial Government Agencies (LPNK) & State Institutions
            ['code' => 'BPS', 'name' => 'Badan Pusat Statistik (BPS)', 'category' => RefSupervisingInstitution::CATEGORY_AGENCY],
            ['code' => 'BMKG', 'name' => 'Badan Meteorologi, Klimatologi, dan Geofisika (BMKG)', 'category' => RefSupervisingInstitution::CATEGORY_AGENCY],
            ['code' => 'BSSN', 'name' => 'Badan Siber dan Sandi Negara (BSSN)', 'category' => RefSupervisingInstitution::CATEGORY_AGENCY],
            ['code' => 'BRIN', 'name' => 'Badan Riset dan Inovasi Nasional (BRIN)', 'category' => RefSupervisingInstitution::CATEGORY_AGENCY],
            ['code' => 'LAN', 'name' => 'Lembaga Administrasi Negara (LAN)', 'category' => RefSupervisingInstitution::CATEGORY_AGENCY],
            ['code' => 'POLRI', 'name' => 'Kepolisian Negara Republik Indonesia (Polri)', 'category' => RefSupervisingInstitution::CATEGORY_AGENCY],
            ['code' => 'TNI', 'name' => 'Tentara Nasional Indonesia (TNI)', 'category' => RefSupervisingInstitution::CATEGORY_AGENCY],

            // LLDIKTI Wilayah I through XVI
            ['code' => 'LLDIKTI-01', 'name' => 'LLDIKTI Wilayah I (Sumatera Utara)', 'category' => RefSupervisingInstitution::CATEGORY_LLDIKTI],
            ['code' => 'LLDIKTI-02', 'name' => 'LLDIKTI Wilayah II (Sumatera Selatan, Lampung, Bengkulu, Bangka Belitung)', 'category' => RefSupervisingInstitution::CATEGORY_LLDIKTI],
            ['code' => 'LLDIKTI-03', 'name' => 'LLDIKTI Wilayah III (DKI Jakarta)', 'category' => RefSupervisingInstitution::CATEGORY_LLDIKTI],
            ['code' => 'LLDIKTI-04', 'name' => 'LLDIKTI Wilayah IV (Jawa Barat dan Banten)', 'category' => RefSupervisingInstitution::CATEGORY_LLDIKTI],
            ['code' => 'LLDIKTI-05', 'name' => 'LLDIKTI Wilayah V (DI Yogyakarta)', 'category' => RefSupervisingInstitution::CATEGORY_LLDIKTI],
            ['code' => 'LLDIKTI-06', 'name' => 'LLDIKTI Wilayah VI (Jawa Tengah)', 'category' => RefSupervisingInstitution::CATEGORY_LLDIKTI],
            ['code' => 'LLDIKTI-07', 'name' => 'LLDIKTI Wilayah VII (Jawa Timur)', 'category' => RefSupervisingInstitution::CATEGORY_LLDIKTI],
            ['code' => 'LLDIKTI-08', 'name' => 'LLDIKTI Wilayah VIII (Bali dan Nusa Tenggara Barat)', 'category' => RefSupervisingInstitution::CATEGORY_LLDIKTI],
            ['code' => 'LLDIKTI-09', 'name' => 'LLDIKTI Wilayah IX (Sulawesi Selatan, Sulawesi Barat, Sulawesi Tenggara)', 'category' => RefSupervisingInstitution::CATEGORY_LLDIKTI],
            ['code' => 'LLDIKTI-10', 'name' => 'LLDIKTI Wilayah X (Sumatera Barat dan Jambi)', 'category' => RefSupervisingInstitution::CATEGORY_LLDIKTI],
            ['code' => 'LLDIKTI-11', 'name' => 'LLDIKTI Wilayah XI (Kalimantan)', 'category' => RefSupervisingInstitution::CATEGORY_LLDIKTI],
            ['code' => 'LLDIKTI-12', 'name' => 'LLDIKTI Wilayah XII (Maluku dan Maluku Utara)', 'category' => RefSupervisingInstitution::CATEGORY_LLDIKTI],
            ['code' => 'LLDIKTI-13', 'name' => 'LLDIKTI Wilayah XIII (Aceh)', 'category' => RefSupervisingInstitution::CATEGORY_LLDIKTI],
            ['code' => 'LLDIKTI-14', 'name' => 'LLDIKTI Wilayah XIV (Papua dan Papua Barat)', 'category' => RefSupervisingInstitution::CATEGORY_LLDIKTI],
            ['code' => 'LLDIKTI-15', 'name' => 'LLDIKTI Wilayah XV (Nusa Tenggara Timur)', 'category' => RefSupervisingInstitution::CATEGORY_LLDIKTI],
            ['code' => 'LLDIKTI-16', 'name' => 'LLDIKTI Wilayah XVI (Gorontalo, Sulawesi Utara, Sulawesi Tengah)', 'category' => RefSupervisingInstitution::CATEGORY_LLDIKTI],
        ];

        RefSupervisingInstitution::withoutEvents(static function () use ($institutions): void {
            foreach ($institutions as $institution) {
                RefSupervisingInstitution::query()->updateOrCreate(
                    ['code' => $institution['code']],
                    [
                        'name' => $institution['name'],
                        'category' => $institution['category'],
                        'is_active' => true,
                    ],
                );
            }
        });
    }

    /**
     * Populate the default UniversityProfile from existing institutional settings if not yet created.
     */
    private function seedDefaultUniversityProfile(): void
    {
        if (UniversityProfile::query()->exists()) {
            return;
        }

        $unitCode = '001001';
        $name = 'SIAKAD Core University';
        $address = 'Jl. Pendidikan Tinggi No. 1, Jakarta';
        $phone = '(021) 555-0100';
        $email = 'info@siakad.test';
        $website = 'https://siakad.test';
        $fax = '(021) 555-0101';
        $rectorName = 'Prof. Dr. Hendra Wijaya, M.Sc.';

        try {
            $campus = app(CampusSettings::class);
            $unitCode = trim((string) ($campus->institution_code ?: $unitCode));
            $name = trim((string) ($campus->institution_name ?: $name));
            $address = filled($campus->address) ? $campus->address : $address;
            $phone = filled($campus->phone) ? $campus->phone : $phone;
            $email = filled($campus->email) ? $campus->email : $email;
            $website = filled($campus->website) ? $campus->website : $website;
            $rectorName = filled($campus->signatory_name) ? $campus->signatory_name : $rectorName;
        } catch (Throwable) {
            // Fall back cleanly when Spatie settings are unavailable.
        }

        $settingService = app(SystemSettingService::class);
        $name = (string) ($settingService->get('university_name') ?: $name);
        $address = (string) ($settingService->get('university_address') ?: $address);
        $email = (string) ($settingService->get('university_email') ?: $email);
        $fax = (string) ($settingService->get('university_fax') ?: $fax);

        $defaultSupervisingId = RefSupervisingInstitution::query()
            ->where('code', 'LLDIKTI-03')
            ->value('id');

        $defaultPeriodId = AcademicPeriod::query()
            ->orderBy('code')
            ->value('id');

        $profile = UniversityProfile::withoutEvents(static function () use (
            $unitCode,
            $name,
            $defaultSupervisingId,
            $defaultPeriodId,
            $rectorName,
            $address,
            $phone,
            $email,
            $website,
            $fax,
        ): UniversityProfile {
            return UniversityProfile::query()->create([
                'unit_code' => $unitCode,
                'name' => $name,
                'name_en' => $name,
                'short_name' => 'SIAKAD',
                'institution_type' => UniversityProfile::TYPE_UNIVERSITAS,
                'ref_supervising_institution_id' => $defaultSupervisingId,
                'established_period_id' => $defaultPeriodId,
                'establishment_decree_number' => 'SK/MENDIKTI/2020/001',
                'establishment_decree_date' => '2020-08-17',
                'rector_name' => $rectorName,
                'vice_rector_1_name' => 'Dr. Budi Santoso, M.Kom.',
                'vice_rector_2_name' => 'Dr. Ratna Sari, M.M.',
                'vice_rector_3_name' => 'Dr. Andi Pratama, M.T.',
                'vice_rector_4_name' => null,
                'accreditation_agency' => 'BAN-PT',
                'accreditation_rank' => UniversityProfile::RANK_BAIK_SEKALI,
                'accreditation_score' => '348',
                'accreditation_decree_number' => 'SK/BAN-PT/AK-ISK/PT/IX/2024',
                'accreditation_decree_date' => '2024-09-01',
                'accreditation_valid_from' => '2024-09-01',
                'accreditation_valid_until' => '2029-09-01',
                'vision' => '<p>Menjadi perguruan tinggi unggul dalam inovasi teknologi, riset terapan, dan tata kelola akademik berstandar internasional.</p>',
                'mission' => '<ol><li>Menyelenggarakan pendidikan tinggi bermutu yang adaptif terhadap perkembangan ilmu pengetahuan dan industri.</li><li>Mengembangkan penelitian inovatif dan pengabdian kepada masyarakat yang berdampak nyata.</li><li>Membangun tata kelola perguruan tinggi yang transparan, akuntabel, dan berbasis digital.</li></ol>',
                'address' => $address,
                'phone' => $phone,
                'email' => $email,
                'website' => $website,
                'fax' => $fax,
            ]);
        });

        app(UniversityProfileSyncService::class)->syncFromProfile($profile);
    }
}
