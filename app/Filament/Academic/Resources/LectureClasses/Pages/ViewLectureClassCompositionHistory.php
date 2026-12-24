<?php

namespace App\Filament\Academic\Resources\LectureClasses\Pages;

use App\Filament\Academic\Resources\LectureClasses\LectureClassResource;
use App\Models\Academic\LectureClass;
use App\Services\Academic\LectureClassGradingService;
use App\Services\Academic\LectureClassRosterService;
use Filament\Actions\Action;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Dedicated Histori Komposisi Nilai Kelas page ({record}/nilai-perkuliahan/komposisi/histori)
 * inside LectureClassResource, keeping Nilai Perkuliahan highlighted in the left sub-navigation.
 */
class ViewLectureClassCompositionHistory extends Page
{
    use InteractsWithRecord;

    protected static string $resource = LectureClassResource::class;

    protected string $view = 'filament.academic.pages.lecture-classes.view-lecture-class-composition-history';

    public bool $showAll = false;

    /**
     * Logic-free hydrated summary strip payload.
     *
     * @var array<string, mixed>
     */
    public array $summaryViewData = [];

    /**
     * Logic-free composition history diff rows.
     *
     * @var list<array<string, mixed>>
     */
    public array $historyRows = [];

    public function getTitle(): string|Htmlable
    {
        return __('academic.class_data.class_grades.composition_history.title');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('academic.class_data.class_grades.composition_history.subheading');
    }

    public function getBreadcrumb(): string
    {
        return __('academic.class_data.class_grades.composition_history.breadcrumb');
    }

    /**
     * Authorize access using the parent LectureClassResource view policy.
     *
     * @param  array<string, mixed>  $parameters
     */
    public static function canAccess(array $parameters = []): bool
    {
        $record = $parameters['record'] ?? null;

        if (! $record instanceof LectureClass) {
            return false;
        }

        return LectureClassResource::canView($record);
    }

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);
        $this->mountCanAuthorizeAccess();

        /** @var LectureClass $class */
        $class = $this->record;
        $this->summaryViewData = app(LectureClassRosterService::class)->buildClassSummaryViewData($class);
        $this->refreshHistoryRows();
    }

    /**
     * Re-query history rows whenever the Tampilkan Semua checkbox toggles.
     */
    public function updatedShowAll(): void
    {
        $this->refreshHistoryRows();
    }

    /**
     * Register all header actions unconditionally.
     *
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('backToComposition')
                ->label(__('academic.class_data.class_grades.composition_history.back_to_composition'))
                ->icon(Heroicon::OutlinedArrowLeft)
                ->color('info')
                ->url(fn (): string => LectureClassResource::getUrl('grade-composition', [
                    'record' => $this->record,
                ])),
        ];
    }

    /**
     * Reload logic-free history rows honoring the $showAll toggle.
     */
    private function refreshHistoryRows(): void
    {
        /** @var LectureClass $class */
        $class = $this->record;
        $this->historyRows = app(LectureClassGradingService::class)->buildCompositionHistoryRows($class, $this->showAll);
    }
}
