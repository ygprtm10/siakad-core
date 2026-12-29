<?php

namespace App\Filament\Academic;

use App\Enums\StudyPlanStatus;
use App\Enums\UserRole;
use App\Models\Academic\CourseClass;
use App\Models\Academic\EvaluationQuestion;
use App\Models\Academic\LectureClass;
use App\Models\Reference\AcademicPeriod;
use App\Models\Reference\RefAcademicCalendar;
use App\Services\Academic\AcademicCalendarGridService;
use Filament\Livewire\Concerns\HasUserMenu;
use Filament\Pages\Dashboard as BaseDashboard;
use Filament\Support\Components\Attributes\Unexposed;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;

class Dashboard extends BaseDashboard
{
    use HasUserMenu;

    #[Locked]
    public bool $showModules = false;

    #[Locked]
    public bool $showClasses = false;

    #[Locked]
    public ?int $section = null;

    #[Locked]
    public ?int $lectureId = null;

    #[Locked]
    public string $service = '';

    #[Locked]
    public ?int $calendarPeriod = null;

    #[Locked]
    public string $month = '';

    #[Locked]
    public string $week = '';

    #[Locked]
    public ?int $semester = null;

    public function mount(): void
    {
        $this->semester = request()->integer('semester') ?: null;
        $this->week = request()->string('week')->toString();
        $this->service = request()->string('service')->toString();
        if ($this->service === 'calendar') {
            $this->calendarPeriod = request()->integer('period') ?: app(AcademicCalendarGridService::class)->resolveDefaultPeriodId();
            $this->month = request()->string('month')->toString();
        }
        $this->lectureId = request()->has('lecture') ? request()->integer('lecture') : null;
        $this->showModules = request()->boolean('modules');
        $this->showClasses = request()->boolean('classes');
        if (request()->has('section')) {
            abort_unless(request()->integer('section') > 0, 404);
            $this->section = request()->integer('section');
        }
    }

    private function lecturerHome(): bool
    {
        $user = auth()->user();

        return ! $this->showModules && $user?->hasRole(UserRole::Lecturer->value)
            && ! $user->hasAnyRole(UserRole::academicStaffRoles()) && $user->lecturer !== null;
    }

    #[Unexposed]
    public function getView(): string
    {
        return $this->lecturerHome() ? 'filament.academic.pages.lecturer-home' : parent::getView();
    }

    #[Unexposed]
    public function getLayout(): string
    {
        return $this->lecturerHome() ? 'filament.student.home-layout' : parent::getLayout();
    }

    #[Computed]
    public function period(): ?AcademicPeriod
    {
        return AcademicPeriod::active()->first();
    }

    #[Computed]
    public function teaching(): Collection
    {
        if (! $this->lecturerHome() || ! $this->period) {
            return collect();
        }

        return auth()->user()->lecturer->teachingInPeriod($this->period->id)
            ->with(['course', 'room'])
            ->withCount(['meetings', 'studyPlanItems as participants' => fn ($items) =>
                $items->whereHas('studyPlan', fn ($plans) => $plans->where('status', StudyPlanStatus::Approved->value))])
            ->orderBy('start_time')->get();
    }

    #[Computed]
    public function selectedClass(): ?CourseClass
    {
        if ($this->section === null) {
            return null;
        }

        $class = $this->teaching->firstWhere('id', $this->section);
        abort_unless($class, 404);

        return $class->load([
            'course.rps',
            'course.learningPlans',
            'meetings',
            'studyProgram',
            'studyPlanItems' => fn ($items) => $items
                ->whereHas('studyPlan', fn ($plans) => $plans->where('status', StudyPlanStatus::Approved->value))
                ->with('studyPlan.student'),
        ]);
    }

