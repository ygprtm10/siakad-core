<?php

namespace App\Filament\Shared;

use App\Enums\UserRole;
use App\Models\Academic\AdvisorConsultation;
use App\Services\Academic\AdvisorConversationService;
use BackedEnum;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Pages\Page;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Livewire\Attributes\Locked;

abstract class ConsultationPage extends Page
{
    protected const ADVISOR = false;

    protected static ?string $slug = 'konsultasi-pa';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleLeftRight;

    protected string $view = 'filament.shared.consultations';

    #[Locked]
    public ?int $selected = null;

    public array $data = [];

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user && $user->is_active && ! $user->isExpired()
            && $user->hasRole(static::ADVISOR ? UserRole::Lecturer->value : UserRole::Student->value);
    }

    public static function getNavigationLabel(): string
    {
        return __('academic.portal_details.consult');
    }

    public function getTitle(): string|Htmlable
    {
        return static::getNavigationLabel();
    }

    public function mount(): void
    {
        abort_unless(static::canAccess(), 403);
        $this->form->fill();
    }

    public function form(Schema $schema): Schema
    {
        return $schema->statePath('data')->components([
            TextInput::make('topic')->label(__('academic.consultations.columns.topic'))
                ->visible(fn () => ! static::ADVISOR && ! $this->selected)->required()->maxLength(255),
            Textarea::make('body')->label(__('academic.portal_details.message'))->rows(4)->required()->maxLength(4000),
        ]);
    }

    public function openTopic(?int $id): void
    {
        if ($id !== null) {
            app(AdvisorConversationService::class)->topics(auth()->user(), static::ADVISOR)->findOrFail($id);
        }
        $this->selected = $id;
        $this->resetValidation();
        $this->form->fill();
    }

    public function sendMessage(AdvisorConversationService $service): void
    {
        abort_unless(static::canAccess(), 403);
        $data = $this->form->getState();
        if ($this->selected) {
            $service->reply(auth()->user(), static::ADVISOR, $this->selected, $data['body']);
        } else {
            abort_if(static::ADVISOR, 403);
            $this->selected = $service->start(auth()->user(), $data['topic'], $data['body'])->id;
        }
        $this->form->fill();
    }

    public function completeTopic(AdvisorConversationService $service): void
    {
        abort_unless(static::ADVISOR && $this->selected, 403);
        $service->complete(auth()->user(), $this->selected);
        $this->form->fill();
    }

    protected function getViewData(): array
    {
        $query = app(AdvisorConversationService::class)->topics(auth()->user(), static::ADVISOR);
        $topics = $query->with(['advisor', 'student'])->orderByDesc('last_post_at')->orderByDesc('id')->get();
        $thread = $this->selected ? $topics->find($this->selected) : null;
        abort_if($this->selected && ! $thread, 404);
        $closed = $thread?->status === AdvisorConsultation::STATUS_COMPLETED;
        $reassigned = $thread && ! static::ADVISOR && (! $thread->employee_id || $thread->student?->advisor_lecturer_id != $thread->employee_id);

        return [
            'topics' => $topics,
            'thread' => $thread,
            'messages' => $thread?->messages()->get() ?? [],
            'advisor' => static::ADVISOR,
            'closed' => $closed,
            'reassigned' => $reassigned,
            'canComplete' => static::ADVISOR && $thread?->status === AdvisorConsultation::STATUS_IN_PROGRESS,
            'statuses' => AdvisorConsultation::statusOptions(),
            'labels' => __('academic.portal_details'),
        ];
    }
}
