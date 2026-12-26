<?php

namespace App\Filament\Academic\Resources\FinalTheses\Pages;

use App\Filament\Academic\Resources\FinalTheses\FinalThesisResource;
use App\Models\Academic\FinalThesis;
use App\Models\Reference\RefClassroom;
use App\Services\Academic\FinalThesisExamService;
use App\Services\Academic\FinalThesisService;
use BackedEnum;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Livewire\Attributes\Locked;

class ManageFinalThesisExams extends Page
{
    use InteractsWithRecord;

    protected static string $resource = FinalThesisResource::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected string $view = 'filament.academic.pages.final-theses.manage-final-thesis-exams';

    public array $data = [];

    #[Locked]
    public array $original = [];

    public static function getNavigationLabel(): string
    {
        return __('academic.final_theses.exams.title');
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
        $this->original = app(FinalThesisExamService::class)->state($this->record);
        $this->form->fill($this->original);
    }

    public function canManage(): bool
    {
        return static::canAccess(['record' => $this->record]) && FinalThesisResource::canEdit($this->record);
    }

    public function form(Schema $schema): Schema
    {
        $labels = __('academic.final_theses.exams');

        return $schema->statePath('data')->disabled(! $this->canManage())->components([
            Section::make($labels['requirements'])->schema([
                Repeater::make('exam_requirements')->hiddenLabel()->defaultItems(0)
                    ->addActionLabel($labels['add'])->columns(3)->schema([
                        TextInput::make('name')->label($labels['name'])->required()->maxLength(200)->distinct(),
                        TextInput::make('notes')->label($labels['notes'])->maxLength(500),
                        Toggle::make('met')->label($labels['met'])->default(false),
                    ]),
            ]),
            Section::make($labels['schedule'])->description($labels['hint'])->columns(2)->schema([
                DatePicker::make('exam_date')->label($labels['date']),
                Select::make('exam_room_id')->label($labels['room'])->searchable()
                    ->options(fn () => RefClassroom::query()->orderBy('code')->get()
                        ->mapWithKeys(fn ($room) => [$room->id => $room->code.' - '.$room->name])),
                TimePicker::make('exam_start_time')->label($labels['start'])->seconds(false)->format('H:i'),
                TimePicker::make('exam_end_time')->label($labels['end'])->seconds(false)->format('H:i'),
            ]),
        ]);
    }

    protected function getViewData(): array
    {
        abort_unless(static::canAccess(['record' => $this->record]), 403);

        return ['summary' => app(FinalThesisService::class)->buildThesisSummaryHeader($this->record)];
    }

    public function save(FinalThesisExamService $service): void
    {
        abort_unless($this->canManage(), 403);
        $this->record = $service->save($this->record, $this->form->getState(), $this->original);
        $this->original = $service->state($this->record);
        $this->form->fill($this->original);
        Notification::make()->success()->title(__('academic.final_theses.exams.saved'))->send();
    }
}