    #[Computed]
    public function agenda(): array
    {
        abort_unless($this->lecturerHome(), 403);
        $start = today()->startOfWeek(1);
        if ($this->week && validator(['week' => $this->week], ['week' => 'date_format:Y-m-d'])->passes()) {
            $start = \Illuminate\Support\Carbon::parse($this->week)->startOfWeek(1);
        }
        $end = $start->copy()->addWeek();
        $classes = $this->assignedLectures;
        $ids = $classes->modelKeys();
        $events = collect();

        $sessions = \App\Models\Academic\LectureClassSession::query()->whereIn('lecture_class_id', $ids)
            ->whereBetween('session_date', [$start->toDateString(), $end->copy()->subDay()->toDateString()])
            ->with('lectureClass.course')->get();
        foreach ($sessions as $session) {
            $class = $session->lectureClass;
            $events->push(['date' => $session->session_date->toDateString(), 'time' => $session->time_range,
                'type' => 'timetable', 'label' => ($class->course?->name ?? '—').' · '.$class->name
                    .' · '.html_entity_decode(strip_tags((string) ($session->actual_topic ?: $session->planned_topic))),
                'url' => '?service=timetable&semester='.$class->ref_academic_period_id.'&week='.$start->toDateString(),
                'location' => $session->room_display_label ?: $session->location]);
        }

        $exams = \App\Models\Academic\LectureClassExam::query()->whereIn('lecture_class_id', $ids)
            ->whereBetween('exam_date', [$start->toDateString(), $end->copy()->subDay()->toDateString()])
            ->with('lectureClass.course')->get();
        foreach ($exams as $exam) {
            $class = $exam->lectureClass;
            $events->push(['date' => $exam->exam_date->toDateString(), 'time' => $exam->time_range,
                'type' => 'exams', 'label' => strtoupper($exam->exam_type).' · '.($class->course?->name ?? '—').' · '.$class->name,
                'url' => '?service=exams&lecture='.$class->id, 'location' => $exam->room_display_label]);
        }

        $lecturerId = auth()->user()->lecturer->id;
        $defenses = \App\Models\Academic\FinalProject::query()->whereNotNull('defense_date')
            ->whereBetween('defense_date', [$start->toDateString(), $end->copy()->subDay()->toDateString()])
            ->where(function ($q) use ($lecturerId): void {
                $q->where('first_supervisor_id', $lecturerId)->orWhere('second_supervisor_id', $lecturerId)
                    ->orWhere('first_examiner_id', $lecturerId)->orWhere('second_examiner_id', $lecturerId);
            })->get();
        foreach ($defenses as $project) {
            $events->push(['date' => $project->defense_date->toDateString(), 'time' => '',
                'type' => 'thesis', 'label' => $project->title, 'url' => $this->services['thesis']['url'] ?? null, 'location' => null]);
        }

        return ['start' => $start, 'events' => $events->sortBy(['date', 'time'])->groupBy('date')];
    }

    #[Computed]
    public function gradeHistory(): \Illuminate\Support\Collection
    {
        abort_unless($this->lecturerHome(), 403);
        $class = $this->selectedClass;
        if (! $class) {
            return collect();
        }

        $fields = ['attendance_score', 'assignment_score', 'midterm_score', 'final_score',
            'numeric_score', 'grade_letter', 'grade_point', 'is_grade_locked'];
        $items = $class->studyPlanItems->keyBy('id');
        $subjectType = (new \App\Models\Academic\StudyPlanItem)->getMorphClass();

        return \Spatie\Activitylog\Models\Activity::query()
            ->where('subject_type', $subjectType)->whereIn('subject_id', $items->keys())
            ->latest('id')->limit(500)->get()
            ->map(function ($activity) use ($items, $fields) {
                $changes = $activity->attribute_changes?->toArray() ?? [];
                $new = array_intersect_key($changes['attributes'] ?? [], array_flip($fields));
                $old = array_intersect_key($changes['old'] ?? [], array_flip($fields));

                return [
                    'student' => $items->get($activity->subject_id)?->studyPlan?->student?->full_name,
                    'date' => $activity->created_at,
                    'old' => $old,
                    'new' => $new,
                ];
            })->filter(fn ($row) => $row['old'] !== [] || $row['new'] !== [])
            ->take(100)->values();
    }

    #[Computed]
    public function workload(): array
    {
        abort_unless($this->lecturerHome(), 403);
        $classes = $this->assignedLectures;
        $periods = $classes->pluck('academicPeriod')->filter()->unique('id')->sortByDesc('id')->values();
        $periodId = $this->semester ?? $this->period?->id;
        abort_if($this->semester && ! $periods->contains('id', $this->semester), 404);
        $classes = $classes->where('ref_academic_period_id', $periodId);
        $assignments = \App\Models\Academic\LectureClassLecturer::query()
            ->where('employee_id', auth()->user()->lecturer->id)
            ->whereIn('lecture_class_id', $classes->modelKeys())
            ->get()->keyBy('lecture_class_id');
        $rows = $classes->map(function ($class) use ($assignments) {
            $assignment = $assignments->get($class->id);
            return [
                'class' => $class,
                'load' => $assignment?->sks_load !== null ? (float) $assignment->sks_load : $class->effective_credits,
                'estimated' => $assignment?->sks_load === null,
                'primary' => (bool) $assignment?->is_primary,
            ];
        })->values();

        return ['periods' => $periods, 'periodId' => $periodId, 'rows' => $rows, 'total' => $rows->sum('load')];
    }

