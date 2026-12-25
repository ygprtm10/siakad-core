<?php

namespace App\Filament\Academic\Clusters\LectureReference\Resources\MeetingTypes;

use App\Filament\Academic\Clusters\LectureReference\Resources\MeetingTypes\Pages\ManageMeetingTypes;
use App\Filament\Academic\Clusters\LectureReferenceCluster;
use App\Models\Reference\RefMeetingType;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

/**
 * Modal-driven Filament resource in SIM Akademik (/academic) under Data Pelengkap > Perkuliahan
 * for managing meeting types (Jenis Pertemuan / ms-jenispertemuan).
 */
class MeetingTypeResource extends Resource
{
    protected static ?string $cluster = LectureReferenceCluster::class;

    protected static ?string $model = RefMeetingType::class;

    protected static ?string $slug = 'ms-jenispertemuan';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static ?int $navigationSort = 8;

    protected static ?string $recordTitleAttribute = 'name';

    public static function getNavigationLabel(): string
    {
        return __('academic.lecture_references.meeting_types.navigation_label');
    }

    public static function getModelLabel(): string
    {
        return __('academic.lecture_references.meeting_types.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('academic.lecture_references.meeting_types.plural_label');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('code')
                ->label(__('academic.lecture_references.meeting_types.fields.code'))
                ->required()
                ->maxLength(10)
                ->unique(table: RefMeetingType::class, column: 'code', ignoreRecord: true)
                ->dehydrateStateUsing(static fn (?string $state): string => strtoupper(trim((string) $state))),
            TextInput::make('short_name')
                ->label(__('academic.lecture_references.meeting_types.fields.short_name'))
                ->maxLength(20)
                ->nullable(),
            TextInput::make('name')
                ->label(__('academic.lecture_references.meeting_types.fields.name'))
                ->required()
                ->maxLength(100)
                ->columnSpanFull(),
            Checkbox::make('is_exam')
                ->label(__('academic.lecture_references.meeting_types.fields.is_exam'))
                ->default(false),
            Checkbox::make('counts_as_meeting')
                ->label(__('academic.lecture_references.meeting_types.fields.counts_as_meeting'))
                ->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('code', 'asc')
            ->checkIfRecordIsSelectableUsing(static fn (Model $record): bool => ! (bool) $record->getAttribute('is_system'))
            ->columns([
                TextColumn::make('code')
                    ->label(__('academic.lecture_references.meeting_types.fields.code'))
                    ->weight(FontWeight::SemiBold)
                    ->searchable()
                    ->sortable(),
                TextColumn::make('name')
                    ->label(__('academic.lecture_references.meeting_types.fields.name'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('short_name')
                    ->label(__('academic.lecture_references.meeting_types.fields.short_name'))
                    ->placeholder('-')
                    ->searchable()
                    ->sortable(),
                IconColumn::make('is_exam')
                    ->label(__('academic.lecture_references.meeting_types.fields.is_exam'))
                    ->boolean()
                    ->alignCenter()
                    ->sortable(),
                IconColumn::make('counts_as_meeting')
                    ->label(__('academic.lecture_references.meeting_types.fields.counts_as_meeting'))
                    ->boolean()
                    ->alignCenter()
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
                    ->visible(static fn (RefMeetingType $record): bool => ! $record->is_system),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->label(__('academic.lecture_references.actions.delete'))
                        ->action(static function (Collection $records): void {
                            $records
                                ->reject(static fn (RefMeetingType $record): bool => $record->is_system)
                                ->each(static fn (RefMeetingType $record): ?bool => $record->delete());
                        }),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageMeetingTypes::route('/'),
        ];
    }
}
