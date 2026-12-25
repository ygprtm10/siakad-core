<?php

namespace App\Filament\Spmb\Clusters\RegistrationReference\Resources\WaveReferences;

use App\Filament\Spmb\Clusters\RegistrationReference\Resources\WaveReferences\Pages\ManageWaveReferences;
use App\Filament\Spmb\Clusters\RegistrationReferenceCluster;
use App\Models\Reference\RefAdmissionWave;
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
 * Modal-driven master reference resource for SPMB Admission Waves (Gelombang)
 * inside the Registration Reference cluster.
 */
class WaveReferenceResource extends Resource
{
    protected static ?string $cluster = RegistrationReferenceCluster::class;

    protected static ?string $model = RefAdmissionWave::class;

    protected static ?string $slug = 'waves';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSignal;

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'name';

    public static function getNavigationLabel(): string
    {
        return __('spmb.registration_references.waves.navigation_label');
    }

    public static function getModelLabel(): string
    {
        return __('spmb.registration_references.waves.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('spmb.registration_references.waves.plural_label');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('code')
                ->label(__('spmb.registration_references.waves.fields.code'))
                ->required()
                ->maxLength(20)
                ->unique(table: RefAdmissionWave::class, column: 'code', ignoreRecord: true),
            TextInput::make('name')
                ->label(__('spmb.registration_references.waves.fields.name'))
                ->required()
                ->maxLength(100),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('code')
            ->columns([
                TextColumn::make('code')
                    ->label(__('spmb.registration_references.waves.fields.code'))
                    ->weight(FontWeight::SemiBold)
                    ->searchable()
                    ->sortable(),
                TextColumn::make('name')
                    ->label(__('spmb.registration_references.waves.fields.name'))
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
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageWaveReferences::route('/'),
        ];
    }
}
