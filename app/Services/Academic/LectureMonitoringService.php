<?php

namespace App\Services\Academic;

use App\Models\Academic\AcademicUnitSetting;
use App\Models\Academic\LectureClass;
use App\Models\Academic\LectureClassSession;
use App\Models\Academic\LectureMonitoringSnapshot;
use App\Models\Reference\AcademicPeriod;
use App\Models\Reference\RefLearningSystem;
use App\Models\Reference\StudyProgram;
use App\Settings\CampusSettings;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Aggregation and snapshot service for SIM Akademik Monitoring > Perkuliahan.
 * Computes KPI totals, per-program readiness/session/attendance metrics, and
 * secondary monitoring tab datasets, persisting snapshots per filter scope.
 */
class LectureMonitoringService
{
    public function __construct(
        public readonly LectureClassBatchService $batchService,
        public readonly LectureClassService $classService,
        public readonly StudyProgramSettingService $unitSettingService,
    ) {}

    /**
     * Retrieve the latest saved snapshot for the exact filter scope, or null before first refresh.
     */
    public function getSnapshot(
        int $periodId,
        string $unitKey,
        ?string $curriculumYear,
        ?int $lectureSystemId,
    ): ?LectureMonitoringSnapshot {
        $normalizedYear = filled($curriculumYear) ? trim((string) $curriculumYear) : null;

        return LectureMonitoringSnapshot::query()
            ->where('ref_academic_period_id', $periodId)
            ->where('unit_key', $unitKey)
            ->when(
                $normalizedYear === null,
                static fn (Builder $query): Builder => $query->whereNull('curriculum_year'),
                static fn (Builder $query): Builder => $query->where('curriculum_year', $normalizedYear),
            )
            ->when(
                $lectureSystemId === null,
                static fn (Builder $query): Builder => $query->whereNull('lecture_system_id'),
                static fn (Builder $query): Builder => $query->where('lecture_system_id', $lectureSystemId),
            )
            ->latest('refreshed_at')
            ->first();
    }

    /**
     * Recompute monitoring metrics for the selected scope and store/update the snapshot.
     */
    public function refreshSnapshot(
        int $periodId,
        string $unitKey,
        ?string $curriculumYear,
        ?int $lectureSystemId,
        ?int $userId,
    ): LectureMonitoringSnapshot {
        $normalizedYear = filled($curriculumYear) ? trim((string) $curriculumYear) : null;
        $payload = $this->computePayload($periodId, $unitKey, $normalizedYear, $lectureSystemId);

        return DB::transaction(function () use ($periodId, $unitKey, $normalizedYear, $lectureSystemId, $userId, $payload): LectureMonitoringSnapshot {
            $existing = $this->getSnapshot($periodId, $unitKey, $normalizedYear, $lectureSystemId);

            if ($existing instanceof LectureMonitoringSnapshot) {
                $existing->update([
                    'summary_payload' => $payload,
                    'refreshed_by' => $userId,
                    'refreshed_at' => now(),
                ]);

                return $existing->refresh();
            }

            return LectureMonitoringSnapshot::query()->create([
                'ref_academic_period_id' => $periodId,
                'unit_key' => $unitKey,
                'curriculum_year' => $normalizedYear,
                'lecture_system_id' => $lectureSystemId,
                'summary_payload' => $payload,
                'refreshed_by' => $userId,
                'refreshed_at' => now(),
            ]);
        });
    }

