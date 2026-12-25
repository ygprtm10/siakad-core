<?php

namespace App\Filament\Academic\Clusters\ServiceQuestionnaire\Resources\ServiceQuestionnaireAnswerTypes;

use App\Filament\Academic\Clusters\ServiceQuestionnaire\Resources\ServiceQuestionnaireAnswerTypes\Pages\CreateServiceQuestionnaireAnswerType;
use App\Filament\Academic\Clusters\ServiceQuestionnaire\Resources\ServiceQuestionnaireAnswerTypes\Pages\EditServiceQuestionnaireAnswerType;
use App\Filament\Academic\Clusters\ServiceQuestionnaire\Resources\ServiceQuestionnaireAnswerTypes\Pages\ListServiceQuestionnaireAnswerTypes;
use App\Filament\Academic\Clusters\ServiceQuestionnaire\Resources\ServiceQuestionnaireAnswerTypes\Pages\ViewServiceQuestionnaireAnswerType;
use App\Filament\Academic\Clusters\ServiceQuestionnaireCluster;
use App\Models\Academic\ServiceQuestionnaireAnswerOption;
use App\Models\Academic\ServiceQuestionnaireAnswerType;
use BackedEnum;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Repeater\TableColumn as RepeaterTableColumn;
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
 * for managing service questionnaire answer types and scored options (Jenis Jawaban / list-jenisjawabanangket).
 */
class ServiceQuestionnaireAnswerTypeResource extends Resource
{
    protected static ?string $cluster = ServiceQuestionnaireCluster::class;

    protected static ?string $model = ServiceQuestionnaireAnswerType::class;

    protected static ?string $slug = 'list-jenisjawabanangket';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedListBullet;

    protected static ?int $navigationSort = 2;

    protected static ?string $recordTitleAttribute = 'name';

    public static function getNavigationLabel(): string
    {
        return __('academic.service_questionnaires.answer_types.navigation_label');
    }

