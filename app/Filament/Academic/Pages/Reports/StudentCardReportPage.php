<?php

namespace App\Filament\Academic\Pages\Reports;

use App\Filament\Academic\Pages\AppSettings\ManageAppSettings;
use App\Filament\Academic\Pages\Reports\Concerns\InteractsWithClassReportPage;
use App\Models\Academic\Student;
use App\Services\Academic\AcademicReportService;
use BackedEnum;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Contracts\HasForms;
use Filament\Pages\Page;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Report filter page for SIM Akademik Laporan > Mahasiswa > KTM Per Mahasiswa
 * (slug: repp-ktm, heading: KTM Mahasiswa).
 *
 * Reuses KTM background template uploaded in Setting > Setting Aplikasi
 * (academic_app_settings.ktm_front_bg_path).
 *
 * @property-read Schema $form
 */
class StudentCardReportPage extends Page implements HasForms
{
    use InteractsWithClassReportPage;

    protected static ?string $slug = 'repp-ktm';

    protected static ?int $navigationSort = 12;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedIdentification;

    protected string $view = 'filament.academic.pages.reports.student-card-filter';

    public static function getNavigationParentItem(): ?string
    {
        return 'academic.laporan.mahasiswa';
    }

    public static function getNavigationLabel(): string
    {
        return __('academic_reports.student_card.nav_label');
    }

    public function getTitle(): string|Htmlable
    {
        return __('academic_reports.student_card.title');
    }

    public function mount(): void
    {
        $service = app(AcademicReportService::class);
        $unitOptions = $service->getHierarchicalUnitOptions();

        $queryUnit = request()->query('unit');
        $unitKey = is_string($queryUnit) && array_key_exists($queryUnit, $unitOptions)
            ? $queryUnit
            : $service->resolveDefaultUnitKey();

        $this->form->fill([
            'student_id' => null,
            'unit' => $unitKey,
            'entry_period_id' => null,
            'valid_until' => null,
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->inlineLabel()
            ->columns(1)
            ->components([
                Select::make('student_id')
                    ->label(__('academic_reports.student_card.fields.student'))
                    ->placeholder(__('academic_reports.student_card.placeholders.student'))
                    ->helperText(__('academic_reports.student_card.helpers.student_optional'))
                    ->searchable()
                    ->native(false)
                    ->options(static fn (Get $get): array => app(AcademicReportService::class)->searchStudentOptions(
                        '',
                        filled($get('unit')) ? (string) $get('unit') : null,
                        null,
                        50,
                    ))
                    ->getSearchResultsUsing(static fn (string $search, Get $get): array => app(AcademicReportService::class)->searchStudentOptions(
                        $search,
                        filled($get('unit')) ? (string) $get('unit') : null,
                        null,
                        50,
                    ))
                    ->getOptionLabelUsing(static function (mixed $value): ?string {
                        if (! is_numeric($value)) {
                            return null;
                        }
                        $student = Student::query()->withoutUnitScope()->find((int) $value);

                        return $student instanceof Student
                            ? app(AcademicReportService::class)->formatStudentOptionLabel($student)
                            : null;
                    })
                    ->nullable(),

                Select::make('unit')
                    ->label(__('academic_reports.student_card.fields.unit'))
                    ->options(static fn (): array => app(AcademicReportService::class)->getHierarchicalUnitOptions())
                    ->searchable()
                    ->native(false)
                    ->live()
                    ->required(),

                Select::make('entry_period_id')
                    ->label(__('academic_reports.student_card.fields.entry_period'))
                    ->placeholder(__('academic_reports.student_card.placeholders.entry_period'))
                    ->options(static fn (): array => app(AcademicReportService::class)->getAcademicPeriodOptions())
                    ->searchable()
                    ->native(false)
                    ->nullable(),

                DatePicker::make('valid_until')
                    ->label(__('academic_reports.student_card.fields.valid_until'))
                    ->displayFormat('d-m-Y')
                    ->format('Y-m-d')
                    ->native(false)
                    ->nullable(),
            ]);
    }

    /**
     * Whether a KTM background template image is currently configured in Setting Aplikasi.
     */
    public function getHasKtmBackgroundProperty(): bool
    {
        return app(AcademicReportService::class)->hasKtmBackgroundImage();
    }

    /**
     * Explicit academic panel URL to Setting > Setting Aplikasi for uploading KTM backgrounds.
     */
    public function getAppSettingsUrlProperty(): string
    {
        return ManageAppSettings::getUrl([], panel: 'academic');
    }

    protected function buildReportUrl(array $state): string
    {
        $params = array_filter([
            'student_id' => $state['student_id'] ?? null,
            'unit' => $state['unit'] ?? null,
            'entry_period_id' => $state['entry_period_id'] ?? null,
            'valid_until' => $state['valid_until'] ?? null,
        ], static fn (mixed $v): bool => $v !== null && $v !== '');

        return route('academic.reports.student-card', $params);
    }
}
