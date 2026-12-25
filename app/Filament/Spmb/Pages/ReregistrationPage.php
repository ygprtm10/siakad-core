<?php

namespace App\Filament\Spmb\Pages;

use App\Enums\RequirementVerificationStatus;
use App\Filament\Spmb\Concerns\HasApplicantSelectionSummary;
use App\Models\Admission\AdmissionApplicantRequirement;
use App\Models\Admission\AdmissionTrackRequirement;
use App\Models\Admission\Applicant;
use App\Models\Reference\RefRequirementType;
use App\Services\Admission\SelectionRequirementScoringService;
use App\Services\Admission\SpmbGraduationStudentService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;

/**
 * SEVIMA-style Registrasi Ulang page (set_registrasi) under Kelulusan for inspecting
 * a passed applicant's summary, verifying Daftar Ulang (DFU) requirements, and confirming
 * re-registration (Sahkan Daftar Ulang).
 */
class ReregistrationPage extends Page implements HasTable
{
    use HasApplicantSelectionSummary;
    use InteractsWithTable;

    protected static ?string $slug = 'set-registrasi';

    protected static ?int $navigationSort = 2;

    protected static string|BackedEnum|null $navigationIcon = null;

    protected string $view = 'filament.spmb.pages.reregistration-page';

    #[Url(as: 'applicant')]
    public ?int $selectedApplicantId = null;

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
        return __('spmb.graduation.reregistration.navigation_label');
    }

    public function getTitle(): string|Htmlable
    {
        return __('spmb.graduation.reregistration.title');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('spmb.graduation.reregistration.subheading');
    }

    public function mount(): void
    {
        if ($this->selectedApplicantId === null) {
            $firstId = Applicant::query()
                ->orderByDesc('accepted_program_id')
                ->orderBy('registration_number')
                ->value('id');

            $this->selectedApplicantId = $firstId !== null ? (int) $firstId : null;
        }

        $this->ensureDfuRequirementsForSelectedApplicant();
    }

    public function updatedSelectedApplicantId(): void
    {
        unset($this->cachedSchemas['reregistrationSummaryInfolist']);
        unset($this->cachedSchemas['applicantSummaryInfolist']);
        $this->ensureDfuRequirementsForSelectedApplicant();
        $this->resetTable();
    }

    /**
     * Resolve the master Daftar Ulang (DFU) requirement type ID.
     */
    #[Computed]
    public function dfuRequirementTypeId(): ?int
    {
        $id = RefRequirementType::query()
            ->where('code', 'DFU')
            ->value('id');

        return $id !== null ? (int) $id : null;
    }

    /**
     * Native Filament 5 searchable applicant selector ("Masukkan Kode / Nama Pendaftar").
     */
    public function selectorForm(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('spmb.graduation.reregistration.selector_heading'))
                ->columnSpanFull()
                ->schema([
                    Select::make('selectedApplicantId')
                        ->label(__('spmb.graduation.reregistration.selector_label'))
                        ->placeholder(__('spmb.graduation.reregistration.selector_placeholder'))
                        ->options(fn (): array => $this->getApplicantSelectOptions())
                        ->searchable()
                        ->preload()
                        ->live()
                        ->afterStateUpdated(function (): void {
                            unset($this->cachedSchemas['reregistrationSummaryInfolist']);
                            unset($this->cachedSchemas['applicantSummaryInfolist']);
                            $this->resetTable();
                        }),
                ]),
        ]);
    }

    /**
     * Native Filament 5 Applicant Summary Infolist card including NIM and re-registration badge.
     */
    public function reregistrationSummaryInfolist(Schema $schema): Schema
    {
        $applicant = $this->selectedApplicant;

        return $schema
            ->record($applicant)
            ->components([
                Section::make(__('spmb.selection.common.summary_heading'))
                    ->columns(3)
                    ->columnSpanFull()
                    ->schema([
                        Group::make([
                            TextEntry::make('initials')
                                ->label(__('spmb.applicants.columns.avatar'))
                                ->badge()
                                ->color('primary'),
                            TextEntry::make('registration_number')
                                ->label(__('spmb.selection.common.registration_number'))
                                ->weight(FontWeight::Bold)
                                ->copyable(),
                            TextEntry::make('full_name')
                                ->label(__('spmb.selection.common.full_name'))
                                ->weight(FontWeight::SemiBold),
                        ])->columnSpan(1),

                        Group::make([
                            TextEntry::make('program_choices')
                                ->label(__('spmb.selection.common.program_choices'))
                                ->state(fn (?Applicant $record): string => $record !== null
                                    ? $this->formatApplicantProgramChoices($record)
                                    : '-'),
                            TextEntry::make('accepted_program_label')
                                ->label(__('spmb.selection.common.accepted_program'))
                                ->state(static fn (?Applicant $record): string => $record?->acceptedProgram !== null
                                    ? sprintf('%s - %s', $record->acceptedProgram->degree_level, $record->acceptedProgram->name)
                                    : '-')
                                ->badge()
                                ->color(static fn (string $state): string => $state !== '-' ? 'success' : 'gray'),
                        ])->columnSpan(1),

                        Group::make([
                            TextEntry::make('channel_info')
                                ->label(__('spmb.selection.common.information'))
                                ->state(fn (?Applicant $record): string => $record !== null
                                    ? $this->formatApplicantChannelInfo($record)
                                    : '-'),
                            TextEntry::make('nim')
                                ->label(__('spmb.graduation.reregistration.summary.nim'))
                                ->placeholder('-')
                                ->badge()
                                ->color(static fn (?string $state): string => filled($state) ? 'info' : 'gray')
                                ->copyable(),
                            TextEntry::make('is_reregistered')
                                ->label(__('spmb.graduation.reregistration.summary.reregistration_status'))
                                ->formatStateUsing(static fn (bool $state): string => $state
                                    ? __('spmb.graduation.reregistration.statuses.confirmed')
                                    : __('spmb.graduation.reregistration.statuses.pending'))
                                ->badge()
                                ->color(static fn (bool $state): string => $state ? 'success' : 'warning'),
                        ])->columnSpan(1),
                    ]),
            ]);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('syncDfuRequirements')
                ->label(__('spmb.graduation.reregistration.actions.sync_requirements'))
                ->icon(Heroicon::OutlinedArrowPath)
                ->color('gray')
                ->visible(fn (): bool => $this->selectedApplicant !== null && $this->dfuRequirementTypeId !== null)
                ->action(function (): void {
                    $applicant = $this->selectedApplicant;
                    $dfuId = $this->dfuRequirementTypeId;

                    if ($applicant === null || $dfuId === null) {
                        return;
                    }

                    $created = app(SelectionRequirementScoringService::class)
                        ->ensureChecklistForApplicant($applicant, $dfuId);

                    Notification::make()
                        ->title($created > 0
                            ? __('spmb.graduation.reregistration.notifications.synced', ['count' => $created])
                            : __('spmb.graduation.reregistration.notifications.already_synced'))
                        ->success()
                        ->send();
                }),
            Action::make('confirmReregistration')
                ->label(__('spmb.graduation.reregistration.actions.confirm'))
                ->icon(Heroicon::OutlinedCheckBadge)
                ->color('success')
                ->visible(fn (): bool => $this->selectedApplicant !== null)
                ->requiresConfirmation()
                ->modalHeading(__('spmb.graduation.reregistration.confirm.heading'))
                ->modalDescription(__('spmb.graduation.reregistration.confirm.description'))
                ->action(function (): void {
                    $applicant = $this->selectedApplicant;

                    if ($applicant === null) {
                        return;
                    }

                    app(SpmbGraduationStudentService::class)->confirmReregistration($applicant);
                    unset($this->cachedSchemas['reregistrationSummaryInfolist']);

                    Notification::make()
                        ->title(__('spmb.graduation.reregistration.notifications.confirmed', [
                            'name' => $applicant->full_name,
                        ]))
                        ->success()
                        ->send();
                }),
        ];
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading(__('spmb.graduation.reregistration.table_heading'))
            ->query(fn (): Builder => AdmissionApplicantRequirement::query()
                ->with(['selectionRequirement', 'requirementType'])
                ->where('admission_applicant_id', $this->selectedApplicantId ?? 0)
                ->when(
                    $this->dfuRequirementTypeId !== null,
                    fn (Builder $query): Builder => $query->where('ref_requirement_type_id', $this->dfuRequirementTypeId),
                    static fn (Builder $query): Builder => $query->whereRaw('1 = 0'),
                ))
            ->defaultSort('id')
            ->columns([
                TextColumn::make('selectionRequirement.name')
                    ->label(__('spmb.graduation.reregistration.columns.requirement'))
                    ->weight(FontWeight::Bold),
                TextColumn::make('document_count')
                    ->label(__('spmb.graduation.reregistration.columns.quantity'))
                    ->state(fn (AdmissionApplicantRequirement $record): int => $this->resolveRequiredDocumentCount($record))
                    ->alignCenter(),
                TextColumn::make('document_display')
                    ->label(__('spmb.graduation.reregistration.columns.document'))
                    ->state(static function (AdmissionApplicantRequirement $record): string {
                        if (filled($record->file_path)) {
                            return basename((string) $record->file_path);
                        }

                        if (filled($record->selected_option)) {
                            return (string) $record->selected_option;
                        }

                        return __('spmb.selection.common.no_document');
                    })
                    ->badge()
                    ->color(static fn (AdmissionApplicantRequirement $record): string => filled($record->file_path)
                        ? 'info'
                        : (filled($record->selected_option) ? 'primary' : 'gray'))
                    ->url(static fn (AdmissionApplicantRequirement $record): ?string => filled($record->file_path)
                        ? Storage::disk('public')->url($record->file_path)
                        : null, shouldOpenInNewTab: true),
                TextColumn::make('notes')
                    ->label(__('spmb.graduation.reregistration.columns.notes'))
                    ->limit(40)
                    ->placeholder('-'),
                IconColumn::make('is_compliant')
                    ->label(__('spmb.graduation.reregistration.columns.is_compliant'))
                    ->state(static fn (AdmissionApplicantRequirement $record): bool => $record->verification_status === RequirementVerificationStatus::Accepted)
                    ->boolean()
                    ->alignCenter(),
            ])
            ->recordActions([
                Action::make('toggleCompliant')
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->tooltip(static fn (AdmissionApplicantRequirement $record): string => $record->verification_status === RequirementVerificationStatus::Accepted
                        ? __('spmb.graduation.reregistration.actions.mark_pending')
                        : __('spmb.graduation.reregistration.actions.mark_compliant'))
                    ->label(static fn (AdmissionApplicantRequirement $record): string => $record->verification_status === RequirementVerificationStatus::Accepted
                        ? __('spmb.graduation.reregistration.actions.mark_pending')
                        : __('spmb.graduation.reregistration.actions.mark_compliant'))
                    ->icon(static fn (AdmissionApplicantRequirement $record): Heroicon => $record->verification_status === RequirementVerificationStatus::Accepted
                        ? Heroicon::OutlinedXCircle
                        : Heroicon::OutlinedCheckCircle)
                    ->color(static fn (AdmissionApplicantRequirement $record): string => $record->verification_status === RequirementVerificationStatus::Accepted
                        ? 'warning'
                        : 'success')
                    ->action(static function (AdmissionApplicantRequirement $record): void {
                        $nextStatus = $record->verification_status === RequirementVerificationStatus::Accepted
                            ? RequirementVerificationStatus::Pending
                            : RequirementVerificationStatus::Accepted;

                        $record->forceFill([
                            'verification_status' => $nextStatus,
                            'verified_by' => Auth::id(),
                            'verified_at' => now(),
                        ])->save();

                        Notification::make()
                            ->title(__('spmb.graduation.reregistration.notifications.requirement_updated'))
                            ->success()
                            ->send();
                    }),
                Action::make('editRequirement')
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->tooltip(__('spmb.graduation.reregistration.actions.edit_requirement'))
                    ->label(__('spmb.graduation.reregistration.actions.edit_requirement'))
                    ->icon(Heroicon::OutlinedPencilSquare)
                    ->color('gray')
                    ->fillForm(static fn (AdmissionApplicantRequirement $record): array => [
                        'verification_status' => $record->verification_status->value,
                        'notes' => $record->notes,
                    ])
                    ->schema([
                        Select::make('verification_status')
                            ->label(__('spmb.selection.requirements.fields.verification_status'))
                            ->options(RequirementVerificationStatus::class)
                            ->required(),
                        Textarea::make('notes')
                            ->label(__('spmb.graduation.reregistration.columns.notes'))
                            ->maxLength(255)
                            ->rows(3),
                    ])
                    ->action(static function (AdmissionApplicantRequirement $record, array $data): void {
                        $record->forceFill([
                            'verification_status' => $data['verification_status'],
                            'notes' => filled($data['notes'] ?? null) ? trim((string) $data['notes']) : null,
                            'verified_by' => Auth::id(),
                            'verified_at' => now(),
                        ])->save();

                        Notification::make()
                            ->title(__('spmb.graduation.reregistration.notifications.requirement_updated'))
                            ->success()
                            ->send();
                    }),
            ]);
    }

    /**
     * Resolve the configured required document count for a DFU requirement on the applicant's track.
     */
    private function resolveRequiredDocumentCount(AdmissionApplicantRequirement $record): int
    {
        $applicant = $this->selectedApplicant;

        if ($applicant === null) {
            return 1;
        }

        $count = AdmissionTrackRequirement::query()
            ->where('admission_track_id', $applicant->admission_track_id)
            ->where('ref_requirement_type_id', $record->ref_requirement_type_id)
            ->where('ref_selection_requirement_id', $record->ref_selection_requirement_id)
            ->value('document_count');

        return $count !== null ? max(1, (int) $count) : 1;
    }

    /**
     * Ensure baseline DFU requirements are provisioned for the selected applicant when none exist yet.
     */
    private function ensureDfuRequirementsForSelectedApplicant(): void
    {
        $applicant = $this->selectedApplicant;
        $dfuId = $this->dfuRequirementTypeId;

        if ($applicant === null || $dfuId === null) {
            return;
        }

        $hasDfu = AdmissionApplicantRequirement::query()
            ->where('admission_applicant_id', $applicant->getKey())
            ->where('ref_requirement_type_id', $dfuId)
            ->exists();

        if (! $hasDfu) {
            app(SelectionRequirementScoringService::class)->ensureChecklistForApplicant($applicant, $dfuId);
        }
    }
}
