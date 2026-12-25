<?php

namespace App\Filament\Academic\Resources\ThesisProposalGradeCompositions;

use App\Enums\UserRole;
use App\Filament\Academic\Resources\LectureClasses\LectureClassResource;
use App\Filament\Academic\Resources\ThesisProposalGradeCompositions\Pages\ListThesisProposalGradeCompositions;
use App\Models\Academic\ThesisProposalGradeComponent;
use App\Models\Academic\ThesisProposalGradeElement;
use App\Models\User;
use App\Services\Academic\ThesisProposalGradingAndRulesService;
use BackedEnum;
use Closure;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

/**
 * Native Filament 5 resource for SIM Akademik
 * Perkuliahan > Proposal Tugas Akhir > Komposisi Nilai (slug: ms-proporsinilaiajuta).
 *
 * Scoped by Jenjang (ref_education_levels, default S1 - Strata 1), enforces total weight <= 100.00%,
 * and syncs directly with thesis_proposal_grade_components so Nilai Ujian & Nilai Akhir reflect updates live.
 */
class ThesisProposalGradeCompositionResource extends Resource
{
    protected static ?string $model = ThesisProposalGradeComponent::class;

    protected static ?string $slug = 'ms-proporsinilaiajuta';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartPie;

    protected static ?int $navigationSort = 5;

    protected static ?string $recordTitleAttribute = 'name';

    public static function getNavigationGroup(): ?string
    {
        return __('academic.nav_groups.perkuliahan');
    }

    public static function getNavigationParentItem(): ?string
    {
        return 'academic.perkuliahan.proposal_tugas_akhir';
    }

    public static function getNavigationLabel(): string
    {
        return __('academic.thesis_proposals.grade_compositions.nav_label');
    }

