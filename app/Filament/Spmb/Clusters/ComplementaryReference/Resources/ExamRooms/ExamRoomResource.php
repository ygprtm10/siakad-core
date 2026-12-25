<?php

namespace App\Filament\Spmb\Clusters\ComplementaryReference\Resources\ExamRooms;

use App\Filament\Spmb\Clusters\ComplementaryReference\Resources\ExamRooms\Pages\ManageExamRooms;
use App\Filament\Spmb\Clusters\ComplementaryReferenceCluster;
use App\Models\Reference\RefExamRoom;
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
use Filament\Tables\Table;

/**
 * Modal-driven master reference resource for Exam Rooms (Ruang) under Referensi > Pelengkap.
 */
class ExamRoomResource extends Resource
{
    protected static ?string $cluster = ComplementaryReferenceCluster::class;

    protected static ?string $model = RefExamRoom::class;

    protected static ?string $slug = 'exam-rooms';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingOffice2;

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'name';

    public static function getNavigationLabel(): string
    {
        return __('spmb.complementary_references.exam_rooms.navigation_label');
    }

    public static function getModelLabel(): string
    {
        return __('spmb.complementary_references.exam_rooms.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('spmb.complementary_references.exam_rooms.plural_label');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('code')
                ->label(__('spmb.complementary_references.exam_rooms.fields.code'))
                ->required()
                ->maxLength(20)
                ->unique(table: RefExamRoom::class, column: 'code', ignoreRecord: true)
                ->dehydrateStateUsing(static fn (?string $state): string => trim((string) $state))
                ->columnSpanFull(),
            TextInput::make('name')
                ->label(__('spmb.complementary_references.exam_rooms.fields.name'))
                ->required()
                ->maxLength(100)
                ->columnSpanFull(),
            TextInput::make('capacity')
                ->label(__('spmb.complementary_references.exam_rooms.fields.capacity'))
                ->numeric()
                ->integer()
                ->minValue(1)
                ->maxValue(65535)
                ->default(20)
                ->required()
                ->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('code')
            ->defaultPaginationPageOption(25)
            ->columns([
                TextColumn::make('code')
                    ->label(__('spmb.complementary_references.exam_rooms.fields.code'))
                    ->weight(FontWeight::SemiBold)
                    ->searchable()
                    ->sortable(),
                TextColumn::make('name')
                    ->label(__('spmb.complementary_references.exam_rooms.fields.name'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('capacity')
                    ->label(__('spmb.complementary_references.exam_rooms.fields.capacity'))
                    ->numeric()
                    ->alignEnd()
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
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageExamRooms::route('/'),
        ];
    }
}
