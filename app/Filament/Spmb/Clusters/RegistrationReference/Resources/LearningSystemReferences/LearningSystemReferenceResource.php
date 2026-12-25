<?php

namespace App\Filament\Spmb\Clusters\RegistrationReference\Resources\LearningSystemReferences;

use App\Filament\Spmb\Clusters\RegistrationReference\Resources\LearningSystemReferences\Pages\ManageLearningSystemReferences;
use App\Filament\Spmb\Clusters\RegistrationReferenceCluster;
use App\Models\Reference\RefLearningSystem;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/**
 * Modal-driven master reference resource for SPMB Learning Systems (Sistem Kuliah)
 * inside the Registration Reference cluster.
 */
class LearningSystemReferenceResource extends Resource
{
    protected static ?string $cluster = RegistrationReferenceCluster::class;

    protected static ?string $model = RefLearningSystem::class;

    protected static ?string $slug = 'learning-systems';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedComputerDesktop;

    protected static ?int $navigationSort = 3;

    protected static ?string $recordTitleAttribute = 'name';

    public static function getNavigationLabel(): string
    {
        return __('spmb.registration_references.learning_systems.navigation_label');
    }

    public static function getModelLabel(): string
    {
        return __('spmb.registration_references.learning_systems.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('spmb.registration_references.learning_systems.plural_label');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('code')
                ->label(__('spmb.registration_references.learning_systems.fields.code'))
                ->required()
                ->maxLength(20)
                ->unique(table: RefLearningSystem::class, column: 'code', ignoreRecord: true),
            TextInput::make('name')
                ->label(__('spmb.registration_references.learning_systems.fields.name'))
                ->required()
                ->maxLength(100),
            Textarea::make('description')
                ->label(__('spmb.registration_references.learning_systems.fields.description'))
                ->maxLength(150)
                ->rows(2)
                ->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('code')
            ->columns([
                TextColumn::make('code')
                    ->label(__('spmb.registration_references.learning_systems.fields.code'))
                    ->weight(FontWeight::SemiBold)
                    ->searchable()
                    ->sortable(),
                TextColumn::make('name')
                    ->label(__('spmb.registration_references.learning_systems.fields.name'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('description')
                    ->label(__('spmb.registration_references.learning_systems.fields.description'))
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
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageLearningSystemReferences::route('/'),
        ];
    }
}
