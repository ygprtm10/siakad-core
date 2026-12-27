<?php

namespace App\Filament\Academic\Resources\YudisiumDecrees\Pages;

use App\Filament\Academic\Resources\YudisiumDecrees\Pages\Concerns\InteractsWithDecreeForm;
use App\Filament\Academic\Resources\YudisiumDecrees\YudisiumDecreeResource;
use App\Models\Academic\YudisiumDecree;
use App\Services\Academic\YudisiumService;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Resources\Pages\Page;
use Filament\Schemas\Schema;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Create page for SIM Akademik Perkuliahan > Data Yudisium > Penetapan Yudisium:
 * Tambah SK Yudisium (slug: list-penetapanyudisium/tambah).
 */
class CreateYudisiumDecree extends Page implements HasForms
{
    use InteractsWithDecreeForm;
    use InteractsWithForms;

    protected static string $resource = YudisiumDecreeResource::class;

    protected string $view = 'filament.academic.pages.yudisium.decree-form';

    public function getTitle(): string|Htmlable
    {
        return __('yudisium.decree.create_title');
    }

    public function getBreadcrumb(): string
    {
        return __('yudisium.decree.create_title');
    }

    public function mount(): void
    {
        abort_unless(YudisiumDecreeResource::canCreate(), 403);

        $service = app(YudisiumService::class);

        $this->form->fill([
            'academic_period_id' => $service->resolveDefaultAcademicPeriodId(),
            'yudisium_period_id' => null,
            'unit' => $service->resolveDefaultUnitKey(),
            'ceremony_date' => now()->toDateString(),
            'decree_number' => '',
            'decree_date' => now()->toDateString(),
        ]);

        $this->selectedApplicationIds = [];
        $this->refreshParticipantRows();
    }

    public function form(Schema $schema): Schema
    {
        return $this->configureDecreeForm($schema);
    }

    protected function getEditingDecree(): ?YudisiumDecree
    {
        return null;
    }
}
