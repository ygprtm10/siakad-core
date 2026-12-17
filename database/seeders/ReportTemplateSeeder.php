<?php

namespace Database\Seeders;

use App\Models\Academic\ReportTemplate;
use Illuminate\Database\Seeder;

/**
 * Idempotently seeds baseline SIM Akademik report template rows without
 * overwriting any user-saved RichEditor HTML on subsequent runs.
 */
class ReportTemplateSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        ReportTemplate::query()->firstOrCreate(
            ['code' => ReportTemplate::CODE_ACTIVE_STUDENT_LETTER],
            [
                'name' => 'Template Surat Keterangan Aktif',
                'header_content' => null,
                'opening_sentence' => null,
                'closing_sentence' => null,
                'is_active' => true,
            ],
        );
    }
}
