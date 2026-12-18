<?php

namespace Database\Seeders;

use App\Models\Academic\AcademicAppSetting;
use App\Models\Academic\LetterTemplate;
use App\Models\Academic\LetterTemplateNumbering;
use App\Models\Academic\UniversityProfile;
use App\Models\Reference\Faculty;
use App\Services\Academic\UniversityProfileSyncService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Seeder;

/**
 * Idempotently seeds the singleton AcademicAppSetting row (id = 1) and baseline
 * SIM Akademik correspondence letter templates & numbering rules matched dynamically
 * against existing university and faculty records.
 */
class AppAndLetterSettingsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->seedAppSettings();
        $this->seedLetterTemplates();
    }

    /**
     * Upsert the singleton academic_app_settings row (id = 1) matching default SEVIMA toggles.
     */
    private function seedAppSettings(): void
    {
        AcademicAppSetting::withoutEvents(static function (): void {
            AcademicAppSetting::query()->updateOrCreate(
                ['id' => 1],
                [
                    'require_biodata_before_krs' => true,
                    'show_thesis_grade_composition' => false,
                    'lock_attendance_on_arrears' => false,
                    'lock_lecture_schedule_edit' => true,
                    'hide_thesis_exam_notes_between_examiners' => true,
                    'auto_lecturer_attendance' => true,
                    'allow_substitute_lecturer_attendance' => false,
                    'transcript_grade_policy' => AcademicAppSetting::POLICY_BEST,
                    'show_temp_transcript_number' => false,
                    'show_student_points_in_graduation' => false,
                ],
            );
        });
    }

    /**
     * Upsert baseline Surat Keterangan Aktif Mahasiswa letter templates for existing units
     * without fabricating missing faculty records.
     */
    private function seedLetterTemplates(): void
    {
        $university = app(UniversityProfileSyncService::class)->resolveOrCreateProfile();

        if (! $university instanceof UniversityProfile) {
            return;
        }

        LetterTemplate::withoutEvents(function () use ($university): void {
            $universityTemplate = LetterTemplate::query()->updateOrCreate(
                [
                    'module' => LetterTemplate::MODULE_SIAKAD,
                    'page_file' => LetterTemplate::PAGE_ACTIVE_STUDENT_LETTER,
                    'unit_type' => LetterTemplate::UNIT_TYPE_UNIVERSITY,
                    'unit_id' => (int) $university->getKey(),
                    'name' => 'Surat Keterangan Aktif Mahasiswa',
                ],
                [
                    'copied_from_template_id' => null,
                    'is_active' => false,
                ],
            );

            $facultySpecs = [
                [
                    'key' => 'engineering',
                    'codes' => ['FT', 'FTI'],
                    'name_patterns' => ['Fakultas Teknik', 'Faculty of Engineering'],
                    'copied' => false,
                    'is_active' => true,
                    'original_filename' => null,
                ],
                [
                    'key' => 'fkip',
                    'codes' => ['FKIP'],
                    'name_patterns' => ['Fakultas Keguruan Ilmu Pendidikan', 'Fakultas Keguruan dan Ilmu Pendidikan'],
                    'copied' => true,
                    'is_active' => true,
                    'original_filename' => 'FORMAT SURAT KETERANGAN AKTIF.docx',
                ],
                [
                    'key' => 'economics',
                    'codes' => ['FE', 'FEB'],
                    'name_patterns' => ['Fakultas Ekonomi', 'Faculty of Economics'],
                    'copied' => true,
                    'is_active' => true,
                    'original_filename' => null,
                ],
                [
                    'key' => 'agriculture',
                    'codes' => ['FP', 'FAPERTA'],
                    'name_patterns' => ['Fakultas Pertanian', 'Faculty of Agriculture'],
                    'copied' => true,
                    'is_active' => true,
                    'original_filename' => null,
                ],
            ];

            $seededFacultyTemplates = [];
            $usedFacultyIds = [];

            foreach ($facultySpecs as $spec) {
                $faculty = $this->findMatchingFaculty($spec['codes'], $spec['name_patterns'], $usedFacultyIds);

                if (! $faculty instanceof Faculty) {
                    continue;
                }

                $usedFacultyIds[] = (int) $faculty->getKey();

                $attributes = [
                    'copied_from_template_id' => $spec['copied'] ? (int) $universityTemplate->getKey() : null,
                    'is_active' => $spec['is_active'],
                ];

                if ($spec['original_filename'] !== null) {
                    $attributes['original_filename'] = $spec['original_filename'];
                }

                $seededFacultyTemplates[$spec['key']] = LetterTemplate::query()->updateOrCreate(
                    [
                        'module' => LetterTemplate::MODULE_SIAKAD,
                        'page_file' => LetterTemplate::PAGE_ACTIVE_STUDENT_LETTER,
                        'unit_type' => LetterTemplate::UNIT_TYPE_FACULTY,
                        'unit_id' => (int) $faculty->getKey(),
                        'name' => 'Surat Keterangan Aktif Mahasiswa',
                    ],
                    $attributes,
                );
            }

            // Attach the default manual numbering rule (2026-08-05) to FKIP when present,
            // falling back to the first copied faculty template in sample databases without FKIP.
            $numberingTarget = $seededFacultyTemplates['fkip']
                ?? $seededFacultyTemplates['economics']
                ?? null;

            if ($numberingTarget instanceof LetterTemplate) {
                if (blank($numberingTarget->original_filename)) {
                    $numberingTarget->forceFill([
                        'original_filename' => 'FORMAT SURAT KETERANGAN AKTIF.docx',
                    ])->save();
                }

                LetterTemplateNumbering::withoutEvents(static function () use ($numberingTarget): void {
                    $existing = LetterTemplateNumbering::query()
                        ->where('letter_template_id', (int) $numberingTarget->getKey())
                        ->whereDate('start_date', '2026-08-05')
                        ->first();

                    if ($existing instanceof LetterTemplateNumbering) {
                        $existing->update([
                            'numbering_type' => LetterTemplateNumbering::TYPE_MANUAL,
                            'number_format' => null,
                            'last_sequence' => 0,
                        ]);

                        return;
                    }

                    LetterTemplateNumbering::query()->create([
                        'letter_template_id' => (int) $numberingTarget->getKey(),
                        'start_date' => '2026-08-05',
                        'numbering_type' => LetterTemplateNumbering::TYPE_MANUAL,
                        'number_format' => null,
                        'last_sequence' => 0,
                    ]);
                });
            }
        });
    }

    /**
     * Locate an existing faculty by known codes or case-insensitive name fragments.
     *
     * @param  list<string>  $codes
     * @param  list<string>  $namePatterns
     * @param  list<int>  $excludedIds
     */
    private function findMatchingFaculty(array $codes, array $namePatterns, array $excludedIds): ?Faculty
    {
        return Faculty::query()
            ->when($excludedIds !== [], static fn (Builder $query): Builder => $query->whereNotIn('id', $excludedIds))
            ->where(static function (Builder $query) use ($codes, $namePatterns): void {
                if ($codes !== []) {
                    $query->whereIn('code', $codes);
                }

                foreach ($namePatterns as $pattern) {
                    $query->orWhere('name', 'like', '%'.$pattern.'%');
                }
            })
            ->orderBy('id')
            ->first();
    }
}
