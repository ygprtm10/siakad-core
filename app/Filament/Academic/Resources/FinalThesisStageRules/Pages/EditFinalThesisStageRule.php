<?php

namespace App\Filament\Academic\Resources\FinalThesisStageRules\Pages;

use App\Filament\Academic\Resources\FinalThesisStageRules\FinalThesisStageRuleResource;
use App\Models\Academic\FinalThesisStageRule;
use App\Models\Academic\FinalThesisStageRuleItem;
use App\Services\Academic\FinalThesisFinalGradeAndRulesService;
use Filament\Actions\Action;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Edit page for Aturan Tahap dan Syarat Ujian TA (/academic/ms-syaratskripsi/{record}/edit)
 * featuring native Filament 5 Table Repeater preserving existing item IDs & child requirements.
 */
class EditFinalThesisStageRule extends EditRecord
{
    protected static string $resource = FinalThesisStageRuleResource::class;

    /**
     * Captured Table Repeater rows persisted in afterSave().
     *
     * @var array<int|string, array<string, mixed>>
     */
    protected array $pendingStages = [];

    public function getTitle(): string|Htmlable
    {
        return __('academic.final_theses.stage_rules.detail_title');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('academic.final_theses.stage_rules.detail_subheading');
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
                ->label(__('academic.final_theses.stage_rules.actions.back_to_list'))
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->color('gray')
                ->url(static fn (): string => FinalThesisStageRuleResource::getUrl('index', panel: 'academic')),

            Action::make('save')
                ->label(__('academic.final_theses.stage_rules.actions.save_data'))
                ->icon(Heroicon::OutlinedCheck)
                ->color('success')
                ->action('save'),

            Action::make('cancelEdit')
                ->label(__('academic.final_theses.stage_rules.actions.cancel'))
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->color('warning')
                ->url(fn (): string => FinalThesisStageRuleResource::getUrl('view', ['record' => $this->record], panel: 'academic')),
        ];
    }

    protected function getFormActions(): array
    {
        return [];
    }

    /**
     * Hydrate Table Repeater rows from persisted final_thesis_stage_rule_items.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        /** @var FinalThesisStageRule $rule */
        $rule = $this->record;

        $data['stages'] = $rule->items()
            ->withCount('requirements')
            ->get()
            ->map(static fn (FinalThesisStageRuleItem $item): array => [
                'id' => (int) $item->getKey(),
                'final_thesis_stage_id' => (int) $item->final_thesis_stage_id,
                'stage_type' => (string) $item->stage_type,
                'weight' => $item->stage_type === FinalThesisStageRuleItem::STAGE_TYPE_WITH_EXAM && $item->weight !== null
                    ? round((float) $item->weight, 2)
                    : null,
                'requirements_count' => (int) ($item->requirements_count ?? 0),
                'composition_configured' => (bool) $item->composition_configured,
            ])
            ->values()
            ->all();

        return $data;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        $this->pendingStages = is_array($data['stages'] ?? null) ? $data['stages'] : [];
        unset($data['stages']);

        $unitKey = (string) ($data['unit_key'] ?? '');
        $data['unit_label'] = app(FinalThesisFinalGradeAndRulesService::class)->resolveUnitLabel($unitKey);

        return $data;
    }

    protected function afterSave(): void
    {
        /** @var FinalThesisStageRule $rule */
        $rule = $this->record;

        app(FinalThesisFinalGradeAndRulesService::class)->syncRuleWithStages($rule, $this->pendingStages);
    }

    protected function getSavedNotificationTitle(): ?string
    {
        return __('academic.final_theses.stage_rules.notifications.updated');
    }

    protected function getRedirectUrl(): string
    {
        return FinalThesisStageRuleResource::getUrl('view', ['record' => $this->record], panel: 'academic');
    }
}
