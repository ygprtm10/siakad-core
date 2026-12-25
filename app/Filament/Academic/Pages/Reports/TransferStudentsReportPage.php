<?php

namespace App\Filament\Academic\Pages\Reports;

use App\Filament\Academic\Pages\Reports\Concerns\InteractsWithClassReportPage;
use App\Services\Academic\AcademicClassReportService;
use App\Services\Academic\SemesterStatusService;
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
 * Uses the locked $navigationParentItem ('academic.laporan.mahasiswa') pattern
 * sorted right after Daftar Hadir (navigationSort = 2).
 *
 * @property-read Schema $form
 */
class TransferStudentsReportPage extends Page implements HasForms
{
    use InteractsWithClassReportPage;

    protected static ?string $slug = 'repp-daftarmhstransfer';

    protected static ?int $navigationSort = 2;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowsRightLeft;

    protected string $view = 'filament.academic.pages.reports.class-report-filter';

    public static function getNavigationParentItem(): ?string
    {
        return 'academic.laporan.mahasiswa';
    }

    public static function getNavigationLabel(): string
    {
        return __('academic.reports.transfer_students.nav_label');
    }

    public function getTitle(): string|Htmlable
    {
        return __('academic.reports.transfer_students.title');
    }

    public function mount(): void
    {
        $semesterService = app(SemesterStatusService::class);
        $unitOptions = $semesterService->getUnitFilterOptions();
        $entryYearOptions = $semesterService->getEntryYearOptions();
        $regOptions = TransferStudentService::registrationTypeOptions();

        $queryUnit = request()->query('unit');
        $unitKey = is_string($queryUnit) && array_key_exists($queryUnit, $unitOptions)
            ? $queryUnit
            : $semesterService->resolveDefaultUnitKey();

        $queryEntryYear = request()->query('entry_year');
        $defaultEntryYear = array_key_exists('2026', $entryYearOptions)
            ? '2026'
            : (array_key_first($entryYearOptions) !== null ? (string) array_key_first($entryYearOptions) : '2026');
        $entryYear = is_string($queryEntryYear) && filled($queryEntryYear)
            ? $queryEntryYear
            : $defaultEntryYear;

        $queryRegType = request()->query('registration_type');
        $registrationType = is_string($queryRegType) && array_key_exists($queryRegType, $regOptions)
            ? $queryRegType
            : 'new';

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
                    ->label(__('academic.reports.transfer_students.fields.unit'))
                    ->options(static fn (): array => app(SemesterStatusService::class)->getUnitFilterOptions())
                    ->searchable()
                    ->native(false)
                    ->required(),

                Select::make('entry_year')
                    ->label(__('academic.reports.transfer_students.fields.entry_year'))
                    ->options(static fn (): array => app(SemesterStatusService::class)->getEntryYearOptions())
                    ->placeholder(__('academic.reports.common.placeholders.all'))
                    ->searchable()
                    ->native(false)
                    ->nullable(),

                Select::make('registration_type')
                    ->label(__('academic.reports.transfer_students.fields.registration_type'))
                    ->options(static fn (): array => TransferStudentService::registrationTypeOptions())
                    ->placeholder(__('academic.reports.common.placeholders.all'))
                    ->native(false)
                    ->nullable(),

                Select::make('format')
                    ->label(__('academic.reports.common.fields.format'))
                    ->options(static fn (): array => AcademicClassReportService::formatOptions())
                    ->default('html')
                    ->native(false)
                    ->required(),

                Checkbox::make('use_kop')
                    ->label(__('academic.reports.common.fields.use_kop'))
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
