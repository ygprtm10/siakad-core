<?php

namespace Database\Seeders;

use App\Models\Finance\FinUktGroup;
use Illuminate\Database\Seeder;

/**
 * Seed the standard tuition groups by their zero-padded codes.
 */
class UktGroupSeeder extends Seeder
{
    public function run(): void
    {
        foreach (range(1, 5) as $number) {
            FinUktGroup::query()->updateOrCreate(
                ['code' => sprintf('%02d', $number)],
                ['name' => "Kelompok {$number}", 'is_kip_kuliah' => $number === 5],
            );
        }
    }
}
