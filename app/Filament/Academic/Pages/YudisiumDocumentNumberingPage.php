<?php

namespace App\Filament\Academic\Pages;

use App\Enums\UserRole;
use App\Filament\Academic\Resources\LectureClasses\LectureClassResource;
use App\Models\Academic\YudisiumApplication;
use App\Models\Reference\AcademicPeriod;
use App\Models\User;
use App\Services\Academic\YudisiumService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Callout;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\HtmlString;

/**
 * Native Filament 5 Table page for SIM Akademik
 * Perkuliahan > Data Yudisium > Penomoran Dokumen (slug: set-noyudisium).
 *
 * Uses the locked $navigationParentItem nested sidebar pattern (no Filament Cluster).
 * Lists strictly is_participant = true rows ordered by student NIM ascending,
 * with 4 unconditional numbering modals (SK, Ijazah, Transkrip, SKPI) supporting
 * contiguous "*" wildcard zero-padded sequence generation.
 */
class YudisiumDocumentNumberingPage extends Page implements HasTable
{
    use InteractsWithTable;

    protected static ?string $slug = 'set-noyudisium';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedHashtag;

    protected static ?int $navigationSort = 4;

    protected string $view = 'filament.academic.pages.yudisium.document-numbering';

    public static function getNavigationGroup(): ?string
    {
        return __('academic.nav_groups.perkuliahan');
    }

    public static function getNavigationParentItem(): ?string
    {
        return 'academic.perkuliahan.data_yudisium';
    }

    public static function getNavigationLabel(): string
    {
        return __('yudisium.numbering.nav_label');
    }

    public function getTitle(): string|Htmlable
    {
        return __('yudisium.numbering.title');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('yudisium.numbering.subheading');
    }

    public static function canAccess(): bool
    {
        $user = Auth::user();

        return $user instanceof User
            && $user->is_active
            && ! $user->isExpired()
            && (
                LectureClassResource::canViewAny()
                || $user->hasAnyRole(UserRole::academicStaffRoles())
            );
    }

