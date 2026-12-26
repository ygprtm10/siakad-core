<?php

namespace App\Filament\Academic\Resources\LectureClasses\Pages;

use App\Filament\Academic\Resources\LectureClasses\LectureClassResource;
use App\Models\Academic\LectureClass;
use App\Models\Academic\LectureClassAssignment;
use App\Services\Academic\LectureClassRosterService;
use BackedEnum;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;

class ManageLectureClassAssignments extends Page implements HasTable
{
    use InteractsWithRecord;
    use InteractsWithTable;

    protected static string $resource = LectureClassResource::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected string $view = 'filament.academic.pages.lecture-classes.manage-lecture-class-assignments';

    public array $summaryViewData = [];

    public static function getNavigationLabel(): string
    {
        return __('academic.class_data.assignments.label');
    }

    public function getTitle(): string
    {
        return static::getNavigationLabel();
    }

    public static function canAccess(array $parameters = []): bool
    {
        $class = $parameters['record'] ?? null;

        return $class instanceof LectureClass && LectureClassResource::canView($class);
    }

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);
        $this->mountCanAuthorizeAccess();
        $this->summaryViewData = app(LectureClassRosterService::class)->buildClassSummaryViewData($this->record);
    }

    private function fields(): array
    {
        return [
            TextInput::make('title')->label(__('academic.class_data.assignments.title'))->required()->maxLength(255),
            Textarea::make('instructions')->label(__('academic.class_data.assignments.instructions'))->required()->rows(6)->maxLength(10000),
            DateTimePicker::make('due_at')->label(__('academic.class_data.assignments.due'))->required()->seconds(false),
        ];
    }

    public function table(Table $table): Table
    {
        $canEdit = fn (): bool => LectureClassResource::canEdit($this->getRecord());

        return $table
            ->query(fn () => LectureClassAssignment::query()->where('lecture_class_id', $this->getRecord()->getKey()))
            ->modelLabel(__('academic.class_data.assignments.label'))
            ->defaultSort('due_at')
            ->columns([
                TextColumn::make('title')->label(__('academic.class_data.assignments.title'))->searchable()->wrap(),
                TextColumn::make('due_at')->label(__('academic.class_data.assignments.due'))->dateTime('d/m/Y H:i')->sortable(),
            ])
            ->headerActions([
                CreateAction::make()->authorize($canEdit)->schema($this->fields())
                    ->using(function (array $data): LectureClassAssignment {
                        $assignment = new LectureClassAssignment($data);
                        $assignment->lecture_class_id = $this->getRecord()->getKey();
                        $assignment->save();

                        return $assignment;
                    }),
            ])
            ->recordActions([
                ViewAction::make()->schema($this->fields()),
                EditAction::make()->authorize($canEdit)->schema($this->fields()),
                DeleteAction::make()->authorize($canEdit)
                    ->hidden(fn ($record) => $record->submissions()->exists()),
            ]);
    }
}
