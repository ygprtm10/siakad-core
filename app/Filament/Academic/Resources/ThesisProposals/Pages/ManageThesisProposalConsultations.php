<?php

namespace App\Filament\Academic\Resources\ThesisProposals\Pages;

use App\Filament\Academic\Resources\ThesisProposals\ThesisProposalResource;
use App\Models\Academic\ThesisProposal;
use App\Models\Academic\ThesisProposalConsultationMessage;
use App\Models\Academic\ThesisProposalSupervision;
use App\Models\User;
use App\Services\Academic\ThesisProposalService;
use App\Services\Academic\ThesisProposalWorkflowService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Auth;

/**
 * Record Sub-Navigation Page inside ThesisProposalResource:
 * Rekap Percakapan Bimbingan ({record}/rekap-percakapan-bimbingan).
 *
 * @property-read Schema $sessionForm
 * @property-read Schema $messageForm
 */
class ManageThesisProposalConsultations extends Page
{
    use InteractsWithRecord;

    protected static string $resource = ThesisProposalResource::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleLeftRight;

    protected string $view = 'filament.academic.pages.thesis-proposals.manage-thesis-proposal-consultations';

    /**
     * @var array<string, mixed>
     */
    public array $summaryViewData = [];

    public bool $hasSupervisions = false;

    public ?int $selectedSupervisionId = null;

    /**
     * @var array<string, mixed>|null
     */
    public ?array $sessionSelectorState = [];

    /**
     * @var array<string, mixed>|null
     */
    public ?array $messageData = [];

    /**
     * Logic-free view payload for the currently selected supervision session.
     *
     * @var array<string, mixed>
     */
    public array $selectedSessionMeta = [];

    /**
     * Logic-free chronological message cards for the currently selected supervision session.
     *
     * @var list<array{
     *     id: int,
     *     sender_role: string,
     *     sender_role_label: string,
     *     sender_name: string,
     *     sent_at: string,
     *     message: string
     * }>
     */
    public array $consultationMessages = [];

    public static function getNavigationLabel(): string
    {
        return __('academic.thesis_proposals.subnav.consultations');
    }

    public function getTitle(): string|Htmlable
    {
        return __('academic.thesis_proposals.consultations.title');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('academic.thesis_proposals.consultations.subheading');
    }

    public function getBreadcrumb(): string
    {
        return __('academic.thesis_proposals.subnav.consultations');
    }

