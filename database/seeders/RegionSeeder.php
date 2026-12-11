<?php

namespace Database\Seeders;

use App\Enums\RegionLevel;
use App\Models\Reference\Region;
use Illuminate\Database\Seeder;

/**
 * Idempotently seeds a sample Neo Feeder GetWilayah hierarchical region dataset (Province -> Regency -> District).
 */
class RegionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $hierarchy = [
            [
                'feeder_region_id' => '010000',
                'name' => 'Prov. D.K.I. Jakarta',
                'regencies' => [
                    [
                        'feeder_region_id' => '016000',
                        'name' => 'Kota Jakarta Pusat',
                        'districts' => [
                            ['feeder_region_id' => '016001', 'name' => 'Kec. Gambir'],
                            ['feeder_region_id' => '016002', 'name' => 'Kec. Tanah Abang'],
                            ['feeder_region_id' => '016003', 'name' => 'Kec. Menteng'],
                        ],
                    ],
                    [
                        'feeder_region_id' => '016300',
                        'name' => 'Kota Jakarta Selatan',
                        'districts' => [
                            ['feeder_region_id' => '016301', 'name' => 'Kec. Jagakarsa'],
                            ['feeder_region_id' => '016302', 'name' => 'Kec. Pasar Minggu'],
                        ],
                    ],
                ],
            ],
            [
                'feeder_region_id' => '020000',
                'name' => 'Prov. Jawa Barat',
                'regencies' => [
                    [
                        'feeder_region_id' => '026000',
                        'name' => 'Kota Bandung',
                        'districts' => [
                            ['feeder_region_id' => '026001', 'name' => 'Kec. Sukasari'],
                            ['feeder_region_id' => '026002', 'name' => 'Kec. Coblong'],
                        ],
                    ],
                    [
                        'feeder_region_id' => '020500',
                        'name' => 'Kab. Bogor',
                        'districts' => [
                            ['feeder_region_id' => '020501', 'name' => 'Kec. Cibinong'],
                            ['feeder_region_id' => '020502', 'name' => 'Kec. Gunung Putri'],
                        ],
                    ],
                ],
            ],
            [
                'feeder_region_id' => '040000',
                'name' => 'Prov. D.I. Yogyakarta',
                'regencies' => [
                    [
                        'feeder_region_id' => '046000',
                        'name' => 'Kota Yogyakarta',
                        'districts' => [
                            ['feeder_region_id' => '046001', 'name' => 'Kec. Gondokusuman'],
                            ['feeder_region_id' => '046002', 'name' => 'Kec. Umbulharjo'],
                        ],
                    ],
                    [
                        'feeder_region_id' => '040200',
                        'name' => 'Kab. Sleman',
                        'districts' => [
                            ['feeder_region_id' => '040201', 'name' => 'Kec. Depok'],
                            ['feeder_region_id' => '040202', 'name' => 'Kec. Mlati'],
                        ],
                    ],
                ],
            ],
        ];

        foreach ($hierarchy as $provinceData) {
            $province = Region::query()->updateOrCreate(
                ['feeder_region_id' => $provinceData['feeder_region_id']],
                [
                    'parent_id' => null,
                    'name' => $provinceData['name'],
                    'level' => RegionLevel::Province,
                ],
            );

            foreach ($provinceData['regencies'] as $regencyData) {
                $regency = Region::query()->updateOrCreate(
                    ['feeder_region_id' => $regencyData['feeder_region_id']],
                    [
                        'parent_id' => $province->id,
                        'name' => $regencyData['name'],
                        'level' => RegionLevel::Regency,
                    ],
                );

                foreach ($regencyData['districts'] as $districtData) {
                    Region::query()->updateOrCreate(
                        ['feeder_region_id' => $districtData['feeder_region_id']],
                        [
                            'parent_id' => $regency->id,
                            'name' => $districtData['name'],
                            'level' => RegionLevel::District,
                        ],
                    );
                }
            }
        }
    }
}
