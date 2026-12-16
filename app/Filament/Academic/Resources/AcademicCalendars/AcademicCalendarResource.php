<?php

namespace App\Filament\Academic\Resources\AcademicCalendars;

use App\Filament\Academic\Resources\AcademicCalendars\Pages\ManageAcademicCalendars;
use App\Models\Reference\AcademicPeriod;
use App\Models\Reference\RefAcademicActivity;
use App\Models\Reference\RefAcademicCalendar;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Colors\Color;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * Modal-driven Filament resource in SIM Akademik (/academic) under Data Pelengkap > Perguruan Tinggi
 * for managing academic calendar schedules (Kalender Akademik / ms-kalender).
 */
class AcademicCalendarResource extends Resource
{
    protected static ?string $model = RefAcademicCalendar::class;

    protected static ?string $slug = 'ms-kalender';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDateRange;

    protected static ?int $navigationSort = 12;

    protected static ?string $recordTitleAttribute = 'notes';

    public static function getNavigationGroup(): ?string
    {
        return __('academic.nav_groups.data_pelengkap');
    }

    public static function getNavigationParentItem(): ?string
    {
        return __('academic.university_profile.nav_parent');
    }

    public static function getNavigationLabel(): string
    {
        return __('academic.higher_education.academic_calendars.navigation_label');
    }

    public static function getModelLabel(): string
    {
        return __('academic.higher_education.academic_calendars.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('academic.higher_education.academic_calendars.plural_label');
    }

    /**
     * Eager-load academic period and activity relations to prevent N+1 queries.
     *
     * @return Builder<RefAcademicCalendar>
     */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(['academicPeriod', 'academicActivity']);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('ref_academic_period_id')
                ->label(__('academic.higher_education.academic_calendars.fields.academic_period'))
                ->relationship('academicPeriod', 'name', static fn (Builder $query): Builder => $query->orderByDesc('code'))
                ->getOptionLabelFromRecordUsing(static fn (AcademicPeriod $record): string => sprintf('%s — %s', $record->code, $record->name))
                ->searchable()
                ->preload()
                ->native(false)
                ->required(),
            Select::make('ref_academic_activity_id')
                ->label(__('academic.higher_education.academic_calendars.fields.academic_activity'))
                ->relationship('academicActivity', 'name', static fn (Builder $query): Builder => $query->orderBy('code'))
                ->getOptionLabelFromRecordUsing(static fn (RefAcademicActivity $record): string => sprintf('%s — %s', $record->code, $record->name))
                ->searchable()
                ->preload()
                ->native(false)
                ->required(),
            DatePicker::make('start_date')
                ->label(__('academic.higher_education.academic_calendars.fields.start_date'))
                ->native(false)
                ->displayFormat('d M Y')
                ->required(),
            DatePicker::make('end_date')
                ->label(__('academic.higher_education.academic_calendars.fields.end_date'))
                ->native(false)
                ->displayFormat('d M Y')
                ->afterOrEqual('start_date')
                ->required(),
            TextInput::make('notes')
                ->label(__('academic.higher_education.academic_calendars.fields.notes'))
                ->maxLength(255)
                ->nullable()
                ->columnSpanFull(),
            Checkbox::make('is_active')
                ->label(__('academic.higher_education.academic_calendars.fields.status_active'))
                ->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('start_date', 'desc')
            ->columns([
                TextColumn::make('academicPeriod.name')
                    ->label(__('academic.higher_education.academic_calendars.fields.academic_period'))
                    ->weight(FontWeight::SemiBold)
                    ->searchable()
                    ->sortable(),
                TextColumn::make('academicActivity.name')
                    ->label(__('academic.higher_education.academic_calendars.fields.academic_activity'))
                    ->badge()
                    ->color(static function (RefAcademicCalendar $record): array|string {
                        $hex = $record->academicActivity?->background_color;

                        if (is_string($hex) && preg_match('/^#(?:[0-9a-fA-F]{3}|[0-9a-fA-F]{6})$/', $hex) === 1) {
                            return Color::hex($hex);
                        }

                        return 'gray';
                    })
                    ->searchable()
                    ->sortable(),
                TextColumn::make('start_date')
                    ->label(__('academic.higher_education.academic_calendars.fields.start_date'))
                    ->date('d M Y')
                    ->sortable(),
                TextColumn::make('end_date')
                    ->label(__('academic.higher_education.academic_calendars.fields.end_date'))
                    ->date('d M Y')
                    ->sortable(),
                TextColumn::make('notes')
                    ->label(__('academic.higher_education.academic_calendars.fields.notes'))
                    ->placeholder('-')
                    ->limit(60)
                    ->wrap()
                    ->searchable(),
                IconColumn::make('is_active')
                    ->label(__('academic.higher_education.academic_calendars.fields.is_active'))
                    ->boolean()
                    ->alignCenter()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('ref_academic_period_id')
                    ->label(__('academic.higher_education.academic_calendars.fields.academic_period'))
                    ->relationship('academicPeriod', 'name', static fn (Builder $query): Builder => $query->orderByDesc('code'))
                    ->searchable()
                    ->preload(),
            ], layout: FiltersLayout::AboveContent)
            ->filtersFormColumns(2)
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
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
