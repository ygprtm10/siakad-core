<?php

namespace App\Filament\Academic\Resources\GraduationPeriods\Pages;

use App\Filament\Academic\Resources\GraduationPeriods\GraduationPeriodResource;
use App\Models\Academic\GraduationPeriod;
use App\Services\Academic\GraduationPeriodService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Record Sub-Navigation Tab 1 (Detail Wisuda) for GraduationPeriodResource (list-wisuda/{record}).
 */
class ViewGraduationPeriod extends Page
{
    use InteractsWithRecord;

    protected static string $resource = GraduationPeriodResource::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected string $view = 'filament.academic.pages.graduation-periods.view-graduation-period';

    /**
     * Logic-free 2-column detail payload.
     *
     * @var array{name: string, academic_period_name: string}
     */
    public array $detail = [
        'name' => '-',
        'academic_period_name' => '-',
    ];

    public static function getNavigationLabel(): string
    {
        return __('graduation_period.subnav.detail');
    }

    public function getTitle(): string|Htmlable
    {
        return __('graduation_period.detail_title');
    }

    public function getBreadcrumb(): string
    {
        return __('graduation_period.subnav.detail');
    }

    /**
     * @param  array<string, mixed>  $parameters
     */
    public static function canAccess(array $parameters = []): bool
    {
        $record = $parameters['record'] ?? null;

        return $record instanceof GraduationPeriod && GraduationPeriodResource::canView($record);
    }

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);
        $this->mountCanAuthorizeAccess();

        /** @var GraduationPeriod $graduation */
        $graduation = $this->record;
        $this->detail = app(GraduationPeriodService::class)->buildSummaryHeader($graduation);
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
                ->label(__('graduation_period.actions.back_to_list'))
                ->color('gray')
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->url(static fn (): string => GraduationPeriodResource::getUrl('index', panel: 'academic')),

            Action::make('createNew')
                ->label(__('graduation_period.actions.add_new'))
                ->color('success')
                ->icon(Heroicon::OutlinedPlus)
                ->visible(static fn (): bool => GraduationPeriodResource::canCreate())
                ->url(static fn (): string => GraduationPeriodResource::getUrl('create', panel: 'academic')),

            Action::make('edit')
                ->label(__('graduation_period.actions.edit'))
                ->color('warning')
                ->icon(Heroicon::OutlinedPencilSquare)
                ->visible(fn (): bool => $this->record instanceof GraduationPeriod && GraduationPeriodResource::canEdit($this->record))
                ->url(fn (): string => GraduationPeriodResource::getUrl('edit', ['record' => $this->record], panel: 'academic')),

            Action::make('delete')
                ->label(__('graduation_period.actions.delete'))
                ->color('danger')
                ->icon(Heroicon::OutlinedTrash)
                ->visible(fn (): bool => $this->record instanceof GraduationPeriod && GraduationPeriodResource::canDelete($this->record))
                ->requiresConfirmation()
                ->modalIcon(Heroicon::OutlinedTrash)
                ->modalHeading(__('graduation_period.modals.delete_heading'))
                ->modalDescription(__('graduation_period.modals.delete_description'))
                ->modalCancelActionLabel(__('graduation_period.actions.cancel'))
                ->action(function (): void {
                    if (! $this->record instanceof GraduationPeriod) {
                        return;
                    }

                    app(GraduationPeriodService::class)->deletePeriod($this->record);

                    Notification::make()
                        ->success()
                        ->title(__('graduation_period.notifications.deleted'))
                        ->send();

                    $this->redirect(GraduationPeriodResource::getUrl('index', panel: 'academic'));
                }),
        ];
    }
}