    /**
     * Compute real-time monitoring KPIs and tab payloads from lecture_classes,
     * lecture_class_sessions, and lecture_class_lecturers.
     *
     * @return array<string, mixed>
     */
    public function computePayload(
        int $periodId,
        string $unitKey,
        ?string $curriculumYear,
        ?int $lectureSystemId,
    ): array {
        $programIds = $this->batchService->resolveLeafStudyProgramIdsForUnitKey($unitKey);

        $programs = $programIds !== []
            ? StudyProgram::query()
                ->whereIn('id', $programIds)
                ->orderBy('code')
                ->get()
            : collect();

        $classes = $programIds !== []
            ? LectureClass::query()
                ->where('ref_academic_period_id', $periodId)
                ->whereIn('study_program_id', $programIds)
                ->when(filled($curriculumYear), static fn (Builder $query): Builder => $query->where('curriculum_year', trim((string) $curriculumYear)))
                ->when($lectureSystemId !== null, static fn (Builder $query): Builder => $query->where('lecture_system_id', $lectureSystemId))
                ->with(['course', 'studyProgram', 'weeklySchedules', 'lecturers.employee', 'sessions.lecturers'])
                ->orderBy('study_program_id')
                ->orderBy('course_id')
                ->orderBy('name')
                ->get()
            : collect();

        $classesByProgram = $classes->groupBy('study_program_id');

        $totalSessionsAll = 0;
        $totalCompletedAll = 0;
        $totalAttendanceRecordedAll = 0;
        $attentionProgramsCount = 0;

        $perkuliahanRows = [];
        $penilaianRows = [];

        foreach ($programs as $program) {
            /** @var \Illuminate\Support\Collection<int, LectureClass> $programClasses */
            $programClasses = $classesByProgram->get($program->getKey(), collect());
            $classCount = $programClasses->count();

            $scheduledSessions = 0;
            $completedSessions = 0;
            $manualCompleted = 0;
            $edlinkCompleted = 0;
            $attendanceRecorded = 0;
            $attendanceOnTime = 0;
            $classesWithLecturer = 0;
            $classesWithSchedule = 0;
            $totalTargetMeetings = 0;

            $lockedCount = 0;
            $publishedCount = 0;

            foreach ($programClasses as $class) {
                $totalTargetMeetings += max(1, (int) ($class->meeting_count ?: 16));

                if ($class->lecturers->isNotEmpty()) {
                    $classesWithLecturer++;
                }

                if ($class->weeklySchedules->isNotEmpty() || $class->sessions->isNotEmpty()) {
                    $classesWithSchedule++;
                }

                if ($class->is_grade_locked) {
                    $lockedCount++;
                }

                if ($class->is_grade_published) {
                    $publishedCount++;
                }

                foreach ($class->sessions as $session) {
                    $scheduledSessions++;

                    if ($session->status === LectureClassSession::STATUS_COMPLETED) {
                        $completedSessions++;

                        if ($session->completion_source === LectureClassSession::COMPLETION_SOURCE_LECTURER_MANUAL) {
                            $manualCompleted++;
                        } elseif ($session->completion_source === LectureClassSession::COMPLETION_SOURCE_EDLINK) {
                            $edlinkCompleted++;
                        }

                        if ($session->has_attendance) {
                            $attendanceRecorded++;
                            if ($session->is_attendance_on_time) {
                                $attendanceOnTime++;
                            }
                        }
                    }
                }
            }

            $totalSessionsAll += $scheduledSessions;
            $totalCompletedAll += $completedSessions;
            $totalAttendanceRecordedAll += $attendanceRecorded;

            if ($classCount === 0) {
                $readinessScore = 0;
            } else {
                $lecturerRatio = $classesWithLecturer / $classCount;
                $scheduleRatio = $classesWithSchedule / $classCount;
                $sessionRatio = min(1.0, $scheduledSessions / max(1, $totalTargetMeetings));
                $readinessScore = (int) round(($lecturerRatio * 40.0) + ($scheduleRatio * 30.0) + ($sessionRatio * 30.0));
            }

            $attendanceRecordedPct = $completedSessions > 0
                ? round(($attendanceRecorded / $completedSessions) * 100.0, 1)
                : 0.0;

            $attendanceOnTimePct = $completedSessions > 0
                ? round(($attendanceOnTime / $completedSessions) * 100.0, 1)
                : 0.0;

            $needsAttention = $readinessScore < 70 || $classCount === 0 || $scheduledSessions === 0;
            if ($needsAttention) {
                $attentionProgramsCount++;
            }

            $perkuliahanRows[] = [
                'study_program_id' => (int) $program->getKey(),
                'unit_key' => StudyProgramSettingService::buildUnitKey(
                    AcademicUnitSetting::UNIT_TYPE_STUDY_PROGRAM,
                    (int) $program->getKey(),
                ),
                'unit_label' => $program->formatted_name,
                'readiness_score' => $readinessScore,
                'class_count' => $classCount,
                'scheduled_sessions' => $scheduledSessions,
                'completed_sessions' => $completedSessions,
                'manual_completed_sessions' => $manualCompleted,
                'edlink_completed_sessions' => $edlinkCompleted,
                'attendance_recorded_pct' => $attendanceRecordedPct,
                'attendance_on_time_pct' => $attendanceOnTimePct,
                'needs_attention' => $needsAttention,
            ];

            $penilaianRows[] = [
                'study_program_id' => (int) $program->getKey(),
                'unit_label' => $program->formatted_name,
                'class_count' => $classCount,
                'locked_count' => $lockedCount,
                'unlocked_count' => $classCount - $lockedCount,
                'published_count' => $publishedCount,
                'hidden_count' => $classCount - $publishedCount,
            ];
        }

        // Tab 3: Pertemuan per Kelas
        $meetingRows = [];
        foreach ($classes as $class) {
            $target = max(1, (int) ($class->meeting_count ?: 16));
            $scheduled = $class->sessions->count();
            $completed = $class->sessions
                ->where('status', LectureClassSession::STATUS_COMPLETED)
                ->count();
            $progressPct = round(min(100.0, ($completed / $target) * 100.0), 1);

            $meetingRows[] = [
                'class_id' => (int) $class->getKey(),
                'course_label' => $class->course_display_label,
                'class_name' => (string) $class->name,
                'study_program_label' => (string) ($class->studyProgram?->formatted_name ?? '-'),
                'target_meetings' => $target,
                'scheduled_count' => $scheduled,
                'completed_count' => $completed,
                'progress_pct' => $progressPct,
            ];
        }

        // Tab 4: Keaktifan Dosen
        $lecturerMap = [];
        foreach ($classes as $class) {
            $classScheduled = $class->sessions->count();
            $classCompleted = $class->sessions
                ->where('status', LectureClassSession::STATUS_COMPLETED)
                ->count();

            foreach ($class->lecturers as $assignment) {
                $empId = (int) $assignment->employee_id;
                $employee = $assignment->employee;

                if (! isset($lecturerMap[$empId])) {
                    $lecturerMap[$empId] = [
                        'employee_id' => $empId,
                        'employee_label' => $employee !== null
                            ? $this->classService->formatEmployeeLabel($employee)
                            : '-',
                        'class_count' => 0,
                        'total_sks' => 0.0,
                        'scheduled_sessions' => 0,
                        'completed_sessions' => 0,
                    ];
                }

                $sks = $assignment->sks_load !== null
                    ? (float) $assignment->sks_load
                    : $class->effective_credits;

                $lecturerMap[$empId]['class_count']++;
                $lecturerMap[$empId]['total_sks'] = round($lecturerMap[$empId]['total_sks'] + $sks, 2);
                $lecturerMap[$empId]['scheduled_sessions'] += $classScheduled;
                $lecturerMap[$empId]['completed_sessions'] += $classCompleted;
            }
        }

        $lecturerRows = array_values($lecturerMap);
        usort($lecturerRows, static fn (array $a, array $b): int => strcmp($a['employee_label'], $b['employee_label']));
        $lecturerRows = array_map(static function (array $row): array {
            $row['total_sks_display'] = LectureClassService::formatSksNumber($row['total_sks']);

            return $row;
        }, $lecturerRows);

        $kpiCompletedDisplay = $totalSessionsAll > 0
            ? sprintf('%d (%s%%)', $totalCompletedAll, number_format(($totalCompletedAll / $totalSessionsAll) * 100.0, 1))
            : '—';

        $kpiAttendanceDisplay = $totalCompletedAll > 0
            ? sprintf('%s%%', number_format(($totalAttendanceRecordedAll / $totalCompletedAll) * 100.0, 1))
            : '—';

        return [
            'kpis' => [
                'completed_sessions' => $kpiCompletedDisplay,
                'recorded_attendance' => $kpiAttendanceDisplay,
                'attention_programs_count' => $attentionProgramsCount,
                'total_classes' => $classes->count(),
                'total_sessions' => $totalSessionsAll,
                'completed_sessions_count' => $totalCompletedAll,
                'total_programs' => $programs->count(),
            ],
            'perkuliahan_rows' => $perkuliahanRows,
            'penilaian_rows' => $penilaianRows,
            'meeting_rows' => $meetingRows,
            'lecturer_rows' => $lecturerRows,
        ];
    }

