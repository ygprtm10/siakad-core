<?php

namespace App\Filament\Academic\Resources\FinalThesisStageRules\Pages;

use App\Filament\Academic\Resources\FinalThesisStageRules\FinalThesisStageRuleResource;
use App\Models\Academic\FinalThesisStageRule;
use App\Models\Academic\FinalThesisStageRuleItem;
use App\Services\Academic\FinalThesisFinalGradeAndRulesService;
use App\Services\Academic\ThesisProposalService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Record Sub-Navigation Page inside FinalThesisStageRuleResource:
 * Komposisi Nilai Tugas Akhir (/academic/ms-syaratskripsi/{record}/komposisi-nilai).
 *
 * Strictly read-only in this phase (no Ubah Data / Edit header action yet; edit mode deferred).
 * Displays 3-column rule summary strip, dynamic stage tabs with weight & unconfigured warning badge,
 * neutral fi-ta-* Komposisi & Bobot Penilai table, and native info callout.
 */
class ViewFinalThesisStageRuleCompositions extends Page
{
    use InteractsWithRecord;

    protected static string $resource = FinalThesisStageRuleResource::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartPie;

    protected string $view = 'filament.academic.pages.final-thesis-stage-rules.view-final-thesis-stage-rule-compositions';

    public ?int $activeStageItemId = null;

    /**
     * Logic-free 3-column summary strip payload.
     *
     * @var array{unit_label: string, effective_period_label: string, thesis_type_label: string}
     */
    public array $ruleSummary = [
        'unit_label' => '-',
        'effective_period_label' => '-',
        'thesis_type_label' => '-',
    ];

    /**
     * Ordered stage tab metadata driven dynamically by $this->record->items.
     *
     * @var list<array{
     *     id: int,
     *     index: int,
     *     stage_name: string,
     *     label: string,
     *     weight_badge: string,
     *     badge_color: string,
     *     icon: ?string,
     *     composition_configured: bool
     * }>
     */
    public array $stageTabs = [];

    /**
     * Logic-free ViewModel payload for the active stage's Komposisi & Bobot Penilai section.
     *
     * @var array<string, mixed>
     */
    public array $compositionViewData = [];

    public static function getNavigationLabel(): string
    {
        return __('academic.final_theses.stage_rules.subnav.compositions');
    }

    public function getTitle(): string|Htmlable
    {
        return __('academic.final_theses.stage_rules.compositions_page.title');
    }

    public function getBreadcrumb(): string
    {
        return __('academic.final_theses.stage_rules.subnav.compositions');
    }

    /**
     * @param  array<string, mixed>  $parameters
     */
    public static function canAccess(array $parameters = []): bool
    {
        $record = $parameters['record'] ?? null;

        return $record instanceof FinalThesisStageRule
            && FinalThesisStageRuleResource::canView($record);
    }

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);
        $this->mountCanAuthorizeAccess();

        /** @var FinalThesisStageRule $rule */
        $rule = $this->record;
        $rule->loadMissing(['effectivePeriod']);

        $this->ruleSummary = [
            'unit_label' => (string) $rule->unit_label,
            'effective_period_label' => (string) ($rule->effectivePeriod?->name ?? '-'),
            'thesis_type_label' => ThesisProposalService::thesisTypeLabel((string) $rule->thesis_type),
        ];

        $requestedTab = request()->query('tab');
        $requestedTabId = is_numeric($requestedTab) ? (int) $requestedTab : null;

        $this->refreshStageTabsAndActiveComposition($requestedTabId);
    }

    /**
     * Switch active dynamic stage tab and reload its read-only composition payload.
     */
    public function switchStageTab(int $stageItemId): void
    {
        $validIds = array_column($this->stageTabs, 'id');
        if (! in_array($stageItemId, $validIds, true)) {
            return;
        }

        $this->activeStageItemId = $stageItemId;
        $this->loadActiveStageComposition();
    }

    /**
     * Strictly read-only header actions: ONLY Kembali ke Daftar (no Edit/Ubah Data button yet).
     *
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('backToList')
                ->label(__('academic.final_theses.stage_rules.actions.back_to_list'))
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->color('gray')
                ->url(static fn (): string => FinalThesisStageRuleResource::getUrl('index', panel: 'academic')),
        ];
    }

    /**
     * Reload ordered stage tabs from $this->record->items and resolve active tab composition data.
     */
    protected function refreshStageTabsAndActiveComposition(?int $preferredItemId = null): void
    {
        /** @var FinalThesisStageRule $rule */
        $rule = $this->record;

        $service = app(FinalThesisFinalGradeAndRulesService::class);
        $items = $rule->items()
            ->with(['stage'])
            ->get()
            ->values();

        $tabs = [];
        $tabIds = [];

        foreach ($items as $idx => $item) {
            /** @var FinalThesisStageRuleItem $item */
            $itemId = (int) $item->getKey();
            $number = $idx + 1;
            $stageName = (string) ($item->stage?->name ?? '-');
            $weightFormatted = $service->formatCompactPercent((float) ($item->weight ?? 0.0));
            $configured = (bool) $item->composition_configured;

            $tabs[] = [
                'id' => $itemId,
                'index' => $number,
                'stage_name' => $stageName,
                'label' => sprintf('%d. %s', $number, $stageName),
                'weight_badge' => __('academic.final_theses.stage_rules.compositions_page.stage_weight_label', [
                    'weight' => $weightFormatted,
                ]),
                'badge_color' => $configured ? 'success' : 'warning',
                'icon' => $configured ? null : 'heroicon-o-exclamation-triangle',
                'composition_configured' => $configured,
            ];
            $tabIds[] = $itemId;
        }

        $this->stageTabs = $tabs;

        if ($tabIds === []) {
            $this->activeStageItemId = null;
            $this->compositionViewData = [];

            return;
        }

        if ($preferredItemId !== null && in_array($preferredItemId, $tabIds, true)) {
            $this->activeStageItemId = $preferredItemId;
        } elseif ($this->activeStageItemId === null || ! in_array($this->activeStageItemId, $tabIds, true)) {
            $this->activeStageItemId = $tabIds[0];
        }

        $this->loadActiveStageComposition();
    }

    /**
     * Build logic-free composition ViewModel payload for the active stage tab.
     */
    protected function loadActiveStageComposition(): void
    {
        if ($this->activeStageItemId === null || ! $this->record instanceof FinalThesisStageRule) {
            $this->compositionViewData = [];

            return;
        }

        /** @var FinalThesisStageRuleItem|null $item */
        $item = $this->record->items()
            ->with(['stage'])
            ->whereKey($this->activeStageItemId)
            ->first();

        if (! $item instanceof FinalThesisStageRuleItem) {
            $this->compositionViewData = [];

            return;
        }

        $this->compositionViewData = app(FinalThesisFinalGradeAndRulesService::class)
            ->buildRuleStageCompositionViewData($item);
    }
}
