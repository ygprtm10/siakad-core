<?php

namespace Database\Seeders;

use App\Models\Reference\RefAdmissionReferrer;
use App\Models\Reference\RefExamRoom;
use App\Models\Reference\RefReferralWebsite;
use App\Models\Reference\RefSchool;
use Illuminate\Database\Seeder;

/**
 * Idempotently seeds SEVIMA-aligned SPMB Complementary master reference tables:
 * Exam Rooms (ref_exam_rooms), Admission Referrers (ref_admission_referrers),
 * and Referral Websites (ref_referral_websites).
 */
class SpmbComplementaryReferenceSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->seedExamRooms();
        $this->seedAdmissionReferrers();
        $this->seedReferralWebsites();
    }

    /**
     * Seed default sequential exam rooms 01..10 (Ruang 01..Ruang 10, capacity 20).
     */
    private function seedExamRooms(): void
    {
        for ($number = 1; $number <= 10; $number++) {
            $code = str_pad((string) $number, 2, '0', STR_PAD_LEFT);

            RefExamRoom::query()->updateOrCreate(
                ['code' => $code],
                [
                    'name' => sprintf('Ruang %s', $code),
                    'capacity' => 20,
                ],
            );
        }
    }

    /**
     * Seed 3 sample admission referrers with unique referral codes (LUQMAN, REDHA, MAULANA).
     */
    private function seedAdmissionReferrers(): void
    {
        $schools = RefSchool::query()
            ->whereIn('npsn', ['30105210', '30105232', '30105245'])
            ->get()
            ->keyBy('npsn');

        $referrers = [
            [
                'referral_code' => 'LUQMAN',
                'name' => 'Luqman Hakim, S.Pd.',
                'phone' => '081256001001',
                'school_npsn' => '30105210',
            ],
            [
                'referral_code' => 'REDHA',
                'name' => 'Redha Pratama, M.Pd.',
                'phone' => '081256001002',
                'school_npsn' => '30105232',
            ],
            [
                'referral_code' => 'MAULANA',
                'name' => 'Maulana Yusuf, S.Kom.',
                'phone' => '081256001003',
                'school_npsn' => '30105245',
            ],
        ];

        foreach ($referrers as $item) {
            /** @var RefSchool|null $school */
            $school = $schools->get($item['school_npsn']);

            RefAdmissionReferrer::query()->updateOrCreate(
                ['referral_code' => $item['referral_code']],
                [
                    'name' => $item['name'],
                    'phone' => $item['phone'],
                    'ref_school_id' => $school?->getKey(),
                    'is_active' => true,
                ],
            );
        }
    }

    /**
     * Seed default referral websites (maukuliah and siakad_v2).
     */
    private function seedReferralWebsites(): void
    {
        $websites = [
            [
                'code' => 'maukuliah',
                'name' => 'Maukuliah',
                'website_url' => 'maukuliah.id',
            ],
            [
                'code' => 'siakad_v2',
                'name' => 'Siakad V2',
                'website_url' => null,
            ],
        ];

        foreach ($websites as $website) {
            RefReferralWebsite::query()->updateOrCreate(
                ['code' => $website['code']],
                [
                    'name' => $website['name'],
                    'website_url' => $website['website_url'],
                ],
            );
        }
    }
}
