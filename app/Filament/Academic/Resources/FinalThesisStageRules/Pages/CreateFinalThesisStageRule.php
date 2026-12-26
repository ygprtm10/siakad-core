<?php

namespace App\Filament\Academic\Resources\FinalThesisStageRules\Pages;

use App\Filament\Academic\Resources\FinalThesisStageRules\FinalThesisStageRuleResource;
use App\Models\Academic\FinalThesis;
use App\Models\Academic\FinalThesisStageRule;
use App\Services\Academic\FinalThesisFinalGradeAndRulesService;
use Filament\Actions\Action;
use Filament\Resources\Pages\CreateRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Create page for Aturan Tahap dan Syarat Ujian TA (/academic/ms-syaratskripsi/tambah)
 * featuring native Filament 5 Table Repeater for Daftar Tahapan.
 */
class CreateFinalThesisStageRule extends CreateRecord
{
    protected static string $resource = FinalThesisStageRuleResource::class;

    /**
     * Captured Table Repeater rows persisted in afterCreate().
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
                ->action('create'),

            Action::make('cancel')
                ->label(__('academic.final_theses.stage_rules.actions.cancel'))
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->color('warning')
                ->url(static fn (): string => FinalThesisStageRuleResource::getUrl('index', panel: 'academic')),
        ];
    }

    protected function getFormActions(): array
    {
        return [];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $this->pendingStages = is_array($data['stages'] ?? null) ? $data['stages'] : [];
        unset($data['stages']);

        $unitKey = (string) ($data['unit_key'] ?? '');
        $data['unit_label'] = app(FinalThesisFinalGradeAndRulesService::class)->resolveUnitLabel($unitKey);

        if (blank($data['thesis_type'] ?? null)) {
            $data['thesis_type'] = FinalThesis::TYPE_SKRIPSI;
        }

        $data['stage_count'] = 0;
        $data['total_weight'] = 0.00;

        return $data;
    }

    protected function afterCreate(): void
    {
        /** @var FinalThesisStageRule $rule */
        $rule = $this->record;

        app(FinalThesisFinalGradeAndRulesService::class)->syncRuleWithStages($rule, $this->pendingStages);
    }

    protected function getCreatedNotificationTitle(): ?string
    {
        return __('academic.final_theses.stage_rules.notifications.created');
    }

    protected function getRedirectUrl(): string
    {
        return FinalThesisStageRuleResource::getUrl('view', ['record' => $this->record], panel: 'academic');
    }
}
