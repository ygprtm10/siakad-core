<?php

namespace App\Filament\Academic\Resources\KmStudents\Pages;

use App\Filament\Academic\Resources\KmStudents\KmStudentResource;
use App\Models\Academic\KmStudent;
use App\Models\Academic\KmStudentSemesterHistory;
use App\Services\Academic\KampusBerdampakService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;

/**
 * 4th Record Sub-Navigation Tab (Riwayat Semester) for KmStudentResource ({record}/riwayat-semester).
 */
class ViewKmStudentSemesterHistory extends Page implements HasTable
{
    use InteractsWithRecord;
    use InteractsWithTable;

    protected static string $resource = KmStudentResource::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClock;

    protected string $view = 'filament.academic.pages.km-students.table-tab';

    /**
     * Logic-free student summary strip payload.
     *
     * @var array<string, string>
     */
    public array $summaryStrip = [];

    public static function getNavigationLabel(): string
    {
        return __('kampus_berdampak.students.tabs.semester_history');
    }

    public function getTitle(): string|Htmlable
    {
        return __('kampus_berdampak.students.semester_history.title');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('kampus_berdampak.students.semester_history.subheading');
    }

    public function getBreadcrumb(): string
    {
        return __('kampus_berdampak.students.tabs.semester_history');
    }

    /**
     * @param  array<string, mixed>  $parameters
     */
    public static function canAccess(array $parameters = []): bool
    {
        $record = $parameters['record'] ?? null;

        return $record instanceof KmStudent && KmStudentResource::canView($record);
    }

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);
        $this->mountCanAuthorizeAccess();

        /** @var KmStudent $student */
        $student = $this->record;
        $this->summaryStrip = app(KampusBerdampakService::class)->buildStudentSummaryStrip($student);
    }

    /**
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('backToList')
                ->label(__('kampus_berdampak.actions.back_to_list'))
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->color('gray')
                ->url(static fn (): string => KmStudentResource::getUrl('index', panel: 'academic')),
        ];
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(function (): Builder {
                /** @var KmStudent $student */
                $student = $this->record;

                return KmStudentSemesterHistory::query()
                    ->with('academicPeriod')
                    ->where('km_student_id', $student->getKey())
                    ->orderByDesc('ref_academic_period_id');
            })
            ->columns([
                TextColumn::make('academicPeriod.name')
                    ->label(__('kampus_berdampak.students.semester_history.columns.period'))
                    ->weight('semibold')
                    ->placeholder('-'),

                TextColumn::make('status_label')
                    ->label(__('kampus_berdampak.students.semester_history.columns.status'))
                    ->badge()
                    ->color(static fn (KmStudentSemesterHistory $record): string => match ((string) $record->status) {
                        KmStudent::STATUS_COMPLETED => 'info',
                        KmStudent::STATUS_WITHDRAWN => 'danger',
                        KmStudent::STATUS_INACTIVE => 'gray',
                        default => 'success',
                    }),

                TextColumn::make('semester_credits')
                    ->label(__('kampus_berdampak.students.semester_history.columns.semester_credits'))
                    ->alignCenter(),

                TextColumn::make('ips')
                    ->label(__('kampus_berdampak.students.semester_history.columns.ips'))
                    ->numeric(decimalPlaces: 2)
                    ->alignCenter(),

                TextColumn::make('total_credits')
                    ->label(__('kampus_berdampak.students.semester_history.columns.total_credits'))
                    ->alignCenter(),

                TextColumn::make('ipk')
                    ->label(__('kampus_berdampak.students.semester_history.columns.ipk'))
                    ->numeric(decimalPlaces: 2)
                    ->alignCenter()
                    ->weight('semibold'),
            ])
            ->emptyStateHeading(__('kampus_berdampak.students.semester_history.empty'));
    }
}
