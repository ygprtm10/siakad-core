<?php

namespace App\Filament\Academic\Clusters\ServiceQuestionnaire\Resources\ServiceQuestionnaires;

use App\Filament\Academic\Clusters\ServiceQuestionnaire\Resources\ServiceQuestionnaires\Pages\CreateServiceQuestionnaire;
use App\Filament\Academic\Clusters\ServiceQuestionnaire\Resources\ServiceQuestionnaires\Pages\EditServiceQuestionnaire;
use App\Filament\Academic\Clusters\ServiceQuestionnaire\Resources\ServiceQuestionnaires\Pages\ListServiceQuestionnaires;
use App\Filament\Academic\Clusters\ServiceQuestionnaire\Resources\ServiceQuestionnaires\Pages\ViewServiceQuestionnaire;
use App\Filament\Academic\Clusters\ServiceQuestionnaireCluster;
use App\Models\Academic\ServiceQuestionnaire;
use App\Models\Academic\ServiceQuestionnaireQuestion;
use BackedEnum;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Repeater\TableColumn as RepeaterTableColumn;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\RepeatableEntry\TableColumn as InfolistTableColumn;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * Filament 5 resource under SIM Akademik Setting > Kuesioner Layanan
 * for managing service questionnaires and ordered question lists (Daftar Kuesioner Layanan / list-kuesionerlayanan).
 */
class ServiceQuestionnaireResource extends Resource
{
    protected static ?string $cluster = ServiceQuestionnaireCluster::class;

    protected static ?string $model = ServiceQuestionnaire::class;

    protected static ?string $slug = 'list-kuesionerlayanan';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentCheck;

    protected static ?int $navigationSort = 3;

    protected static ?string $recordTitleAttribute = 'name';

    public static function getNavigationLabel(): string
    {
        return __('academic.service_questionnaires.questionnaires.navigation_label');
    }

