<?php

namespace App\Filament\Academic\Resources\FinalTheses\Pages;

use App\Filament\Academic\Resources\FinalTheses\FinalThesisResource;
use App\Models\Academic\FinalThesis;
use App\Services\Academic\FinalThesisFinalGradeService;
use App\Services\Academic\FinalThesisService;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Livewire\Attributes\Locked;

class ManageFinalThesisFinalGrade extends Page
{
    use InteractsWithRecord;

    protected static string $resource = FinalThesisResource::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCheckCircle;

    protected string $view = 'filament.academic.pages.final-theses.manage-final-thesis-final-grade';

    #[Locked]
    public array $original = [];

    public static function getNavigationLabel(): string
    {
        return __('academic.final_theses.final_grade.title');
    }

    public function getTitle(): string|Htmlable
    {
        return static::getNavigationLabel();
    }

    public static function canAccess(array $parameters = []): bool
    {
        $record = $parameters['record'] ?? null;

        return $record instanceof FinalThesis && FinalThesisResource::canView($record)
            && auth()->user()?->canAccessStudyProgram((int) $record->student?->study_program_id);
    }

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);
        $this->mountCanAuthorizeAccess();
        $this->original = app(FinalThesisFinalGradeService::class)->state($this->record);
    }

    public function canManage(): bool
    {
        return static::canAccess(['record' => $this->record])
            && FinalThesisResource::canEdit($this->record)
            && $this->record->status === FinalThesis::STATUS_ACTIVE;
    }

    protected function getViewData(): array
    {
        abort_unless(static::canAccess(['record' => $this->record]), 403);

        return [
            'summary' => app(FinalThesisService::class)->buildThesisSummaryHeader($this->record),
            'labels' => __('academic.final_theses.final_grade'),
            'grade' => $this->original,
            'stageUrl' => FinalThesisResource::getUrl('stage-grades', ['record' => $this->record], panel: 'academic'),
        ];
    }

    public function save(FinalThesisFinalGradeService $service): void
    {
        abort_unless($this->canManage(), 403);
        $this->record = $service->save($this->record, $this->original);
        $this->original = $service->state($this->record);
        Notification::make()->success()->title(__('academic.final_theses.final_grade.saved'))->send();
    }
}