    #[Computed]
    public function developedCourses(): Collection
    {
        abort_unless($this->lecturerHome(), 403);

        return \App\Models\Academic\Course::withoutUnitScope()
            ->whereHas('rpsDevelopers', fn ($query) => $query->where('employee_id', auth()->user()->lecturer->id))
            ->orderBy('name')->get();
    }

    #[Computed]
    public function eligibilityClasses(): Collection
    {
        abort_unless($this->lecturerHome(), 403);

        return $this->teaching;
    }

    #[Computed]
    public function evaluationSummary(): array
    {
        $class = $this->selectedClass;
        abort_unless($class, 404);
        $responses = $class->evaluationResponses()
            ->where('academic_period_id', $class->academic_period_id)
            ->where('lecturer_id', auth()->user()->lecturer->id)
            ->whereNotNull('submitted_at')->get(['answers', 'average_score', 'comment']);

        $scores = [];
        foreach ($responses as $response) {
            foreach ($response->answers ?? [] as $id => $rating) {
                $scores[$id][] = $rating;
            }
        }

        $questions = EvaluationQuestion::whereKey(array_keys($scores))->orderBy('sort_order')->get()
            ->map(fn ($question) => [
                'label' => $question->getLocalizedText(),
                'average' => collect($scores[$question->id])->avg(),
            ]);

        $comments = $responses->pluck('comment')->filter(fn ($comment) => filled($comment))->values();
        // Suppress small groups and omit student identifiers and submission times.
        $visibleComments = $comments->count() >= 5 ? $comments->shuffle() : collect();

        return [
            'participants' => $class->participants,
            'comments_count' => $comments->count(),
            'comments' => $visibleComments,
            'count' => $responses->count(),
            'average' => $responses->avg('average_score'),
            'questions' => $questions,
        ];
    }

    #[Computed]
    public function timetable(): array
    {
        abort_unless($this->lecturerHome(), 403);
        $periods = app(AcademicCalendarGridService::class)->periodOptions();
        $period = $this->semester ?? $this->period?->id;
        $start = today()->startOfWeek(1);
        if ($this->week && validator(['week' => $this->week], ['week' => 'date_format:Y-m-d'])->passes()) {
            $start = \Illuminate\Support\Carbon::parse($this->week)->startOfWeek(1);
        }

        $sessions = \App\Models\Academic\LectureClassSession::query()
            ->whereIn('lecture_class_id', $this->assignedLectures->where('ref_academic_period_id', $period)->modelKeys())
            ->when($this->week !== 'semester', fn ($query) => $query->where('session_date', '>=', $start->toDateString())
                ->where('session_date', '<', $start->copy()->addWeek()->toDateString()))
            ->with(['lectureClass.course', 'room'])->orderBy('session_date')->orderBy('start_time')->get();

        return compact('sessions', 'start', 'periods', 'period');
    }

    #[Computed]
    public function proposals(): Collection
    {
        abort_unless($this->lecturerHome(), 403);

        return \App\Models\Academic\ThesisProposal::query()
            ->whereHas('supervisors', fn ($q) => $q->where('employee_id', auth()->user()->lecturer->id))
            ->with(['student', 'startAcademicPeriod', 'supervisions', 'exams'])
            ->latest('submission_date')->get();
    }

    #[Computed]
    public function advisees(): Collection
    {
        abort_unless($this->lecturerHome(), 403);

        return \App\Models\Academic\Student::withoutUnitScope()
            ->where('advisor_lecturer_id', auth()->user()->lecturer->id)
            ->orderBy('full_name')->get(['id', 'nim', 'full_name']);
    }

    public array $activity = [];

