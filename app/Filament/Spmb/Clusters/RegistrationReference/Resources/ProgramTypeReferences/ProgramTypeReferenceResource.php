<?php

namespace App\Filament\Spmb\Clusters\RegistrationReference\Resources\ProgramTypeReferences;

use App\Filament\Spmb\Clusters\RegistrationReference\Resources\ProgramTypeReferences\Pages\ManageProgramTypeReferences;
use App\Filament\Spmb\Clusters\RegistrationReferenceCluster;
use App\Models\Reference\RefProgramType;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/**
 * Modal-driven master reference resource for SPMB Program Types (Jenis Program)
 * inside the Registration Reference cluster.
 */
class ProgramTypeReferenceResource extends Resource
{
    protected static ?string $cluster = RegistrationReferenceCluster::class;

    protected static ?string $model = RefProgramType::class;

    protected static ?string $slug = 'program-types';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSquares2x2;

    protected static ?int $navigationSort = 4;

    protected static ?string $recordTitleAttribute = 'name';

    public static function getNavigationLabel(): string
    {
        return __('spmb.registration_references.program_types.navigation_label');
    }

    public static function getModelLabel(): string
    {
        return __('spmb.registration_references.program_types.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('spmb.registration_references.program_types.plural_label');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('code')
                ->label(__('spmb.registration_references.program_types.fields.code'))
                ->required()
                ->maxLength(20)
                ->unique(table: RefProgramType::class, column: 'code', ignoreRecord: true),
            TextInput::make('name')
                ->label(__('spmb.registration_references.program_types.fields.name'))
                ->required()
                ->maxLength(100),
            Toggle::make('is_ipc')
                ->label(__('spmb.registration_references.program_types.fields.is_ipc'))
                ->default(false),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('code')
            ->columns([
                TextColumn::make('code')
                    ->label(__('spmb.registration_references.program_types.fields.code'))
                    ->weight(FontWeight::SemiBold)
                    ->searchable()
                    ->sortable(),
                TextColumn::make('name')
                    ->label(__('spmb.registration_references.program_types.fields.name'))
                    ->searchable()
                    ->sortable(),
                IconColumn::make('is_ipc')
                    ->label(__('spmb.registration_references.program_types.fields.is_ipc'))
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
            'index' => ManageProgramTypeReferences::route('/'),
        ];
    }
}
