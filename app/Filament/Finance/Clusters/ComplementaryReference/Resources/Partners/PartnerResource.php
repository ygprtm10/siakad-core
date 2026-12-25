<?php

namespace App\Filament\Finance\Clusters\ComplementaryReference\Resources\Partners;

use App\Filament\Finance\Clusters\ComplementaryReference\Resources\Partners\Pages\ManagePartners;
use App\Filament\Finance\Clusters\ComplementaryReferenceCluster;
use App\Models\Finance\FinPartner;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Support\Icons\Heroicon;

/**
 * Manages partners shared with finance discounts and scholarships.
 */
class PartnerResource extends Resource
{
    protected static ?string $cluster = ComplementaryReferenceCluster::class;

    protected static ?string $model = FinPartner::class;

    protected static ?string $slug = 'ms-rekanan';

    protected static ?int $navigationSort = 2;

    protected static ?string $recordTitleAttribute = 'name';

    public static function getModelLabel(): string
    {
        return __('finance.complementary_references.partners.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('finance.complementary_references.partners.plural_label');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')
                ->label(__('finance.complementary_references.fields.name'))
                ->required()
                ->maxLength(150)
                ->unique(ignoreRecord: true),
            TextInput::make('city')
                ->label(__('finance.complementary_references.fields.city'))
                ->maxLength(120)
                ->nullable(),
            TextInput::make('phone')
                ->label(__('finance.complementary_references.fields.phone'))
                ->tel()
                ->maxLength(50)
                ->nullable(),
            TextInput::make('email')
                ->label(__('finance.complementary_references.fields.email'))
                ->email()
                ->maxLength(120)
                ->nullable(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->heading(__('finance.complementary_references.partners.table_heading'))
            ->defaultSort('id', 'asc')
            ->columns([
                TextColumn::make('row_index')
                    ->label(__('finance.complementary_references.fields.row_index'))
                    ->rowIndex(),
                TextColumn::make('name')
                    ->label(__('finance.complementary_references.fields.name'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('city')
                    ->label(__('finance.complementary_references.fields.city'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('phone')
                    ->label(__('finance.complementary_references.fields.phone')),
                TextColumn::make('email')
                    ->label(__('finance.complementary_references.fields.email')),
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
                    ->modalDescription(__('finance.complementary_references.partners.delete_confirmation')),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManagePartners::route('/'),
        ];
    }
}
