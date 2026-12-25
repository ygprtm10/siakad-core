<?php

namespace App\Filament\Academic\Resources\LectureClasses\Pages;

use App\Filament\Academic\Resources\LectureClasses\LectureClassResource;
use App\Models\Academic\LectureClass;
use App\Services\Academic\LectureClassRosterService;
use App\Services\Academic\LectureClassRpsService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\HtmlString;
use Livewire\Attributes\Computed;

/**
 * Record Sub-Navigation Page inside LectureClassResource:
 * RPS ({record}/rps — Rencana Pembelajaran Semester).
 *
 * Displays live read-only Course RPS fields (Tujuan Instruksional Umum, Bahan Ajar,
 * Dokumen RPS) and provides the header "RPS" button opening the formal A4 printable
 * Laporan RPS Mata Kuliah (/academic/rep-rps/{lectureClass}) in a new tab.
 */
class ViewLectureClassRps extends Page
{
    use InteractsWithRecord;

    protected static string $resource = LectureClassResource::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBookOpen;

    protected string $view = 'filament.academic.pages.lecture-classes.view-lecture-class-rps';

    /**
     * Logic-free class summary strip payload.
     *
     * @var array<string, mixed>
     */
    public array $summaryViewData = [];

    public static function getNavigationLabel(): string
    {
        return __('academic.class_data.class_rps.navigation_label');
    }

    public function getTitle(): string|Htmlable
    {
        return __('academic.class_data.class_rps.title');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('academic.class_data.class_rps.subheading');
    }

    public function getBreadcrumb(): string
    {
        return __('academic.class_data.class_rps.navigation_label');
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
    }

    /**
     * Compute sanitized RPS summary data directly from the class's related Course RPS record.
     *
     * @return array{
     *     general_instructional_objective_html: ?HtmlString,
     *     learning_materials_html: ?HtmlString,
     *     has_objective: bool,
     *     has_learning_materials: bool,
     *     rps_document_path: ?string,
     *     rps_document_url: ?string,
     *     rps_document_name: ?string
     * }
     */
    #[Computed]
    public function rpsSummary(): array
    {
        /** @var LectureClass $class */
        $class = $this->record;

        return app(LectureClassRpsService::class)->buildSummaryViewData($class);
    }

    /**
     * Register all header actions unconditionally.
     *
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('backToList')
                ->label(__('academic.class_data.class_rps.actions.back_to_list'))
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->color('gray')
                ->url(static fn (): string => LectureClassResource::getUrl('index', panel: 'academic')),

            Action::make('printRps')
                ->label(__('academic.class_data.class_rps.actions.print_rps'))
                ->icon(Heroicon::OutlinedPrinter)
                ->color('info')
                ->url(fn (): string => route('academic.class-rps.print', ['lectureClass' => $this->record]))
                ->openUrlInNewTab(),
        ];
    }
}