    public function addActivity(): void
    {
        abort_unless($this->lecturerHome() && $this->period, 403);
        $data = $this->validate([
            'activity.student_id' => 'required|integer',
            'activity.title' => 'required|string|max:255',
            'activity.kind' => 'required|in:KKN,other',
            'activity.location' => 'required|string|max:255',
            'activity.starts_on' => 'required|date_format:Y-m-d',
            'activity.ends_on' => 'required|date_format:Y-m-d|after_or_equal:activity.starts_on',
        ])['activity'];
        abort_unless($this->advisees->find($data['student_id']), 403);
        \Illuminate\Support\Facades\DB::table('student_field_activities')->insert($data + [
            'period_id' => $this->period->id, 'lecturer_id' => auth()->user()->lecturer->id,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->activity = [];
    }

    private function fieldActivities(): \Illuminate\Database\Query\Builder
    {
        abort_unless($this->lecturerHome(), 403);

        return \Illuminate\Support\Facades\DB::table('student_field_activities')
            ->where('lecturer_id', auth()->user()->lecturer->id)
            ->whereIn('student_id', $this->advisees->modelKeys())
            ->where('period_id', $this->semester ?? $this->period?->id);
    }

    public function recordProgress(int $id, int $progress, string $notes): void
    {
        $data = validator(compact('progress', 'notes'), [
            'progress' => 'integer|between:0,100', 'notes' => 'nullable|string|max:2000',
        ])->validate();
        abort_unless($this->fieldActivities()->where('id', $id)->exists(), 404);
        $this->fieldActivities()->where('id', $id)->update($data + ['updated_at' => now()]);
    }

    #[Computed]
    public function activities(): Collection
    {
        return $this->fieldActivities()->latest('starts_on')->get();
    }

    #[Computed]
    public function pendingWork(): array
    {
        return array_filter(array_map(fn ($query) => $query->count(), $this->pendingQueries()));
    }

    #[Computed]
    public function pendingDetails(): array
    {
        $details = [];
        foreach ($this->pendingQueries() as $key => $query) {
            $records = match ($key) {
                'tasks' => $query->with(['assignment', 'student'])->latest('id')->limit(20)->get()
                    ->map(fn ($row) => ['label' => ($row->assignment?->title ?? '—').' · '.($row->student?->full_name ?? '—'), 'url' => $this->services[$key]['url']]),
                'consult' => $query->latest('id')->limit(20)->get()
                    ->map(fn ($row) => ['label' => $row->topic, 'url' => $this->services[$key]['url']]),
                'advising' => $query->with('student')->latest('id')->limit(20)->get()
                    ->map(fn ($row) => ['label' => $row->student?->full_name ?? '—', 'url' => $this->services[$key]['url']]),
                'grades' => $query->with(['courseClass.course', 'studyPlan.student'])->latest('id')->limit(20)->get()
                    ->map(fn ($row) => ['label' => ($row->courseClass?->course?->name ?? '—').' · '.($row->studyPlan?->student?->full_name ?? '—'),
                        'url' => $this->services[$key]['url'].'?class='.$row->course_class_id]),
            };
            if ($records->isNotEmpty()) {
                $details[$key] = $records;
            }
        }
        return $details;
    }

    private function pendingQueries(): array
    {
        abort_unless($this->lecturerHome(), 403);
        $user = auth()->user();
        $lecturerId = $user->lecturer->id;
        $counts = [
            'tasks' => \App\Models\Academic\AssignmentSubmission::whereNull('graded_at')
                ->whereHas('assignment.lectureClass.lecturers', fn ($q) => $q->where('employee_id', $lecturerId)),
            'consult' => \App\Models\Academic\AdvisorConsultation::where('employee_id', $lecturerId)
                ->whereHas('student', fn ($q) => $q->where('advisor_lecturer_id', $lecturerId))
                ->where('status', '!=', \App\Models\Academic\AdvisorConsultation::STATUS_COMPLETED)
                ->whereRaw("(select sender_role from advisor_consultation_messages where advisor_consultation_id = advisor_consultations.id order by id desc limit 1) = ?", ['student']),
        ];
        if ($this->period) {
            $counts['advising'] = \App\Models\Academic\StudyPlan::where('academic_period_id', $this->period->id)
                ->where('status', StudyPlanStatus::Submitted->value)
                ->whereHas('student', fn ($q) => $q->withoutUnitScope()->where('advisor_lecturer_id', $lecturerId));
            $counts['grades'] = \App\Models\Academic\StudyPlanItem::whereIn('course_class_id', $this->teaching->modelKeys())
                ->whereHas('studyPlan', fn ($q) => $q->where('status', StudyPlanStatus::Approved->value))
                ->where('is_grade_locked', false);
        }

        return array_intersect_key($counts, $this->services);
    }

    #[Computed]
    public function services(): array
    {
        return LecturerServices::links() + [
            'agenda' => ['url' => '?service=agenda', 'icon' => 'heroicon-o-calendar-days'],
            'grade_history' => ['url' => '?service=grade_history', 'icon' => 'heroicon-o-clock'],
            'workload' => ['url' => '?service=workload', 'icon' => 'heroicon-o-chart-bar'],
            'rps_edit' => ['url' => '?service=rps_edit', 'icon' => 'heroicon-o-pencil-square'],
            'eligibility' => ['url' => '?service=eligibility', 'icon' => 'heroicon-o-clipboard-document-check'],
            'timetable' => ['url' => '?service=timetable', 'icon' => 'heroicon-o-calendar-days'],
            'proposals' => ['url' => '?service=proposals', 'icon' => 'heroicon-o-academic-cap'],
            'activities' => ['url' => '?service=activities', 'icon' => 'heroicon-o-map-pin'],
            'calendar' => ['url' => '?service=calendar', 'icon' => 'heroicon-o-calendar'],
            'exams' => ['url' => '?service=exams', 'icon' => 'heroicon-o-calendar-days'],
            'materials' => ['url' => '?service=materials', 'icon' => 'heroicon-o-folder-open'],
            'forum' => ['url' => '?service=forum', 'icon' => 'heroicon-o-chat-bubble-left-right'],
            'contract' => ['url' => '?service=contract', 'icon' => 'heroicon-o-document-text'],
        ];
    }

    #[Computed]
    public function calendar(): array
    {
        abort_unless($this->lecturerHome(), 403);
        $service = app(AcademicCalendarGridService::class);
        $period = $this->calendarPeriod ? AcademicPeriod::findOrFail($this->calendarPeriod) : null;
        $date = today()->startOfMonth();
        if (preg_match('/^(199[0-9]|20[0-9]{2}|2100)-(0[1-9]|1[0-2])$/D', $this->month)) {
            $date = \Illuminate\Support\Carbon::parse($this->month.'-01');
        } elseif ($period && (! $period->start_date || ! $period->end_date || ! today()->between($period->start_date, $period->end_date))) {
            $anchor = $service->resolvePeriodStartYearAndMonth($period);
            $date->setDate($anchor['year'], $anchor['month'], 1);
        }

        $events = RefAcademicCalendar::with('activity')->where('is_active', true)
            ->where('ref_academic_period_id', $this->calendarPeriod)
            ->whereDate('start_date', '<=', $date->copy()->endOfMonth())
            ->whereDate('end_date', '>=', $date)->orderBy('start_date')->get();

        return $service->buildMonthGrid($this->calendarPeriod, $date->year, $date->month, activeOnly: true)
            + ['periods' => $service->periodOptions(), 'date' => $date, 'events' => $events];
    }

    #[Computed]
    public function assignedLectures(): Collection
    {
        abort_unless($this->lecturerHome(), 403);

        return LectureClass::withoutUnitScope()
            ->whereHas('lecturers', fn ($query) => $query->where('employee_id', auth()->user()->lecturer->id))
            ->with(['course', 'academicPeriod'])
            ->orderByDesc('ref_academic_period_id')->orderBy('name')->get();
    }

    #[\Livewire\Attributes\On('materials-updated')]
    public function refreshMaterials(): void
    {
        unset($this->materials);
    }

    #[Computed]
    public function materials(): Collection
    {
        return $this->lecture?->sessions()->reorder('session_date', 'desc')
            ->where(fn ($q) => $q->whereNotNull('material_url')->orWhereNotNull('material_attachments'))
            ->get()->filter(fn ($session) => filled($session->material_url) || $session->material_attachment_items) ?? collect();
    }

    #[Computed]
    public function exams(): Collection
    {
        $lecture = $this->lecture;
        if (! $lecture) {
            return collect();
        }

        return $lecture->exams()->reorder('exam_date')->orderBy('start_time')
            ->with(['room', 'participants' => fn ($query) => $query
                ->whereHas('enrollment', fn ($q) => $q->where('lecture_class_id', $lecture->id))
                ->with('enrollment')])->get();
    }

    #[Computed]
    public function lecture(): ?LectureClass
    {
        if ($this->lectureId === null) {
            return $this->assignedLectures->first();
        }

        $lecture = $this->assignedLectures->find($this->lectureId);
        abort_unless($lecture, 404);

        return $lecture;
    }
}
