<?php

namespace App\Filament\Academic\Resources\LearningSystems;

use App\Filament\Academic\Resources\LearningSystems\Pages\ManageLearningSystems;
use App\Models\Reference\RefLearningSystem;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/**
 * Modal-driven Filament resource in SIM Akademik (/academic) under Data Pelengkap > Perguruan Tinggi
 * for managing master learning systems (Sistem Kuliah / ms-sistemkuliah).
 */
class LearningSystemResource extends Resource
{
    protected static ?string $model = RefLearningSystem::class;

    protected static ?string $slug = 'ms-sistemkuliah';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedComputerDesktop;

    protected static ?int $navigationSort = 6;

    protected static ?string $recordTitleAttribute = 'name';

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
        return __('academic.higher_education.learning_systems.navigation_label');
    }

    public static function getModelLabel(): string
    {
        return __('academic.higher_education.learning_systems.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('academic.higher_education.learning_systems.plural_label');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('code')
                ->label(__('academic.higher_education.learning_systems.fields.code'))
                ->required()
                ->maxLength(20)
                ->unique(table: RefLearningSystem::class, column: 'code', ignoreRecord: true),
            TextInput::make('name')
                ->label(__('academic.higher_education.learning_systems.fields.name'))
                ->required()
                ->maxLength(100),
            Textarea::make('description')
                ->label(__('academic.higher_education.learning_systems.fields.description'))
                ->maxLength(255)
                ->rows(2)
                ->columnSpanFull(),
            Checkbox::make('is_active')
                ->label(__('academic.higher_education.learning_systems.fields.is_active'))
                ->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('code')
            ->columns([
                TextColumn::make('code')
                    ->label(__('academic.higher_education.learning_systems.fields.code'))
                    ->weight(FontWeight::SemiBold)
                    ->searchable()
                    ->sortable(),
                TextColumn::make('name')
                    ->label(__('academic.higher_education.learning_systems.fields.name'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('description')
                    ->label(__('academic.higher_education.learning_systems.fields.description'))
                    ->placeholder('-')
                    ->wrap()
                    ->searchable(),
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
                        ->label(__('academic.higher_education.actions.delete')),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageLearningSystems::route('/'),
        ];
    }
}