    public static function canManage(): bool
    {
        $user = Auth::user();

        return $user instanceof User
            && $user->is_active
            && ! $user->isExpired()
            && (
                LectureClassResource::canCreate()
                || $user->hasAnyRole(UserRole::academicStaffRoles())
            );
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(
                YudisiumApplication::query()
                    ->join('academic_students', 'academic_students.id', '=', 'yudisium_applications.student_id')
                    ->select('yudisium_applications.*')
                    ->with([
                        'student.studyProgram',
                        'yudisiumPeriod',
                    ])
                    ->where('yudisium_applications.is_participant', true),
            )
            ->defaultSort('academic_students.nim', 'asc')
            ->searchPlaceholder(__('yudisium.numbering.search_placeholder'))
            ->columns([
                TextColumn::make('student.nim')
                    ->label(__('yudisium.numbering.columns.nim'))
                    ->sortable(query: static fn (Builder $query, string $direction): Builder => $query->orderBy('academic_students.nim', $direction))
                    ->searchable(query: static fn (Builder $query, string $search): Builder => $query->where('academic_students.nim', 'like', '%'.trim($search).'%')),

                TextColumn::make('student.full_name')
                    ->label(__('yudisium.numbering.columns.student_name'))
                    ->weight(FontWeight::Bold)
                    ->sortable(query: static fn (Builder $query, string $direction): Builder => $query->orderBy('academic_students.full_name', $direction))
                    ->searchable(query: static fn (Builder $query, string $search): Builder => $query->where('academic_students.full_name', 'like', '%'.trim($search).'%'))
                    ->wrap(),

                TextColumn::make('sk_number')
                    ->label(__('yudisium.numbering.columns.sk_number'))
                    ->placeholder('-')
                    ->searchable(query: static fn (Builder $query, string $search): Builder => $query->where('yudisium_applications.sk_number', 'like', '%'.trim($search).'%'))
                    ->wrap(),

                TextColumn::make('sk_date')
                    ->label(__('yudisium.numbering.columns.sk_date'))
                    ->formatStateUsing(static fn (mixed $state): string => AcademicPeriod::formatLocalizedDate($state) ?? '-')
                    ->placeholder('-'),

                TextColumn::make('diploma_number')
                    ->label(__('yudisium.numbering.columns.diploma_number'))
                    ->placeholder('-')
                    ->searchable(query: static fn (Builder $query, string $search): Builder => $query->where('yudisium_applications.diploma_number', 'like', '%'.trim($search).'%'))
                    ->wrap(),

                TextColumn::make('diploma_date')
                    ->label(__('yudisium.numbering.columns.diploma_date'))
                    ->formatStateUsing(static fn (mixed $state): string => AcademicPeriod::formatLocalizedDate($state) ?? '-')
                    ->placeholder('-'),

                TextColumn::make('transcript_number')
                    ->label(__('yudisium.numbering.columns.transcript_number'))
                    ->placeholder('-')
                    ->searchable(query: static fn (Builder $query, string $search): Builder => $query->where('yudisium_applications.transcript_number', 'like', '%'.trim($search).'%'))
                    ->wrap(),

                TextColumn::make('transcript_date')
                    ->label(__('yudisium.numbering.columns.transcript_date'))
                    ->formatStateUsing(static fn (mixed $state): string => AcademicPeriod::formatLocalizedDate($state) ?? '-')
                    ->placeholder('-'),

                TextColumn::make('pisn_number')
                    ->label(__('yudisium.numbering.columns.pisn_number'))
                    ->placeholder('-')
                    ->searchable(query: static fn (Builder $query, string $search): Builder => $query->where('yudisium_applications.pisn_number', 'like', '%'.trim($search).'%'))
                    ->wrap(),

                TextColumn::make('diploma_collected_at')
                    ->label(__('yudisium.numbering.columns.diploma_collected_at'))
                    ->formatStateUsing(static fn (mixed $state): string => AcademicPeriod::formatLocalizedDate($state) ?? '-')
                    ->placeholder('-'),

                TextColumn::make('skpi_number')
                    ->label(__('yudisium.numbering.columns.skpi_number'))
                    ->placeholder('-')
                    ->searchable(query: static fn (Builder $query, string $search): Builder => $query->where('yudisium_applications.skpi_number', 'like', '%'.trim($search).'%'))
                    ->wrap(),

                TextColumn::make('skpi_date')
                    ->label(__('yudisium.numbering.columns.skpi_date'))
                    ->formatStateUsing(static fn (mixed $state): string => AcademicPeriod::formatLocalizedDate($state) ?? '-')
                    ->placeholder('-'),
            ])
            ->filters([
                SelectFilter::make('yudisium_period_id')
                    ->label(__('yudisium.numbering.filters.yudisium_period'))
                    ->placeholder(__('yudisium.numbering.filters.all_yudisium_periods'))
                    ->options(static fn (): array => app(YudisiumService::class)->getYudisiumPeriodOptions())
                    ->default(static fn (): ?int => app(YudisiumService::class)->resolveDefaultActiveYudisiumPeriodId())
                    ->searchable()
                    ->native(false)
                    ->query(static function (Builder $query, array $data): Builder {
                        $periodId = $data['value'] ?? null;

                        if (! is_numeric($periodId) || (int) $periodId <= 0) {
                            return $query;
                        }

                        return $query->where('yudisium_applications.yudisium_period_id', (int) $periodId);
                    }),

                SelectFilter::make('unit')
                    ->label(__('yudisium.numbering.filters.study_program'))
                    ->options(static fn (): array => app(YudisiumService::class)->getUnitFilterOptions())
                    ->default(static fn (): string => app(YudisiumService::class)->resolveDefaultUnitKey())
                    ->searchable()
                    ->native(false)
                    ->query(static function (Builder $query, array $data): Builder {
                        $unitKey = is_string($data['value'] ?? null) ? trim($data['value']) : '';

                        if ($unitKey === '') {
                            return $query;
                        }

                        $programIds = app(YudisiumService::class)->resolveLeafStudyProgramIds($unitKey);

                        if ($programIds === []) {
                            return $query->whereRaw('1 = 0');
                        }

                        return $query->whereIn('academic_students.study_program_id', $programIds);
                    }),
            ], layout: FiltersLayout::AboveContent)
            ->filtersFormColumns(['default' => 1, 'md' => 2])
            ->emptyStateHeading(__('yudisium.numbering.empty_table'));
    }

