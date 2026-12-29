<?php

namespace App\Filament\Academic\Resources\SupportingActivities\Pages;

use App\Filament\Academic\Resources\SupportingActivities\SupportingActivityResource;
use App\Models\Academic\SupportingActivity;
use App\Services\Academic\SupportingActivityService;
use Filament\Actions\Action;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Dedicated Create Activity Log page ({record}/rincian-kegiatan/tambah),
 * keeping Rincian Kegiatan highlighted in record sub-navigation.
 *
 * @property-read Schema $form
 */
class CreateSupportingActivityLog extends Page implements HasForms
{
    use InteractsWithForms;
    use InteractsWithRecord;

    protected static string $resource = SupportingActivityResource::class;

    protected string $view = 'filament.academic.pages.supporting-activities.form-log';

    /**
     * @var array<string, mixed>|null
     */
    public ?array $data = [];

    /**
     * @var array<string, string>
     */
    public array $summaryViewData = [];

    public function getTitle(): string|Htmlable
    {
        return __('supporting_activity.logs.detail_title');
    }

    public function getBreadcrumb(): string
    {
        return __('supporting_activity.logs.create_breadcrumb');
    }

    /**
     * @param  array<string, mixed>  $parameters
     */
    public static function canAccess(array $parameters = []): bool
    {
        $record = $parameters['record'] ?? null;

        return $record instanceof SupportingActivity && SupportingActivityResource::canEdit($record);
    }

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);
        $this->mountCanAuthorizeAccess();

        /** @var SupportingActivity $activity */
        $activity = $this->record;
        $this->summaryViewData = app(SupportingActivityService::class)->buildActivitySummaryHeader($activity);

        $this->form->fill([
            'activity_date' => now()->toDateString(),
            'supporting_activity_supervisor_id' => null,
            'topic' => null,
            'description' => null,
            'supporting_links' => [''],
            'supporting_attachments' => [['file' => null]],
        ]);
    }

    public function form(Schema $schema): Schema
    {
        /** @var SupportingActivity $activity */
        $activity = $this->record;

        return $schema
            ->statePath('data')
            ->columns(1)
            ->components(ManageSupportingActivityLogs::buildLogFormComponents($activity));
    }

    public function save(): void
    {
        abort_unless($this->record instanceof SupportingActivity && SupportingActivityResource::canEdit($this->record), 403);

        $state = $this->form->getState();

        /** @var SupportingActivity $activity */
        $activity = $this->record;
        app(SupportingActivityService::class)->saveLog($activity, $state);

        Notification::make()
            ->success()
            ->title(__('supporting_activity.logs.notifications.created'))
            ->send();

        $this->redirect(SupportingActivityResource::getUrl('logs', ['record' => $this->record], panel: 'academic'));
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
                ->label(__('supporting_activity.actions.back_to_list'))
                ->color('gray')
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->url(fn (): string => SupportingActivityResource::getUrl('logs', ['record' => $this->record], panel: 'academic')),

            Action::make('save')
                ->label(__('supporting_activity.actions.save'))
                ->color('success')
                ->icon(Heroicon::OutlinedCheck)
                ->visible(fn (): bool => $this->record instanceof SupportingActivity && SupportingActivityResource::canEdit($this->record))
                ->action('save'),
        ];
    }
}
