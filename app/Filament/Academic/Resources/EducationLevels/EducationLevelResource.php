<?php

namespace App\Filament\Academic\Resources\EducationLevels;

use App\Filament\Academic\Resources\EducationLevels\Pages\ManageEducationLevels;
use App\Models\Reference\RefEducationLevel;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/**
 * Modal-driven Filament resource in SIM Akademik (/academic) under Data Pelengkap > Perguruan Tinggi
 * for managing master education levels (Tingkat Pendidikan / ms-tingkatpendidikan).
 */
class EducationLevelResource extends Resource
{
    protected static ?string $model = RefEducationLevel::class;

    protected static ?string $slug = 'ms-tingkatpendidikan';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAcademicCap;

    protected static ?int $navigationSort = 13;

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
        return __('academic.higher_education.master_education_levels.navigation_label');
    }

    public static function getModelLabel(): string
    {
        return __('academic.higher_education.master_education_levels.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('academic.higher_education.master_education_levels.plural_label');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('code')
                ->label(__('academic.higher_education.master_education_levels.fields.code'))
                ->required()
                ->maxLength(20)
                ->unique(table: RefEducationLevel::class, column: 'code', ignoreRecord: true),
            TextInput::make('sort_order')
                ->label(__('academic.higher_education.master_education_levels.fields.sort_order'))
                ->numeric()
                ->integer()
                ->minValue(1)
                ->maxValue(65535)
                ->default(1)
                ->required(),
            TextInput::make('name')
                ->label(__('academic.higher_education.master_education_levels.fields.name'))
                ->required()
                ->maxLength(120),
            TextInput::make('name_en')
                ->label(__('academic.higher_education.master_education_levels.fields.name_en'))
                ->maxLength(120)
                ->nullable(),
            Checkbox::make('is_higher_education')
                ->label(__('academic.higher_education.master_education_levels.fields.is_higher_education'))
                ->default(false),
            Checkbox::make('is_postgraduate')
                ->label(__('academic.higher_education.master_education_levels.fields.is_postgraduate'))
                ->default(false),
            Checkbox::make('is_rpl_eligible')
                ->label(__('academic.higher_education.master_education_levels.fields.is_rpl_eligible'))
                ->default(false),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order', 'asc')
            ->columns([
                TextColumn::make('code')
                    ->label(__('academic.higher_education.master_education_levels.fields.code'))
                    ->weight(FontWeight::SemiBold)
                    ->searchable()
                    ->sortable(),
                TextColumn::make('name')
                    ->label(__('academic.higher_education.master_education_levels.fields.name'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('name_en')
                    ->label(__('academic.higher_education.master_education_levels.fields.name_en'))
                    ->placeholder('-')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('sort_order')
                    ->label(__('academic.higher_education.master_education_levels.fields.sort_order'))
                    ->numeric()
                    ->alignEnd()
                    ->sortable(),
                IconColumn::make('is_higher_education')
                    ->label(__('academic.higher_education.master_education_levels.fields.is_higher_education'))
                    ->boolean()
                    ->alignCenter()
                    ->sortable(),
                IconColumn::make('is_postgraduate')
                    ->label(__('academic.higher_education.master_education_levels.fields.is_postgraduate'))
                    ->boolean()
                    ->alignCenter()
                    ->sortable(),
                IconColumn::make('is_rpl_eligible')
                    ->label(__('academic.higher_education.master_education_levels.fields.is_rpl_eligible'))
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
                    DeleteBulkAction::make()
                        ->label(__('academic.higher_education.actions.delete')),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageEducationLevels::route('/'),
        ];
    }
}
