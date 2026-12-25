<?php

namespace App\Filament\Academic\Resources\AcademicYears;

use App\Filament\Academic\Resources\AcademicYears\Pages\ListAcademicYears;
use App\Models\Reference\RefAcademicYear;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/**
 * Native Filament 5 modal-driven resource for SIM Akademik
 * Perkuliahan > Data Kelas > Tahun Ajaran (SEVIMA ms-tahunajaran).
 * Uses the locked $navigationParentItem nested sidebar pattern under 'Data Kelas'
 * (no Filament Cluster).
 */
class AcademicYearResource extends Resource
{
    protected static ?string $model = RefAcademicYear::class;

    protected static ?string $slug = 'ms-tahunajaran';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDateRange;

    protected static ?int $navigationSort = 4;

    protected static ?string $recordTitleAttribute = 'name';

    public static function getNavigationGroup(): ?string
    {
        return __('academic.nav_groups.perkuliahan');
    }

    public static function getNavigationParentItem(): ?string
    {
        return __('academic.class_data.parent_label');
    }

    public static function getNavigationLabel(): string
    {
        return __('academic.class_data.academic_years.navigation_label');
    }

    public static function getModelLabel(): string
    {
        return __('academic.class_data.academic_years.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('academic.class_data.academic_years.plural_label');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                TextInput::make('year')
                    ->label(__('academic.class_data.academic_years.fields.year'))
                    ->placeholder(__('academic.class_data.academic_years.placeholders.year'))
                    ->numeric()
                    ->length(4)
                    ->minLength(4)
                    ->maxLength(4)
                    ->unique(
                        table: RefAcademicYear::class,
                        column: 'year',
                        ignoreRecord: true,
                    )
                    ->required()
                    ->live(onBlur: true)
                    ->afterStateUpdated(static function (?string $state, Get $get, Set $set): void {
                        $suggested = RefAcademicYear::suggestNameForYear($state);

                        if ($suggested === null) {
                            return;
                        }

                        $currentName = trim((string) ($get('name') ?? ''));

                        if ($currentName === '' || preg_match('/^\d{4}\/\d{4}$/', $currentName) === 1) {
                            $set('name', $suggested);
                        }
                    }),

                TextInput::make('name')
                    ->label(__('academic.class_data.academic_years.fields.name'))
                    ->placeholder(__('academic.class_data.academic_years.placeholders.name'))
                    ->maxLength(50)
                    ->required(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('year', 'desc')
            ->defaultPaginationPageOption(10)
            ->recordActionsColumnLabel(__('academic.class_data.academic_years.columns.actions'))
            ->columns([
                TextColumn::make('year')
                    ->label(__('academic.class_data.academic_years.columns.year'))
                    ->weight(FontWeight::SemiBold)
                    ->alignCenter()
                    ->sortable()
                    ->searchable()
                    ->wrap(false)
                    ->extraAttributes(['style' => 'white-space: nowrap;']),

                TextColumn::make('name')
                    ->label(__('academic.class_data.academic_years.columns.name'))
                    ->sortable()
                    ->searchable(),
            ])
            ->recordActions([
                EditAction::make()
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->tooltip(__('academic.class_data.academic_years.actions.edit'))
                    ->label(__('academic.class_data.academic_years.actions.edit'))
                    ->icon(Heroicon::OutlinedPencilSquare)
                    ->color('warning')
                    ->modalHeading(__('academic.class_data.academic_years.modals.edit_heading'))
                    ->modalWidth('md')
                    ->successNotificationTitle(__('academic.class_data.academic_years.notifications.updated')),

                DeleteAction::make()
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->tooltip(__('academic.class_data.academic_years.actions.delete'))
                    ->label(__('academic.class_data.academic_years.actions.delete'))
                    ->icon(Heroicon::OutlinedTrash)
                    ->color('danger')
                    ->requiresConfirmation()
                    ->modalHeading(__('academic.class_data.academic_years.modals.delete_heading'))
                    ->modalDescription(__('academic.class_data.academic_years.modals.delete_description'))
                    ->successNotificationTitle(__('academic.class_data.academic_years.notifications.deleted'))
                    ->before(static function (DeleteAction $action, RefAcademicYear $record): void {
                        if ($record->isReferencedByAcademicPeriods()) {
                            Notification::make()
                                ->danger()
                                ->title(__('academic.class_data.academic_years.notifications.delete_blocked_in_use'))
                                ->send();

                            $action->halt();
                        }
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAcademicYears::route('/'),
        ];
    }
}
