<?php

namespace App\Filament\Academic\Resources\LectureClasses\Pages;

use App\Filament\Academic\Resources\LectureClasses\LectureClassResource;
use App\Filament\Academic\Resources\LectureSessions\LectureSessionResource;
use App\Models\Academic\LectureClass;
use App\Models\Academic\LectureClassSession;
use App\Services\Academic\LectureClassAttendanceService;
use App\Services\Academic\LectureClassRosterService;
use App\Services\Academic\LectureSessionService;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;

class ManageLectureClassAttendance extends Page
{
    use InteractsWithRecord;

    protected static string $resource = LectureClassResource::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentCheck;

    protected string $view = 'filament.academic.pages.lecture-classes.manage-lecture-class-attendance';

    #[Locked]
    public ?int $sessionId = null;

    #[Locked]
    public array $original = [];

    public array $rows = [];

    public static function getNavigationLabel(): string
    {
        return __('academic.class_data.class_attendance.navigation_label');
    }

    public function getTitle(): string|Htmlable
    {
        return __('academic.class_data.class_attendance.title');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('academic.class_data.class_attendance.subheading');
    }

    public function getBreadcrumb(): string
    {
        return __('academic.class_data.class_attendance.navigation_label');
    }

    /**
     * Authorize access using the parent LectureClassResource view policy.
     *
     * @param  array<string, mixed>  $parameters
     */
    public static function canAccess(array $parameters = []): bool
    {
        $record = $parameters['record'] ?? null;

        if (! $record instanceof LectureClass) {
            return false;
        }

        return LectureClassResource::canView($record);
    }

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);
        $this->mountCanAuthorizeAccess();

    }

    #[Computed]
    public function sessions()
    {
        abort_unless(LectureClassResource::canView($this->record), 403);

        return $this->record->sessions()->with('lectureClass')
            ->withCount(['studentAttendances as recorded_count' => fn ($query) => $query->whereNotNull('status')])
            ->get()->filter(fn ($session) => LectureSessionResource::canView($session));
    }

    public function selectSession(int $id): void
    {
        $session = $this->sessions->find($id);
        abort_unless($session, 404);
        $this->resetValidation();
        $this->sessionId = $id;
        $this->original = app(LectureClassAttendanceService::class)->roster($session);
        $this->rows = [];
        foreach ($this->original as $key => $row) {
            $this->rows[$key] = ['status' => $row['status'], 'notes' => $row['notes']];
        }
    }

    protected function editable(LectureClassSession $session): bool
    {
        return LectureClassResource::canEdit($this->record)
            && LectureSessionResource::canEdit($session)
            && LectureSessionService::isAttendanceEditableStatus($session->status);
    }

    public function save(): void
    {
        $session = $this->sessions->find($this->sessionId);
        abort_unless($session && $this->editable($session), 403);
        app(LectureClassAttendanceService::class)->save($this->record, $session->id, $this->original, $this->rows);
        unset($this->sessions);
        $this->selectSession($session->id);
        Notification::make()->success()->title(__('academic.class_data.class_attendance.saved'))->send();
    }

    protected function getViewData(): array
    {
        $session = $this->sessionId ? $this->sessions->find($this->sessionId) : null;
        abort_if($this->sessionId && ! $session, 403);

        return [
            'summary' => app(LectureClassRosterService::class)->buildClassSummaryViewData($this->record),
            'sessions' => $this->sessions,
            'selected' => $session,
            'editable' => $session && $this->editable($session),
            'detailUrl' => $session ? LectureSessionResource::getUrl('view', ['record' => $session]) : null,
            'statuses' => LectureSessionService::sessionStatusOptions(),
            'options' => LectureSessionService::attendanceStatusOptions(),
            'labels' => __('academic.class_data.class_attendance'),
        ];
    }
}
