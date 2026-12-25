<?php

namespace App\Filament\Academic\Resources\EvaluationTemplates;

use App\Enums\UserRole;
use App\Filament\Academic\Resources\EvaluationTemplates\Pages\CreateEvaluationTemplate;
use App\Filament\Academic\Resources\EvaluationTemplates\Pages\EditEvaluationTemplate;
use App\Filament\Academic\Resources\EvaluationTemplates\Pages\ListEvaluationTemplates;
use App\Filament\Academic\Resources\EvaluationTemplates\Pages\ViewEvaluationTemplate;
use App\Models\Academic\EvaluationTemplate;
use App\Models\User;
use App\Services\Academic\CourseEvaluationService;
use App\Services\Academic\EvaluationTemplateService;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\View as SchemaView;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rules\Unique;

/**
 * Native Filament 5 resource for SIM Akademik Perkuliahan > Manajemen Kurikulum > Template Evaluasi
 * (SEVIMA list_tplevaluasi). Nested directly in the main left sidebar using $navigationParentItem
 * without a Filament Cluster so full table width is preserved.
 */
class EvaluationTemplateResource extends Resource
{
    protected static ?string $model = EvaluationTemplate::class;

    protected static ?string $slug = 'list-tplevaluasi';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentCheck;

    protected static ?int $navigationSort = 3;

    protected static ?string $recordTitleAttribute = 'curriculum_year';

    public static function getNavigationGroup(): ?string
    {
        return __('academic.nav_groups.perkuliahan');
    }

    public static function getNavigationParentItem(): ?string
    {
        return __('academic.curriculum_management.cluster_label');
    }

    public static function getNavigationLabel(): string
    {
        return __('academic.curriculum_management.evaluation_templates.navigation_label');
    }