    /**
     * @param  array<string, mixed>  $parameters
     */
    public static function canAccess(array $parameters = []): bool
    {
        $record = $parameters['record'] ?? null;

        return $record instanceof ThesisProposal && ThesisProposalResource::canView($record);
    }

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);
        $this->mountCanAuthorizeAccess();

        /** @var ThesisProposal $proposal */
        $proposal = $this->record;
        $this->summaryViewData = app(ThesisProposalWorkflowService::class)->buildProposalSummaryHeader($proposal);

        $firstSupervision = $proposal->supervisions()->orderBy('supervision_number')->orderBy('id')->first();
        $this->hasSupervisions = $firstSupervision instanceof ThesisProposalSupervision;
        $this->selectedSupervisionId = $firstSupervision instanceof ThesisProposalSupervision
            ? (int) $firstSupervision->getKey()
            : null;

        $this->sessionForm->fill([
            'supervision_id' => $this->selectedSupervisionId,
        ]);

        $this->messageForm->fill([
            'sender_role' => ThesisProposalConsultationMessage::ROLE_LECTURER,
            'message' => '',
        ]);

        $this->refreshConsultationThread();
    }

    public function canManage(): bool
    {
        return $this->record instanceof ThesisProposal
            && ThesisProposalResource::canEdit($this->record);
    }

    /**
     * Native Filament 5 session selector schema (zero raw HTML <select>).
     */
    public function sessionForm(Schema $schema): Schema
    {
        return $schema
            ->statePath('sessionSelectorState')
            ->columns(1)
            ->components([
                Select::make('supervision_id')
                    ->label(__('academic.thesis_proposals.consultations.fields.select_session'))
                    ->options(fn (): array => $this->getSupervisionSelectOptions())
                    ->native(false)
                    ->live()
                    ->afterStateUpdated(function (mixed $state): void {
                        $this->selectedSupervisionId = is_numeric($state) && (int) $state > 0 ? (int) $state : null;
                        $this->refreshConsultationThread();
                    }),
            ]);
    }

    /**
     * Native Filament 5 new consultation message composer schema.
     */
    public function messageForm(Schema $schema): Schema
    {
        return $schema
            ->statePath('messageData')
            ->columns(1)
            ->components([
                Select::make('sender_role')
                    ->label(__('academic.thesis_proposals.consultations.fields.sender_role'))
                    ->options(static fn (): array => ThesisProposalWorkflowService::senderRoleOptions())
                    ->default(ThesisProposalConsultationMessage::ROLE_LECTURER)
                    ->native(false)
                    ->required(),

                Textarea::make('message')
                    ->label(__('academic.thesis_proposals.consultations.fields.message'))
                    ->placeholder(__('academic.thesis_proposals.consultations.placeholders.message'))
                    ->rows(3)
                    ->required(),
            ]);
    }

    /**
     * Post a new consultation message onto the active supervision session.
     */
    public function sendMessage(): void
    {
        abort_unless($this->canManage(), 403);

        if ($this->selectedSupervisionId === null) {
            Notification::make()
                ->warning()
                ->title(__('academic.thesis_proposals.consultations.notifications.no_session'))
                ->send();

            return;
        }

        $state = $this->messageForm->getState();

        /** @var ThesisProposal $proposal */
        $proposal = $this->record;
        /** @var ThesisProposalSupervision|null $supervision */
        $supervision = $proposal->supervisions()->whereKey($this->selectedSupervisionId)->first();

        if (! $supervision instanceof ThesisProposalSupervision) {
            Notification::make()
                ->warning()
                ->title(__('academic.thesis_proposals.consultations.notifications.no_session'))
                ->send();

            return;
        }

        $user = Auth::user();
        app(ThesisProposalWorkflowService::class)->postConsultationMessage(
            supervision: $supervision,
            senderRole: (string) ($state['sender_role'] ?? ThesisProposalConsultationMessage::ROLE_LECTURER),
            message: (string) ($state['message'] ?? ''),
            user: $user instanceof User ? $user : null,
        );

        $this->messageForm->fill([
            'sender_role' => (string) ($state['sender_role'] ?? ThesisProposalConsultationMessage::ROLE_LECTURER),
            'message' => '',
        ]);

        $this->refreshConsultationThread();

        Notification::make()
            ->success()
            ->title(__('academic.thesis_proposals.consultations.notifications.sent'))
            ->send();
    }

    /**
     * Register ALL header actions unconditionally.
     *
     * @return array<int, Action|ActionGroup>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('backToList')
                ->label(__('academic.thesis_proposals.actions.back_to_list'))
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->color('gray')
                ->url(static fn (): string => ThesisProposalResource::getUrl('index', panel: 'academic')),

            ActionGroup::make([
                Action::make('printCurrent')
                    ->label(__('academic.thesis_proposals.consultations.actions.print_current'))
                    ->icon(Heroicon::OutlinedDocumentText)
                    ->disabled(fn (): bool => ! $this->hasSupervisions || $this->selectedSupervisionId === null)
                    ->url(fn (): ?string => ($this->hasSupervisions && $this->selectedSupervisionId !== null)
                        ? route('academic.thesis-proposals.consultations.print', [
                            'thesisProposal' => $this->record,
                            'supervision_id' => $this->selectedSupervisionId,
                        ])
                        : null)
                    ->openUrlInNewTab(),

                Action::make('printAll')
                    ->label(__('academic.thesis_proposals.consultations.actions.print_all'))
                    ->icon(Heroicon::OutlinedDocumentDuplicate)
                    ->disabled(fn (): bool => ! $this->hasSupervisions)
                    ->url(fn (): ?string => $this->hasSupervisions
                        ? route('academic.thesis-proposals.consultations.print', [
                            'thesisProposal' => $this->record,
                        ])
                        : null)
                    ->openUrlInNewTab(),
            ])
                ->label(__('academic.thesis_proposals.consultations.actions.print'))
                ->icon(Heroicon::OutlinedPrinter)
                ->color('info')
                ->button(),
        ];
    }

    /**
     * Build select options for available supervision sessions.
     *
     * @return array<int, string>
     */
    protected function getSupervisionSelectOptions(): array
    {
        /** @var ThesisProposal $proposal */
        $proposal = $this->record;
        $proposalService = app(ThesisProposalService::class);

        $options = [];
        foreach ($proposal->supervisions()->orderBy('supervision_number')->orderBy('id')->get() as $supervision) {
            /** @var ThesisProposalSupervision $supervision */
            $options[(int) $supervision->getKey()] = __('academic.thesis_proposals.consultations.session_option', [
                'number' => (int) $supervision->supervision_number,
                'date' => $proposalService->formatDateShort($supervision->supervision_date),
                'topic' => (string) $supervision->topic,
            ]);
        }

        return $options;
    }

    /**
     * Reload selected session summary and chronological consultation messages.
     */
    protected function refreshConsultationThread(): void
    {
        if (! $this->hasSupervisions || $this->selectedSupervisionId === null) {
            $this->selectedSessionMeta = [];
            $this->consultationMessages = [];

            return;
        }

        /** @var ThesisProposal $proposal */
        $proposal = $this->record;

        /** @var ThesisProposalSupervision|null $supervision */
        $supervision = $proposal->supervisions()
            ->with(['lecturer', 'messages'])
            ->whereKey($this->selectedSupervisionId)
            ->first();

        if (! $supervision instanceof ThesisProposalSupervision) {
            $this->selectedSessionMeta = [];
            $this->consultationMessages = [];

            return;
        }

        $this->selectedSessionMeta = [
            'number' => (int) $supervision->supervision_number,
            'date' => app(ThesisProposalService::class)->formatDateLong($supervision->supervision_date),
            'lecturer_name' => (string) ($supervision->lecturer?->full_name_with_titles ?? '-'),
            'topic' => (string) $supervision->topic,
            'is_approved' => (bool) $supervision->is_approved,
            'approval_label' => $supervision->is_approved
                ? __('academic.thesis_proposals.supervisions.approved_yes')
                : __('academic.thesis_proposals.supervisions.approved_no'),
            'discussion' => (string) ($supervision->discussion ?? ''),
        ];

        $messages = [];
        foreach ($supervision->messages as $msg) {
            /** @var ThesisProposalConsultationMessage $msg */
            $messages[] = [
                'id' => (int) $msg->getKey(),
                'sender_role' => (string) $msg->sender_role,
                'sender_role_label' => ThesisProposalWorkflowService::senderRoleLabel((string) $msg->sender_role),
                'sender_name' => (string) $msg->sender_name,
                'sent_at' => $msg->sent_at !== null
                    ? $msg->sent_at->copy()->locale(app()->getLocale())->translatedFormat('d M Y, H:i')
                    : '-',
                'message' => (string) $msg->message,
            ];
        }

        $this->consultationMessages = $messages;
    }
}
