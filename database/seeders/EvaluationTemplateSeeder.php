<?php

namespace Database\Seeders;

use App\Models\Academic\EvaluationTemplate;
use App\Models\Academic\EvaluationTemplateComponent;
use App\Models\Reference\RefCourseType;
use App\Models\Reference\RefGradeComponent;
use App\Models\Reference\StudyProgram;
use App\Services\Academic\CourseEvaluationService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;

/**
 * Idempotently seeds Evaluation Templates (Template Evaluasi) for curriculum year 2026
 * and course type "Kuliah" across existing study programs using the canonical 4-component
 * 100% composition (TUGAS INDIVIDU 20%, UTS 30%, UAS 40%, KEHADIRAN 10% — all passing requirements).
 */
class EvaluationTemplateSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        if (
            ! Schema::hasTable('evaluation_templates')
            || ! Schema::hasTable('evaluation_template_components')
            || ! Schema::hasTable('ref_study_programs')
            || ! Schema::hasTable('ref_course_types')
            || ! Schema::hasTable('ref_grade_components')
        ) {
            return;
        }

        $kuliahTypeId = $this->resolveKuliahCourseTypeId();

        if ($kuliahTypeId === null) {
            return;
        }

        $gradeElementsByName = RefGradeComponent::query()
            ->get(['id', 'name'])
            ->mapWithKeys(static fn (RefGradeComponent $element): array => [
                mb_strtoupper(trim((string) $element->name)) => (int) $element->getKey(),
            ])
            ->all();

        $canonicalComponents = [
            [
                'sort_order' => 1,
                'name' => 'TUGAS INDIVIDU',
                'evaluation_type_code' => CourseEvaluationService::TYPE_COGNITIVE_ASSIGNMENT,
                'weight' => 20.00,
                'is_passing_requirement' => true,
            ],
            [
                'sort_order' => 2,
                'name' => 'UTS',
                'evaluation_type_code' => CourseEvaluationService::TYPE_COGNITIVE_MIDTERM,
                'weight' => 30.00,
                'is_passing_requirement' => true,
            ],
            [
                'sort_order' => 3,
                'name' => 'UAS',
                'evaluation_type_code' => CourseEvaluationService::TYPE_COGNITIVE_FINAL,
                'weight' => 40.00,
                'is_passing_requirement' => true,
            ],
            [
                'sort_order' => 4,
                'name' => 'KEHADIRAN',
                'evaluation_type_code' => CourseEvaluationService::TYPE_PARTICIPATORY,
                'weight' => 10.00,
                'is_passing_requirement' => true,
            ],
        ];

        $resolvedComponents = [];

        foreach ($canonicalComponents as $entry) {
            $gradeElementId = $gradeElementsByName[$entry['name']] ?? null;

            if ($gradeElementId === null) {
                return;
            }

            $resolvedComponents[] = [
                'sort_order' => $entry['sort_order'],
                'grade_element_id' => $gradeElementId,
                'evaluation_type_code' => $entry['evaluation_type_code'],
                'weight' => $entry['weight'],
                'is_passing_requirement' => $entry['is_passing_requirement'],
            ];
        }

        $studyPrograms = $this->resolveTargetStudyPrograms();

        foreach ($studyPrograms as $program) {
            $template = EvaluationTemplate::query()
                ->withoutUnitScope()
                ->updateOrCreate(
                    [
                        'study_program_id' => $program->getKey(),
                        'curriculum_year' => '2026',
                        'course_type_id' => $kuliahTypeId,
                    ],
                    [],
                );

            foreach ($resolvedComponents as $component) {
                EvaluationTemplateComponent::query()->updateOrCreate(
                    [
                        'evaluation_template_id' => $template->getKey(),
                        'parent_id' => null,
                        'sort_order' => $component['sort_order'],
                    ],
                    [
                        'grade_element_id' => $component['grade_element_id'],
                        'evaluation_type_code' => $component['evaluation_type_code'],
                        'weight' => $component['weight'],
                        'is_passing_requirement' => $component['is_passing_requirement'],
                    ],
                );
            }
        }
    }

    /**
     * Resolve the "Kuliah" RefCourseType ID without duplicating reference rows.
     */
    private function resolveKuliahCourseTypeId(): ?int
    {
        $id = RefCourseType::query()
            ->whereRaw('LOWER(TRIM(name)) = ?', ['kuliah'])
            ->value('id')
            ?? RefCourseType::query()->orderBy('id')->value('id');

        return $id !== null ? (int) $id : null;
    }

    /**
     * Resolve prioritized canonical study programs first, falling back to any other
     * existing active study programs without creating duplicate study programs.
     *
     * @return list<StudyProgram>
     */
    private function resolveTargetStudyPrograms(): array
    {
        $targetLookups = [
            ['codes' => ['352045'], 'names' => ['Teknik Lingkungan'], 'degree' => 'S1'],
            ['codes' => ['54201'], 'names' => ['Agribisnis'], 'degree' => 'S1'],
            ['codes' => ['54211'], 'names' => ['Agroteknologi'], 'degree' => 'S1'],
            ['codes' => ['54242'], 'names' => ['Manajemen Sumber Daya Perairan'], 'degree' => 'S1'],
            ['codes' => ['57201', 'SI'], 'names' => ['Sistem Informasi', 'Information Systems'], 'degree' => 'S1'],
            ['codes' => ['61201', 'MN'], 'names' => ['Manajemen', 'Management'], 'degree' => 'S1'],
        ];

        $matchedById = [];

        foreach ($targetLookups as $lookup) {
            $program = $this->findStudyProgram($lookup['codes'], $lookup['names'], $lookup['degree']);

            if ($program instanceof StudyProgram) {
                $matchedById[(int) $program->getKey()] = $program;
            }
        }

        $remainingPrograms = StudyProgram::query()
            ->withoutUnitScope()
            ->where('is_active', true)
            ->orderBy('code')
            ->get();

        foreach ($remainingPrograms as $program) {
            if (! $program instanceof StudyProgram) {
                continue;
            }

            $programId = (int) $program->getKey();

            if (! array_key_exists($programId, $matchedById)) {
                $matchedById[$programId] = $program;
            }
        }

        return array_values($matchedById);
    }

    /**
     * Look up an existing StudyProgram dynamically by known codes or names.
     *
     * @param  list<string>  $codes
     * @param  list<string>  $names
     */
    private function findStudyProgram(array $codes, array $names, string $preferredDegree): ?StudyProgram
    {
        if ($codes !== []) {
            $byCode = StudyProgram::query()
                ->withoutUnitScope()
                ->whereIn('code', $codes)
                ->orderByRaw('CASE WHEN degree_level = ? THEN 0 ELSE 1 END', [$preferredDegree])
                ->first();

            if ($byCode instanceof StudyProgram) {
                return $byCode;
            }
        }

        foreach ($names as $name) {
            $needle = mb_strtolower(trim($name));

            $exact = StudyProgram::query()
                ->withoutUnitScope()
                ->whereRaw('LOWER(TRIM(name)) = ?', [$needle])
                ->orderByRaw('CASE WHEN degree_level = ? THEN 0 ELSE 1 END', [$preferredDegree])
                ->first();

            if ($exact instanceof StudyProgram) {
                return $exact;
            }
        }

        return null;
    }
}