    public static function getModelLabel(): string
    {
        return __('academic.thesis_proposals.grade_compositions.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('academic.thesis_proposals.grade_compositions.plural_label');
    }

    public static function canViewAny(): bool
    {
        $user = Auth::user();

        return $user instanceof User
            && $user->is_active
            && ! $user->isExpired()
            && (
                LectureClassResource::canViewAny()
                || $user->hasAnyRole(UserRole::academicStaffRoles())
            );
    }

    public static function canCreate(): bool
    {
        return self::canManage();
    }

    public static function canEdit(Model $record): bool
    {
        return self::canManage();
    }

    public static function canDelete(Model $record): bool
    {
        return self::canManage();
    }

    public static function canManage(): bool
    {
        $user = Auth::user();

        return $user instanceof User
            && $user->is_active
            && ! $user->isExpired()
            && (
                LectureClassResource::canCreate()
                || $user->hasAnyRole(UserRole::academicStaffRoles())
            );
    }

    /**
     * Build the modal form fields for adding/editing a grade composition row for a specific Jenjang.
     *
     * @return list<\Filament\Schemas\Components\Component>
     */
    public static function compositionFormComponents(?int $educationLevelId, ?int $ignoreComponentId = null, ?int $includeElementId = null): array
    {
        return [
            Select::make('thesis_proposal_grade_element_id')
                ->label(__('academic.thesis_proposals.grade_compositions.fields.element'))
                ->placeholder(__('academic.thesis_proposals.grade_compositions.placeholders.select_element'))
                ->options(static fn (): array => app(ThesisProposalGradingAndRulesService::class)->getAvailableGradeElementOptions(
                    educationLevelId: $educationLevelId,
                    includeElementId: $includeElementId,
                ))
                ->searchable()
                ->native(false)
                ->required(),

            TextInput::make('weight')
                ->label(__('academic.thesis_proposals.grade_compositions.fields.weight'))
                ->numeric()
                ->minValue(0.01)
                ->maxValue(100)
                ->step('0.01')
                ->suffix('%')
                ->required()
                ->rule(static function () use ($educationLevelId, $ignoreComponentId): Closure {
                    return static function (string $attribute, mixed $value, Closure $fail) use ($educationLevelId, $ignoreComponentId): void {
                        if ($educationLevelId === null || $educationLevelId <= 0) {
                            $fail(__('academic.thesis_proposals.grade_compositions.validation.education_level_required'));

                            return;
                        }

                        $service = app(ThesisProposalGradingAndRulesService::class);
                        $parsed = $service->parseNullableScore($value) ?? 0.0;
                        $existingTotal = $service->resolveEducationLevelWeightTotal($educationLevelId, $ignoreComponentId);
                        $projectedTotal = round($existingTotal + $parsed, 2);

                        if ($projectedTotal > 100.00) {
                            $remaining = max(0.0, round(100.00 - $existingTotal, 2));

                            $fail(__('academic.thesis_proposals.grade_compositions.validation.max_total_exceeded', [
                                'total' => $service->formatPercentIndonesian($projectedTotal),
                                'remaining' => $service->formatPercentIndonesian($remaining),
                            ]));
                        }
                    };
                }),
        ];
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order', 'asc')
            ->paginated(false)
            ->searchPlaceholder(__('academic.thesis_proposals.grade_compositions.search_placeholder'))
            ->recordActionsColumnLabel(__('academic.thesis_proposals.grade_compositions.columns.actions'))
            ->columns([
                TextColumn::make('name')
                    ->label(__('academic.thesis_proposals.grade_compositions.columns.element'))
                    ->searchable()
                    ->wrap(),

                TextColumn::make('weight')
                    ->label(__('academic.thesis_proposals.grade_compositions.columns.weight'))
                    ->alignEnd()
                    ->formatStateUsing(static fn (mixed $state): string => app(ThesisProposalGradingAndRulesService::class)->formatPercentIndonesian((float) ($state ?? 0)))
                    ->summarize(
                        Sum::make()
                            ->label(__('academic.thesis_proposals.grade_compositions.columns.total'))
                            ->formatStateUsing(static fn (mixed $state): string => app(ThesisProposalGradingAndRulesService::class)->formatPercentIndonesian((float) ($state ?? 0))),
                    )
                    ->wrap(false)
                    ->extraAttributes(['style' => 'white-space: nowrap; font-variant-numeric: tabular-nums;']),
            ])
            ->filters([
                SelectFilter::make('education_level_id')
                    ->label(__('academic.thesis_proposals.grade_compositions.filters.education_level'))
                    ->options(static fn (): array => app(ThesisProposalGradingAndRulesService::class)->getEducationLevelOptions())
                    ->default(static fn (): ?int => app(ThesisProposalGradingAndRulesService::class)->resolveDefaultEducationLevelId())
                    ->searchable()
                    ->native(false)
                    ->selectablePlaceholder(false)
                    ->query(static function (Builder $query, array $data): Builder {
                        $levelId = is_numeric($data['value'] ?? null)
                            ? (int) $data['value']
                            : app(ThesisProposalGradingAndRulesService::class)->resolveDefaultEducationLevelId();

                        if ($levelId === null || $levelId <= 0) {
                            return $query->whereRaw('1 = 0');
                        }

                        return $query
                            ->where('education_level_id', $levelId)
                            ->where('is_active', true);
                    }),
            ], layout: FiltersLayout::AboveContent)
            ->filtersFormColumns(1)
            ->recordActions([
                EditAction::make()
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->tooltip(__('academic.thesis_proposals.grade_compositions.actions.edit'))
                    ->label(__('academic.thesis_proposals.grade_compositions.actions.edit'))
                    ->icon(Heroicon::OutlinedPencilSquare)
                    ->color('warning')
                    ->modalHeading(__('academic.thesis_proposals.grade_compositions.modals.edit_heading'))
                    ->modalWidth('md')
                    ->schema(static fn (ThesisProposalGradeComponent $record): array => self::compositionFormComponents(
                        educationLevelId: $record->education_level_id !== null ? (int) $record->education_level_id : app(ThesisProposalGradingAndRulesService::class)->resolveDefaultEducationLevelId(),
                        ignoreComponentId: (int) $record->getKey(),
                        includeElementId: $record->thesis_proposal_grade_element_id !== null ? (int) $record->thesis_proposal_grade_element_id : null,
                    ))
                    ->mutateDataUsing(static function (array $data): array {
                        $elementId = is_numeric($data['thesis_proposal_grade_element_id'] ?? null)
                            ? (int) $data['thesis_proposal_grade_element_id']
                            : 0;

                        if ($elementId > 0) {
                            /** @var ThesisProposalGradeElement|null $element */
                            $element = ThesisProposalGradeElement::query()->find($elementId);
                            if ($element instanceof ThesisProposalGradeElement) {
                                $data['code'] = (string) $element->code;
                                $data['name'] = (string) $element->name;
                            }
                        }

                        $data['weight'] = round((float) ($data['weight'] ?? 0), 2);

                        return $data;
                    })
                    ->after(static function (ThesisProposalGradeComponent $record): void {
                        app(ThesisProposalGradingAndRulesService::class)
                            ->recalculateProposalScoresForEducationLevel($record->education_level_id);
                    })
                    ->successNotificationTitle(__('academic.thesis_proposals.grade_compositions.notifications.updated')),

                DeleteAction::make()
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->tooltip(__('academic.thesis_proposals.grade_compositions.actions.delete'))
                    ->label(__('academic.thesis_proposals.grade_compositions.actions.delete'))
                    ->icon(Heroicon::OutlinedTrash)
                    ->color('danger')
                    ->requiresConfirmation()
                    ->modalHeading(__('academic.thesis_proposals.grade_compositions.modals.delete_heading'))
                    ->modalDescription(__('academic.thesis_proposals.grade_compositions.modals.delete_description'))
                    ->using(static function (ThesisProposalGradeComponent $record): bool {
                        $educationLevelId = $record->education_level_id;
                        $deleted = (bool) $record->delete();

                        if ($deleted) {
                            app(ThesisProposalGradingAndRulesService::class)
                                ->recalculateProposalScoresForEducationLevel($educationLevelId);
                        }

                        return $deleted;
                    })
                    ->successNotificationTitle(__('academic.thesis_proposals.grade_compositions.notifications.deleted')),
            ])
            ->emptyStateHeading(__('academic.thesis_proposals.grade_compositions.empty_table'));
    }

    public static function getPages(): array
    {
        return [
            'index' => ListThesisProposalGradeCompositions::route('/'),
        ];
    }
}
