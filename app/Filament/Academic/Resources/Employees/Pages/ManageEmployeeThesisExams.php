<?php

namespace App\Filament\Academic\Resources\Employees\Pages;

use App\Filament\Academic\Resources\Employees\EmployeeResource;
use App\Models\Academic\Employee;
use App\Models\Academic\ThesisExam;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Resources\Pages\ManageRelatedRecords;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\RenderHook;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\View\PanelsRenderHook;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Left sub-navigation page "Ujian Tugas Akhir" (list-jadwalujianpeg) for EmployeeResource,
 * using native Filament 5 Table without Aksi column or action buttons.
 */
class ManageEmployeeThesisExams extends ManageRelatedRecords
{
    protected static string $resource = EmployeeResource::class;

    protected static string $relationship = 'thesisExams';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAcademicCap;

    public static function getNavigationLabel(): string
    {
        return __('academic.employees.sub_navigation.thesis_exams');
    }

    public function getTitle(): string|Htmlable
    {
        return __('academic.employees.titles.thesis_exams');
    }

    public function getBreadcrumb(): string
    {
        return __('academic.employees.sub_navigation.thesis_exams');
    }

    /**
     * Authorize access using the parent EmployeeResource view policy.
     *
     * @param  array<string, mixed>  $parameters
     */
    public static function canAccess(array $parameters = []): bool
    {
        $record = $parameters['record'] ?? null;

        if (! $record instanceof Employee) {
            return false;
        }

        return EmployeeResource::canView($record);
    }

    protected function canCreate(): bool
    {
        return false;
    }

    protected function canEdit(Model $record): bool
    {
        return false;
    }

    protected function canDelete(Model $record): bool
    {
        return false;
    }

    /**
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('backToList')
                ->label(__('academic.employees.actions.back_to_list'))
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->color('gray')
                ->url(static fn (): string => EmployeeResource::getUrl('index')),
        ];
    }

    public function content(Schema $schema): Schema
    {
        /** @var Employee $employee */
        $employee = $this->getOwnerRecord();

        return $schema->components([
            EmployeeResource::buildCompactSummaryStripComponent($employee),
            Group::make([
                $this->getTabsContentComponent(),
                RenderHook::make(PanelsRenderHook::RESOURCE_PAGES_MANAGE_RELATED_RECORDS_TABLE_BEFORE),
                EmbeddedTable::make(),
                RenderHook::make(PanelsRenderHook::RESOURCE_PAGES_MANAGE_RELATED_RECORDS_TABLE_AFTER),
            ])->visible(! empty($this->getTable()->getColumns())),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading(__('academic.employees.sub_navigation.thesis_exams'))
            ->modifyQueryUsing(static function (Builder $query): Builder {
                return $query
                    ->with(['student'])
                    ->orderByDesc('exam_date')
                    ->orderByDesc('start_time');
            })
            ->defaultSort('exam_date', 'desc')
            ->columns([
                TextColumn::make('exam_date')
                    ->label(__('academic.employees.thesis_exams.columns.time'))
                    ->state(static fn (ThesisExam $record): string => $record->formatted_date)
                    ->description(static fn (ThesisExam $record): string => $record->time_range)
                    ->sortable(),
                TextColumn::make('roles')
                    ->label(__('academic.employees.thesis_exams.columns.role'))
                    ->state(static fn (ThesisExam $record): array => $record->role_lines)
                    ->listWithLineBreaks(),
                TextColumn::make('student_nim')
                    ->label(__('academic.employees.thesis_exams.columns.student'))
                    ->state(static fn (ThesisExam $record): string => $record->resolved_student_nim)
                    ->description(static fn (ThesisExam $record): ?string => $record->resolved_student_name)
                    ->searchable(query: static function (Builder $query, string $search): Builder {
                        return $query->where(static function (Builder $sub) use ($search): void {
                            $sub->where('student_nim', 'like', "%{$search}%")
                                ->orWhere('student_name', 'like', "%{$search}%")
                                ->orWhereHas('student', static function (Builder $studentQuery) use ($search): void {
                                    $studentQuery->where('nim', 'like', "%{$search}%")
                                        ->orWhere('full_name', 'like', "%{$search}%");
                                });
                        });
                    }),
                TextColumn::make('title')
                    ->label(__('academic.employees.thesis_exams.columns.title'))
                    ->searchable()
                    ->wrap(),
                TextColumn::make('room_name')
                    ->label(__('academic.employees.thesis_exams.columns.room'))
                    ->placeholder(''),
            ])
            ->emptyStateHeading(__('academic.employees.thesis_exams.empty'));
    }
}
