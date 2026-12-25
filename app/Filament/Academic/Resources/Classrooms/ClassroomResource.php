<?php

namespace App\Filament\Academic\Resources\Classrooms;

use App\Filament\Academic\Resources\Classrooms\Pages\ManageClassrooms;
use App\Models\Reference\RefClassroom;
use App\Models\Reference\RefWorkUnit;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * Modal-driven Filament resource in SIM Akademik (/academic) under Data Pelengkap > Perguruan Tinggi
 * for managing master classrooms (Ruang Kuliah / ms-ruang).
 */
class ClassroomResource extends Resource
{
    protected static ?string $model = RefClassroom::class;

    protected static ?string $slug = 'ms-ruang';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingOffice2;

    protected static ?int $navigationSort = 7;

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
        return __('academic.higher_education.classrooms.navigation_label');
    }

    public static function getModelLabel(): string
    {
        return __('academic.higher_education.classrooms.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('academic.higher_education.classrooms.plural_label');
    }

    /**
     * Eager-load the owning work unit relation to keep table rendering N+1 free.
     *
     * @return Builder<RefClassroom>
     */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with('workUnit');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('ref_work_unit_id')
                ->label(__('academic.higher_education.classrooms.fields.work_unit'))
                ->relationship('workUnit', 'name', static fn (Builder $query): Builder => $query->orderBy('sort_order')->orderBy('code'))
                ->getOptionLabelFromRecordUsing(static fn (RefWorkUnit $record): string => $record->select_option_label)
                ->searchable()
                ->preload()
                ->native(false)
                ->nullable()
                ->columnSpanFull(),
            TextInput::make('code')
                ->label(__('academic.higher_education.classrooms.fields.code'))
                ->required()
                ->maxLength(30)
                ->unique(table: RefClassroom::class, column: 'code', ignoreRecord: true),
            TextInput::make('name')
                ->label(__('academic.higher_education.classrooms.fields.name'))
                ->required()
                ->maxLength(120),
            TextInput::make('location')
                ->label(__('academic.higher_education.classrooms.fields.location'))
                ->maxLength(120)
                ->nullable(),
            TextInput::make('capacity')
                ->label(__('academic.higher_education.classrooms.fields.capacity'))
                ->numeric()
                ->integer()
                ->minValue(1)
                ->maxValue(65535)
                ->default(40)
                ->required(),
            Checkbox::make('is_active')
                ->label(__('academic.higher_education.classrooms.fields.is_active'))
                ->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('code')
            ->columns([
                TextColumn::make('code')
                    ->label(__('academic.higher_education.classrooms.fields.code'))
                    ->weight(FontWeight::SemiBold)
                    ->searchable()
                    ->sortable(),
                TextColumn::make('name')
                    ->label(__('academic.higher_education.classrooms.fields.name'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('workUnit.name')
                    ->label(__('academic.higher_education.classrooms.fields.work_unit'))
                    ->placeholder('-')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('location')
                    ->label(__('academic.higher_education.classrooms.fields.location'))
                    ->placeholder('-')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('capacity')
                    ->label(__('academic.higher_education.classrooms.fields.capacity'))
                    ->numeric()
                    ->alignEnd()
                    ->sortable(),
                IconColumn::make('is_active')
                    ->label(__('academic.higher_education.classrooms.fields.is_active'))
                    ->boolean()
                    ->alignCenter()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('ref_work_unit_id')
                    ->label(__('academic.higher_education.classrooms.fields.work_unit'))
                    ->relationship('workUnit', 'name')
                    ->searchable()
                    ->preload(),
            ], layout: FiltersLayout::AboveContent)
            ->filtersFormColumns(2)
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
            'index' => ManageClassrooms::route('/'),
        ];
    }
}
