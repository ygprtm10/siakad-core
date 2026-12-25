<?php

namespace App\Filament\Academic\Resources\CurriculumYears\Pages;

use App\Filament\Academic\Resources\CurriculumYears\CurriculumYearResource;
use App\Models\Academic\UniversityCpl;
use App\Models\Reference\RefCurriculumYear;
use App\Services\Academic\CurriculumYearService;
use App\Services\Academic\OutcomeManagementService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rule;
use InvalidArgumentException;

/**
 * Record Sub-Navigation Page 2: CPL Umum ({record}/cpl-umum) inside CurriculumYearResource.
 *
 * Manages University-level (faculty_id = null) and Faculty-level (faculty_id != null)
 * General Learning Outcomes (university_cpls) scoped to the selected Tahun Kurikulum,
 * syncing live with Manajemen Capaian > Manajemen CPL.
 */
class ManageCurriculumGeneralCpls extends Page implements HasTable
{
    use InteractsWithRecord;
    use InteractsWithTable;

    protected static string $resource = CurriculumYearResource::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCheckBadge;

    protected string $view = 'filament.academic.pages.curriculum-years.manage-curriculum-general-cpls';

    public static function getNavigationLabel(): string
    {
        return __('academic.curriculum_management.curriculum_years.sub_navigation.general_cpls');
    }

    public function getTitle(): string|Htmlable
    {
        return __('academic.curriculum_management.curriculum_years.general_cpls.title');
    }

    public function getBreadcrumb(): string
    {
        return __('academic.curriculum_management.curriculum_years.sub_navigation.general_cpls');
    }

