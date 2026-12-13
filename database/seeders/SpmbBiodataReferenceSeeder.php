<?php

namespace Database\Seeders;

use App\Models\Reference\RefAlmamaterSize;
use App\Models\Reference\RefIncomeBracket;
use App\Models\Reference\RefOccupation;
use App\Models\Reference\Religion;
use Illuminate\Database\Seeder;

/**
 * Idempotently seeds SEVIMA-aligned SPMB Biodata master reference tables:
 * Religions (ref_religions), Occupations (ref_occupations),
 * Income Brackets (ref_income_brackets), and Almamater Sizes (ref_almamater_sizes).
 */
class SpmbBiodataReferenceSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->seedReligions();
        $this->seedOccupations();
        $this->seedIncomeBrackets();
        $this->seedAlmamaterSizes();
    }

    /**
     * Seed SEVIMA-aligned religion references into existing ref_religions.
     */
    private function seedReligions(): void
    {
        $religions = [
            ['feeder_code' => '1', 'name' => 'Islam'],
            ['feeder_code' => '2', 'name' => 'Kristen'],
            ['feeder_code' => '3', 'name' => 'Katolik'],
            ['feeder_code' => '4', 'name' => 'Hindu'],
            ['feeder_code' => '5', 'name' => 'Budha'],
            ['feeder_code' => '6', 'name' => 'Konghucu'],
            ['feeder_code' => '7', 'name' => 'Lain-lain'],
        ];

        foreach ($religions as $religion) {
            Religion::query()->updateOrCreate(
                ['feeder_code' => $religion['feeder_code']],
                ['name' => $religion['name'], 'is_active' => true],
            );
        }
    }

    /**
     * Seed standard PDDikti/SEVIMA 23 occupation reference rows.
     */
    private function seedOccupations(): void
    {
        $occupations = [
            ['code' => '0', 'name' => 'Tidak Bekerja'],
            ['code' => '1', 'name' => 'Bekerja'],
            ['code' => '2', 'name' => 'Ibu Rumah Tangga'],
            ['code' => '3', 'name' => 'Belum Bekerja'],
            ['code' => '4', 'name' => 'PNS'],
            ['code' => '5', 'name' => 'BUMN'],
            ['code' => '6', 'name' => 'Pelajar'],
            ['code' => '7', 'name' => 'Wiraswasta'],
            ['code' => '8', 'name' => 'Guru'],
            ['code' => '9', 'name' => 'Dosen'],
            ['code' => '10', 'name' => 'Dokter'],
            ['code' => '11', 'name' => 'Bidan'],
            ['code' => '12', 'name' => 'Perawat'],
            ['code' => '13', 'name' => 'Apoteker'],
            ['code' => '14', 'name' => 'TNI/POLRI'],
            ['code' => '15', 'name' => 'Pegawai Swasta'],
            ['code' => '16', 'name' => 'Pedagang'],
            ['code' => '17', 'name' => 'Petani'],
            ['code' => '18', 'name' => 'Nelayan'],
            ['code' => '19', 'name' => 'Peternak'],
            ['code' => '20', 'name' => 'Buruh'],
            ['code' => '21', 'name' => 'Pensiunan'],
            ['code' => '99', 'name' => 'Lainnya'],
        ];

        foreach ($occupations as $occupation) {
            RefOccupation::query()->updateOrCreate(
                ['code' => $occupation['code']],
                ['name' => $occupation['name']],
            );
        }
    }

    /**
     * Seed SEVIMA-aligned income brackets with KIP-Kuliah points.
     */
    private function seedIncomeBrackets(): void
    {
        $incomeBrackets = [
            ['code' => '0', 'name' => '<1juta', 'kipk_points' => 0],
            ['code' => '1', 'name' => '1juta-2juta', 'kipk_points' => 1],
            ['code' => '2', 'name' => '2 juta - 3 juta', 'kipk_points' => 2],
            ['code' => '3', 'name' => '3juta-4juta', 'kipk_points' => 3],
            ['code' => '4', 'name' => '4juta-5juta', 'kipk_points' => 4],
            ['code' => '5', 'name' => '>5Juta', 'kipk_points' => 5],
            ['code' => '6', 'name' => 'Tanpa Penghasilan', 'kipk_points' => 0],
        ];

        foreach ($incomeBrackets as $bracket) {
            RefIncomeBracket::query()->updateOrCreate(
                ['code' => $bracket['code']],
                [
                    'name' => $bracket['name'],
                    'kipk_points' => $bracket['kipk_points'],
                ],
            );
        }
    }

    /**
     * Seed standard almamater jacket sizes.
     */
    private function seedAlmamaterSizes(): void
    {
        $sizes = ['XS', 'S', 'M', 'L', 'XL', 'XXL', 'XXXL', 'XXXXL'];

        foreach ($sizes as $size) {
            RefAlmamaterSize::query()->updateOrCreate(
                ['code' => $size],
                ['name' => $size],
            );
        }
    }
}
