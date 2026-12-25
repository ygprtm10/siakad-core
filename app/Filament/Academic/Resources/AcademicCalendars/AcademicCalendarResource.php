<?php

namespace App\Filament\Academic\Resources\AcademicCalendars;

use App\Filament\Academic\Clusters\ActivityCluster;
use App\Filament\Academic\Resources\AcademicCalendars\Pages\ManageAcademicCalendars;
use App\Models\Reference\AcademicPeriod;
use App\Models\Reference\RefAcademicActivity;
use App\Models\Reference\RefAcademicCalendar;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Colors\Color;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * Modal-driven Filament 5 resource in SIM Akademik (/academic) under Portal > Kegiatan
 * for managing academic calendar schedules (Kalender Akademik / ms-kalender).
 */
class AcademicCalendarResource extends Resource
{
    protected static ?string $cluster = ActivityCluster::class;

    protected static ?string $model = RefAcademicCalendar::class;

    protected static ?string $slug = 'ms-kalender';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDateRange;

    protected static ?int $navigationSort = 2;

    protected static ?string $recordTitleAttribute = 'description';

    public static function getNavigationLabel(): string
    {
        return __('academic.activities.calendars.navigation_label');
    }

    public static function getModelLabel(): string
    {
        return __('academic.activities.calendars.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('academic.activities.calendars.plural_label');
    }

    /**
     * Eager-load academic period and activity relations to prevent N+1 queries.
     *
     * @return Builder<RefAcademicCalendar>
     */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(['academicPeriod', 'activity']);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('ref_academic_period_id')
                ->label(__('academic.activities.calendars.fields.academic_period'))
                ->relationship('academicPeriod', 'name', static fn (Builder $query): Builder => $query->orderByDesc('code'))
                ->getOptionLabelFromRecordUsing(static fn (AcademicPeriod $record): string => $record->name)
                ->searchable()
                ->preload()
                ->native(false)
                ->required()
                ->columnSpanFull(),
            DatePicker::make('start_date')
                ->label(__('academic.activities.calendars.fields.start_date'))
                ->native(false)
                ->displayFormat('d-m-Y')
                ->required(),
            DatePicker::make('end_date')
                ->label(__('academic.activities.calendars.fields.end_date'))
                ->native(false)
                ->displayFormat('d-m-Y')
                ->afterOrEqual('start_date')
                ->required(),
            Select::make('ref_academic_activity_id')
                ->label(__('academic.activities.calendars.fields.activity_type'))
                ->relationship('activity', 'name', static fn (Builder $query): Builder => $query->orderBy('code'))
                ->searchable()
                ->preload()
                ->live()
                ->native(false)
                ->required()
                ->afterStateUpdated(static function (mixed $state, Set $set): void {
                    if (blank($state)) {
                        return;
                    }

                    $activityName = RefAcademicActivity::query()->whereKey($state)->value('name');

                    if (in_array($activityName, [
                        RefAcademicActivity::NAME_ACADEMIC_HOLIDAY,
                        RefAcademicActivity::NAME_NATIONAL_HOLIDAY,
                    ], true)) {
                        $set('is_holiday', true);
                    }
                })
                ->columnSpanFull(),
            Textarea::make('description')
                ->label(__('academic.activities.calendars.fields.description'))
                ->rows(2)
                ->maxLength(255)
                ->required()
                ->columnSpanFull(),
            Toggle::make('is_holiday')
                ->label(__('academic.activities.calendars.fields.is_holiday_toggle'))
                ->default(false)
                ->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->heading(__('academic.activities.calendars.table_heading'))
            ->defaultSort('start_date', 'asc')
            ->columns([
                TextColumn::make('start_date')
                    ->label(__('academic.activities.calendars.columns.start_date'))
                    ->formatStateUsing(static fn (mixed $state): string => AcademicPeriod::formatLocalizedDate($state, false) ?? '-')
                    ->sortable(),
                TextColumn::make('end_date')
                    ->label(__('academic.activities.calendars.columns.end_date'))
                    ->formatStateUsing(static fn (mixed $state): string => AcademicPeriod::formatLocalizedDate($state, false) ?? '-')
                    ->sortable(),
                TextColumn::make('activity.name')
                    ->label(__('academic.activities.calendars.columns.activity_type'))
                    ->badge()
                    ->color(static function (RefAcademicCalendar $record): array|string {
                        $hex = $record->activity?->normalizedBackgroundColor();

                        return $hex !== null ? Color::hex($hex) : 'gray';
                    })
                    ->searchable()
                    ->sortable(),
                TextColumn::make('description')
                    ->label(__('academic.activities.calendars.columns.description'))
                    ->getStateUsing(static fn (RefAcademicCalendar $record): string => $record->resolved_description)
                    ->placeholder('-')
                    ->wrap()
                    ->searchable(query: static function (Builder $query, string $search): Builder {
                        return $query->where(static function (Builder $subQuery) use ($search): void {
                            $subQuery->where('description', 'like', "%{$search}%")
                                ->orWhere('notes', 'like', "%{$search}%");
                        });
                    }),
                IconColumn::make('is_holiday')
                    ->label(__('academic.activities.calendars.columns.is_holiday'))
                    ->boolean()
                    ->alignCenter()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('ref_academic_period_id')
                    ->label(__('academic.activities.calendars.filters.academic_period'))
                    ->options(static fn (): array => AcademicPeriod::query()
                        ->orderByDesc('code')
                        ->pluck('name', 'id')
                        ->all())
                    ->default(static fn (): ?int => AcademicPeriod::query()
                        ->active()
                        ->orderByDesc('code')
                        ->value('id')
                        ?? AcademicPeriod::query()->orderByDesc('code')->value('id'))
                    ->searchable()
                    ->preload(),
                SelectFilter::make('ref_academic_activity_id')
                    ->label(__('academic.activities.calendars.filters.activity_type'))
                    ->relationship('activity', 'name', static fn (Builder $query): Builder => $query->orderBy('code'))
                    ->searchable()
                    ->preload(),
                Filter::make('academic_holiday')
                    ->label(__('academic.activities.calendars.filters.academic_holiday'))
                    ->query(static fn (Builder $query): Builder => $query->where(static function (Builder $subQuery): void {
                        $subQuery->whereHas('activity', static fn (Builder $activityQuery): Builder => $activityQuery->where('name', RefAcademicActivity::NAME_ACADEMIC_HOLIDAY))
                            ->orWhere(static function (Builder $holidayQuery): void {
                                $holidayQuery->where('is_holiday', true)
                                    ->whereDoesntHave('activity', static fn (Builder $activityQuery): Builder => $activityQuery->where('name', RefAcademicActivity::NAME_NATIONAL_HOLIDAY));
                            });
                    })),
                Filter::make('national_holiday')
                    ->label(__('academic.activities.calendars.filters.national_holiday'))
                    ->query(static fn (Builder $query): Builder => $query->where(static function (Builder $subQuery): void {
                        $subQuery->whereHas('activity', static fn (Builder $activityQuery): Builder => $activityQuery->where('name', RefAcademicActivity::NAME_NATIONAL_HOLIDAY))
                            ->orWhere(static function (Builder $holidayQuery): void {
                                $holidayQuery->where('is_holiday', true)
                                    ->where(static function (Builder $descQuery): void {
                                        $descQuery->where('description', 'like', '%Nasional%')
                                            ->orWhere('notes', 'like', '%Nasional%');
                                    });
                            });
                    })),
            ], layout: FiltersLayout::AboveContent)
            ->filtersFormColumns(4)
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
                    ->color('danger'),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->label(__('academic.higher_education.actions.delete')),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageAcademicCalendars::route('/'),
        ];
    }
}
