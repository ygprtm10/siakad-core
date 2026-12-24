<?php

namespace App\Services\Academic;

use App\Models\Academic\LectureClass;
use App\Models\Academic\LectureClassEnrollment;
use App\Models\Academic\LectureClassExam;
use App\Models\Academic\LectureClassExamParticipant;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Business service encapsulating SIM Akademik Kelas Kuliah > Jadwal Ujian:
 * exam type/sort option lookups, transactional exam + supervisor saving with
 * slot conflict validation, and balanced exam participant generation.
 */
class LectureClassExamService
{
    /**
     * Supported exam type options (Jenis Ujian).
     *
     * @return array<string, string>
     */
    public static function examTypeOptions(): array
    {
        return [
            LectureClassExam::TYPE_UTS => __('academic.class_data.class_exams.types.uts'),
            LectureClassExam::TYPE_UAS => __('academic.class_data.class_exams.types.uas'),
            LectureClassExam::TYPE_REMEDIAL => __('academic.class_data.class_exams.types.remedial'),
            LectureClassExam::TYPE_PRACTICUM => __('academic.class_data.class_exams.types.practicum'),
        ];
    }

    /**
     * Resolve Filament badge color for a given exam type.
     */
    public static function examTypeBadgeColor(string $examType): string
    {
        return match ($examType) {
            LectureClassExam::TYPE_UTS => 'info',
            LectureClassExam::TYPE_UAS => 'primary',
            LectureClassExam::TYPE_REMEDIAL => 'warning',
            LectureClassExam::TYPE_PRACTICUM => 'success',
            default => 'gray',
        };
    }

    /**
     * Sort order options for Generate Peserta Ujian (Urut Berdasarkan).
     *
     * @return array<string, string>
     */
    public static function generateSortOptions(): array
    {
        return [
            'nim' => __('academic.class_data.class_exams.sort_options.nim'),
            'name' => __('academic.class_data.class_exams.sort_options.name'),
            'random' => __('academic.class_data.class_exams.sort_options.random'),
        ];
    }

    /**
     * Exam group number options (Kelompok 1..10).
     *
     * @return array<int, string>
     */
    public static function groupNumberOptions(): array
    {
        $options = [];

        for ($i = 1; $i <= 10; $i++) {
            $options[$i] = (string) $i;
        }

        return $options;
    }

    /**
     * Create or update a LectureClassExam along with its ordered supervisors pivot
     * inside a database transaction, enforcing unique (exam_type, group_number)
     * per class and end_time > start_time.
     *
     * @param  array<string, mixed>  $data
     */
    public function saveExam(LectureClass $class, array $data, ?LectureClassExam $exam = null): LectureClassExam
    {
        $examType = trim((string) ($data['exam_type'] ?? ''));

        if (! array_key_exists($examType, self::examTypeOptions())) {
            throw new InvalidArgumentException(__('academic.class_data.class_exams.validation.invalid_exam_type'));
        }

        $groupNumber = isset($data['group_number']) && is_numeric($data['group_number'])
            ? (int) $data['group_number']
            : 1;

        if ($groupNumber < 1 || $groupNumber > 99) {
            throw new InvalidArgumentException(__('academic.class_data.class_exams.validation.invalid_group'));
        }

        $examDate = trim((string) ($data['exam_date'] ?? ''));

        if ($examDate === '') {
            throw new InvalidArgumentException(__('academic.class_data.class_exams.validation.date_required'));
        }

        $startTime = substr(trim((string) ($data['start_time'] ?? '')), 0, 5);
        $endTime = substr(trim((string) ($data['end_time'] ?? '')), 0, 5);

        if ($startTime === '' || $endTime === '' || $endTime <= $startTime) {
            throw new InvalidArgumentException(__('academic.class_data.class_exams.validation.end_time_after_start'));
        }

        $roomId = isset($data['room_id']) && is_numeric($data['room_id']) && (int) $data['room_id'] > 0
            ? (int) $data['room_id']
            : null;

        // Normalize supervisors from repeater rows or raw employee_id array
        $supervisorIds = [];
        $rawSupervisors = is_array($data['supervisors'] ?? null) ? $data['supervisors'] : [];

        foreach ($rawSupervisors as $item) {
            $employeeId = is_array($item)
                ? (isset($item['employee_id']) && is_numeric($item['employee_id']) ? (int) $item['employee_id'] : 0)
                : (is_numeric($item) ? (int) $item : 0);

            if ($employeeId > 0 && ! in_array($employeeId, $supervisorIds, true)) {
                $supervisorIds[] = $employeeId;
            }
        }

        return DB::transaction(static function () use ($class, $exam, $examType, $groupNumber, $examDate, $startTime, $endTime, $roomId, $supervisorIds): LectureClassExam {
            $duplicateExists = LectureClassExam::query()
                ->where('lecture_class_id', $class->getKey())
                ->where('exam_type', $examType)
                ->where('group_number', $groupNumber)
                ->when($exam instanceof LectureClassExam, static fn ($query) => $query->whereKeyNot($exam->getKey()))
                ->exists();

            if ($duplicateExists) {
                throw new InvalidArgumentException(__('academic.class_data.class_exams.validation.duplicate_slot', [
                    'type' => self::examTypeOptions()[$examType] ?? $examType,
                    'group' => $groupNumber,
                ]));
            }

            $attributes = [
                'lecture_class_id' => $class->getKey(),
                'exam_type' => $examType,
                'group_number' => $groupNumber,
                'exam_date' => $examDate,
                'start_time' => $startTime,
                'end_time' => $endTime,
                'room_id' => $roomId,
            ];

            if ($exam instanceof LectureClassExam) {
                $exam->update($attributes);
                $saved = $exam->fresh();
            } else {
                $saved = LectureClassExam::query()->create($attributes);
            }

            $syncPayload = [];
            $sortOrder = 1;

            foreach ($supervisorIds as $employeeId) {
                $syncPayload[$employeeId] = ['sort_order' => $sortOrder++];
            }

            $saved->supervisors()->sync($syncPayload);

            return $saved;
        });
    }

