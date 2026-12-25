<?php

namespace App\Filament\Academic\Clusters\ServiceQuestionnaire\Resources\ServiceQuestionnaireCategories;

use App\Filament\Academic\Clusters\ServiceQuestionnaire\Resources\ServiceQuestionnaireCategories\Pages\ManageServiceQuestionnaireCategories;
use App\Filament\Academic\Clusters\ServiceQuestionnaireCluster;
use App\Models\Academic\ServiceQuestionnaireCategory;
use BackedEnum;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;

/**
 * Modal-driven Filament 5 resource under SIM Akademik Setting > Kuesioner Layanan
 * for managing service questionnaire categories (Kategori Kuesioner Layanan / ms-katkuesionerlayanan).
 */
class ServiceQuestionnaireCategoryResource extends Resource
{
    protected static ?string $cluster = ServiceQuestionnaireCluster::class;

    protected static ?string $model = ServiceQuestionnaireCategory::class;

    protected static ?string $slug = 'ms-katkuesionerlayanan';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTag;

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'name';

    public static function getNavigationLabel(): string
    {
        return __('academic.service_questionnaires.categories.navigation_label');
    }

    public static function getModelLabel(): string
    {
        return __('academic.service_questionnaires.categories.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('academic.service_questionnaires.categories.plural_label');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')
                ->label(__('academic.service_questionnaires.categories.fields.name'))
                ->required()
                ->maxLength(180)
                ->unique(table: ServiceQuestionnaireCategory::class, column: 'name', ignoreRecord: true)
                ->dehydrateStateUsing(static fn (?string $state): string => trim((string) $state))
                ->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'asc')
            ->columns([
                TextColumn::make('row_index')
                    ->label(__('academic.service_questionnaires.categories.columns.no'))
                    ->rowIndex()
                    ->alignCenter()
                    ->width('5rem'),
                TextColumn::make('name')
                    ->label(__('academic.service_questionnaires.categories.columns.name'))
                    ->searchable()
                    ->sortable(),
            ])
            ->recordActions([
                EditAction::make()
                    ->color('warning')
                    ->icon(Heroicon::OutlinedPencilSquare)
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->tooltip(__('filament-actions::edit.single.label')),
                DeleteAction::make()
                    ->color('danger')
                    ->icon(Heroicon::OutlinedTrash)
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->tooltip(__('filament-actions::delete.single.label'))
                    ->action(static function (ServiceQuestionnaireCategory $record): void {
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
     * Guard category deletion when referenced by questionnaire questions.
     */
    public static function handleSingleDelete(ServiceQuestionnaireCategory $record): bool
    {
        if ($record->questions()->exists()) {
            Notification::make()
                ->warning()
                ->title(__('academic.service_questionnaires.categories.notifications.cannot_delete_referenced', [
                    'name' => $record->name,
                ]))
                ->send();

            return false;
        }

        $name = (string) $record->name;
        $record->delete();

        Notification::make()
            ->success()
            ->title(__('academic.service_questionnaires.categories.notifications.deleted', [
                'name' => $name,
            ]))
            ->send();

        return true;
    }

    /**
     * Bulk-delete categories while skipping any records referenced by questionnaire questions.
     *
     * @param  Collection<int, ServiceQuestionnaireCategory>  $records
     */
    public static function handleBulkDelete(Collection $records): void
    {
        $deleted = 0;
        $skipped = 0;

        foreach ($records as $record) {
            if ($record->questions()->exists()) {
                $skipped++;

                continue;
            }

            $record->delete();
            $deleted++;
        }

        if ($deleted > 0) {
            Notification::make()
                ->success()
                ->title(__('academic.service_questionnaires.categories.notifications.bulk_deleted', [
                    'count' => $deleted,
                ]))
                ->send();
        }

        if ($skipped > 0) {
            Notification::make()
                ->warning()
                ->title(__('academic.service_questionnaires.categories.notifications.bulk_skipped_referenced', [
                    'count' => $skipped,
                ]))
                ->send();
        }
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageServiceQuestionnaireCategories::route('/'),
        ];
    }
}
