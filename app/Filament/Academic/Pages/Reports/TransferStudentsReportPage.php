<?php

namespace App\Filament\Academic\Pages\Reports;

use App\Filament\Academic\Pages\Reports\Concerns\InteractsWithClassReportPage;
use App\Services\Academic\AcademicReportService;
use App\Services\Academic\TransferStudentService;
use BackedEnum;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\Select;
use Filament\Forms\Contracts\HasForms;
use Filament\Pages\Page;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Report filter page for Laporan > Mahasiswa > Mahasiswa Transfer
 * (slug: repp-daftarmhstransfer, heading: Laporan Daftar Mahasiswa Pindahan).
 *
 * @property-read Schema $form
 */
class TransferStudentsReportPage extends Page implements HasForms
{
    use InteractsWithClassReportPage;

    protected static ?string $slug = 'repp-daftarmhstransfer';

    protected static ?int $navigationSort = 7;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowsRightLeft;

    protected string $view = 'filament.academic.pages.reports.academic-report-filter';

    public static function getNavigationParentItem(): ?string
    {
        return 'academic.laporan.mahasiswa';
    }

    public static function getNavigationLabel(): string
    {
        return __('academic_reports.transfer_students.nav_label');
    }

    public function getTitle(): string|Htmlable
    {
        return __('academic_reports.transfer_students.title');
    }

    public function mount(): void
    {
        $service = app(AcademicReportService::class);
        $unitOptions = $service->getHierarchicalUnitOptions();
        $regOptions = TransferStudentService::registrationTypeOptions();

        $queryUnit = request()->query('unit');
        $unitKey = is_string($queryUnit) && array_key_exists($queryUnit, $unitOptions)
            ? $queryUnit
            : $service->resolveDefaultUnitKey();

        $queryEntryYear = request()->query('entry_year');
        $entryYear = is_string($queryEntryYear) && filled($queryEntryYear) ? $queryEntryYear : null;

        $queryRegType = request()->query('registration_type');
        $registrationType = is_string($queryRegType) && array_key_exists($queryRegType, $regOptions)
            ? $queryRegType
            : null;

        $this->form->fill([
            'unit' => $unitKey,
            'entry_year' => $entryYear,
            'registration_type' => $registrationType,
            'format' => 'html',
            'use_kop' => true,
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->inlineLabel()
            ->columns(1)
            ->components([
                Select::make('unit')
                    ->label(__('academic_reports.transfer_students.fields.unit'))
                    ->options(static fn (): array => app(AcademicReportService::class)->getHierarchicalUnitOptions())
                    ->searchable()
                    ->native(false)
                    ->required(),

                Select::make('entry_year')
                    ->label(__('academic_reports.transfer_students.fields.entry_year'))
                    ->options(static fn (): array => app(AcademicReportService::class)->getCohortYearOptions())
                    ->placeholder(__('academic_reports.transfer_students.placeholders.entry_year'))
                    ->searchable()
                    ->native(false)
                    ->nullable(),

                Select::make('registration_type')
                    ->label(__('academic_reports.transfer_students.fields.registration_type'))
                    ->options(static fn (): array => TransferStudentService::registrationTypeOptions())
                    ->placeholder(__('academic_reports.transfer_students.placeholders.registration_type'))
                    ->native(false)
                    ->nullable(),

                Select::make('format')
                    ->label(__('academic_reports.transfer_students.fields.format'))
                    ->options(static fn (): array => AcademicReportService::formatOptions())
                    ->default('html')
                    ->native(false)
                    ->required(),

                Checkbox::make('use_kop')
                    ->label(__('academic_reports.common.fields.use_kop_checkbox'))
                    ->default(true),
            ]);
    }

    protected function buildReportUrl(array $state): string
    {
        $params = array_filter([
            'unit' => $state['unit'] ?? null,
            'entry_year' => $state['entry_year'] ?? null,
            'registration_type' => $state['registration_type'] ?? null,
            'format' => $state['format'] ?? 'html',
            'use_kop' => ! empty($state['use_kop']) ? '1' : '0',
        ], static fn (mixed $v): bool => $v !== null && $v !== '');

        return route('academic.reports.transfer-students', $params);
    }
}
