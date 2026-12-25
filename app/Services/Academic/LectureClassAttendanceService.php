<?php

namespace App\Services\Academic;

use App\Models\Academic\LectureClass;
use App\Models\Academic\LectureClassEnrollment;
use App\Models\Academic\LectureClassSession;
use App\Models\Academic\LectureClassSessionStudentAttendance as Attendance;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class LectureClassAttendanceService
{
    public function __construct(private LectureSessionService $sessions) {}

    public function roster(LectureClassSession $session): array
    {
        $students = $session->lectureClass->enrollments()
            ->where('krs_status', LectureClassEnrollment::KRS_STATUS_APPROVED)
            ->when($session->lectureClass->sessions()->where('group_number', '>', 1)->exists(),
                fn ($query) => $query->where('group_number', $session->group_number))
            ->where(fn ($query) => $query->whereNotNull('student_id')->orWhere('student_nim', '!=', ''))
            ->get();
        $records = $session->studentAttendances()->get();
        $byId = $records->whereNotNull('student_id')->keyBy('student_id');
        $byNim = $records->filter(fn ($row) => filled($row->student_nim))->keyBy('student_nim');

        $rows = [];
        foreach ($students as $student) {
            $record = $byId->get($student->student_id);
            $snapshot = $byNim->get($student->student_nim);
            if (! $record && (! $student->student_id || ! $snapshot?->student_id)) {
                $record = $snapshot;
            }

            $rows[$student->id] = [
                'student_id' => $student->student_id,
                'student_nim' => $student->student_nim,
                'student_name' => $student->student_name,
                'attendance_id' => $record?->id,
                'status' => $record?->status,
                'notes' => $record?->notes,
            ];
        }

        return $rows;
    }

    public function save(LectureClass $class, int $sessionId, array $original, array $changes): void
    {
        Validator::make(['rows' => $changes], [
            'rows' => ['required', 'array'],
            'rows.*' => ['array:status,notes'],
            'rows.*.status' => ['present', 'nullable', Rule::in(array_keys($this->sessions::attendanceStatusOptions()))],
            'rows.*.notes' => ['present', 'nullable', 'string', 'max:255'],
        ])->validate();

        DB::transaction(function () use ($class, $sessionId, $original, $changes) {
            $class = LectureClass::query()->lockForUpdate()->findOrFail($class->id);
            $session = $class->sessions()->lockForUpdate()->findOrFail($sessionId);
            $session->setRelation('lectureClass', $class);
            $rows = $this->roster($session);
            if (! $this->sessions->canEditAttendance($session) || $rows != $original
                || array_diff_key($changes, $rows) || array_diff_key($rows, $changes)) {
                throw ValidationException::withMessages(['rows' => __('academic.class_data.class_attendance.stale')]);
            }

            foreach ($changes as $id => $input) {
                $row = $rows[$id];
                $status = $input['status'] ?: null;
                $notes = filled($input['notes']) ? trim($input['notes']) : null;
                if ($status === $row['status'] && $notes === $row['notes']) {
                    continue;
                }

                $attendance = $row['attendance_id']
                    ? $session->studentAttendances()->findOrFail($row['attendance_id'])
                    : $session->studentAttendances()->make(array_intersect_key($row, array_flip(['student_id', 'student_nim', 'student_name'])));
                if ($attendance->status !== $status) {
                    $attendance->recorded_at = $status ? now() : null;
                }
                $attendance->fill(compact('status', 'notes'))->save();

                $present = Attendance::query()
                    ->whereIn('lecture_class_session_id', $class->sessions()->reorder()->select('id'))
                    ->where('status', Attendance::STATUS_PRESENT)
                    ->where(function ($query) use ($row) {
                        if ($row['student_id']) {
                            $query->where('student_id', $row['student_id']);
                        }
                        if (filled($row['student_nim'])) {
                            $query->orWhere(function ($snapshot) use ($row) {
                                $snapshot->where('student_nim', $row['student_nim']);
                                if ($row['student_id']) {
                                    $snapshot->whereNull('student_id');
                                }
                            });
                        }
                    })->distinct()->count('lecture_class_session_id');
                $class->enrollments()->findOrFail($id)->update([
                    'attended_sessions_count' => $present,
                    'attendance_pct' => round(100 * $present / max(1, $class->meeting_count ?: 16), 2),
                ]);
            }

            $this->sessions->recalculateSessionAttendanceFlags($session);
        });
    }
}
