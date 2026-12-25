<?php

namespace App\Filament\Academic\Resources\ExternalUniversities;

use App\Filament\Academic\Resources\ExternalUniversities\Pages\ManageExternalUniversities;
use App\Models\Reference\RefExternalUniversity;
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
 * for managing external universities (Universitas Luar / ms-universitas).
 */
class ExternalUniversityResource extends Resource
{
    protected static ?string $model = RefExternalUniversity::class;

    protected static ?string $slug = 'ms-universitas';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedGlobeAlt;

    protected static ?int $navigationSort = 9;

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
        return __('academic.higher_education.external_universities.navigation_label');
    }

    public static function getModelLabel(): string
    {
        return __('academic.higher_education.external_universities.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('academic.higher_education.external_universities.plural_label');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('code')
                ->label(__('academic.higher_education.external_universities.fields.code'))
                ->required()
                ->maxLength(30)
                ->unique(table: RefExternalUniversity::class, column: 'code', ignoreRecord: true),
            TextInput::make('name')
                ->label(__('academic.higher_education.external_universities.fields.name'))
                ->required()
                ->maxLength(180),
            Textarea::make('address')
                ->label(__('academic.higher_education.external_universities.fields.address'))
                ->rows(3)
                ->nullable()
                ->columnSpanFull(),
            TextInput::make('phone')
                ->label(__('academic.higher_education.external_universities.fields.phone'))
                ->tel()
                ->maxLength(60)
                ->nullable(),
            Checkbox::make('is_active')
                ->label(__('academic.higher_education.external_universities.fields.is_active'))
                ->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('code')
            ->columns([
                TextColumn::make('code')
                    ->label(__('academic.higher_education.external_universities.fields.code'))
                    ->weight(FontWeight::SemiBold)
                    ->searchable()
                    ->sortable(),
                TextColumn::make('name')
                    ->label(__('academic.higher_education.external_universities.fields.name'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('address')
                    ->label(__('academic.higher_education.external_universities.fields.address'))
                    ->placeholder('-')
                    ->wrap()
                    ->searchable(),
                TextColumn::make('phone')
                    ->label(__('academic.higher_education.external_universities.fields.phone'))
                    ->placeholder('-')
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
            'index' => ManageExternalUniversities::route('/'),
        ];
    }
}
