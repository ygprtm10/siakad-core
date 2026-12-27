<?php

namespace App\Filament\Academic\Resources\YudisiumDecrees\Pages;

use App\Filament\Academic\Resources\YudisiumDecrees\Pages\Concerns\InteractsWithDecreeForm;
use App\Filament\Academic\Resources\YudisiumDecrees\YudisiumDecreeResource;
use App\Models\Academic\YudisiumDecree;
use App\Services\Academic\YudisiumService;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Schemas\Schema;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Edit page for SIM Akademik Perkuliahan > Data Yudisium > Penetapan Yudisium:
 * Ubah SK Yudisium (slug: list-penetapanyudisium/{record}/edit).
 */
class EditYudisiumDecree extends Page implements HasForms
{
    use InteractsWithDecreeForm;
    use InteractsWithForms;
    use InteractsWithRecord;

    protected static string $resource = YudisiumDecreeResource::class;

    protected string $view = 'filament.academic.pages.yudisium.decree-form';

    public function getTitle(): string|Htmlable
    {
        return __('yudisium.decree.edit_title');
    }

    public function getBreadcrumb(): string
    {
        return __('yudisium.decree.edit_title');
    }

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);
        abort_unless(
            $this->record instanceof YudisiumDecree && YudisiumDecreeResource::canEdit($this->record),
            403,
        );

        $service = app(YudisiumService::class);
        /** @var YudisiumDecree $decree */
        $decree = $this->record;

        $this->form->fill([
            'academic_period_id' => $decree->ref_academic_period_id ?? $service->resolveDefaultAcademicPeriodId(),
            'yudisium_period_id' => $decree->yudisium_period_id,
            'unit' => $service->resolveDefaultUnitKey(),
            'ceremony_date' => $decree->ceremony_date?->toDateString(),
            'decree_number' => (string) $decree->decree_number,
            'decree_date' => $decree->decree_date?->toDateString(),
        ]);

        $this->selectedApplicationIds = $decree->participants()
            ->pluck('id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->values()
            ->all();

        $this->refreshParticipantRows();
    }

    public function form(Schema $schema): Schema
    {
        return $this->configureDecreeForm($schema);
    }

    protected function getEditingDecree(): ?YudisiumDecree
    {
        return $this->record instanceof YudisiumDecree ? $this->record : null;
    }
}
