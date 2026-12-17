<?php

namespace Database\Seeders;

use App\Models\Reference\RefAlmamaterSize;
use App\Models\Reference\RefEthnicity;
use App\Models\Reference\RefIncomeBracket;
use App\Models\Reference\RefOccupation;
use App\Models\Reference\Religion;
use Illuminate\Database\Seeder;

/**
 * Idempotently seeds SEVIMA-aligned SIM Akademik (/academic) Data Pelengkap > Biodata references:
 * Religions (ref_religions), Occupations (ref_occupations), Income Brackets (ref_income_brackets),
 * Ethnicities (ref_ethnicities), and Almamater Sizes (ref_almamater_sizes).
 */
class BiodataReferenceSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->seedReligions();
        $this->seedOccupations();
        $this->seedIncomeBrackets();
        $this->seedEthnicities();
        $this->seedAlmamaterSizes();
    }

    /**
     * Seed canonical religion rows keyed by code without duplicating ReferenceSeeder rows.
     */
    private function seedReligions(): void
    {
        $religions = [
            ['code' => '1', 'name' => 'Islam'],
            ['code' => '2', 'name' => 'Kristen'],
            ['code' => '3', 'name' => 'Katolik'],
            ['code' => '4', 'name' => 'Hindu'],
            ['code' => '5', 'name' => 'Budha'],
            ['code' => '6', 'name' => 'Konghucu'],
            ['code' => '7', 'name' => 'Lain-lain'],
        ];

        foreach ($religions as $religion) {
            Religion::query()->updateOrCreate(
                ['code' => $religion['code']],
                [
                    'feeder_code' => $religion['code'],
                    'name' => $religion['name'],
                    'is_active' => true,
                ],
            );
        }
    }

    /**
     * Seed the 10 primary SEVIMA occupation rows keyed by code without duplicating existing rows.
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
        ];

        foreach ($occupations as $occupation) {
            RefOccupation::query()->updateOrCreate(
                ['code' => $occupation['code']],
                ['name' => $occupation['name']],
            );
        }
    }

    /**
     * Seed canonical SEVIMA income brackets keyed by code while preserving existing KIP-K points.
     */
    private function seedIncomeBrackets(): void
    {
        $incomeBrackets = [
            ['code' => '0', 'name' => '<1juta'],
            ['code' => '1', 'name' => '1juta-2juta'],
            ['code' => '2', 'name' => '2 juta - 3 juta'],
            ['code' => '3', 'name' => '3juta-4juta'],
            ['code' => '4', 'name' => '4juta-5juta'],
            ['code' => '5', 'name' => '>5Juta'],
            ['code' => '6', 'name' => 'Tanpa Penghasilan'],
        ];

        foreach ($incomeBrackets as $bracket) {
            RefIncomeBracket::query()->updateOrCreate(
                ['code' => $bracket['code']],
                ['name' => $bracket['name']],
            );
        }
    }

    /**
     * Seed the 10 canonical SEVIMA ethnicity rows keyed by unique name.
     */
    private function seedEthnicities(): void
    {
        $ethnicities = [
            'Aba',
            'Akit',
            'Alor',
            'Amungme',
            'Apokayan',
            'Arfak',
            'Asmat',
            'Bajawa',
            'Balangan',
            'Balantak',
        ];

        foreach ($ethnicities as $ethnicity) {
            RefEthnicity::query()->updateOrCreate(
                ['name' => $ethnicity],
                [],
            );
        }
    }

    /**
     * Seed standard almamater jacket sizes keyed by code.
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