    /**
     * Authorize access using the parent CurriculumYearResource view policy.
     *
     * @param  array<string, mixed>  $parameters
     */
    public static function canAccess(array $parameters = []): bool
    {
        $record = $parameters['record'] ?? null;

        if (! $record instanceof RefCurriculumYear) {
            return false;
        }

        return CurriculumYearResource::canView($record);
    }

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);
        $this->mountCanAuthorizeAccess();

        if ($this->record instanceof RefCurriculumYear) {
            $this->record->loadMissing('effectiveAcademicPeriod');
        }
    }

    /**
     * Prepare logic-free Tahun Kurikulum Summary Strip payload for Blade rendering.
     *
     * @return array<string, mixed>
     */
    public function getSummaryStripData(): array
    {
        /** @var RefCurriculumYear $curriculumYear */
        $curriculumYear = $this->record;

        return app(CurriculumYearService::class)->buildSummaryStripData($curriculumYear);
    }

    /**
     * Register all header actions unconditionally so Filament's cachedHeaderActions
     * evaluates dynamic visibility cleanly.
     *
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        /** @var RefCurriculumYear $curriculumYear */
        $curriculumYear = $this->record;

        return [
            Action::make('backToList')
                ->label(__('academic.curriculum_management.curriculum_years.actions.back_to_list'))
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->color('gray')
                ->url(static fn (): string => CurriculumYearResource::getUrl('index')),

            Action::make('createGeneralCpl')
                ->label(__('academic.curriculum_management.curriculum_years.general_cpls.actions.add_data'))
                ->icon(Heroicon::OutlinedPlus)
                ->color('success')
                ->visible(static fn (): bool => CurriculumYearResource::canManageGeneralCpls())
                ->modalHeading(__('academic.curriculum_management.curriculum_years.general_cpls.modals.create_heading'))
                ->modalSubmitActionLabel(__('academic.curriculum_management.curriculum_years.actions.save'))
                ->modalSubmitAction(static fn (Action $action): Action => $action->color('success'))
                ->modalCancelActionLabel(__('academic.curriculum_management.curriculum_years.actions.cancel'))
                ->modalCancelAction(static fn (Action $action): Action => $action->color('warning'))
                ->schema($this->buildGeneralCplFormSchema($curriculumYear, null))
                ->action(function (array $data, CurriculumYearService $service) use ($curriculumYear): void {
                    abort_unless(CurriculumYearResource::canManageGeneralCpls(), 403);

                    try {
                        $service->createGeneralCpl($curriculumYear, $data);
                    } catch (InvalidArgumentException $exception) {
                        Notification::make()
                            ->danger()
                            ->title($exception->getMessage())
                            ->send();

                        return;
                    }

                    $this->resetTable();

                    Notification::make()
                        ->success()
                        ->title(__('academic.curriculum_management.curriculum_years.general_cpls.notifications.created'))
                        ->send();
                }),
        ];
    }

    /**
     * Native Filament 5 table listing University-level and Faculty-level CPL Umum
     * scoped to the active Tahun Kurikulum.
     */
    public function table(Table $table): Table
    {
        /** @var RefCurriculumYear $curriculumYear */
        $curriculumYear = $this->record;
        $categories = OutcomeManagementService::cplCategories();

        return $table
            ->query(
                UniversityCpl::query()
                    ->with('faculty')
                    ->where('curriculum_year', (string) $curriculumYear->year),
            )
            ->defaultSort('code', 'asc')
            ->columns([
                TextColumn::make('code')
                    ->label(__('academic.curriculum_management.curriculum_years.general_cpls.columns.code'))
                    ->weight(FontWeight::SemiBold)
                    ->sortable()
                    ->searchable(),

                TextColumn::make('description_id')
                    ->label(__('academic.curriculum_management.curriculum_years.general_cpls.columns.description'))
                    ->wrap()
                    ->searchable(['description_id', 'description_en'])
                    ->description(static fn (UniversityCpl $record): ?string => filled($record->description_en)
                        ? (string) $record->description_en
                        : null),

                TextColumn::make('formatted_target_score')
                    ->label(__('academic.curriculum_management.curriculum_years.general_cpls.columns.target_score'))
                    ->alignEnd()
                    ->sortable(
                        query: static fn (Builder $query, string $direction): Builder => $query
                            ->orderBy('target_score', $direction),
                    ),

                TextColumn::make('category')
                    ->label(__('academic.curriculum_management.curriculum_years.general_cpls.columns.category'))
                    ->formatStateUsing(static fn (?string $state): string => filled($state)
                        ? ($categories[$state] ?? (string) $state)
                        : '')
                    ->placeholder('')
                    ->wrap(),

                TextColumn::make('level_label')
                    ->label(__('academic.curriculum_management.curriculum_years.general_cpls.columns.level'))
                    ->wrap(),
            ])
            ->recordActions([
                Action::make('edit')
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->label(__('academic.curriculum_management.curriculum_years.actions.edit'))
                    ->tooltip(__('academic.curriculum_management.curriculum_years.actions.edit'))
                    ->icon(Heroicon::OutlinedPencilSquare)
                    ->color('warning')
                    ->visible(static fn (): bool => CurriculumYearResource::canManageGeneralCpls())
                    ->modalHeading(__('academic.curriculum_management.curriculum_years.general_cpls.modals.edit_heading'))
                    ->modalSubmitActionLabel(__('academic.curriculum_management.curriculum_years.actions.save'))
                    ->modalSubmitAction(static fn (Action $action): Action => $action->color('success'))
                    ->modalCancelActionLabel(__('academic.curriculum_management.curriculum_years.actions.cancel'))
                    ->modalCancelAction(static fn (Action $action): Action => $action->color('warning'))
                    ->fillForm(static fn (UniversityCpl $record): array => [
                        'code' => (string) $record->code,
                        'level_key' => app(CurriculumYearService::class)->resolveLevelKey($record->faculty_id),
                        'category' => $record->category,
                        'target_score' => number_format((float) $record->target_score, 2, '.', ''),
                        'description_id' => (string) $record->description_id,
                        'description_en' => $record->description_en,
                    ])
                    ->schema(fn (UniversityCpl $record): array => $this->buildGeneralCplFormSchema($curriculumYear, (int) $record->getKey()))
                    ->action(function (UniversityCpl $record, array $data, CurriculumYearService $service): void {
                        abort_unless(CurriculumYearResource::canManageGeneralCpls(), 403);

                        try {
                            $service->updateGeneralCpl($record, $data);
                        } catch (InvalidArgumentException $exception) {
                            Notification::make()
                                ->danger()
                                ->title($exception->getMessage())
                                ->send();

                            return;
                        }

                        Notification::make()
                            ->success()
                            ->title(__('academic.curriculum_management.curriculum_years.general_cpls.notifications.updated'))
                            ->send();
                    }),

                DeleteAction::make()
                    ->icon(Heroicon::OutlinedTrash)
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->label(__('academic.curriculum_management.curriculum_years.actions.delete'))
                    ->tooltip(__('academic.curriculum_management.curriculum_years.actions.delete'))
                    ->color('danger')
                    ->visible(static fn (): bool => CurriculumYearResource::canManageGeneralCpls())
                    ->modalHeading(__('academic.curriculum_management.curriculum_years.general_cpls.modals.delete_heading'))
                    ->modalDescription(__('academic.curriculum_management.curriculum_years.general_cpls.modals.delete_description'))
                    ->modalSubmitActionLabel(__('academic.curriculum_management.curriculum_years.actions.delete'))
                    ->using(static function (UniversityCpl $record, CurriculumYearService $service): bool {
                        $service->deleteGeneralCpl($record);

                        return true;
                    })
                    ->successNotificationTitle(__('academic.curriculum_management.curriculum_years.general_cpls.notifications.deleted')),
            ])
            ->emptyStateHeading(__('academic.curriculum_management.curriculum_years.general_cpls.empty.heading'))
            ->emptyStateDescription(__('academic.curriculum_management.curriculum_years.general_cpls.empty.description'));
    }

    /**
     * Build the modal form schema for creating or editing a CPL Umum record.
     *
     * @return array<int, TextInput|Select|Textarea>
     */
    private function buildGeneralCplFormSchema(RefCurriculumYear $curriculumYear, ?int $ignoreId): array
    {
        $uniqueRule = Rule::unique('university_cpls', 'code')
            ->where('curriculum_year', (string) $curriculumYear->year);

        if ($ignoreId !== null) {
            $uniqueRule->ignore($ignoreId);
        }

        return [
            TextInput::make('code')
                ->label(__('academic.curriculum_management.curriculum_years.general_cpls.fields.code'))
                ->maxLength(30)
                ->required()
                ->rule($uniqueRule),

            Select::make('level_key')
                ->label(__('academic.curriculum_management.curriculum_years.general_cpls.fields.level'))
                ->options(static fn (): array => app(CurriculumYearService::class)->getCplLevelOptions())
                ->default(CurriculumYearService::CPL_LEVEL_UNIVERSITY)
                ->searchable()
                ->native(false)
                ->required(),

            Select::make('category')
                ->label(__('academic.curriculum_management.curriculum_years.general_cpls.fields.category'))
                ->options(OutcomeManagementService::cplCategories())
                ->placeholder(__('academic.curriculum_management.curriculum_years.general_cpls.placeholders.category'))
                ->native(false)
                ->nullable(),

            TextInput::make('target_score')
                ->label(__('academic.curriculum_management.curriculum_years.general_cpls.fields.target_score'))
                ->numeric()
                ->minValue(0)
                ->maxValue(100)
                ->step('0.01')
                ->default('70.00')
                ->required(),

            Textarea::make('description_id')
                ->label(__('academic.curriculum_management.curriculum_years.general_cpls.fields.description_id'))
                ->rows(3)
                ->required(),

            Textarea::make('description_en')
                ->label(__('academic.curriculum_management.curriculum_years.general_cpls.fields.description_en'))
                ->rows(3)
                ->nullable(),
        ];
    }
}
