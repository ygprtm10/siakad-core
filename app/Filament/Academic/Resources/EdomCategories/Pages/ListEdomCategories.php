<?php

namespace App\Filament\Academic\Resources\EdomCategories\Pages;

use App\Filament\Academic\Resources\EdomCategories\EdomCategoryResource;
use App\Services\Academic\QuestionnaireMasterService;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * List page for SIM Akademik Perkuliahan > Kuesioner > Kategori Edom
 * (slug: ms-katedom).
 */
class ListEdomCategories extends ListRecords
{
    protected static string $resource = EdomCategoryResource::class;

    public function getTitle(): string|Htmlable
    {
        return __('questionnaire.categories.title');
    }

    /**
     * Register ALL header actions unconditionally.
     *
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label(__('questionnaire.actions.add'))
                ->icon(Heroicon::OutlinedPlus)
                ->color('success')
                ->visible(static fn (): bool => EdomCategoryResource::canCreate())
                ->modalHeading(__('questionnaire.categories.modals.create_heading'))
                ->modalWidth('md')
                ->modalSubmitActionLabel(__('questionnaire.actions.save'))
                ->modalSubmitAction(static fn (Action $action): Action => $action->color('success')->icon(Heroicon::OutlinedCheck))
                ->modalCancelActionLabel(__('questionnaire.actions.cancel'))
                ->createAnother(false)
                ->fillForm(static fn (): array => [
                    'sort_order' => app(QuestionnaireMasterService::class)->nextCategorySortOrder(),
                ])
                ->successNotificationTitle(__('questionnaire.categories.notifications.created')),
        ];
    }
}
