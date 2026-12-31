<?php

namespace App\Filament\Academic\Pages\Reports;

use App\Filament\Academic\Pages\Reports\Concerns\InteractsWithClassReportPage;
use App\Services\Academic\AcademicReportService;
use BackedEnum;
use Filament\Forms\Components\Select;
use Filament\Forms\Contracts\HasForms;
use Filament\Pages\Page;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Report filter page for SIM Akademik Laporan > Laporan Manual > Cetak Laporan Manual
 * (slug: repp-laporan).
 *
 * @property-read Schema $form
 */
class ManualReportPage extends Page implements HasForms
{
    use InteractsWithClassReportPage;

    protected static ?string $slug = 'repp-laporan';

    protected static ?int $navigationSort = 1;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected string $view = 'filament.academic.pages.reports.manual-report-filter';

    public static function getNavigationParentItem(): ?string
    {
        return 'academic.laporan.laporan_manual';
    }

    public static function getNavigationLabel(): string
    {
        return __('academic_reports.manual_report.nav_label');
    }

    public function getTitle(): string|Htmlable
    {
        return __('academic_reports.manual_report.title');
    }

    public function mount(): void
    {
        $this->form->fill([
            'template_id' => null,
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->inlineLabel()
            ->columns(1)
            ->components([
                Select::make('template_id')
                    ->label(__('academic_reports.manual_report.fields.report_name'))
                    ->options(static fn (): array => app(AcademicReportService::class)->getManualReportOptions())
                    ->placeholder(__('academic_reports.manual_report.placeholders.report_name'))
                    ->searchable()
                    ->native(false)
                    ->live()
                    ->required(),
            ]);
    }

    /**
     * Whether any manual report template options are configured in the database.
     */
    public function getHasManualTemplatesProperty(): bool
    {
        return app(AcademicReportService::class)->getManualReportOptions() !== [];
    }

    /**
     * Resolved display name of the currently selected manual report template, if any.
     */
    public function getSelectedTemplateNameProperty(): ?string
    {
        $selected = $this->data['template_id'] ?? null;
        if (blank($selected)) {
            return null;
        }

        $options = app(AcademicReportService::class)->getManualReportOptions();

        return $options[(string) $selected] ?? null;
    }

    /**
     * Whether preview/new-tab actions can be invoked for the selected template.
     */
    public function getCanSubmitReportProperty(): bool
    {
        return $this->selectedTemplateName !== null;
    }

    protected function buildReportUrl(array $state): string
    {
        $params = array_filter([
            'template_id' => $state['template_id'] ?? null,
        ], static fn (mixed $value): bool => $value !== null && $value !== '');

        return route('academic.reports.manual', $params);
    }
}
