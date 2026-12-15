<?php

namespace App\Filament\Academic\Resources\Faculties;

use App\Filament\Academic\Resources\Faculties\Pages\CreateFaculty;
use App\Filament\Academic\Resources\Faculties\Pages\EditFaculty;
use App\Filament\Academic\Resources\Faculties\Pages\ListFaculties;
use App\Models\Reference\Faculty;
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
 * Filament resource in SIM Akademik (/academic) for managing master faculties (ref_faculties).
 */
class FacultyResource extends Resource
{
    protected static ?string $model = Faculty::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingOffice2;

    protected static ?int $navigationSort = 1;

    public static function getNavigationGroup(): ?string
    {
        return __('gate.navigation.reference');
    }

    public static function getNavigationLabel(): string
    {
        return __('reference.faculties.navigation_label');
    }

    public static function getModelLabel(): string
    {
        return __('reference.faculties.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('reference.faculties.plural_label');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('code')
                ->label(__('reference.faculties.fields.code'))
                ->required()
                ->maxLength(20)
                ->unique(ignoreRecord: true),
            TextInput::make('name')
                ->label(__('reference.faculties.fields.name'))
                ->required()
                ->maxLength(150),
            TextInput::make('short_name')
                ->label(__('reference.faculties.fields.short_name'))
                ->maxLength(50),
            Toggle::make('is_active')
                ->label(__('reference.faculties.fields.is_active'))
                ->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')
                    ->label(__('reference.faculties.fields.code'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('name')
                    ->label(__('reference.faculties.fields.name'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('short_name')
                    ->label(__('reference.faculties.fields.short_name'))
                    ->placeholder('-'),
                TextColumn::make('study_programs_count')
                    ->label(__('reference.faculties.fields.study_programs_count'))
                    ->counts('studyPrograms')
                    ->badge(),
                IconColumn::make('is_active')
                    ->label(__('reference.faculties.fields.is_active'))
                    ->boolean()
                    ->sortable(),
            ])
            ->filters([
                TernaryFilter::make('is_active')
                    ->label(__('reference.faculties.fields.is_active')),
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
            'index' => ListFaculties::route('/'),
            'create' => CreateFaculty::route('/create'),
            'edit' => EditFaculty::route('/{record}/edit'),
        ];
    }
}
