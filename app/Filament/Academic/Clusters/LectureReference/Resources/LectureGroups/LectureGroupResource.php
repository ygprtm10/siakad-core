<?php

namespace App\Filament\Academic\Clusters\LectureReference\Resources\LectureGroups;

use App\Filament\Academic\Clusters\LectureReference\Resources\LectureGroups\Pages\ManageLectureGroups;
use App\Filament\Academic\Clusters\LectureReferenceCluster;
use App\Models\Reference\RefLectureGroup;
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
 * Modal-driven Filament resource in SIM Akademik (/academic) under Data Pelengkap > Perkuliahan
 * for managing lecture groups (Kelompok Perkuliahan / ms-kelompokperkuliahan).
 */
class LectureGroupResource extends Resource
{
    protected static ?string $cluster = LectureReferenceCluster::class;

    protected static ?string $model = RefLectureGroup::class;

    protected static ?string $slug = 'ms-kelompokperkuliahan';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedQueueList;

    protected static ?int $navigationSort = 9;

    protected static ?string $recordTitleAttribute = 'name';

    public static function getNavigationLabel(): string
    {
        return __('academic.lecture_references.lecture_groups.navigation_label');
    }

    public static function getModelLabel(): string
    {
        return __('academic.lecture_references.lecture_groups.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('academic.lecture_references.lecture_groups.plural_label');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('sort_order')
                ->label(__('academic.lecture_references.lecture_groups.fields.sort_order'))
                ->numeric()
                ->integer()
                ->minValue(1)
                ->maxValue(65535)
                ->default(1)
                ->required()
                ->columnSpanFull(),
            TextInput::make('name')
                ->label(__('academic.lecture_references.lecture_groups.fields.name'))
                ->required()
                ->maxLength(120)
                ->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order', 'asc')
            ->columns([
                TextColumn::make('sort_order')
                    ->label(__('academic.lecture_references.lecture_groups.fields.sort_order'))
                    ->numeric()
                    ->weight(FontWeight::SemiBold)
                    ->alignEnd()
                    ->sortable(),
                TextColumn::make('name')
                    ->label(__('academic.lecture_references.lecture_groups.fields.name'))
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
            'index' => ManageLectureGroups::route('/'),
        ];
    }
}