    public static function getModelLabel(): string
    {
        return __('academic.service_questionnaires.questionnaires.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('academic.service_questionnaires.questionnaires.plural_label');
    }

    /**
     * Eager-load answer type and categorized questions to prevent N+1 queries on list and detail pages.
     *
     * @return Builder<ServiceQuestionnaire>
     */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with([
            'answerType',
            'questions.category',
        ]);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make(__('academic.service_questionnaires.questionnaires.sections.detail'))
                    ->icon(Heroicon::OutlinedClipboardDocumentCheck)
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')
                            ->label(__('academic.service_questionnaires.questionnaires.fields.name'))
                            ->required()
                            ->maxLength(180)
                            ->unique(table: ServiceQuestionnaire::class, column: 'name', ignoreRecord: true)
                            ->dehydrateStateUsing(static fn (?string $state): string => trim((string) $state)),
                        Select::make('answer_type_id')
                            ->label(__('academic.service_questionnaires.questionnaires.fields.answer_type_id'))
                            ->relationship(
                                'answerType',
                                'name',
                                static fn (Builder $query): Builder => $query->orderBy('name'),
                            )
                            ->placeholder(__('academic.service_questionnaires.questionnaires.placeholders.answer_type'))
                            ->searchable()
                            ->preload()
                            ->native(false)
                            ->required(),
                    ]),
                Section::make(__('academic.service_questionnaires.questionnaires.sections.questions'))
                    ->icon(Heroicon::OutlinedQuestionMarkCircle)
                    ->schema([
                        Repeater::make('questions')
                            ->hiddenLabel()
                            ->relationship('questions')
                            ->orderColumn('sort_order')
                            ->defaultItems(1)
                            ->minItems(1)
                            ->addActionLabel(__('academic.service_questionnaires.questionnaires.actions.add_question'))
                            ->table([
                                RepeaterTableColumn::make(__('academic.service_questionnaires.questionnaires.question_columns.sort_order'))
                                    ->width('6rem')
                                    ->markAsRequired(),
                                RepeaterTableColumn::make(__('academic.service_questionnaires.questionnaires.question_columns.question_text'))
                                    ->markAsRequired(),
                                RepeaterTableColumn::make(__('academic.service_questionnaires.questionnaires.question_columns.category_id'))
                                    ->width('18rem')
                                    ->markAsRequired(),
                                RepeaterTableColumn::make(__('academic.service_questionnaires.questionnaires.question_columns.question_type'))
                                    ->width('11rem')
                                    ->markAsRequired(),
                            ])
                            ->schema([
                                TextInput::make('sort_order')
                                    ->label(__('academic.service_questionnaires.questionnaires.question_columns.sort_order'))
                                    ->numeric()
                                    ->integer()
                                    ->minValue(1)
                                    ->default(1)
                                    ->required(),
                                TextInput::make('question_text')
                                    ->label(__('academic.service_questionnaires.questionnaires.question_columns.question_text'))
                                    ->required()
                                    ->dehydrateStateUsing(static fn (?string $state): string => trim((string) $state)),
                                Select::make('category_id')
                                    ->label(__('academic.service_questionnaires.questionnaires.question_columns.category_id'))
                                    ->relationship(
                                        'category',
                                        'name',
                                        static fn (Builder $query): Builder => $query->orderBy('name'),
                                    )
                                    ->placeholder(__('academic.service_questionnaires.questionnaires.placeholders.category'))
                                    ->searchable()
                                    ->preload()
                                    ->native(false)
                                    ->required(),
                                Select::make('question_type')
                                    ->label(__('academic.service_questionnaires.questionnaires.question_columns.question_type'))
                                    ->options(static fn (): array => ServiceQuestionnaireQuestion::questionTypeOptions())
                                    ->default(ServiceQuestionnaireQuestion::TYPE_CHOICE)
                                    ->native(false)
                                    ->required(),
                            ])
                            ->afterStateUpdated(static function (Repeater $component, ?array $rawState): void {
                                if (! is_array($rawState)) {
                                    return;
                                }

                                foreach (array_keys($rawState) as $index => $key) {
                                    $rawState[$key]['sort_order'] = $index + 1;
                                }

                                $component->rawState($rawState);
                            }),
                    ]),
            ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make(__('academic.service_questionnaires.questionnaires.sections.detail'))
                    ->icon(Heroicon::OutlinedClipboardDocumentCheck)
                    ->columns(2)
                    ->schema([
                        TextEntry::make('name')
                            ->label(__('academic.service_questionnaires.questionnaires.fields.name'))
                            ->weight(FontWeight::SemiBold),
                        TextEntry::make('answerType.name')
                            ->label(__('academic.service_questionnaires.questionnaires.fields.answer_type_id'))
                            ->placeholder('-'),
                    ]),
                Section::make(__('academic.service_questionnaires.questionnaires.sections.questions'))
                    ->icon(Heroicon::OutlinedQuestionMarkCircle)
                    ->schema([
                        RepeatableEntry::make('questions')
                            ->hiddenLabel()
                            ->table([
                                InfolistTableColumn::make(__('academic.service_questionnaires.questionnaires.question_columns.sort_order'))
                                    ->width('5rem')
                                    ->alignCenter(),
                                InfolistTableColumn::make(__('academic.service_questionnaires.questionnaires.question_columns.question_text')),
                                InfolistTableColumn::make(__('academic.service_questionnaires.questionnaires.question_columns.category_id'))
                                    ->width('18rem'),
                                InfolistTableColumn::make(__('academic.service_questionnaires.questionnaires.question_columns.question_type'))
                                    ->width('10rem')
                                    ->alignCenter(),
                            ])
                            ->schema([
                                TextEntry::make('sort_order')
                                    ->label(__('academic.service_questionnaires.questionnaires.question_columns.sort_order'))
                                    ->alignCenter(),
                                TextEntry::make('question_text')
                                    ->label(__('academic.service_questionnaires.questionnaires.question_columns.question_text')),
                                TextEntry::make('category.name')
                                    ->label(__('academic.service_questionnaires.questionnaires.question_columns.category_id'))
                                    ->placeholder('-'),
                                TextEntry::make('question_type')
                                    ->label(__('academic.service_questionnaires.questionnaires.question_columns.question_type'))
                                    ->badge()
                                    ->formatStateUsing(static fn (?string $state): string => ServiceQuestionnaireQuestion::questionTypeOptions()[$state ?? ''] ?? (string) $state)
                                    ->color(static fn (?string $state): string => $state === ServiceQuestionnaireQuestion::TYPE_ESSAY ? 'info' : 'primary')
                                    ->alignCenter(),
                            ]),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'asc')
            ->columns([
                TextColumn::make('name')
                    ->label(__('academic.service_questionnaires.questionnaires.columns.name'))
                    ->weight(FontWeight::SemiBold)
                    ->searchable()
                    ->sortable(),
                TextColumn::make('answerType.name')
                    ->label(__('academic.service_questionnaires.questionnaires.columns.answer_type'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('questions_count')
                    ->label(__('academic.service_questionnaires.questionnaires.columns.questions_count'))
                    ->counts('questions')
                    ->numeric()
                    ->alignEnd()
                    ->sortable(),
            ])
            ->recordActions([
                ViewAction::make()
                    ->icon(Heroicon::OutlinedEye)
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->tooltip(__('filament-actions::view.single.label'))
                    ->color('info'),
                DeleteAction::make()
                    ->icon(Heroicon::OutlinedTrash)
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->tooltip(__('filament-actions::delete.single.label'))
                    ->color('danger')
                    ->action(static function (ServiceQuestionnaire $record): void {
                        static::handleSingleDelete($record);
                    }),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('deleteSelected')
                        ->label(__('academic.service_questionnaires.actions.delete'))
                        ->icon(Heroicon::OutlinedTrash)
                        ->color('danger')
                        ->requiresConfirmation()
                        ->modalIcon(Heroicon::OutlinedTrash)
                        ->modalCancelActionLabel(__('academic.actions.cancel'))
                        ->deselectRecordsAfterCompletion()
                        ->visible(static fn (): bool => static::canDeleteAny())
                        ->action(static function (Collection $records): void {
                            static::handleBulkDelete($records);
                        }),
                ]),
            ]);
    }

    /**
     * Guard questionnaire deletion when linked to an academic period.
     */
    public static function handleSingleDelete(ServiceQuestionnaire $record): bool
    {
        if ($record->academicPeriods()->exists()) {
            Notification::make()
                ->warning()
                ->title(__('academic.service_questionnaires.questionnaires.notifications.cannot_delete_referenced', [
                    'name' => $record->name,
                ]))
                ->send();

            return false;
        }

        $name = (string) $record->name;
        $record->delete();

        Notification::make()
            ->success()
            ->title(__('academic.service_questionnaires.questionnaires.notifications.deleted', [
                'name' => $name,
            ]))
            ->send();

        return true;
    }

    /**
     * Bulk-delete service questionnaires while skipping any records referenced by academic periods.
     *
     * @param  Collection<int, ServiceQuestionnaire>  $records
     */
    public static function handleBulkDelete(Collection $records): void
    {
        $deleted = 0;
        $skipped = 0;

        foreach ($records as $record) {
            if ($record->academicPeriods()->exists()) {
                $skipped++;

                continue;
            }

            $record->delete();
            $deleted++;
        }

        if ($deleted > 0) {
            Notification::make()
                ->success()
                ->title(__('academic.service_questionnaires.questionnaires.notifications.bulk_deleted', [
                    'count' => $deleted,
                ]))
                ->send();
        }

        if ($skipped > 0) {
            Notification::make()
                ->warning()
                ->title(__('academic.service_questionnaires.questionnaires.notifications.bulk_skipped_referenced', [
                    'count' => $skipped,
                ]))
                ->send();
        }
    }

    public static function getPages(): array
    {
        return [
            'index' => ListServiceQuestionnaires::route('/'),
            'create' => CreateServiceQuestionnaire::route('/create'),
            'view' => ViewServiceQuestionnaire::route('/{record}'),
            'edit' => EditServiceQuestionnaire::route('/{record}/edit'),
        ];
    }
}
