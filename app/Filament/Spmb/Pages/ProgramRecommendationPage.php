<?php

namespace App\Filament\Spmb\Pages;

use App\Enums\ProgramRecommendationStatus;
use App\Filament\Spmb\Concerns\HasSpmbSelectionFilters;
use App\Models\Admission\AdmissionApplicantChoice;
use App\Models\Reference\StudyProgram;
use App\Services\Admission\ProgramRecommendationService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * SEVIMA-style Rekomendasi Prodi page (list_kelulusan) under Kelulusan for managing
 * per-choice (PIL 1, 2, 3) admission recommendations, quota inspection, validation,
 * and graduation email notifications.
 */
class ProgramRecommendationPage extends Page implements HasTable
{
    use HasSpmbSelectionFilters;
    use InteractsWithTable;

    protected static ?string $slug = 'list-kelulusan';

    protected static ?int $navigationSort = 1;

    protected static string|BackedEnum|null $navigationIcon = null;

    protected string $view = 'filament.spmb.pages.program-recommendation-page';

    public static function getNavigationIcon(): string|BackedEnum|Htmlable|null
    {
        return null;
    }

    public static function getNavigationGroup(): ?string
    {
        return __('spmb.navigation.groups.graduation');
    }

    public static function getNavigationLabel(): string
    {
        return __('spmb.graduation.recommendations.navigation_label');
    }

    public function getTitle(): string|Htmlable
    {
        return __('spmb.graduation.recommendations.title');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('spmb.graduation.recommendations.subheading');
    }

