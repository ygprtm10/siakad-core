<?php

namespace App\Filament\Academic\Clusters\LectureReference\Resources\AttendanceStatuses;

use App\Filament\Academic\Clusters\LectureReference\Resources\AttendanceStatuses\Pages\ManageAttendanceStatuses;
use App\Filament\Academic\Clusters\LectureReferenceCluster;
use App\Models\Reference\RefAttendanceStatus;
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
 * for managing attendance statuses (Status Hadir / ms-statushadir).
 */
class AttendanceStatusResource extends Resource
{
    protected static ?string $cluster = LectureReferenceCluster::class;

    protected static ?string $model = RefAttendanceStatus::class;

    protected static ?string $slug = 'ms-statushadir';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentCheck;

    protected static ?int $navigationSort = 7;

    protected static ?string $recordTitleAttribute = 'name';

    public static function getNavigationLabel(): string
    {
        return __('academic.lecture_references.attendance_statuses.navigation_label');
    }

    public static function getModelLabel(): string
    {
        return __('academic.lecture_references.attendance_statuses.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('academic.lecture_references.attendance_statuses.plural_label');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('code')
                ->label(__('academic.lecture_references.attendance_statuses.fields.code'))
                ->required()
                ->maxLength(10)
                ->unique(table: RefAttendanceStatus::class, column: 'code', ignoreRecord: true)
                ->dehydrateStateUsing(static fn (?string $state): string => strtoupper(trim((string) $state))),
            TextInput::make('name')
                ->label(__('academic.lecture_references.attendance_statuses.fields.name'))
                ->required()
                ->maxLength(80),
            Checkbox::make('is_counted_present')
                ->label(__('academic.lecture_references.attendance_statuses.fields.is_counted_present'))
                ->default(false),
            Checkbox::make('applies_to_lecturer')
                ->label(__('academic.lecture_references.attendance_statuses.fields.applies_to_lecturer'))
                ->default(false),
            Checkbox::make('applies_to_student')
                ->label(__('academic.lecture_references.attendance_statuses.fields.applies_to_student'))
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
                    ->label(__('academic.lecture_references.attendance_statuses.fields.code'))
                    ->weight(FontWeight::SemiBold)
                    ->searchable()
                    ->sortable(),
                TextColumn::make('name')
                    ->label(__('academic.lecture_references.attendance_statuses.fields.name'))
                    ->searchable()
                    ->sortable(),
                IconColumn::make('is_counted_present')
                    ->label(__('academic.lecture_references.attendance_statuses.fields.is_counted_present'))
                    ->boolean()
                    ->alignCenter()
                    ->sortable(),
                IconColumn::make('applies_to_lecturer')
                    ->label(__('academic.lecture_references.attendance_statuses.fields.applies_to_lecturer'))
                    ->boolean()
                    ->alignCenter()
                    ->sortable(),
                IconColumn::make('applies_to_student')
                    ->label(__('academic.lecture_references.attendance_statuses.fields.applies_to_student'))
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
                    ->visible(static fn (RefAttendanceStatus $record): bool => ! $record->is_system),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->label(__('academic.lecture_references.actions.delete'))
                        ->action(static function (Collection $records): void {
                            $records
                                ->reject(static fn (RefAttendanceStatus $record): bool => $record->is_system)
                                ->each(static fn (RefAttendanceStatus $record): ?bool => $record->delete());
                        }),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageAttendanceStatuses::route('/'),
        ];
    }
}