    public static function getModelLabel(): string
    {
        return __('academic.service_questionnaires.answer_types.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('academic.service_questionnaires.answer_types.plural_label');
    }

    /**
     * Eager-load ordered answer options to avoid N+1 queries on list and detail pages.
     *
     * @return Builder<ServiceQuestionnaireAnswerType>
     */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with('options');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make(__('academic.service_questionnaires.answer_types.sections.detail'))
                    ->icon(Heroicon::OutlinedListBullet)
                    ->schema([
                        TextInput::make('name')
                            ->label(__('academic.service_questionnaires.answer_types.fields.name'))
                            ->required()
                            ->maxLength(180)
                            ->unique(table: ServiceQuestionnaireAnswerType::class, column: 'name', ignoreRecord: true)
                            ->dehydrateStateUsing(static fn (?string $state): string => trim((string) $state)),
                    ]),
                Section::make(__('academic.service_questionnaires.answer_types.sections.options'))
                    ->icon(Heroicon::OutlinedQueueList)
                    ->schema([
                        Repeater::make('options')
                            ->hiddenLabel()
                            ->relationship('options')
                            ->orderColumn('sort_order')
                            ->defaultItems(1)
                            ->minItems(1)
                            ->addActionLabel(__('academic.service_questionnaires.answer_types.actions.add_option'))
                            ->table([
                                RepeaterTableColumn::make(__('academic.service_questionnaires.answer_types.option_columns.sort_order'))
                                    ->width('7rem')
                                    ->markAsRequired(),
                                RepeaterTableColumn::make(__('academic.service_questionnaires.answer_types.option_columns.label'))
                                    ->markAsRequired(),
                                RepeaterTableColumn::make(__('academic.service_questionnaires.answer_types.option_columns.score'))
                                    ->width('9rem')
                                    ->markAsRequired(),
                            ])
                            ->schema([
                                TextInput::make('sort_order')
                                    ->label(__('academic.service_questionnaires.answer_types.option_columns.sort_order'))
                                    ->numeric()
                                    ->integer()
                                    ->minValue(1)
                                    ->default(1)
                                    ->required(),
                                TextInput::make('label')
                                    ->label(__('academic.service_questionnaires.answer_types.option_columns.label'))
                                    ->required()
                                    ->maxLength(180)
                                    ->dehydrateStateUsing(static fn (?string $state): string => trim((string) $state)),
                                TextInput::make('score')
                                    ->label(__('academic.service_questionnaires.answer_types.option_columns.score'))
                                    ->numeric()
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
                Section::make(__('academic.service_questionnaires.answer_types.sections.detail'))
                    ->icon(Heroicon::OutlinedListBullet)
                    ->schema([
                        TextEntry::make('name')
                            ->label(__('academic.service_questionnaires.answer_types.fields.name'))
                            ->weight(FontWeight::SemiBold),
                    ]),
                Section::make(__('academic.service_questionnaires.answer_types.sections.options'))
                    ->icon(Heroicon::OutlinedQueueList)
                    ->schema([
                        RepeatableEntry::make('options')
                            ->hiddenLabel()
                            ->table([
                                InfolistTableColumn::make(__('academic.service_questionnaires.answer_types.option_columns.sort_order'))
                                    ->width('6rem')
                                    ->alignCenter(),
                                InfolistTableColumn::make(__('academic.service_questionnaires.answer_types.option_columns.label')),
                                InfolistTableColumn::make(__('academic.service_questionnaires.answer_types.option_columns.score'))
                                    ->width('8rem')
                                    ->alignEnd(),
                            ])
                            ->schema([
                                TextEntry::make('sort_order')
                                    ->label(__('academic.service_questionnaires.answer_types.option_columns.sort_order'))
                                    ->alignCenter(),
                                TextEntry::make('label')
                                    ->label(__('academic.service_questionnaires.answer_types.option_columns.label')),
                                TextEntry::make('formatted_score')
                                    ->label(__('academic.service_questionnaires.answer_types.option_columns.score'))
                                    ->alignEnd(),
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
                    ->label(__('academic.service_questionnaires.answer_types.columns.name'))
                    ->weight(FontWeight::SemiBold)
                    ->searchable()
                    ->sortable(),
                TextColumn::make('options_summary')
                    ->label(__('academic.service_questionnaires.answer_types.columns.options'))
                    ->state(static fn (ServiceQuestionnaireAnswerType $record): array => $record->options
                        ->map(static fn (ServiceQuestionnaireAnswerOption $option): string => sprintf(
                            '%d. %s',
                            $option->sort_order,
                            $option->label,
                        ))
                        ->all())
                    ->listWithLineBreaks(),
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
                    ->action(static function (ServiceQuestionnaireAnswerType $record): void {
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
     * Guard answer type deletion when referenced by any service questionnaire.
     */
    public static function handleSingleDelete(ServiceQuestionnaireAnswerType $record): bool
    {
        if ($record->questionnaires()->exists()) {
            Notification::make()
                ->warning()
                ->title(__('academic.service_questionnaires.answer_types.notifications.cannot_delete_referenced', [
                    'name' => $record->name,
                ]))
                ->send();

            return false;
        }

        $name = (string) $record->name;
        $record->delete();

        Notification::make()
            ->success()
            ->title(__('academic.service_questionnaires.answer_types.notifications.deleted', [
                'name' => $name,
            ]))
            ->send();

        return true;
    }

    /**
     * Bulk-delete answer types while skipping any records referenced by service questionnaires.
     *
     * @param  Collection<int, ServiceQuestionnaireAnswerType>  $records
     */
    public static function handleBulkDelete(Collection $records): void
    {
        $deleted = 0;
        $skipped = 0;

        foreach ($records as $record) {
            if ($record->questionnaires()->exists()) {
                $skipped++;

                continue;
            }

            $record->delete();
            $deleted++;
        }

        if ($deleted > 0) {
            Notification::make()
                ->success()
                ->title(__('academic.service_questionnaires.answer_types.notifications.bulk_deleted', [
                    'count' => $deleted,
                ]))
                ->send();
        }

        if ($skipped > 0) {
            Notification::make()
                ->warning()
                ->title(__('academic.service_questionnaires.answer_types.notifications.bulk_skipped_referenced', [
                    'count' => $skipped,
                ]))
                ->send();
        }
    }

    public static function getPages(): array
    {
        return [
            'index' => ListServiceQuestionnaireAnswerTypes::route('/'),
            'create' => CreateServiceQuestionnaireAnswerType::route('/create'),
            'view' => ViewServiceQuestionnaireAnswerType::route('/{record}'),
            'edit' => EditServiceQuestionnaireAnswerType::route('/{record}/edit'),
        ];
    }
}
