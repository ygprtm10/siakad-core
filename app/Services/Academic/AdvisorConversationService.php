<?php

namespace App\Services\Academic;

use App\Enums\UserRole;
use App\Models\Academic\AdvisorConsultation;
use App\Models\Academic\Student;
use App\Models\Reference\AcademicPeriod;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class AdvisorConversationService
{
    private function authorize(User $user, bool $advisor): void
    {
        abort_unless($user->is_active && ! $user->isExpired()
            && $user->hasRole($advisor ? UserRole::Lecturer->value : UserRole::Student->value), 403);
    }

    public function topics(User $user, bool $advisor): Builder
    {
        $this->authorize($user, $advisor);
        $query = AdvisorConsultation::query()->withApproval()->with('academicPeriod');

        if ($advisor) {
            return $query->whereHas('advisor', fn ($q) => $q->where('user_id', $user->id))
                ->whereHas('student', fn ($q) => $q->whereColumn('advisor_lecturer_id', 'advisor_consultations.employee_id'));
        }

        return $query->whereHas('student', fn ($q) => $q->where('user_id', $user->id));
    }

    public function start(User $user, string $topic, string $body): AdvisorConsultation
    {
        $this->authorize($user, false);
        $topic = trim($topic);
        Validator::make(['data' => compact('topic')], ['data.topic' => 'required|string|max:255'])->validate();

        return DB::transaction(function () use ($user, $topic, $body) {
            $period = AcademicPeriod::query()->active()->orderByDesc('code')->first();
            $student = Student::query()->withoutUnitScope()->where('user_id', $user->id)->lockForUpdate()->first();
            $advisor = $student?->advisorLecturer;
            if (! $period || ! $advisor?->user_id) {
                throw ValidationException::withMessages(['data.topic' => __('academic.portal_details.unavailable')]);
            }
            $thread = AdvisorConsultation::create([
                'ref_academic_period_id' => $period->id,
                'student_id' => $student->id,
                'student_nim' => $student->nim,
                'student_name' => $student->full_name,
                'employee_id' => $advisor->id,
                'advisor_nip' => $advisor->nip,
                'advisor_name' => $advisor->full_name,
                'topic' => $topic,
            ]);
            $this->write($thread, $user, false, $body);

            return $thread;
        });
    }

    public function reply(User $user, bool $advisor, int $id, string $body): void
    {
        DB::transaction(function () use ($user, $advisor, $id, $body) {
            $thread = $this->topics($user, $advisor)->lockForUpdate()->findOrFail($id);
            if ($thread->status === AdvisorConsultation::STATUS_COMPLETED) {
                throw ValidationException::withMessages(['data.body' => __('academic.portal_details.closed')]);
            }
            if (! $advisor && (! $thread->employee_id || $thread->student?->advisor_lecturer_id != $thread->employee_id)) {
                throw ValidationException::withMessages(['data.body' => __('academic.portal_details.reassigned')]);
            }
            $this->write($thread, $user, $advisor, $body);
        });
    }

    public function complete(User $user, int $id): void
    {
        DB::transaction(function () use ($user, $id) {
            $thread = $this->topics($user, true)->lockForUpdate()->findOrFail($id);
            abort_unless($thread->status === AdvisorConsultation::STATUS_IN_PROGRESS, 409);
            $thread->update(['status' => AdvisorConsultation::STATUS_COMPLETED]);
        });
    }

    private function write(AdvisorConsultation $thread, User $user, bool $advisor, string $body): void
    {
        $body = trim($body);
        Validator::make(['data' => compact('body')], ['data.body' => 'required|string|max:4000'])->validate();
        $message = $thread->messages()->create([
            'user_id' => $user->id,
            'sender_role' => $advisor ? 'lecturer' : 'student',
            'body' => $body,
        ]);
        $thread->last_post_at = $message->created_at;
        if ($advisor) {
            $thread->status = AdvisorConsultation::STATUS_IN_PROGRESS;
        }
        $thread->save();
    }
}
