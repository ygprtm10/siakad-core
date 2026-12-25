<?php

namespace App\Filament\Academic\Resources\FinalTheses\Pages;

use App\Filament\Academic\Resources\FinalTheses\FinalThesisResource;
use App\Models\Academic\FinalThesis;
use App\Models\Academic\FinalThesisConsultationMessage;
use App\Models\Academic\FinalThesisSupervision;
use App\Models\User;
use App\Services\Academic\FinalThesisService;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

/**
 * Dedicated Detail & Percakapan page ({record}/bimbingan/{supervision})
 * inside FinalThesisResource, keeping Bimbingan highlighted in sub-navigation.
 *
 * @property-read Schema $form
 */
class ViewFinalThesisSupervision extends Page
{
    use InteractsWithRecord;

    protected static string $resource = FinalThesisResource::class;

    protected string $view = 'filament.academic.pages.final-theses.view-final-thesis-supervision';

    public int $supervisionId = 0;

    /**
     * Consultation reply form state.
     *
     * @var array<string, mixed>|null
     */
    public ?array $data = [];

    /**
     * @var array<string, mixed>
     */
    public array $summaryViewData = [];

    /**
     * Logic-free supervision detail payload.
     *
     * @var array<string, mixed>
     */
    public array $detailViewData = [];

    /**
     * Logic-free chronological consultation messages payload.
     *
     * @var list<array<string, string>>
     */
    public array $messagesViewData = [];

    public function getTitle(): string|Htmlable
    {
        return __('academic.final_theses.supervisions.title');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('academic.final_theses.supervisions.detail_subheading');
    }

    public function getBreadcrumb(): string
    {
        return __('academic.final_theses.supervisions.breadcrumbs.view');
    }

    /**
     * @param  array<string, mixed>  $parameters
     */
    public static function canAccess(array $parameters = []): bool
    {
        $record = $parameters['record'] ?? null;

        return $record instanceof FinalThesis && FinalThesisResource::canView($record);
    }

    public function canManage(): bool
    {
        return $this->record instanceof FinalThesis
            && FinalThesisResource::canEdit($this->record);
    }

