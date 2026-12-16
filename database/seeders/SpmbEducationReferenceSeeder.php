<?php

namespace Database\Seeders;

use App\Models\Reference\RefEducationLevel;
use App\Models\Reference\RefInstitutionType;
use App\Models\Reference\RefSchool;
use App\Models\Reference\RefUniversity;
use App\Models\Reference\RefUniversityStudyProgram;
use App\Models\Reference\Region;
use Illuminate\Database\Seeder;

/**
 * Idempotently seeds SEVIMA-aligned SPMB Education master reference tables:
 * Education Levels, Institution Types, Schools (backed by ref_regions),
 * Universities (PDDikti PT codes), and University Study Programs.
 */
class SpmbEducationReferenceSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        if (! Region::query()->where('feeder_region_id', '61')->exists()) {
            $this->call(RegionSeeder::class);
        }

        $levels = self::seedSevimaEducationLevels();
        $this->seedInstitutionTypes($levels);
        $this->seedSchools();
        $universities = $this->seedUniversities();
        $this->seedUniversityStudyPrograms($universities, $levels);
    }

    /**
     * Seed SEVIMA's 15 canonical education levels (Tingkat Pendidikan / Jenjang Pendidikan)
     * idempotently across both SPMB and SIM Akademik.
     *
     * @return array<string, RefEducationLevel>
     */
    public static function seedSevimaEducationLevels(): array
    {
        $definitions = [
            [
                'code' => 'SD',
                'name' => 'Sekolah Dasar',
                'name_en' => 'Elementary School',
                'sort_order' => 1,
                'is_higher_education' => false,
                'is_postgraduate' => false,
                'is_rpl_eligible' => false,
            ],
            [
                'code' => 'SMP',
                'name' => 'SMP Sederajat',
                'name_en' => 'Junior High School',
                'sort_order' => 2,
                'is_higher_education' => false,
                'is_postgraduate' => false,
                'is_rpl_eligible' => false,
            ],
            [
                'code' => 'SMA',
                'name' => 'SMA/SMK Sederajat',
                'name_en' => 'Senior High School',
                'sort_order' => 3,
                'is_higher_education' => false,
                'is_postgraduate' => false,
                'is_rpl_eligible' => false,
            ],
            [
                'code' => 'D1',
                'name' => 'Diploma 1',
                'name_en' => 'Diploma 1',
                'sort_order' => 4,
                'is_higher_education' => true,
                'is_postgraduate' => false,
                'is_rpl_eligible' => true,
            ],
            [
                'code' => 'D2',
                'name' => 'Diploma 2',
                'name_en' => 'Diploma 2',
                'sort_order' => 5,
                'is_higher_education' => true,
                'is_postgraduate' => false,
                'is_rpl_eligible' => true,
            ],
            [
                'code' => 'D3',
                'name' => 'Diploma 3',
                'name_en' => 'Diploma 3',
                'sort_order' => 6,
                'is_higher_education' => true,
                'is_postgraduate' => false,
                'is_rpl_eligible' => true,
            ],
            [
                'code' => 'D4',
                'name' => 'Diploma 4 / Sarjana Terapan',
                'name_en' => 'Applied Bachelor (D4)',
                'sort_order' => 7,
                'is_higher_education' => true,
                'is_postgraduate' => false,
                'is_rpl_eligible' => true,
            ],
            [
                'code' => 'S1',
                'name' => 'Strata 1',
                'name_en' => 'Bachelor Degree (S1)',
                'sort_order' => 8,
                'is_higher_education' => true,
                'is_postgraduate' => false,
                'is_rpl_eligible' => true,
            ],
            [
                'code' => 'Prof',
                'name' => 'Profesi',
                'name_en' => 'Professional Degree',
                'sort_order' => 9,
                'is_higher_education' => true,
                'is_postgraduate' => false,
                'is_rpl_eligible' => false,
            ],
            [
                'code' => 'S2',
                'name' => 'Strata 2',
                'name_en' => 'Master Degree (S2)',
                'sort_order' => 10,
                'is_higher_education' => true,
                'is_postgraduate' => true,
                'is_rpl_eligible' => true,
            ],
            [
                'code' => 'MTr',
                'name' => 'Magister Terapan',
                'name_en' => 'Applied Master Degree',
                'sort_order' => 11,
                'is_higher_education' => true,
                'is_postgraduate' => true,
                'is_rpl_eligible' => true,
            ],
            [
                'code' => 'Sp-1',
                'name' => 'Spesialis 1',
                'name_en' => 'Specialist 1',
                'sort_order' => 12,
                'is_higher_education' => true,
                'is_postgraduate' => true,
                'is_rpl_eligible' => false,
            ],
            [
                'code' => 'S3',
                'name' => 'Strata 3',
                'name_en' => 'Doctoral Degree (S3)',
                'sort_order' => 13,
                'is_higher_education' => true,
                'is_postgraduate' => true,
                'is_rpl_eligible' => false,
            ],
            [
                'code' => 'DTr',
                'name' => 'Doktor Terapan',
                'name_en' => 'Applied Doctoral Degree',
                'sort_order' => 14,
                'is_higher_education' => true,
                'is_postgraduate' => true,
                'is_rpl_eligible' => false,
            ],
            [
                'code' => 'Sp-2',
                'name' => 'Spesialis 2',
                'name_en' => 'Specialist 2',
                'sort_order' => 15,
                'is_higher_education' => true,
                'is_postgraduate' => true,
                'is_rpl_eligible' => false,
            ],
        ];

        $seeded = [];

        foreach ($definitions as $item) {
            $existing = RefEducationLevel::query()
                ->whereRaw('LOWER(code) = ?', [strtolower($item['code'])])
                ->first();

            if ($existing instanceof RefEducationLevel) {
                $existing->fill($item);
                $existing->save();
                $record = $existing;
            } else {
                /** @var RefEducationLevel $record */
                $record = RefEducationLevel::query()->create($item);
            }

            $seeded[$item['code']] = $record;
        }

        return $seeded;
    }

    /**
     * Seed baseline institution types (Jenis Institusi) grouped by education level.
     *
     * @param  array<string, RefEducationLevel>  $levels
     */
    private function seedInstitutionTypes(array $levels): void
    {
        $mappings = [
            'SMA' => ['SMA', 'SMK', 'MA', 'Paket C'],
            'S1' => ['Reguler', 'Transfer / Pindahan'],
        ];

        foreach ($mappings as $levelCode => $names) {
            $level = $levels[$levelCode] ?? null;

            if ($level === null) {
                continue;
            }

            foreach ($names as $name) {
                RefInstitutionType::query()->updateOrCreate(
                    [
                        'ref_education_level_id' => $level->getKey(),
                        'name' => $name,
                    ],
                    [],
                );
            }
        }
    }

    /**
     * Seed sample origin schools (Sekolah) referencing Neo Feeder region codes in ref_regions.
     */
    private function seedSchools(): void
    {
        $schools = [
            [
                'npsn' => '30105210',
                'province_id' => '61',
                'regency_id' => '6171',
                'school_type' => 'SMA',
                'name' => 'SMA Negeri 1 Pontianak',
                'address' => 'Jl. Gusti Johan Idrus No. 12, Akcaya, Pontianak Selatan',
                'rt' => '001',
                'rw' => '003',
                'postal_code' => '78121',
                'phone' => '(0561) 734224',
                'email' => 'info@sman1pontianak.sch.id',
                'website' => 'https://sman1pontianak.sch.id',
                'accreditation' => 'A',
            ],
            [
                'npsn' => '30105232',
                'province_id' => '61',
                'regency_id' => '6171',
                'school_type' => 'SMK',
                'name' => 'SMK Negeri 1 Pontianak',
                'address' => 'Jl. Danau Sentarum, Sungai Bangkong, Pontianak Kota',
                'rt' => '002',
                'rw' => '005',
                'postal_code' => '78116',
                'phone' => '(0561) 732944',
                'email' => 'info@smkn1pontianak.sch.id',
                'website' => 'https://smkn1pontianak.sch.id',
                'accreditation' => 'A',
            ],
            [
                'npsn' => '30105245',
                'province_id' => '61',
                'regency_id' => '6171',
                'school_type' => 'MA',
                'name' => 'MAN 1 Pontianak',
                'address' => 'Jl. H. Haruna, Sungai Jawi Dalam, Pontianak Barat',
                'rt' => '004',
                'rw' => '002',
                'postal_code' => '78113',
                'phone' => '(0561) 776812',
                'email' => 'man1pontianak@kemenag.go.id',
                'website' => 'https://man1pontianak.sch.id',
                'accreditation' => 'A',
            ],
            [
                'npsn' => '30101076',
                'province_id' => '61',
                'regency_id' => '6112',
                'school_type' => 'SMA',
                'name' => 'SMA Negeri 1 Sungai Raya',
                'address' => 'Jl. Adisucipto KM 12,5, Sungai Raya, Kubu Raya',
                'rt' => '003',
                'rw' => '001',
                'postal_code' => '78391',
                'phone' => '(0561) 721156',
                'email' => 'sman1sungairaya@sch.id',
                'website' => 'https://sman1sungairaya.sch.id',
                'accreditation' => 'A',
            ],
            [
                'npsn' => '20100216',
                'province_id' => '31',
                'regency_id' => '3173',
                'school_type' => 'SMA',
                'name' => 'SMA Negeri 1 Jakarta',
                'address' => 'Jl. Budi Utomo No. 7, Pasar Baru, Sawah Besar, Jakarta Pusat',
                'rt' => '005',
                'rw' => '002',
                'postal_code' => '10710',
                'phone' => '(021) 3865001',
                'email' => 'info@sman1jakarta.sch.id',
                'website' => 'https://sman1jakarta.sch.id',
                'accreditation' => 'A',
            ],
            [
                'npsn' => '20403174',
                'province_id' => '34',
                'regency_id' => '3471',
                'school_type' => 'SMA',
                'name' => 'SMA Negeri 3 Yogyakarta',
                'address' => 'Jl. Laksda Yos Sudarso No. 7, Kotabaru, Gondokusuman, Yogyakarta',
                'rt' => '001',
                'rw' => '001',
                'postal_code' => '55224',
                'phone' => '(0274) 512856',
                'email' => 'info@sma3jogja.sch.id',
                'website' => 'https://sma3jogja.sch.id',
                'accreditation' => 'A',
            ],
        ];

        foreach ($schools as $school) {
            RefSchool::query()->updateOrCreate(
                ['npsn' => $school['npsn']],
                [
                    'province_id' => $school['province_id'],
                    'regency_id' => $school['regency_id'],
                    'school_type' => $school['school_type'],
                    'name' => $school['name'],
                    'address' => $school['address'],
                    'rt' => $school['rt'],
                    'rw' => $school['rw'],
                    'postal_code' => $school['postal_code'],
                    'phone' => $school['phone'],
                    'email' => $school['email'],
                    'website' => $school['website'],
                    'accreditation' => $school['accreditation'],
                ],
            );
        }
    }

    /**
     * Seed sample universities (Perguruan Tinggi) using official PDDikti PT codes.
     *
     * @return array<string, RefUniversity>
     */
    private function seedUniversities(): array
    {
        $definitions = [
            [
                'code' => '001001',
                'name' => 'Universitas Gadjah Mada',
                'address' => 'Bulaksumur, Caturtunggal, Depok, Sleman, D.I. Yogyakarta',
                'phone' => '(0274) 588688',
                'is_pmb_partner' => false,
            ],
            [
                'code' => '001002',
                'name' => 'Universitas Indonesia',
                'address' => 'Kampus Baru UI, Pondok Cina, Beji, Kota Depok, Jawa Barat',
                'phone' => '(021) 7867222',
                'is_pmb_partner' => false,
            ],
            [
                'code' => '111035',
                'name' => 'Universitas Nahdlatul Ulama Kalimantan Barat',
                'address' => 'Jl. Parit Derabak, Sungai Raya, Kab. Kubu Raya, Kalimantan Barat',
                'phone' => '(0561) 6733222',
                'is_pmb_partner' => true,
            ],
        ];

        $seeded = [];

        foreach ($definitions as $item) {
            /** @var RefUniversity $record */
            $record = RefUniversity::query()->updateOrCreate(
                ['code' => $item['code']],
                [
                    'name' => $item['name'],
                    'address' => $item['address'],
                    'phone' => $item['phone'],
                    'is_pmb_partner' => $item['is_pmb_partner'],
                ],
            );

            $seeded[$item['code']] = $record;
        }

        return $seeded;
    }

    /**
     * Seed sample external university study programs (Prodi Perguruan Tinggi).
     *
     * @param  array<string, RefUniversity>  $universities
     * @param  array<string, RefEducationLevel>  $levels
     */
    private function seedUniversityStudyPrograms(array $universities, array $levels): void
    {
        $programs = [
            [
                'university_code' => '001001',
                'code' => '55201',
                'name' => 'Ilmu Komputer',
                'level_code' => 'S1',
                'address' => 'Sekip Utara Bulaksumur, Sleman, D.I. Yogyakarta',
                'phone' => '(0274) 546194',
            ],
            [
                'university_code' => '001001',
                'code' => '61201',
                'name' => 'Manajemen',
                'level_code' => 'S1',
                'address' => 'Jl. Sosio Humaniora No. 1, Bulaksumur, Sleman, D.I. Yogyakarta',
                'phone' => '(0274) 548510',
            ],
            [
                'university_code' => '001002',
                'code' => '57201',
                'name' => 'Sistem Informasi',
                'level_code' => 'S1',
                'address' => 'Gedung Fakultas Ilmu Komputer, Kampus UI Depok',
                'phone' => '(021) 7863419',
            ],
            [
                'university_code' => '001002',
                'code' => '62201',
                'name' => 'Akuntansi',
                'level_code' => 'S1',
                'address' => 'Gedung Fakultas Ekonomi dan Bisnis, Kampus UI Depok',
                'phone' => '(021) 7272425',
            ],
            [
                'university_code' => '111035',
                'code' => '55201',
                'name' => 'Teknik Informatika',
                'level_code' => 'S1',
                'address' => 'Fakultas Teknik, Kampus UNU Kalimantan Barat',
                'phone' => '(0561) 6733222',
            ],
            [
                'university_code' => '111035',
                'code' => '57201',
                'name' => 'Sistem Informasi',
                'level_code' => 'S1',
                'address' => 'Fakultas Teknik, Kampus UNU Kalimantan Barat',
                'phone' => '(0561) 6733222',
            ],
            [
                'university_code' => '111035',
                'code' => '61201',
                'name' => 'Manajemen',
                'level_code' => 'S1',
                'address' => 'Fakultas Ekonomi, Kampus UNU Kalimantan Barat',
                'phone' => '(0561) 6733222',
            ],
        ];

        foreach ($programs as $item) {
            $university = $universities[$item['university_code']] ?? null;

            if ($university === null) {
                continue;
            }

            $level = $levels[$item['level_code']] ?? null;

            RefUniversityStudyProgram::query()->updateOrCreate(
                [
                    'ref_university_id' => $university->getKey(),
                    'code' => $item['code'],
                ],
                [
                    'name' => $item['name'],
                    'ref_education_level_id' => $level?->getKey(),
                    'address' => $item['address'],
                    'phone' => $item['phone'],
                ],
            );
        }
    }
}
