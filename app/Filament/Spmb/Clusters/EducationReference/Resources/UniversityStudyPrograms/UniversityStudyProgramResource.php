<?php

namespace App\Filament\Spmb\Clusters\EducationReference\Resources\UniversityStudyPrograms;

use App\Filament\Spmb\Clusters\EducationReference\Resources\UniversityStudyPrograms\Pages\ManageUniversityStudyPrograms;
use App\Filament\Spmb\Clusters\EducationReferenceCluster;
use App\Models\Reference\RefUniversity;
use App\Models\Reference\RefUniversityStudyProgram;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\Indicator;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rules\Unique;

/**
 * Modal-driven master reference resource for University Study Programs (Prodi Perguruan Tinggi)
 * scoped by a fast searchable Perguruan Tinggi filter.
 */
class UniversityStudyProgramResource extends Resource
{
    protected static ?string $cluster = EducationReferenceCluster::class;

    protected static ?string $model = RefUniversityStudyProgram::class;

    protected static ?string $slug = 'university-study-programs';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBookOpen;

    protected static ?int $navigationSort = 4;

    protected static ?string $recordTitleAttribute = 'name';

    public static function getNavigationLabel(): string
    {
        return __('spmb.education_references.university_study_programs.navigation_label');
    }

    public static function getModelLabel(): string
    {
        return __('spmb.education_references.university_study_programs.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('spmb.education_references.university_study_programs.plural_label');
    }

    /**
     * Eager load university and education level to avoid N+1 queries.
     *
     * @return Builder<RefUniversityStudyProgram>
     */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(['university', 'educationLevel']);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('ref_university_id')
                ->label(__('spmb.education_references.university_study_programs.fields.ref_university_id'))
                ->placeholder(__('spmb.education_references.university_study_programs.placeholders.select_university'))
                ->options(static fn (): array => self::getInitialUniversityOptions())
                ->searchable()
                ->getSearchResultsUsing(static fn (string $search): array => self::searchUniversityOptions($search))
                ->getOptionLabelUsing(static fn (mixed $value): ?string => self::resolveUniversityOptionLabel($value))
                ->required()
                ->live()
                ->columnSpanFull(),
            TextInput::make('code')
                ->label(__('spmb.education_references.university_study_programs.fields.code'))
                ->required()
                ->maxLength(20)
                ->unique(
                    table: RefUniversityStudyProgram::class,
                    column: 'code',
                    ignoreRecord: true,
                    modifyRuleUsing: static fn (Unique $rule, Get $get): Unique => $rule->where(
                        'ref_university_id',
                        (int) $get('ref_university_id'),
                    ),
                ),
            TextInput::make('name')
                ->label(__('spmb.education_references.university_study_programs.fields.name'))
                ->required()
                ->maxLength(150),
            Select::make('ref_education_level_id')
                ->label(__('spmb.education_references.university_study_programs.fields.ref_education_level_id'))
                ->relationship(
                    'educationLevel',
                    'name',
                    modifyQueryUsing: static fn (Builder $query): Builder => $query->orderBy('sort_order'),
                )
                ->searchable()
                ->preload()
                ->nullable(),
            TextInput::make('phone')
                ->label(__('spmb.education_references.university_study_programs.fields.phone'))
                ->tel()
                ->maxLength(50),
            Textarea::make('address')
                ->label(__('spmb.education_references.university_study_programs.fields.address'))
                ->rows(2)
                ->maxLength(255)
                ->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('code')
            ->columns([
                TextColumn::make('code')
                    ->label(__('spmb.education_references.university_study_programs.fields.code'))
                    ->weight(FontWeight::SemiBold)
                    ->searchable()
                    ->sortable(),
                TextColumn::make('name')
                    ->label(__('spmb.education_references.university_study_programs.fields.name'))
                    ->searchable()
                    ->sortable()
                    ->wrap(),
                TextColumn::make('educationLevel.name')
                    ->label(__('spmb.education_references.university_study_programs.fields.ref_education_level_id'))
                    ->badge()
                    ->placeholder('-')
                    ->sortable(),
                TextColumn::make('address')
                    ->label(__('spmb.education_references.university_study_programs.fields.address'))
                    ->placeholder('-')
                    ->searchable()
                    ->wrap(),
                TextColumn::make('phone')
                    ->label(__('spmb.education_references.university_study_programs.fields.phone'))
                    ->placeholder('-')
                    ->searchable(),
            ])
            ->filters([
                SelectFilter::make('ref_university_id')
                    ->label(__('spmb.education_references.university_study_programs.filters.university'))
                    ->placeholder(__('spmb.education_references.university_study_programs.placeholders.select_university'))
                    ->options(static fn (): array => self::getInitialUniversityOptions())
                    ->searchable()
                    ->getSearchResultsUsing(static fn (string $search): array => self::searchUniversityOptions($search))
                    ->getOptionLabelUsing(static fn (mixed $value): ?string => self::resolveUniversityOptionLabel($value))
                    ->query(static function (Builder $query, array $data): Builder {
                        $universityId = $data['value'] ?? null;

                        if (! filled($universityId)) {
                            return $query->whereRaw('1 = 0');
                        }

                        return $query->where('ref_university_id', (int) $universityId);
                    })
                    ->indicateUsing(static function (array $data): array {
                        $label = self::resolveUniversityOptionLabel($data['value'] ?? null);

                        if (! filled($label)) {
                            return [];
                        }

                        return [
                            Indicator::make(sprintf(
                                '%s: %s',
                                __('spmb.education_references.university_study_programs.filters.university'),
                                $label,
                            )),
                        ];
                    }),
            ], layout: FiltersLayout::AboveContent)
            ->filtersFormColumns(2)
            ->deferFilters(false)
            ->emptyStateHeading(__('spmb.education_references.university_study_programs.empty_state.heading'))
            ->emptyStateDescription(__('spmb.education_references.university_study_programs.empty_state.description'))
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

    /**
     * Load a bounded initial batch of universities ordered by PDDikti code.
     *
     * @return array<int, string>
     */
    public static function getInitialUniversityOptions(): array
    {
        return RefUniversity::query()
            ->orderBy('code')
            ->limit(50)
            ->get()
            ->mapWithKeys(static fn (RefUniversity $university): array => [
                $university->getKey() => sprintf('%s - %s', $university->code, $university->name),
            ])
            ->all();
    }

    /**
     * Perform fast database-backed search across university codes and names.
     *
     * @return array<int, string>
     */
    public static function searchUniversityOptions(string $search): array
    {
        $term = trim($search);

        return RefUniversity::query()
            ->when(
                $term !== '',
                static fn (Builder $query): Builder => $query->where(static function (Builder $sub) use ($term): void {
                    $sub->where('code', 'like', "%{$term}%")
                        ->orWhere('name', 'like', "%{$term}%");
                }),
            )
            ->orderBy('code')
            ->limit(50)
            ->get()
            ->mapWithKeys(static fn (RefUniversity $university): array => [
                $university->getKey() => sprintf('%s - %s', $university->code, $university->name),
            ])
            ->all();
    }

    /**
     * Format the display label for a selected university primary key.
     */
    public static function resolveUniversityOptionLabel(mixed $value): ?string
    {
        if (! filled($value)) {
            return null;
        }

        $university = RefUniversity::query()->find((int) $value);

        return $university !== null
            ? sprintf('%s - %s', $university->code, $university->name)
            : null;
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageUniversityStudyPrograms::route('/'),
        ];
    }
}
