<?php

namespace App\Filament\Resources\Reference\Religions;

use App\Filament\Resources\Reference\Religions\Pages\CreateReligion;
use App\Filament\Resources\Reference\Religions\Pages\EditReligion;
use App\Filament\Resources\Reference\Religions\Pages\ListReligions;
use App\Models\Reference\Religion;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

/**
 * Filament resource for managing religion master reference records (ref_religions).
 */
class ReligionResource extends Resource
{
    protected static ?string $model = Religion::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBookOpen;

    protected static ?int $navigationSort = 14;

    public static function getNavigationGroup(): ?string
    {
        return __('gate.admin_nav.groups.settings');
    }

    public static function getNavigationLabel(): string
    {
        return __('reference.religions.navigation_label');
    }

    public static function getModelLabel(): string
    {
        return __('reference.religions.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('reference.religions.plural_label');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('feeder_code')
                ->label(__('reference.common.feeder_code'))
                ->required()
                ->maxLength(10)
                ->unique(ignoreRecord: true),
            TextInput::make('name')
                ->label(__('reference.common.name'))
                ->required()
                ->maxLength(100),
            Toggle::make('is_active')
                ->label(__('reference.common.is_active'))
                ->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('feeder_code')
            ->columns([
                TextColumn::make('feeder_code')
                    ->label(__('reference.common.feeder_code'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('name')
                    ->label(__('reference.common.name'))
                    ->searchable()
                    ->sortable(),
                IconColumn::make('is_active')
                    ->label(__('reference.common.is_active'))
                    ->boolean()
                    ->sortable(),
                TextColumn::make('feeder_synced_at')
                    ->label(__('reference.common.feeder_synced_at'))
                    ->dateTime()
                    ->placeholder('-')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                TernaryFilter::make('is_active')
                    ->label(__('reference.common.is_active')),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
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
            'index' => ListReligions::route('/'),
            'create' => CreateReligion::route('/create'),
            'edit' => EditReligion::route('/{record}/edit'),
        ];
    }
}
