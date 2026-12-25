<?php

namespace App\Filament\Academic\Resources\StudentResource\Pages;

use App\Filament\Academic\Resources\StudentResource;
use App\Models\Academic\Student;
use App\Services\Academic\StudentAcademicProgressService;
use App\Services\Academic\StudentAcademicRecordsService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Dedicated left sub-navigation page ("Nilai Konversi", heading "Konversi Nilai",
 * subheading "Mahasiswa Pindahan") on StudentResource displaying transfer-tailored
 * header strip, live Periode filter, and converted grades table or empty banner.
 */
class ViewStudentGradeConversions extends Page
{
    use InteractsWithRecord;

    protected static string $resource = StudentResource::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowsRightLeft;

    protected string $view = 'filament.academic.pages.students.view-student-grade-conversions';

    public ?int $selectedPeriodId = null;

    /**
     * @var array<string, mixed>
     */
    public array $conversionsViewData = [];

    public static function getNavigationLabel(): string
    {
        return __('academic.students.sub_navigation.grade_conversions');
    }

    public function getTitle(): string|Htmlable
    {
        return __('academic.student_grade_conversions.title');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('academic.student_grade_conversions.subheading');
    }

    public function getBreadcrumb(): string
    {
        return __('academic.student_grade_conversions.breadcrumb');
    }

    /**
     * @param  array<string, mixed>  $parameters
     */
    public static function canAccess(array $parameters = []): bool
    {
        $record = $parameters['record'] ?? null;

        if (! $record instanceof Student) {
            return false;
        }

        return StudentResource::canView($record);
    }

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);
        $this->mountCanAuthorizeAccess();

        $queryPeriodRaw = request()->query('period_id');
        $this->selectedPeriodId = is_numeric($queryPeriodRaw) ? (int) $queryPeriodRaw : null;

        $this->loadConversionsData();
    }

    public function updatedSelectedPeriodId(mixed $value): void
    {
        $this->selectedPeriodId = is_numeric($value) ? (int) $value : null;
        $this->loadConversionsData();
    }

    /**
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('backToList')
                ->label(__('academic.student_grade_conversions.actions.back_to_list'))
                ->icon(Heroicon::OutlinedArrowLeft)
                ->color('info')
                ->url(static fn (): string => StudentResource::getUrl('index', panel: 'academic')),
        ];
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->columns(['default' => 1, 'md' => 3])
            ->components([
                Select::make('selectedPeriodId')
                    ->label(__('academic.student_grade_conversions.filters.period'))
                    ->placeholder(__('academic.student_grade_conversions.filters.all_periods'))
                    ->options(fn (): array => $this->record instanceof Student
                        ? app(StudentAcademicProgressService::class)->getStudentPeriodOptions($this->record)
                        : [])
                    ->searchable()
                    ->native(false)
                    ->live()
                    ->afterStateUpdated(function (mixed $state): void {
                        $this->selectedPeriodId = is_numeric($state) ? (int) $state : null;
                        $this->loadConversionsData();
                    })
                    ->columnSpan(1),
            ]);
    }

    public function loadConversionsData(): void
    {
        if (! $this->record instanceof Student) {
            return;
        }

        $this->conversionsViewData = app(StudentAcademicRecordsService::class)
            ->buildGradeConversionsData($this->record, $this->selectedPeriodId);
    }
}
