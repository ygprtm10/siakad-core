<?php

namespace App\Filament\Academic\Resources\ThesisProposals\Pages;

use App\Filament\Academic\Resources\ThesisProposals\ThesisProposalResource;
use App\Models\Academic\ThesisProposal;
use App\Models\Academic\ThesisProposalSupervisor;
use App\Services\Academic\ThesisProposalService;
use Filament\Forms\Components\Select;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Schemas\Schema;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Auth;

/**
 * Dedicated approval confirmation page for ThesisProposal
 * (/academic/list-pengajuanta/{record}/setujui) requiring Periode Mulai*.
 *
 * @property-read Schema $form
 */
class ApproveThesisProposal extends Page implements HasForms
{
    use InteractsWithForms;
    use InteractsWithRecord;

    protected static string $resource = ThesisProposalResource::class;

    protected string $view = 'filament.academic.resources.thesis-proposals.pages.approve-thesis-proposal';

    /**
     * Native Filament 5 form state for Periode Mulai*.
     *
     * @var array<string, mixed>|null
     */
    public ?array $data = [];

    /**
     * Logic-free read-only summary data for the Blade template.
     *
     * @var array<string, string>
     */
    public array $summary = [];

    /**
     * Logic-free supervisor rows for the read-only Dosen Pembimbing table.
     *
     * @var list<array{no: int, role: string, name: string}>
     */
    public array $supervisorRows = [];

    public string $backUrl = '';

    public function mount(int|string $record): void
    {
        $resolved = $this->resolveRecord($record);
        abort_unless($resolved instanceof ThesisProposal, 404);
        abort_unless(ThesisProposalResource::canEdit($resolved), 403);

        $resolved->load(['student.studyProgram', 'startAcademicPeriod', 'supervisors.lecturer']);
        $this->record = $resolved;

        $this->backUrl = ThesisProposalResource::getUrl('view', ['record' => $resolved], panel: 'academic');

        $this->form->fill([
            'start_academic_period_id' => $resolved->start_academic_period_id,
        ]);

        $this->buildReadOnlyViewModels($resolved);
    }

    public function getTitle(): string|Htmlable
    {
        /** @var ThesisProposal $record */
        $record = $this->record;

        return __('academic.thesis_proposals.dynamic_title', [
            'type' => ThesisProposalService::thesisTypeLabel((string) $record->thesis_type),
        ]);
    }

    public function getSubheading(): string|Htmlable|null
    {
        /** @var ThesisProposal $record */
        $record = $this->record;

        return __('academic.thesis_proposals.approve_subheading', [
            'type' => ThesisProposalService::thesisTypeLabel((string) $record->thesis_type),
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Select::make('start_academic_period_id')
                    ->label(__('academic.thesis_proposals.fields.start_period'))
                    ->placeholder(__('academic.thesis_proposals.placeholders.select_start_period'))
                    ->options(static fn (): array => app(ThesisProposalService::class)->getAcademicPeriodOptions())
                    ->searchable()
                    ->native(false)
                    ->required(),
            ]);
    }

    /**
     * Validate mandatory Periode Mulai* and approve the thesis proposal transactionally.
     */
    public function approve(): void
    {
        /** @var ThesisProposal $record */
        $record = $this->record;
        abort_unless(ThesisProposalResource::canEdit($record), 403);

        $state = $this->form->getState();
        $startPeriodId = (int) ($state['start_academic_period_id'] ?? 0);

        app(ThesisProposalService::class)->approveProposal(
            proposal: $record,
            startPeriodId: $startPeriodId,
            userId: Auth::id(),
        );

        Notification::make()
            ->success()
            ->title(__('academic.thesis_proposals.notifications.approved'))
            ->send();

        $this->redirect(ThesisProposalResource::getUrl('view', ['record' => $record], panel: 'academic'));
    }

    /**
     * Prepare view-ready proposal summary and supervisor rows for zero-@php Blade rendering.
     */
    protected function buildReadOnlyViewModels(ThesisProposal $proposal): void
    {
        $service = app(ThesisProposalService::class);
        $student = $proposal->student;

        $this->summary = [
            'student_identity' => sprintf(
                '%s - %s',
                (string) ($student?->nim ?? '-'),
                (string) ($student?->full_name ?? '-'),
            ),
            'submission_date' => $service->formatDateLong($proposal->submission_date),
            'topic' => (string) ($proposal->topic ?: '-'),
            'topic_en' => (string) ($proposal->topic_en ?: '-'),
            'title' => (string) ($proposal->title ?: '-'),
            'title_en' => (string) ($proposal->title_en ?: '-'),
            'abstract' => (string) ($proposal->abstract ?: '-'),
        ];

        $rows = [];
        foreach ($proposal->supervisors as $index => $supervisor) {
            /** @var ThesisProposalSupervisor $supervisor */
            $rows[] = [
                'no' => $index + 1,
                'role' => __('academic.thesis_proposals.supervisor_role', ['number' => $index + 1]),
                'name' => $supervisor->lecturer?->full_name_with_titles ?? '-',
            ];
        }

        $this->supervisorRows = $rows;
    }
}