    public static function getModelLabel(): string
    {
        return __('academic.curriculum_management.evaluation_templates.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('academic.curriculum_management.evaluation_templates.plural_label');
    }

    /**
     * Determine whether the authenticated user may create, edit, copy, or delete evaluation templates.
     */
    public static function canManageTemplates(): bool
    {
        $user = Auth::user();

        if (! $user instanceof User || ! $user->is_active || $user->isExpired()) {
            return false;
        }

        return $user->hasRole(UserRole::SuperAdmin->value)
            || $user->can('Update:EvaluationTemplate')
            || $user->can('Create:EvaluationTemplate')
            || $user->can('Update:Curriculum')
            || $user->can('Create:Curriculum')
            || $user->hasAnyRole([
                UserRole::AcademicAdmin->value,
                UserRole::FacultyAdmin->value,
            ]);
    }

    /**
     * Build the Create & Edit form schema with metadata header and nested Komponen Evaluasi Repeater.
     */
    public static function form(Schema $schema): Schema
    {
        $gradeElementOptions = static fn (): array => app(EvaluationTemplateService::class)->getGradeElementOptions();
        $evaluationTypeOptions = CourseEvaluationService::evaluationTypeSelectOptions();
        $passingOptions = [
            '0' => __('academic.curriculum_management.evaluation_templates.passing.optional'),
            '1' => __('academic.curriculum_management.evaluation_templates.passing.required'),
        ];

        $hasSubComponents = static fn (Get $get): bool => is_array($get('sub_components')) && count($get('sub_components')) > 0;

        return $schema
            ->columns(1)
            ->components([
                // Create Mode Metadata Header (2-column editable grid)
                Section::make(__('academic.curriculum_management.evaluation_templates.sections.metadata'))
                    ->columns(2)
                    ->visible(static fn (string $operation): bool => $operation === 'create')
                    ->schema([
                        Select::make('curriculum_year')
                            ->label(__('academic.curriculum_management.evaluation_templates.fields.curriculum_year'))
                            ->options(static fn (): array => app(EvaluationTemplateService::class)->getCurriculumYearOptions())
                            ->placeholder(__('academic.curriculum_management.evaluation_templates.placeholders.select_curriculum_year'))
                            ->default('2026')
                            ->searchable()
                            ->native(false)
                            ->live()
                            ->required(),

                        Select::make('course_type_id')
                            ->label(__('academic.curriculum_management.evaluation_templates.fields.course_type'))
                            ->options(static fn (): array => app(EvaluationTemplateService::class)->getCourseTypeOptions())
                            ->placeholder(__('academic.curriculum_management.evaluation_templates.placeholders.select_course_type'))
                            ->searchable()
                            ->native(false)
                            ->live()
                            ->required(),

                        Select::make('study_program_id')
                            ->label(__('academic.curriculum_management.evaluation_templates.fields.study_program'))
                            ->options(static fn (): array => app(EvaluationTemplateService::class)->getStudyProgramOptions())
                            ->placeholder(__('academic.curriculum_management.evaluation_templates.placeholders.select_study_program'))
                            ->searchable()
                            ->preload()
                            ->native(false)
                            ->required()
                            ->unique(
                                table: EvaluationTemplate::class,
                                column: 'study_program_id',
                                ignoreRecord: true,
                                modifyRuleUsing: static fn (Unique $rule, Get $get): Unique => $rule
                                    ->where('curriculum_year', trim((string) ($get('curriculum_year') ?: '')))
                                    ->where('course_type_id', (int) ($get('course_type_id') ?: 0)),
                            )
                            ->validationMessages([
                                'unique' => __('academic.curriculum_management.evaluation_templates.validation.duplicate_scope'),
                            ])
                            ->columnSpanFull(),
                    ]),

                // Edit Mode Read-Only Metadata Strip
                SchemaView::make('filament.academic.components.evaluation-template-summary-strip')
                    ->visible(static fn (string $operation): bool => $operation === 'edit')
                    ->viewData(static fn (?EvaluationTemplate $record): array => $record instanceof EvaluationTemplate
                        ? app(EvaluationTemplateService::class)->buildSummaryStripData($record)
                        : [
                            'labels' => [
                                'curriculum_year' => __('academic.curriculum_management.evaluation_templates.fields.curriculum_year'),
                                'study_program' => __('academic.curriculum_management.evaluation_templates.fields.study_program'),
                                'course_type' => __('academic.curriculum_management.evaluation_templates.fields.course_type'),
                            ],
                            'summary' => [
                                'curriculum_year' => '-',
                                'study_program' => '-',
                                'course_type' => '-',
                            ],
                        ]),

                // Section: Komponen Evaluasi (Nested Repeater with Sub-Method 100% Rule)
                Section::make(__('academic.curriculum_management.evaluation_templates.sections.components'))
                    ->schema([
                        Repeater::make('components')
                            ->hiddenLabel()
                            ->addActionLabel(__('academic.curriculum_management.evaluation_templates.actions.add_component'))
                            ->reorderableWithButtons()
                            ->defaultItems(1)
                            ->live()
                            ->columns(12)
                            ->schema([
                                Select::make('grade_element_id')
                                    ->label(__('academic.curriculum_management.evaluation_templates.fields.method'))
                                    ->options($gradeElementOptions)
                                    ->placeholder(__('academic.curriculum_management.evaluation_templates.placeholders.select_method'))
                                    ->searchable()
                                    ->preload()
                                    ->native(false)
                                    ->required()
                                    ->columnSpan(4),

                                Select::make('evaluation_type_code')
                                    ->label(__('academic.curriculum_management.evaluation_templates.fields.evaluation_type'))
                                    ->options($evaluationTypeOptions)
                                    ->placeholder(__('academic.curriculum_management.evaluation_templates.placeholders.select_evaluation_type'))
                                    ->native(false)
                                    ->hidden($hasSubComponents)
                                    ->required(static fn (Get $get): bool => ! $hasSubComponents($get))
                                    ->columnSpan(4),

                                TextInput::make('weight')
                                    ->label(__('academic.curriculum_management.evaluation_templates.fields.weight'))
                                    ->numeric()
                                    ->minValue(0)
                                    ->maxValue(100)
                                    ->step('0.01')
                                    ->suffix('%')
                                    ->live(onBlur: true)
                                    ->required()
                                    ->columnSpan(2),

                                Select::make('is_passing_requirement')
                                    ->label(__('academic.curriculum_management.evaluation_templates.fields.passing_requirement'))
                                    ->options($passingOptions)
                                    ->default('0')
                                    ->native(false)
                                    ->hidden($hasSubComponents)
                                    ->required(static fn (Get $get): bool => ! $hasSubComponents($get))
                                    ->columnSpan(2),

                                Repeater::make('sub_components')
                                    ->label(__('academic.curriculum_management.evaluation_templates.fields.sub_methods'))
                                    ->addActionLabel(__('academic.curriculum_management.evaluation_templates.actions.add_sub_method'))
                                    ->defaultItems(0)
                                    ->collapsible()
                                    ->live()
                                    ->columnSpanFull()
                                    ->columns(12)
                                    ->schema([
                                        Select::make('grade_element_id')
                                            ->label(__('academic.curriculum_management.evaluation_templates.fields.method'))
                                            ->options($gradeElementOptions)
                                            ->placeholder(__('academic.curriculum_management.evaluation_templates.placeholders.select_method'))
                                            ->searchable()
                                            ->preload()
                                            ->native(false)
                                            ->required()
                                            ->columnSpan(4),

                                        Select::make('evaluation_type_code')
                                            ->label(__('academic.curriculum_management.evaluation_templates.fields.evaluation_type'))
                                            ->options($evaluationTypeOptions)
                                            ->placeholder(__('academic.curriculum_management.evaluation_templates.placeholders.select_evaluation_type'))
                                            ->native(false)
                                            ->required()
                                            ->columnSpan(4),

                                        TextInput::make('weight')
                                            ->label(__('academic.curriculum_management.evaluation_templates.fields.weight'))
                                            ->numeric()
                                            ->minValue(0)
                                            ->maxValue(100)
                                            ->step('0.01')
                                            ->suffix('%')
                                            ->live(onBlur: true)
                                            ->required()
                                            ->columnSpan(2),

                                        Select::make('is_passing_requirement')
                                            ->label(__('academic.curriculum_management.evaluation_templates.fields.passing_requirement'))
                                            ->options($passingOptions)
                                            ->default('0')
                                            ->native(false)
                                            ->required()
                                            ->columnSpan(2),
                                    ]),

                                // Live reactive Total Sub Metode Evaluasi indicator (100% of parent)
                                SchemaView::make('filament.academic.components.evaluation-template-weight-indicator')
                                    ->columnSpanFull()
                                    ->visible($hasSubComponents)
                                    ->viewData(static function (Get $get): array {
                                        $service = app(EvaluationTemplateService::class);
                                        $subItems = is_array($get('sub_components')) ? $get('sub_components') : [];

                                        return $service->buildWeightIndicatorData(
                                            label: __('academic.curriculum_management.evaluation_templates.labels.total_sub_methods'),
                                            total: $service->calculateSubComponentsTotalWeight($subItems),
                                        );
                                    }),
                            ]),

                        // Live reactive Total Persentase Komponen Evaluasi footer (100% total)
                        SchemaView::make('filament.academic.components.evaluation-template-weight-indicator')
                            ->viewData(static function (Get $get): array {
                                $service = app(EvaluationTemplateService::class);
                                $items = is_array($get('components')) ? $get('components') : [];

                                return $service->buildWeightIndicatorData(
                                    label: __('academic.curriculum_management.evaluation_templates.labels.total_components'),
                                    total: $service->calculateTopLevelTotalWeight($items),
                                );
                            }),

                        Callout::make(__('academic.curriculum_management.evaluation_templates.notes.label'))
                            ->info()
                            ->description(__('academic.curriculum_management.evaluation_templates.notes.passing_requirement')),
                    ]),
            ]);
    }

    /**
     * Build the Template Evaluasi list table with 3 top filters, bulk Hapus, and View/Delete row actions.
     */
    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(static fn (Builder $query): Builder => $query
                ->with(['studyProgram', 'courseType'])
                ->select('evaluation_templates.*')
                ->selectSub(
                    DB::table('ref_study_programs')
                        ->select('code')
                        ->whereColumn('ref_study_programs.id', 'evaluation_templates.study_program_id')
                        ->limit(1),
                    'study_program_code_sort',
                )
                ->selectSub(
                    DB::table('ref_study_programs')
                        ->select('name')
                        ->whereColumn('ref_study_programs.id', 'evaluation_templates.study_program_id')
                        ->limit(1),
                    'study_program_name_sort',
                )
                ->selectSub(
                    DB::table('ref_course_types')
                        ->select('name')
                        ->whereColumn('ref_course_types.id', 'evaluation_templates.course_type_id')
                        ->limit(1),
                    'course_type_name_sort',
                ))
            ->defaultSort(static fn (Builder $query): Builder => $query
                ->orderByDesc('evaluation_templates.curriculum_year')
                ->orderBy('study_program_code_sort'))
            ->columns([
                TextColumn::make('curriculum_year')
                    ->label(__('academic.curriculum_management.evaluation_templates.columns.curriculum_year'))
                    ->weight(FontWeight::SemiBold)
                    ->searchable()
                    ->sortable(),

                TextColumn::make('studyProgram.code')
                    ->label(__('academic.curriculum_management.evaluation_templates.columns.program_code'))
                    ->weight(FontWeight::SemiBold)
                    ->searchable(
                        query: static fn (Builder $query, string $search): Builder => $query->whereHas(
                            'studyProgram',
                            static fn (Builder $programQuery): Builder => $programQuery
                                ->withoutUnitScope()
                                ->where('code', 'like', '%'.$search.'%'),
                        ),
                    )
                    ->sortable(
                        query: static fn (Builder $query, string $direction): Builder => $query
                            ->orderBy('study_program_code_sort', $direction),
                    ),

                TextColumn::make('studyProgram.formatted_name')
                    ->label(__('academic.curriculum_management.evaluation_templates.columns.study_program'))
                    ->wrap()
                    ->searchable(
                        query: static fn (Builder $query, string $search): Builder => $query->whereHas(
                            'studyProgram',
                            static fn (Builder $programQuery): Builder => $programQuery
                                ->withoutUnitScope()
                                ->where('name', 'like', '%'.$search.'%')
                                ->orWhere('code', 'like', '%'.$search.'%')
                                ->orWhere('degree_level', 'like', '%'.$search.'%'),
                        ),
                    )
                    ->sortable(
                        query: static fn (Builder $query, string $direction): Builder => $query
                            ->orderBy('study_program_name_sort', $direction),
                    ),

                TextColumn::make('courseType.name')
                    ->label(__('academic.curriculum_management.evaluation_templates.columns.course_type'))
                    ->searchable(
                        query: static fn (Builder $query, string $search): Builder => $query->whereHas(
                            'courseType',
                            static fn (Builder $typeQuery): Builder => $typeQuery
                                ->where('name', 'like', '%'.$search.'%'),
                        ),
                    )
                    ->sortable(
                        query: static fn (Builder $query, string $direction): Builder => $query
                            ->orderBy('course_type_name_sort', $direction),
                    ),
            ])
            ->filters([
                SelectFilter::make('curriculum_year')
                    ->label(__('academic.curriculum_management.evaluation_templates.filters.curriculum_year'))
                    ->options(static fn (): array => app(EvaluationTemplateService::class)->getCurriculumYearOptions())
                    ->placeholder(__('academic.curriculum_management.evaluation_templates.placeholders.all_curriculum_years'))
                    ->searchable()
                    ->native(false),

                SelectFilter::make('course_type_id')
                    ->label(__('academic.curriculum_management.evaluation_templates.filters.course_type'))
                    ->options(static fn (): array => app(EvaluationTemplateService::class)->getCourseTypeOptions())
                    ->placeholder(__('academic.curriculum_management.evaluation_templates.placeholders.all_course_types'))
                    ->searchable()
                    ->native(false),

                SelectFilter::make('prodi_filter')
                    ->label(__('academic.curriculum_management.evaluation_templates.filters.study_program'))
                    ->options(static fn (): array => app(EvaluationTemplateService::class)->getProdiFilterOptions())
                    ->default(static fn (): ?string => app(EvaluationTemplateService::class)->resolveDefaultProdiFilterKey())
                    ->searchable()
                    ->native(false)
                    ->query(static function (Builder $query, array $data): Builder {
                        $unitFilterKey = is_string($data['value'] ?? null) ? $data['value'] : null;

                        return app(EvaluationTemplateService::class)->applyProdiFilter($query, $unitFilterKey);
                    }),
            ], layout: FiltersLayout::AboveContent)
            ->filtersFormColumns(2)
            ->recordActions([
                ViewAction::make()
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->label(__('academic.curriculum_management.evaluation_templates.actions.view'))
                    ->tooltip(__('academic.curriculum_management.evaluation_templates.actions.view'))
                    ->icon(Heroicon::OutlinedEye)
                    ->color('info'),

                DeleteAction::make()
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->label(__('academic.curriculum_management.evaluation_templates.actions.delete'))
                    ->tooltip(__('academic.curriculum_management.evaluation_templates.actions.delete'))
                    ->icon(Heroicon::OutlinedTrash)
                    ->color('danger'),
            ])
            ->toolbarActions([
                DeleteBulkAction::make()
                    ->label(__('academic.curriculum_management.evaluation_templates.actions.delete'))
                    ->color('danger'),
            ])
            ->emptyStateHeading(__('academic.curriculum_management.evaluation_templates.empty.table'));
    }

    public static function getPages(): array
    {
        return [
            'index' => ListEvaluationTemplates::route('/'),
            'create' => CreateEvaluationTemplate::route('/create'),
            'view' => ViewEvaluationTemplate::route('/{record}'),
            'edit' => EditEvaluationTemplate::route('/{record}/edit'),
        ];
    }
}