    protected function getHeaderActions(): array
    {
        return [
            ActionGroup::make([
                Action::make('quota')
                    ->label(__('spmb.graduation.recommendations.actions.quota'))
                    ->icon(Heroicon::OutlinedChartBarSquare)
                    ->modalHeading(__('spmb.graduation.recommendations.quota_modal.heading'))
                    ->modalDescription(__('spmb.graduation.recommendations.quota_modal.description'))
                    ->modalWidth('4xl')
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel(__('spmb.graduation.common.close'))
                    ->modalContent(fn (): View => view('filament.spmb.components.program-quota-modal', [
                        'rows' => app(ProgramRecommendationService::class)->getQuotaSummary(
                            academicPeriodId: $this->resolveFilterInt('academic_period_id'),
                            refWaveId: $this->resolveFilterInt('ref_admission_wave_id'),
                            refTrackId: $this->resolveFilterInt('ref_admission_track_id'),
                            refLearningSystemId: $this->resolveFilterInt('ref_learning_system_id'),
                            studyProgramId: $this->resolveFilterInt('ref_study_program_id'),
                        ),
                    ])),
                Action::make('setAccepted')
                    ->label(__('spmb.graduation.recommendations.actions.set_accepted'))
                    ->icon(Heroicon::OutlinedCheckCircle)
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalHeading(__('spmb.graduation.recommendations.confirm.set_accepted_heading'))
                    ->modalDescription(__('spmb.graduation.recommendations.confirm.set_accepted_description'))
                    ->action(function (): void {
                        $targets = $this->resolveTargetChoices();
                        $count = app(ProgramRecommendationService::class)->setStatus(
                            $targets,
                            ProgramRecommendationStatus::Accepted,
                        );
                        $this->deselectAllTableRecords();

                        Notification::make()
                            ->title(__('spmb.graduation.recommendations.notifications.status_set', [
                                'count' => $count,
                                'status' => ProgramRecommendationStatus::Accepted->getLabel(),
                            ]))
                            ->success()
                            ->send();
                    }),
                Action::make('setRejected')
                    ->label(__('spmb.graduation.recommendations.actions.set_rejected'))
                    ->icon(Heroicon::OutlinedXCircle)
                    ->color('danger')
                    ->requiresConfirmation()
                    ->modalHeading(__('spmb.graduation.recommendations.confirm.set_rejected_heading'))
                    ->modalDescription(__('spmb.graduation.recommendations.confirm.set_rejected_description'))
                    ->action(function (): void {
                        $targets = $this->resolveTargetChoices();
                        $count = app(ProgramRecommendationService::class)->setStatus(
                            $targets,
                            ProgramRecommendationStatus::Rejected,
                        );
                        $this->deselectAllTableRecords();

                        Notification::make()
                            ->title(__('spmb.graduation.recommendations.notifications.status_set', [
                                'count' => $count,
                                'status' => ProgramRecommendationStatus::Rejected->getLabel(),
                            ]))
                            ->warning()
                            ->send();
                    }),
                Action::make('generateRecommendation')
                    ->label(__('spmb.graduation.recommendations.actions.generate'))
                    ->icon(Heroicon::OutlinedCalculator)
                    ->color('primary')
                    ->requiresConfirmation()
                    ->modalHeading(__('spmb.graduation.recommendations.confirm.generate_heading'))
                    ->modalDescription(__('spmb.graduation.recommendations.confirm.generate_description'))
                    ->action(function (): void {
                        $targets = $this->resolveTargetChoices();
                        $result = app(ProgramRecommendationService::class)->generateRecommendations($targets);
                        $this->deselectAllTableRecords();

                        Notification::make()
                            ->title(__('spmb.graduation.recommendations.notifications.generated', [
                                'processed' => $result['processed'],
                                'accepted' => $result['accepted'],
                                'rejected' => $result['rejected'],
                                'skipped' => $result['skipped_validated'],
                            ]))
                            ->success()
                            ->send();
                    }),
                Action::make('cancelRecommendation')
                    ->label(__('spmb.graduation.recommendations.actions.cancel'))
                    ->icon(Heroicon::OutlinedArrowUturnLeft)
                    ->color('gray')
                    ->requiresConfirmation()
                    ->modalHeading(__('spmb.graduation.recommendations.confirm.cancel_heading'))
                    ->modalDescription(__('spmb.graduation.recommendations.confirm.cancel_description'))
                    ->action(function (): void {
                        $targets = $this->resolveTargetChoices();
                        $count = app(ProgramRecommendationService::class)->cancelRecommendations($targets);
                        $this->deselectAllTableRecords();

                        Notification::make()
                            ->title(__('spmb.graduation.recommendations.notifications.cancelled', ['count' => $count]))
                            ->warning()
                            ->send();
                    }),
                Action::make('validateRecommendation')
                    ->label(__('spmb.graduation.recommendations.actions.validate'))
                    ->icon(Heroicon::OutlinedCheckBadge)
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalHeading(__('spmb.graduation.recommendations.confirm.validate_heading'))
                    ->modalDescription(__('spmb.graduation.recommendations.confirm.validate_description'))
                    ->action(function (): void {
                        $targets = $this->resolveTargetChoices();
                        $result = app(ProgramRecommendationService::class)->validateRecommendations($targets);
                        $this->deselectAllTableRecords();

                        Notification::make()
                            ->title(__('spmb.graduation.recommendations.notifications.validated', [
                                'validated' => $result['validated'],
                                'applicants' => $result['applicants_synced'],
                            ]))
                            ->success()
                            ->send();
                    }),
                Action::make('autoRecommendation')
                    ->label(__('spmb.graduation.recommendations.actions.auto_recommend'))
                    ->icon(Heroicon::OutlinedSparkles)
                    ->color('info')
                    ->requiresConfirmation()
                    ->modalHeading(__('spmb.graduation.recommendations.confirm.auto_heading'))
                    ->modalDescription(__('spmb.graduation.recommendations.confirm.auto_description'))
                    ->action(function (): void {
                        $targets = $this->resolveTargetChoices();
                        $result = app(ProgramRecommendationService::class)->autoRecommendAndValidate($targets);
                        $this->deselectAllTableRecords();

                        Notification::make()
                            ->title(__('spmb.graduation.recommendations.notifications.auto_completed', [
                                'accepted' => $result['accepted'],
                                'rejected' => $result['rejected'],
                                'validated' => $result['validated'],
                            ]))
                            ->success()
                            ->send();
                    }),
                Action::make('sendGraduationEmails')
                    ->label(__('spmb.graduation.recommendations.actions.send_emails'))
                    ->icon(Heroicon::OutlinedEnvelope)
                    ->color('primary')
                    ->requiresConfirmation()
                    ->modalHeading(__('spmb.graduation.recommendations.confirm.send_emails_heading'))
                    ->modalDescription(__('spmb.graduation.recommendations.confirm.send_emails_description'))
                    ->action(function (): void {
                        $targets = $this->resolveTargetChoices();
                        $result = app(ProgramRecommendationService::class)->sendGraduationEmails($targets);
                        $this->deselectAllTableRecords();

                        Notification::make()
                            ->title(__('spmb.graduation.recommendations.notifications.emails_sent', [
                                'sent' => $result['sent'],
                                'skipped' => $result['skipped'],
                            ]))
                            ->success()
                            ->send();
                    }),
            ])
                ->label(__('spmb.graduation.common.actions_dropdown'))
                ->icon(Heroicon::OutlinedCog6Tooth)
                ->color('primary')
                ->button(),
        ];
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(
                AdmissionApplicantChoice::query()->with([
                    'applicant.wave.academicPeriod',
                    'applicant.track.refAdmissionWave',
                    'applicant.track.refAdmissionTrack',
                    'applicant.track.refLearningSystem',
                    'applicant.applicantSelections.selectionType',
                    'studyProgram',
                ]),
            )
            ->defaultSort('admission_applicant_id')
            ->columns([
                TextColumn::make('row_index')
                    ->label(__('spmb.graduation.common.no'))
                    ->rowIndex()
                    ->alignCenter(),
                TextColumn::make('applicant.registration_number')
                    ->label(__('spmb.graduation.recommendations.columns.applicant'))
                    ->weight(FontWeight::Bold)
                    ->description(static fn (AdmissionApplicantChoice $record): string => (string) ($record->applicant?->full_name ?? '-'))
                    ->searchable(query: static function (Builder $query, string $search): Builder {
                        return $query->whereHas('applicant', static function (Builder $sub) use ($search): void {
                            $sub->where('registration_number', 'like', "%{$search}%")
                                ->orWhere('full_name', 'like', "%{$search}%");
                        });
                    })
                    ->sortable(),
                TextColumn::make('exam_number')
                    ->label(__('spmb.graduation.recommendations.columns.exam_number'))
                    ->copyable()
                    ->placeholder('-'),
                TextColumn::make('choice_number')
                    ->label(__('spmb.graduation.recommendations.columns.choice_number'))
                    ->badge()
                    ->color('info')
                    ->alignCenter()
                    ->sortable(),
                TextColumn::make('formatted_program_name')
                    ->label(__('spmb.graduation.recommendations.columns.study_program'))
                    ->weight(FontWeight::SemiBold)
                    ->wrap(),
                TextColumn::make('selection_summary')
                    ->label(__('spmb.graduation.recommendations.columns.selection'))
                    ->wrap()
                    ->limit(45),
                TextColumn::make('final_score')
                    ->label(__('spmb.graduation.recommendations.columns.score'))
                    ->formatStateUsing(static fn (mixed $state): string => $state !== null ? number_format((float) $state, 2, ',', '.') : '-')
                    ->weight(FontWeight::SemiBold)
                    ->alignEnd()
                    ->sortable(),
                IconColumn::make('is_email_sent')
                    ->label(__('spmb.graduation.recommendations.columns.email_sent'))
                    ->boolean()
                    ->alignCenter(),
                IconColumn::make('is_reserve')
                    ->label(__('spmb.graduation.recommendations.columns.is_reserve'))
                    ->boolean()
                    ->alignCenter(),
                IconColumn::make('is_validated')
                    ->label(__('spmb.graduation.recommendations.columns.is_validated'))
                    ->boolean()
                    ->alignCenter(),
                TextColumn::make('recommendation_status')
                    ->label(__('spmb.graduation.recommendations.columns.graduation_status'))
                    ->badge()
                    ->sortable(),
            ])
            ->filters([
                ...self::buildCoreChannelFilters('applicant'),
                SelectFilter::make('ref_study_program_id')
                    ->label(__('spmb.graduation.filters.study_program'))
                    ->placeholder(__('spmb.graduation.filters.all'))
                    ->options(static fn (): array => StudyProgram::query()
                        ->withoutUnitScope()
                        ->where('is_active', true)
                        ->orderBy('degree_level')
                        ->orderBy('name')
                        ->get()
                        ->mapWithKeys(static fn (StudyProgram $program): array => [
                            $program->getKey() => sprintf('%s - %s', $program->degree_level, $program->name),
                        ])
                        ->all())
                    ->searchable()
                    ->preload(),
                SelectFilter::make('recommendation_status')
                    ->label(__('spmb.graduation.filters.status'))
                    ->placeholder(__('spmb.graduation.filters.all'))
                    ->options([
                        ProgramRecommendationStatus::Accepted->value => ProgramRecommendationStatus::Accepted->getLabel(),
                        ProgramRecommendationStatus::Rejected->value => ProgramRecommendationStatus::Rejected->getLabel(),
                        ProgramRecommendationStatus::Reserve->value => ProgramRecommendationStatus::Reserve->getLabel(),
                        ProgramRecommendationStatus::Pending->value => ProgramRecommendationStatus::Pending->getLabel(),
                    ]),
                SelectFilter::make('choice_number')
                    ->label(__('spmb.graduation.filters.choice_number'))
                    ->placeholder(__('spmb.graduation.filters.all'))
                    ->options([
                        '1' => __('spmb.graduation.filters.choice_option', ['number' => 1]),
                        '2' => __('spmb.graduation.filters.choice_option', ['number' => 2]),
                        '3' => __('spmb.graduation.filters.choice_option', ['number' => 3]),
                    ]),
            ], layout: FiltersLayout::AboveContent)
            ->filtersFormColumns(4)
            ->recordActions([
                Action::make('editChoice')
                    ->color('warning')
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->tooltip(__('spmb.graduation.recommendations.actions.edit'))
                    ->label(__('spmb.graduation.recommendations.actions.edit'))
                    ->icon(Heroicon::OutlinedPencilSquare)
                    ->fillForm(static fn (AdmissionApplicantChoice $record): array => [
                        'final_score' => $record->final_score,
                        'recommendation_status' => $record->recommendation_status->value,
                        'is_reserve' => (bool) $record->is_reserve,
                        'is_validated' => (bool) $record->is_validated,
                    ])
                    ->schema([
                        TextInput::make('final_score')
                            ->label(__('spmb.graduation.recommendations.fields.final_score'))
                            ->numeric()
                            ->minValue(0)
                            ->maxValue(1000)
                            ->step(0.01),
                        Select::make('recommendation_status')
                            ->label(__('spmb.graduation.recommendations.fields.recommendation_status'))
                            ->options(ProgramRecommendationStatus::class)
                            ->required(),
                        Toggle::make('is_reserve')
                            ->label(__('spmb.graduation.recommendations.fields.is_reserve'))
                            ->default(false),
                        Toggle::make('is_validated')
                            ->label(__('spmb.graduation.recommendations.fields.is_validated'))
                            ->default(false),
                    ])
                    ->action(static function (AdmissionApplicantChoice $record, array $data): void {
                        $rawStatus = $data['recommendation_status'];
                        $status = $rawStatus instanceof ProgramRecommendationStatus
                            ? $rawStatus
                            : ProgramRecommendationStatus::from((string) $rawStatus);
                        $isReserve = (bool) ($data['is_reserve'] ?? false);

                        if ($isReserve && $status === ProgramRecommendationStatus::Pending) {
                            $status = ProgramRecommendationStatus::Reserve;
                        }

                        $record->forceFill([
                            'final_score' => filled($data['final_score'] ?? null)
                                ? round((float) $data['final_score'], 2)
                                : null,
                            'recommendation_status' => $status,
                            'is_reserve' => $isReserve || $status === ProgramRecommendationStatus::Reserve,
                            'is_validated' => (bool) ($data['is_validated'] ?? false),
                        ])->save();

                        if ($record->applicant !== null) {
                            app(ProgramRecommendationService::class)
                                ->syncApplicantFromValidatedChoices($record->applicant);
                        }

                        Notification::make()
                            ->title(__('spmb.graduation.recommendations.notifications.updated'))
                            ->success()
                            ->send();
                    }),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('bulkSetAccepted')
                        ->label(__('spmb.graduation.recommendations.actions.set_accepted'))
                        ->icon(Heroicon::OutlinedCheckCircle)
                        ->color('success')
                        ->requiresConfirmation()
                        ->action(static function (Collection $records): void {
                            $count = app(ProgramRecommendationService::class)->setStatus(
                                $records,
                                ProgramRecommendationStatus::Accepted,
                            );

                            Notification::make()
                                ->title(__('spmb.graduation.recommendations.notifications.status_set', [
                                    'count' => $count,
                                    'status' => ProgramRecommendationStatus::Accepted->getLabel(),
                                ]))
                                ->success()
                                ->send();
                        }),
                    BulkAction::make('bulkSetRejected')
                        ->label(__('spmb.graduation.recommendations.actions.set_rejected'))
                        ->icon(Heroicon::OutlinedXCircle)
                        ->color('danger')
                        ->requiresConfirmation()
                        ->action(static function (Collection $records): void {
                            $count = app(ProgramRecommendationService::class)->setStatus(
                                $records,
                                ProgramRecommendationStatus::Rejected,
                            );

                            Notification::make()
                                ->title(__('spmb.graduation.recommendations.notifications.status_set', [
                                    'count' => $count,
                                    'status' => ProgramRecommendationStatus::Rejected->getLabel(),
                                ]))
                                ->warning()
                                ->send();
                        }),
                    BulkAction::make('bulkValidate')
                        ->label(__('spmb.graduation.recommendations.actions.validate'))
                        ->icon(Heroicon::OutlinedCheckBadge)
                        ->color('success')
                        ->requiresConfirmation()
                        ->action(static function (Collection $records): void {
                            $result = app(ProgramRecommendationService::class)->validateRecommendations($records);

                            Notification::make()
                                ->title(__('spmb.graduation.recommendations.notifications.validated', [
                                    'validated' => $result['validated'],
                                    'applicants' => $result['applicants_synced'],
                                ]))
                                ->success()
                                ->send();
                        }),
                    BulkAction::make('bulkSendEmails')
                        ->label(__('spmb.graduation.recommendations.actions.send_emails'))
                        ->icon(Heroicon::OutlinedEnvelope)
                        ->color('primary')
                        ->requiresConfirmation()
                        ->action(static function (Collection $records): void {
                            $result = app(ProgramRecommendationService::class)->sendGraduationEmails($records);

                            Notification::make()
                                ->title(__('spmb.graduation.recommendations.notifications.emails_sent', [
                                    'sent' => $result['sent'],
                                    'skipped' => $result['skipped'],
                                ]))
                                ->success()
                                ->send();
                        }),
                ])->label(__('spmb.graduation.common.actions_dropdown')),
            ]);
    }

    /**
     * Resolve currently selected table rows, falling back to all filtered rows when none are checked.
     *
     * @return Collection<int, AdmissionApplicantChoice>
     */
    private function resolveTargetChoices(): Collection
    {
        /** @var Collection<int, AdmissionApplicantChoice> $selected */
        $selected = $this->getSelectedTableRecords();

        if ($selected->isNotEmpty()) {
            return $selected;
        }

        /** @var Collection<int, AdmissionApplicantChoice> $filtered */
        $filtered = $this->getFilteredTableQuery()->get();

        return $filtered;
    }

    /**
     * Safely extract an integer value from the current Livewire table filter state.
     */
    private function resolveFilterInt(string $filterName): ?int
    {
        $state = $this->getTableFilterState($filterName);
        $value = is_array($state) ? ($state['value'] ?? null) : null;

        return filled($value) ? (int) $value : null;
    }
}