    /**
     * Generate exam participants for all exam schedules of a LectureClass grouped by exam_type,
     * distributing enrolled students evenly across each type's exam rooms/groups while respecting
     * room capacity and assigning sequential seat_number values.
     *
     * @return array{generated: int, exam_count: int, empty_exams: bool}
     */
    public function generateExamParticipants(LectureClass $class, string $orderBy): array
    {
        if (! array_key_exists($orderBy, self::generateSortOptions())) {
            throw new InvalidArgumentException(__('academic.class_data.class_exams.validation.invalid_sort'));
        }

        $exams = $class->exams()
            ->with('room')
            ->orderBy('exam_type')
            ->orderBy('group_number')
            ->orderBy('id')
            ->get();

        if ($exams->isEmpty()) {
            return [
                'generated' => 0,
                'exam_count' => 0,
                'empty_exams' => true,
            ];
        }

        $enrollmentQuery = LectureClassEnrollment::query()
            ->where('lecture_class_id', $class->getKey());

        if ($orderBy === 'name') {
            $enrollments = $enrollmentQuery
                ->orderBy('student_name')
                ->orderBy('student_nim')
                ->get();
        } else {
            $enrollments = $enrollmentQuery
                ->orderBy('student_nim')
                ->orderBy('id')
                ->get();
        }

        if ($orderBy === 'random') {
            $enrollments = $enrollments->shuffle()->values();
        }

        return DB::transaction(static function () use ($exams, $enrollments): array {
            $examsByType = $exams->groupBy('exam_type');
            $totalGenerated = 0;

            foreach ($examsByType as $typeExams) {
                $orderedExams = $typeExams->sortBy('group_number')->values();
                $examIds = $orderedExams->pluck('id')->all();

                LectureClassExamParticipant::query()
                    ->whereIn('lecture_class_exam_id', $examIds)
                    ->delete();

                $studentCount = $enrollments->count();
                $groupCount = $orderedExams->count();

                if ($studentCount === 0 || $groupCount === 0) {
                    continue;
                }

                // Compute balanced bucket sizes per exam group while respecting room capacity when set
                $capacities = [];
                foreach ($orderedExams as $idx => $examRow) {
                    $roomCapacity = $examRow->room?->capacity;
                    $capacities[$idx] = ($roomCapacity !== null && (int) $roomCapacity > 0)
                        ? (int) $roomCapacity
                        : null;
                }

                $baseSize = intdiv($studentCount, $groupCount);
                $remainder = $studentCount % $groupCount;
                $bucketTargets = [];
                $allocated = 0;

                for ($idx = 0; $idx < $groupCount; $idx++) {
                    $desired = $baseSize + ($idx < $remainder ? 1 : 0);
                    $cap = $capacities[$idx];
                    $assigned = $cap !== null ? min($desired, $cap) : $desired;
                    $bucketTargets[$idx] = $assigned;
                    $allocated += $assigned;
                }

                // Redistribute any unallocated students to rooms with remaining capacity first
                $remaining = $studentCount - $allocated;
                $safety = 0;

                while ($remaining > 0 && $safety < 1000) {
                    $progress = false;
                    $safety++;

                    for ($idx = 0; $idx < $groupCount && $remaining > 0; $idx++) {
                        $cap = $capacities[$idx];
                        if ($cap === null || $bucketTargets[$idx] < $cap) {
                            $bucketTargets[$idx]++;
                            $remaining--;
                            $progress = true;
                        }
                    }

                    if (! $progress) {
                        // All rooms reached stated capacity; distribute remaining overflow evenly
                        for ($idx = 0; $idx < $groupCount && $remaining > 0; $idx++) {
                            $bucketTargets[$idx]++;
                            $remaining--;
                        }
                    }
                }

                $cursor = 0;

                foreach ($orderedExams as $idx => $examRow) {
                    $target = $bucketTargets[$idx] ?? 0;
                    $seatNumber = 1;

                    for ($slot = 0; $slot < $target && $cursor < $studentCount; $slot++, $cursor++) {
                        /** @var LectureClassEnrollment $enrollment */
                        $enrollment = $enrollments->get($cursor);

                        LectureClassExamParticipant::query()->create([
                            'lecture_class_exam_id' => $examRow->getKey(),
                            'lecture_class_enrollment_id' => $enrollment->getKey(),
                            'seat_number' => $seatNumber++,
                        ]);

                        $totalGenerated++;
                    }
                }
            }

            return [
                'generated' => $totalGenerated,
                'exam_count' => $exams->count(),
                'empty_exams' => false,
            ];
        });
    }
}
