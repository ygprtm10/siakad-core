<?php

namespace App\Filament\Academic\Resources\AcademicActivities;

use App\Filament\Academic\Clusters\ActivityCluster;
use App\Filament\Academic\Resources\AcademicActivities\Pages\ManageAcademicActivities;
use App\Models\Reference\RefAcademicActivity;
use BackedEnum;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ColorColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;

/**
 * Modal-driven Filament 5 resource in SIM Akademik (/academic) under Portal > Kegiatan
 * for managing master academic activities (Kegiatan Akademik / ms-kegiatan).
 */
class AcademicActivityResource extends Resource
{
    protected static ?string $cluster = ActivityCluster::class;

    protected static ?string $model = RefAcademicActivity::class;

    protected static ?string $slug = 'ms-kegiatan';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'name';

    public static function getNavigationLabel(): string
    {
        return __('academic.higher_education.academic_activities.navigation_label');
    }

    public static function getModelLabel(): string
    {
        return __('academic.higher_education.academic_activities.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('academic.higher_education.academic_activities.plural_label');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('code')
                ->label(__('academic.higher_education.academic_activities.fields.code'))
                ->required()
                ->maxLength(20)
                ->unique(table: RefAcademicActivity::class, column: 'code', ignoreRecord: true),
            TextInput::make('name')
                ->label(__('academic.higher_education.academic_activities.fields.name'))
                ->required()
                ->maxLength(120),
            ColorPicker::make('background_color')
                ->label(__('academic.higher_education.academic_activities.fields.background_color'))
                ->nullable(),
            Checkbox::make('is_active')
                ->label(__('academic.higher_education.academic_activities.fields.is_active'))
                ->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('code')
            ->columns([
                TextColumn::make('code')
                    ->label(__('academic.higher_education.academic_activities.fields.code'))
                    ->weight(FontWeight::SemiBold)
                    ->searchable()
                    ->sortable(),
                TextColumn::make('name')
                    ->label(__('academic.higher_education.academic_activities.fields.name'))
                    ->searchable()
                    ->sortable(),
                ColorColumn::make('background_color')
                    ->label(__('academic.higher_education.academic_activities.fields.background_color'))
                    ->copyable()
                    ->placeholder('-')
                    ->tooltip(static fn (RefAcademicActivity $record): ?string => $record->background_color),
            ])
            ->recordActions([
                EditAction::make()
                    ->icon(Heroicon::OutlinedPencilSquare)
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->tooltip(__('filament-actions::edit.single.label'))
                    ->color('warning'),
                DeleteAction::make()
                    ->icon(Heroicon::OutlinedTrash)
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->tooltip(__('filament-actions::delete.single.label'))
                    ->color('danger')
                    ->action(static function (RefAcademicActivity $record): void {
                        static::handleSingleDelete($record);
                    }),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('deleteSelected')
                        ->label(__('academic.higher_education.actions.delete'))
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
     * Guard deletion when the activity is still referenced by academic calendar entries.
     */
    public static function handleSingleDelete(RefAcademicActivity $record): bool
    {
        if ($record->academicCalendars()->exists()) {
            Notification::make()
                ->warning()
                ->title(__('academic.activities.notifications.cannot_delete_referenced', [
                    'name' => $record->name,
                ]))
                ->send();

            return false;
        }

        $name = (string) $record->name;
        $record->delete();

        Notification::make()
            ->success()
            ->title(__('academic.activities.notifications.deleted', [
                'name' => $name,
            ]))
            ->send();

        return true;
    }

    /**
     * Bulk-delete activities while skipping any records referenced by academic calendar entries.
     *
     * @param  Collection<int, RefAcademicActivity>  $records
     */
    public static function handleBulkDelete(Collection $records): void
    {
        $deleted = 0;
        $skipped = 0;

        foreach ($records as $record) {
            if ($record->academicCalendars()->exists()) {
                $skipped++;

                continue;
            }

            $record->delete();
            $deleted++;
        }

        if ($deleted > 0) {
            Notification::make()
                ->success()
                ->title(__('academic.activities.notifications.bulk_deleted', [
                    'count' => $deleted,
                ]))
                ->send();
        }

        if ($skipped > 0) {
            Notification::make()
                ->warning()
                ->title(__('academic.activities.notifications.bulk_skipped_referenced', [
                    'count' => $skipped,
                ]))
                ->send();
        }
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageAcademicActivities::route('/'),
        ];
    }
}
