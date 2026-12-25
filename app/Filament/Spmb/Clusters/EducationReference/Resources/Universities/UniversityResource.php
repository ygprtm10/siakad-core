<?php

namespace App\Filament\Spmb\Clusters\EducationReference\Resources\Universities;

use App\Filament\Spmb\Clusters\EducationReference\Resources\Universities\Pages\ManageUniversities;
use App\Filament\Spmb\Clusters\EducationReferenceCluster;
use App\Models\Reference\RefUniversity;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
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
 * Modal-driven master reference resource for External Universities (Perguruan Tinggi)
 * aligned with PDDikti institution codes.
 */
class UniversityResource extends Resource
{
    protected static ?string $cluster = EducationReferenceCluster::class;

    protected static ?string $model = RefUniversity::class;

    protected static ?string $slug = 'universities';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingLibrary;

    protected static ?int $navigationSort = 3;

    protected static ?string $recordTitleAttribute = 'name';

    public static function getNavigationLabel(): string
    {
        return __('spmb.education_references.universities.navigation_label');
    }

    public static function getModelLabel(): string
    {
        return __('spmb.education_references.universities.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('spmb.education_references.universities.plural_label');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('code')
                ->label(__('spmb.education_references.universities.fields.code'))
                ->required()
                ->maxLength(20)
                ->unique(table: RefUniversity::class, column: 'code', ignoreRecord: true),
            TextInput::make('name')
                ->label(__('spmb.education_references.universities.fields.name'))
                ->required()
                ->maxLength(180),
            Textarea::make('address')
                ->label(__('spmb.education_references.universities.fields.address'))
                ->rows(2)
                ->maxLength(255)
                ->columnSpanFull(),
            TextInput::make('phone')
                ->label(__('spmb.education_references.universities.fields.phone'))
                ->tel()
                ->maxLength(50),
            Toggle::make('is_pmb_partner')
                ->label(__('spmb.education_references.universities.fields.is_pmb_partner'))
                ->default(false),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('code')
            ->columns([
                TextColumn::make('code')
                    ->label(__('spmb.education_references.universities.fields.code'))
                    ->weight(FontWeight::SemiBold)
                    ->searchable()
                    ->sortable(),
                TextColumn::make('name')
                    ->label(__('spmb.education_references.universities.fields.name'))
                    ->searchable()
                    ->sortable()
                    ->wrap(),
                TextColumn::make('address')
                    ->label(__('spmb.education_references.universities.fields.address'))
                    ->placeholder('-')
                    ->searchable()
                    ->wrap(),
                TextColumn::make('phone')
                    ->label(__('spmb.education_references.universities.fields.phone'))
                    ->placeholder('-')
                    ->searchable(),
                IconColumn::make('is_pmb_partner')
                    ->label(__('spmb.education_references.universities.fields.is_pmb_partner'))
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
            'index' => ManageUniversities::route('/'),
        ];
    }
}