    public function mount(int|string $record, int|string $supervision): void
    {
        $this->record = $this->resolveRecord($record);
        $this->mountCanAuthorizeAccess();

        /** @var FinalThesis $thesis */
        $thesis = $this->record;
        $model = $this->resolveSupervisionRecord($supervision);
        $this->supervisionId = (int) $model->getKey();

        $this->summaryViewData = app(FinalThesisService::class)->buildThesisSummaryHeader($thesis);
        $this->refreshSupervisionViewData($model);

        $this->form->fill([
            'sender_role' => FinalThesisConsultationMessage::ROLE_LECTURER,
            'message' => '',
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->columns(1)
            ->components([
                Grid::make(['default' => 1, 'md' => 3])
                    ->schema([
                        Select::make('sender_role')
                            ->label(__('academic.final_theses.supervisions.fields.sender_role'))
                            ->options(static fn (): array => FinalThesisService::senderRoleOptions())
                            ->default(FinalThesisConsultationMessage::ROLE_LECTURER)
                            ->native(false)
                            ->required()
                            ->columnSpan(1),

                        Textarea::make('message')
                            ->label(__('academic.final_theses.supervisions.fields.message'))
                            ->placeholder(__('academic.final_theses.supervisions.placeholders.message'))
                            ->rows(3)
                            ->required()
                            ->columnSpan(['default' => 1, 'md' => 2]),
                    ]),
            ]);
    }

    public function sendMessage(): void
    {
        abort_unless($this->canManage(), 403);

        $state = $this->form->getState();
        $model = $this->resolveSupervisionRecord($this->supervisionId);
        $user = Auth::user();

        app(FinalThesisService::class)->addConsultationMessage(
            $model,
            (string) ($state['sender_role'] ?? FinalThesisConsultationMessage::ROLE_ADMIN),
            (string) ($state['message'] ?? ''),
            $user instanceof User ? $user : null,
        );

        $this->refreshSupervisionViewData($this->resolveSupervisionRecord($this->supervisionId));

        $this->form->fill([
            'sender_role' => (string) ($state['sender_role'] ?? FinalThesisConsultationMessage::ROLE_LECTURER),
            'message' => '',
        ]);

        Notification::make()
            ->success()
            ->title(__('academic.final_theses.supervisions.notifications.message_sent'))
            ->send();
    }

    /**
     * Register ALL header actions unconditionally.
     *
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('backToList')
                ->label(__('academic.final_theses.actions.back_to_list'))
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->color('gray')
                ->url(fn (): string => FinalThesisResource::getUrl('supervisions', ['record' => $this->record], panel: 'academic')),

            Action::make('editSupervision')
                ->label(__('academic.final_theses.actions.edit'))
                ->icon(Heroicon::OutlinedPencilSquare)
                ->color('warning')
                ->visible(fn (): bool => $this->canManage())
                ->url(fn (): string => FinalThesisResource::getUrl('edit-supervision', [
                    'record' => $this->record,
                    'supervision' => $this->supervisionId,
                ], panel: 'academic')),

            Action::make('deleteSupervision')
                ->label(__('academic.final_theses.actions.delete'))
                ->icon(Heroicon::OutlinedTrash)
                ->color('danger')
                ->visible(fn (): bool => $this->canManage())
                ->requiresConfirmation()
                ->modalIcon(Heroicon::OutlinedTrash)
                ->modalCancelActionLabel(__('academic.actions.cancel'))
                ->modalHeading(__('academic.final_theses.supervisions.modals.delete_heading'))
                ->modalDescription(__('academic.final_theses.supervisions.modals.delete_description'))
                ->action(function (): void {
                    abort_unless($this->canManage(), 403);

                    $model = $this->resolveSupervisionRecord($this->supervisionId);
                    $model->delete();

                    Notification::make()
                        ->success()
                        ->title(__('academic.final_theses.supervisions.notifications.deleted'))
                        ->send();

                    $this->redirect(FinalThesisResource::getUrl('supervisions', ['record' => $this->record], panel: 'academic'));
                }),
        ];
    }

    private function refreshSupervisionViewData(FinalThesisSupervision $model): void
    {
        $model->loadMissing(['lecturer', 'messages']);

        $links = array_values(array_filter((array) ($model->supporting_links ?? []), 'is_string'));
        $attachments = [];
        foreach ((array) ($model->supporting_attachments ?? []) as $path) {
            if (! is_string($path) || trim($path) === '') {
                continue;
            }
            $attachments[] = [
                'name' => basename($path),
                'url' => Storage::disk('public')->url($path),
            ];
        }

        $this->detailViewData = [
            'supervision_number' => (int) $model->supervision_number,
            'supervisor_name' => (string) ($model->lecturer?->full_name_with_titles ?? '-'),
            'supervision_date' => app(FinalThesisService::class)->formatDateLong($model->supervision_date),
            'stage_name' => (string) $model->stage_name,
            'topic' => (string) $model->topic,
            'is_approved' => (bool) $model->is_approved,
            'approval_label' => $model->is_approved
                ? __('academic.final_theses.supervisions.approved_yes')
                : __('academic.final_theses.supervisions.approved_no'),
            'description' => filled($model->description) ? (string) $model->description : '-',
            'links' => $links,
            'attachments' => $attachments,
        ];

        $messages = [];
        foreach ($model->messages as $msg) {
            /** @var FinalThesisConsultationMessage $msg */
            $roleColor = match ((string) $msg->sender_role) {
                FinalThesisConsultationMessage::ROLE_STUDENT => 'info',
                FinalThesisConsultationMessage::ROLE_LECTURER => 'success',
                default => 'gray',
            };

            $messages[] = [
                'sender_name' => (string) $msg->sender_name,
                'sender_role_label' => FinalThesisService::senderRoleLabel((string) $msg->sender_role),
                'role_color' => $roleColor,
                'sent_at' => $msg->sent_at !== null ? $msg->sent_at->format('d-m-Y H:i') : '-',
                'message' => (string) $msg->message,
            ];
        }

        $this->messagesViewData = $messages;
    }

    private function resolveSupervisionRecord(int|string $supervision): FinalThesisSupervision
    {
        /** @var FinalThesis $thesis */
        $thesis = $this->record;

        /** @var FinalThesisSupervision $model */
        $model = $thesis->supervisions()
            ->with(['lecturer', 'messages'])
            ->whereKey($supervision)
            ->firstOrFail();

        return $model;
    }
}
