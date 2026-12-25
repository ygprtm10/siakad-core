<?php

namespace App\Filament\Academic\Clusters\LectureReference\Resources\TimeSlots;

use App\Filament\Academic\Clusters\LectureReference\Resources\TimeSlots\Pages\ManageTimeSlots;
use App\Filament\Academic\Clusters\LectureReferenceCluster;
use App\Models\Reference\RefTimeSlot;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Grouping\Group;
use Filament\Tables\Table;

/**
 * Modal-driven Filament resource in SIM Akademik (/academic) under Data Pelengkap > Perkuliahan
 * for managing lecture time slots (Slot Waktu / ms-slotwaktu).
 */
class TimeSlotResource extends Resource
{
    protected static ?string $cluster = LectureReferenceCluster::class;

    protected static ?string $model = RefTimeSlot::class;

    protected static ?string $slug = 'ms-slotwaktu';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClock;

    protected static ?int $navigationSort = 6;

    protected static ?string $recordTitleAttribute = 'slot_time';

    public static function getNavigationLabel(): string
    {
        return __('academic.lecture_references.time_slots.navigation_label');
    }

    public static function getModelLabel(): string
    {
        return __('academic.lecture_references.time_slots.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('academic.lecture_references.time_slots.plural_label');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('slot_time')
                ->label(__('academic.lecture_references.time_slots.fields.slot_time'))
                ->type('time')
                ->required()
                ->rules(['regex:/^([01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/'])
                ->formatStateUsing(static fn (?string $state): ?string => filled($state) ? RefTimeSlot::normalizeSlotTime($state) : null)
                ->dehydrateStateUsing(static fn (?string $state): string => RefTimeSlot::normalizeSlotTime((string) $state))
                ->unique(table: RefTimeSlot::class, column: 'slot_time', ignoreRecord: true)
                ->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('slot_time', 'asc')
            ->defaultPaginationPageOption(25)
            ->groups([
                Group::make('time_period')
                    ->label(__('academic.lecture_references.time_slots.fields.time_period'))
                    ->getTitleFromRecordUsing(static fn (RefTimeSlot $record): string => RefTimeSlot::periodLabel($record->time_period))
                    ->collapsible(),
            ])
            ->columns([
                TextColumn::make('slot_time')
                    ->label(__('academic.lecture_references.time_slots.fields.slot_time'))
                    ->weight(FontWeight::SemiBold)
                    ->searchable()
                    ->sortable(),
                TextColumn::make('time_period')
                    ->label(__('academic.lecture_references.time_slots.fields.time_period'))
                    ->badge()
                    ->formatStateUsing(static fn (?string $state): string => RefTimeSlot::periodLabel($state))
                    ->color(static fn (?string $state): string => match ($state) {
                        RefTimeSlot::PERIOD_MORNING => 'warning',
                        RefTimeSlot::PERIOD_AFTERNOON => 'info',
                        RefTimeSlot::PERIOD_EVENING => 'gray',
                        default => 'gray',
                    })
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
                    ->tooltip(__('filament-actions::delete.single.label')),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->label(__('academic.lecture_references.actions.delete')),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageTimeSlots::route('/'),
        ];
    }
}