    /**
     * Resolve a clean display label for a composite unit filter key.
     */
    public function resolveUnitLabel(?string $unitKey): string
    {
        $options = $this->classService->getProdiFilterOptions();

        if (filled($unitKey) && isset($options[$unitKey])) {
            return (string) preg_replace('/^—+\s*/u', '', $options[$unitKey]);
        }

        $first = reset($options);

        return is_string($first) ? (string) preg_replace('/^—+\s*/u', '', $first) : '-';
    }

    /**
     * Build logic-free view data for the A4 printable Monitoring Perkuliahan report.
     *
     * @return array<string, mixed>
     */
    public function buildPrintViewData(
        int $periodId,
        string $unitKey,
        ?string $curriculumYear,
        ?int $lectureSystemId,
    ): array {
        $snapshot = $this->getSnapshot($periodId, $unitKey, $curriculumYear, $lectureSystemId);
        $payload = $snapshot instanceof LectureMonitoringSnapshot
            ? (array) $snapshot->summary_payload
            : $this->computePayload($periodId, $unitKey, $curriculumYear, $lectureSystemId);

        $period = AcademicPeriod::query()->find($periodId);
        $system = $lectureSystemId !== null ? RefLearningSystem::query()->find($lectureSystemId) : null;

        /** @var CampusSettings $campus */
        $campus = app(CampusSettings::class);
        $logoUrl = null;
        if (filled($campus->logo_path) && Storage::disk('public')->exists($campus->logo_path)) {
            $logoUrl = Storage::disk('public')->url($campus->logo_path);
        }

        return [
            'document_title' => __('academic.monitoring.lectures.print.document_title'),
            'campus' => [
                'institution_name' => $campus->letterhead_title ?: $campus->institution_name,
                'subtitle' => $campus->letterhead_subtitle ?: $campus->foundation_name,
                'address' => $campus->address,
                'contact' => implode(' · ', array_filter([$campus->phone, $campus->email, $campus->website])),
                'logo_url' => $logoUrl,
            ],
            'meta' => [
                'period' => (string) ($period?->name ?? '-'),
                'unit' => $this->resolveUnitLabel($unitKey),
                'curriculum' => filled($curriculumYear) ? (string) $curriculumYear : __('academic.monitoring.lectures.filters.all_curricula'),
                'lecture_system' => $system instanceof RefLearningSystem ? (string) $system->name : __('academic.monitoring.lectures.filters.all_lecture_systems'),
                'refreshed_at' => $snapshot?->refreshed_at?->locale(app()->getLocale())->translatedFormat('j F Y, H:i')
                    ?? now()->locale(app()->getLocale())->translatedFormat('j F Y, H:i'),
                'is_snapshot' => $snapshot instanceof LectureMonitoringSnapshot,
            ],
            'kpis' => $payload['kpis'] ?? [],
            'perkuliahan_rows' => $payload['perkuliahan_rows'] ?? [],
            'penilaian_rows' => $payload['penilaian_rows'] ?? [],
        ];
    }
}