    /**
     * Register ALL 4 document numbering header actions unconditionally.
     *
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            $this->makeNumberingAction(
                name: 'numberSk',
                docType: 'sk',
                label: __('yudisium.numbering.actions.sk'),
                modalHeading: __('yudisium.numbering.modals.sk_heading'),
                docLabel: __('yudisium.numbering.modals.doc_labels.sk'),
            ),
            $this->makeNumberingAction(
                name: 'numberDiploma',
                docType: 'diploma',
                label: __('yudisium.numbering.actions.diploma'),
                modalHeading: __('yudisium.numbering.modals.diploma_heading'),
                docLabel: __('yudisium.numbering.modals.doc_labels.diploma'),
            ),
            $this->makeNumberingAction(
                name: 'numberTranscript',
                docType: 'transcript',
                label: __('yudisium.numbering.actions.transcript'),
                modalHeading: __('yudisium.numbering.modals.transcript_heading'),
                docLabel: __('yudisium.numbering.modals.doc_labels.transcript'),
            ),
            $this->makeNumberingAction(
                name: 'numberSkpi',
                docType: 'skpi',
                label: __('yudisium.numbering.actions.skpi'),
                modalHeading: __('yudisium.numbering.modals.skpi_heading'),
                docLabel: __('yudisium.numbering.modals.doc_labels.skpi'),
            ),
        ];
    }

    /**
     * Construct a standardized native Filament 5 document numbering modal action.
     */
    protected function makeNumberingAction(
        string $name,
        string $docType,
        string $label,
        string $modalHeading,
        string $docLabel,
    ): Action {
        $line1 = e(__('yudisium.numbering.modals.callout_line_1'));
        $line2 = e(__('yudisium.numbering.modals.callout_line_2', ['label' => $docLabel]));

        return Action::make($name)
            ->label($label)
            ->icon('heroicon-m-pencil')
            ->color('primary')
            ->visible(static fn (): bool => self::canManage())
            ->modalHeading($modalHeading)
            ->modalWidth('xl')
            ->modalSubmitActionLabel(__('yudisium.numbering.modals.submit'))
            ->modalSubmitAction(static fn (Action $action): Action => $action->color('success')->icon(Heroicon::OutlinedCheck))
            ->modalCancelActionLabel(__('yudisium.actions.cancel'))
            ->schema([
                Callout::make()
                    ->info()
                    ->icon(Heroicon::OutlinedInformationCircle)
                    ->description(new HtmlString(sprintf('<p>%s</p><p style="margin-top: 0.35rem; font-weight: 600;">%s</p>', $line1, $line2))),

                TextInput::make('pattern')
                    ->label(__('yudisium.numbering.modals.fields.pattern'))
                    ->placeholder(__('yudisium.numbering.modals.fields.pattern_placeholder'))
                    ->maxLength(120)
                    ->required(),

                TextInput::make('start_number')
                    ->label(__('yudisium.numbering.modals.fields.start_number'))
                    ->numeric()
                    ->integer()
                    ->minValue(1)
                    ->default(1)
                    ->required(),

                DatePicker::make('document_date')
                    ->label(__('yudisium.numbering.modals.fields.document_date'))
                    ->displayFormat('d-m-Y')
                    ->format('Y-m-d')
                    ->native(false)
                    ->default(static fn (): string => now()->toDateString())
                    ->required(),
            ])
            ->action(function (array $data) use ($docType, $docLabel): void {
                abort_unless(self::canManage(), 403);

                $filters = is_array($this->tableFilters) ? $this->tableFilters : [];
                $yudisiumPeriodId = is_numeric($filters['yudisium_period_id']['value'] ?? null)
                    ? (int) $filters['yudisium_period_id']['value']
                    : null;
                $unitKey = is_string($filters['unit']['value'] ?? null)
                    ? trim($filters['unit']['value'])
                    : null;

                $count = app(YudisiumService::class)->generateDocumentNumbers(
                    docType: $docType,
                    pattern: (string) ($data['pattern'] ?? ''),
                    startNumber: (int) ($data['start_number'] ?? 1),
                    date: (string) ($data['document_date'] ?? now()->toDateString()),
                    yudisiumPeriodId: $yudisiumPeriodId,
                    unitKey: $unitKey,
                );

                $this->resetTable();

                if ($count === 0) {
                    Notification::make()
                        ->warning()
                        ->title(__('yudisium.numbering.notifications.no_participants'))
                        ->send();

                    return;
                }

                Notification::make()
                    ->success()
                    ->title(__('yudisium.numbering.notifications.generated', [
                        'count' => $count,
                        'label' => $docLabel,
                    ]))
                    ->send();
            });
    }
}
