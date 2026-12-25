<?php

namespace App\Filament\Spmb\Clusters\EducationReference\Resources\InstitutionTypes;

use App\Filament\Spmb\Clusters\EducationReference\Resources\InstitutionTypes\Pages\ManageInstitutionTypes;
use App\Filament\Spmb\Clusters\EducationReferenceCluster;
use App\Models\Reference\RefEducationLevel;
use App\Models\Reference\RefInstitutionType;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * Modal-driven master reference resource for SPMB Institution Types (Jenis Institusi)
 * filtered by Education Level (Jenjang Pendidikan).
 */
class InstitutionTypeResource extends Resource
{
    protected static ?string $cluster = EducationReferenceCluster::class;

    protected static ?string $model = RefInstitutionType::class;

    protected static ?string $slug = 'institution-types';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingOffice2;

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'name';

    public static function getNavigationLabel(): string
    {
        return __('spmb.education_references.institution_types.navigation_label');
    }

    public static function getModelLabel(): string
    {
        return __('spmb.education_references.institution_types.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('spmb.education_references.institution_types.plural_label');
    }

    /**
     * Eager load education level to avoid N+1 queries.
     *
     * @return Builder<RefInstitutionType>
     */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with('educationLevel');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('ref_education_level_id')
                ->label(__('spmb.education_references.institution_types.fields.ref_education_level_id'))
                ->relationship(
                    'educationLevel',
                    'name',
                    modifyQueryUsing: static fn (Builder $query): Builder => $query->orderBy('sort_order'),
                )
                ->searchable()
                ->preload()
                ->required()
                ->columnSpanFull(),
            TextInput::make('name')
                ->label(__('spmb.education_references.institution_types.fields.name'))
                ->required()
                ->maxLength(100)
                ->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('name')
            ->columns([
                TextColumn::make('name')
                    ->label(__('spmb.education_references.institution_types.fields.name'))
                    ->weight(FontWeight::SemiBold)
                    ->searchable()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('ref_education_level_id')
                    ->label(__('spmb.education_references.institution_types.filters.education_level'))
                    ->placeholder(__('spmb.education_references.filters.all'))
                    ->options(static fn (): array => RefEducationLevel::query()
                        ->orderBy('sort_order')
                        ->pluck('name', 'id')
                        ->all())
                    ->default(static fn (): ?int => RefEducationLevel::query()
                        ->where('code', 'SMA')
                        ->value('id')
                        ?? RefEducationLevel::query()
                            ->where('code', 'S1')
                            ->value('id'))
                    ->searchable()
                    ->preload(),
            ], layout: FiltersLayout::AboveContent)
            ->filtersFormColumns(2)
            ->deferFilters(false)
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
            'index' => ManageInstitutionTypes::route('/'),
        ];
    }
}
