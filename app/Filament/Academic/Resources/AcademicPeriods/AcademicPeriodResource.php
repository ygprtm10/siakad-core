<?php

namespace App\Filament\Academic\Resources\AcademicPeriods;

use App\Enums\SemesterType;
use App\Filament\Academic\Resources\AcademicPeriods\Pages\CreateAcademicPeriod;
use App\Filament\Academic\Resources\AcademicPeriods\Pages\EditAcademicPeriod;
use App\Filament\Academic\Resources\AcademicPeriods\Pages\ListAcademicPeriods;
use App\Models\Reference\AcademicPeriod;
use App\Services\Reference\AcademicPeriodService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

/**
 * Filament resource in SIM Akademik (/academic) for managing academic periods (ref_academic_periods) with single-active period activation.
 */
class AcademicPeriodResource extends Resource
{
    protected static ?string $model = AcademicPeriod::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static ?int $navigationSort = 20;

    public static function getNavigationGroup(): ?string
    {
        return __('academic.nav_groups.data_pelengkap');
    }

    public static function getNavigationLabel(): string
    {
        return __('reference.academic_periods.navigation_label');
    }

    public static function getModelLabel(): string
    {
        return __('reference.academic_periods.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('reference.academic_periods.plural_label');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('reference.academic_periods.sections.general'))
                ->columns(2)
                ->schema([
                    TextInput::make('code')
                        ->label(__('reference.academic_periods.fields.code'))
                        ->required()
                        ->maxLength(10)
                        ->unique(ignoreRecord: true),
                    TextInput::make('name')
                        ->label(__('reference.academic_periods.fields.name'))
                        ->required()
                        ->maxLength(100),
                    TextInput::make('academic_year')
                        ->label(__('reference.academic_periods.fields.academic_year'))
                        ->required()
                        ->maxLength(9),
                    Select::make('semester_type')
                        ->label(__('reference.academic_periods.fields.semester_type'))
                        ->options(SemesterType::class)
                        ->required(),
                    TextInput::make('feeder_id')
                        ->label(__('reference.academic_periods.fields.feeder_id'))
                        ->maxLength(20),
                    Toggle::make('is_active')
                        ->label(__('reference.academic_periods.fields.is_active'))
                        ->default(false),
                ]),
            Section::make(__('reference.academic_periods.sections.schedule'))
                ->columns(2)
                ->schema([
                    DatePicker::make('start_date')
                        ->label(__('reference.academic_periods.fields.start_date')),
                    DatePicker::make('end_date')
                        ->label(__('reference.academic_periods.fields.end_date')),
                    DateTimePicker::make('study_plan_start_at')
                        ->label(__('reference.academic_periods.fields.study_plan_start_at')),
                    DateTimePicker::make('study_plan_end_at')
                        ->label(__('reference.academic_periods.fields.study_plan_end_at')),
                    DateTimePicker::make('grading_end_at')
                        ->label(__('reference.academic_periods.fields.grading_end_at')),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('code', 'desc')
            ->columns([
                TextColumn::make('code')
                    ->label(__('reference.academic_periods.fields.code'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('name')
                    ->label(__('reference.academic_periods.fields.name'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('academic_year')
                    ->label(__('reference.academic_periods.fields.academic_year'))
                    ->sortable(),
                TextColumn::make('semester_type')
                    ->label(__('reference.academic_periods.fields.semester_type'))
                    ->badge()
                    ->sortable(),
                IconColumn::make('is_active')
                    ->label(__('reference.academic_periods.fields.is_active'))
                    ->boolean()
                    ->sortable(),
                TextColumn::make('start_date')
                    ->label(__('reference.academic_periods.fields.start_date'))
                    ->date()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('end_date')
                    ->label(__('reference.academic_periods.fields.end_date'))
                    ->date()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('semester_type')
                    ->label(__('reference.academic_periods.fields.semester_type'))
                    ->options(SemesterType::class),
                TernaryFilter::make('is_active')
                    ->label(__('reference.academic_periods.fields.is_active')),
            ])
            ->recordActions([
                Action::make('activate')
                    ->label(__('reference.academic_periods.actions.activate'))
                    ->icon(Heroicon::OutlinedCheckCircle)
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalDescription(__('reference.academic_periods.actions.activate_confirm'))
                    ->visible(static fn (AcademicPeriod $record): bool => ! $record->is_active)
                    ->action(static function (AcademicPeriod $record): void {
                        app(AcademicPeriodService::class)->activate($record);

                        Notification::make()
                            ->success()
                            ->title(__('reference.academic_periods.notifications.activated', ['name' => $record->name]))
                            ->send();
                    }),
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAcademicPeriods::route('/'),
            'create' => CreateAcademicPeriod::route('/create'),
            'edit' => EditAcademicPeriod::route('/{record}/edit'),
        ];
    }
}
