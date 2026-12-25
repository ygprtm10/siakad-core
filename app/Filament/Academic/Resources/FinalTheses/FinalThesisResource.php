<?php

namespace App\Filament\Academic\Resources\FinalTheses;

use App\Enums\UserRole;
use App\Filament\Academic\Resources\FinalTheses\Pages\CreateFinalThesis;
use App\Filament\Academic\Resources\FinalTheses\Pages\ListFinalTheses;
use App\Filament\Academic\Resources\LectureClasses\LectureClassResource;
use App\Models\Academic\FinalThesis;
use App\Models\Academic\FinalThesisMember;
use App\Models\User;
use App\Services\Academic\FinalThesisService;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

/**
 * Native Filament 5 resource for SIM Akademik
 * Perkuliahan > Data Tugas Akhir > Daftar Tugas Akhir (slug: list-ta).
 *
 * Uses the locked $navigationParentItem nested sidebar pattern (no Filament Cluster).
 *
 * Deferred by design (intentionally omitted in this phase — zero dead links):
 * - Per-row action buttons (`recordActions([])`)
 * - Record View / Edit pages and the 5 record sub-navigation tabs:
 *   1. Detail Tugas Akhir
 *   2. Bimbingan
 *   3. Syarat & Jadwal Ujian
 *   4. Nilai per Tahap
 *   5. Nilai Akhir
 */
class FinalThesisResource extends Resource
{
    protected static ?string $model = FinalThesis::class;

    protected static ?string $slug = 'list-ta';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected static ?int $navigationSort = 1;

    public static function getNavigationGroup(): ?string
    {
        return __('academic.nav_groups.perkuliahan');
    }

    public static function getNavigationParentItem(): ?string
    {
        return 'academic.perkuliahan.data_tugas_akhir';
    }

    public static function getNavigationLabel(): string
    {
        return __('academic.final_theses.nav_label');
    }

    public static function getModelLabel(): string
    {
        return __('academic.final_theses.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('academic.final_theses.plural_label');
    }

    public static function canViewAny(): bool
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

    public static function canCreate(): bool
    {
        return self::canManage();
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return self::canManage();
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

    /**
     * @return Builder<FinalThesis>
     */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->with([
                'student.studyProgram',
                'student.entryPeriod',
                'startAcademicPeriod',
                'advisors.lecturer',
                'examiners.lecturer',
            ]);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Callout::make()
                    ->info()
                    ->description(__('academic.final_theses.notices.create_progress')),

                Section::make(__('academic.final_theses.sections.data'))
                    ->schema([
                        Select::make('student_id')
                            ->label(__('academic.final_theses.fields.student'))
                            ->placeholder(__('academic.final_theses.placeholders.search_student'))
                            ->options(static fn (?FinalThesis $record): array => app(FinalThesisService::class)
                                ->getStudentOptions($record?->student_id))
                            ->searchable()
                            ->native(false)
                            ->required(),

                        RichEditor::make('title')
                            ->label(__('academic.final_theses.fields.title'))
                            ->toolbarButtons(['bold', 'italic', 'underline'])
                            ->required(),

                        RichEditor::make('title_en')
                            ->label(__('academic.final_theses.fields.title_en'))
                            ->toolbarButtons(['bold', 'italic', 'underline'])
                            ->nullable(),

                        TextInput::make('topic')
                            ->label(__('academic.final_theses.fields.topic'))
                            ->maxLength(255)
                            ->required(),

                        TextInput::make('topic_en')
                            ->label(__('academic.final_theses.fields.topic_en'))
                            ->maxLength(255)
                            ->nullable(),

                        Grid::make(['default' => 1, 'md' => 2])
                            ->schema([
                                DatePicker::make('submission_date')
                                    ->label(__('academic.final_theses.fields.submission_date'))
                                    ->displayFormat('d-m-Y')
                                    ->native(false)
                                    ->required(),

                                Select::make('status')
                                    ->label(__('academic.final_theses.fields.status'))
                                    ->options(static fn (): array => FinalThesisService::statusOptions())
                                    ->default(FinalThesis::STATUS_ACTIVE)
                                    ->native(false)
                                    ->required(),

                                DatePicker::make('start_date')
                                    ->label(__('academic.final_theses.fields.start_date'))
                                    ->displayFormat('d-m-Y')
                                    ->native(false)
                                    ->required(),

                                DatePicker::make('end_date')
                                    ->label(__('academic.final_theses.fields.end_date'))
                                    ->displayFormat('d-m-Y')
                                    ->native(false)
                                    ->nullable(),

                                DatePicker::make('sk_date')
                                    ->label(__('academic.final_theses.fields.sk_date'))
                                    ->displayFormat('d-m-Y')
                                    ->native(false)
                                    ->nullable(),

                                TextInput::make('sk_number')
                                    ->label(__('academic.final_theses.fields.sk_number'))
                                    ->maxLength(100)
                                    ->nullable(),

                                Select::make('start_academic_period_id')
                                    ->label(__('academic.final_theses.fields.start_period'))
                                    ->placeholder(__('academic.final_theses.placeholders.start_period'))
                                    ->options(static fn (): array => app(FinalThesisService::class)->getAcademicPeriodOptions())
                                    ->searchable()
                                    ->native(false)
                                    ->required(),

                                Select::make('end_academic_period_id')
                                    ->label(__('academic.final_theses.fields.end_period'))
                                    ->placeholder(__('academic.final_theses.placeholders.end_period'))
                                    ->options(static fn (): array => app(FinalThesisService::class)->getAcademicPeriodOptions())
                                    ->searchable()
                                    ->native(false)
                                    ->nullable(),
                            ]),

                        Textarea::make('abstract')
                            ->label(__('academic.final_theses.fields.abstract'))
                            ->rows(6)
                            ->nullable(),

                        FileUpload::make('final_file_path')
                            ->label(__('academic.final_theses.fields.final_file'))
                            ->disk('public')
                            ->directory('final-theses')
                            ->acceptedFileTypes([
                                'application/pdf',
                                'application/msword',
                                'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                            ])
                            ->maxSize(20480)
                            ->helperText(__('academic.final_theses.helpers.final_file'))
                            ->downloadable()
                            ->openable()
                            ->nullable(),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('submission_date', 'desc')
            ->searchPlaceholder(__('academic.final_theses.placeholders.search'))
            ->columns([
                TextColumn::make('student.full_name')
                    ->label(__('academic.final_theses.columns.student_name'))
                    ->weight(FontWeight::Bold)
                    ->description(static fn (FinalThesis $record): string => (string) ($record->student?->nim ?? '-'))
                    ->searchable(
                        query: static function (Builder $query, string $search): Builder {
                            $like = '%'.trim($search).'%';

                            return $query->whereHas('student', static function (Builder $q) use ($like): void {
                                $q->withoutUnitScope()
                                    ->where('full_name', 'like', $like)
                                    ->orWhere('nim', 'like', $like);
                            });
                        },
                    )
                    ->wrap(),

                TextColumn::make('program_and_entry')
                    ->label(__('academic.final_theses.columns.program_and_entry'))
                    ->state(static fn (FinalThesis $record): string => (string) ($record->student?->studyProgram?->formatted_name ?? '-'))
                    ->description(static fn (FinalThesis $record): string => app(FinalThesisService::class)
                        ->formatStudentEntryPeriodLabel($record->student))
                    ->wrap(),

                TextColumn::make('title')
                    ->label(__('academic.final_theses.columns.title'))
                    ->state(static fn (FinalThesis $record): string => FinalThesisService::thesisTypeLabel((string) $record->thesis_type))
                    ->weight(FontWeight::Bold)
                    ->description(static fn (FinalThesis $record): string => Str::limit(
                        app(FinalThesisService::class)->sanitizePlainTitle($record->title),
                        115,
                    ))
                    ->tooltip(static fn (FinalThesis $record): string => app(FinalThesisService::class)
                        ->sanitizePlainTitle($record->title))
                    ->searchable(
                        query: static function (Builder $query, string $search): Builder {
                            $like = '%'.trim($search).'%';

                            return $query->where(static function (Builder $inner) use ($like): void {
                                $inner->where('title', 'like', $like)
                                    ->orWhere('topic', 'like', $like);
                            });
                        },
                    )
                    ->wrap(),

                TextColumn::make('members_display')
                    ->label(__('academic.final_theses.columns.members'))
                    ->state(static fn (FinalThesis $record): HtmlString => self::formatMembersColumnHtml($record))
                    ->html()
                    ->wrap(),

                TextColumn::make('current_stage_name')
                    ->label(__('academic.final_theses.columns.stage'))
                    ->placeholder('-')
                    ->wrap(),

                TextColumn::make('grade_display')
                    ->label(__('academic.final_theses.columns.grade'))
                    ->state(static fn (FinalThesis $record): string => app(FinalThesisService::class)->formatGradeDisplay($record)
                        ?? __('academic.final_theses.missing_grade'))
                    ->badge(static fn (FinalThesis $record): bool => app(FinalThesisService::class)->formatGradeDisplay($record) === null)
                    ->color(static fn (FinalThesis $record): ?string => app(FinalThesisService::class)->formatGradeDisplay($record) === null ? 'warning' : null)
                    ->weight(static fn (FinalThesis $record): ?FontWeight => app(FinalThesisService::class)->formatGradeDisplay($record) !== null ? FontWeight::SemiBold : null)
                    ->wrap(),

                TextColumn::make('status_badges')
                    ->label(__('academic.final_theses.columns.status'))
                    ->state(static function (FinalThesis $record): array {
                        $badges = [FinalThesisService::statusLabel((string) $record->status)];

                        if ($record->is_rule_changed) {
                            $badges[] = __('academic.final_theses.rule_changed_badge');
                        }

                        return $badges;
                    })
                    ->badge()
                    ->listWithLineBreaks()
                    ->color(static function (string $state, FinalThesis $record): string {
                        if ($state === __('academic.final_theses.rule_changed_badge')) {
                            return 'warning';
                        }

                        return FinalThesisService::statusColor((string) $record->status);
                    })
                    ->alignCenter(),
            ])
            ->filters([
                SelectFilter::make('unit')
                    ->label(__('academic.final_theses.filters.unit'))
                    ->options(static fn (): array => app(FinalThesisService::class)->getUnitFilterOptions())
                    ->default(static fn (): string => app(FinalThesisService::class)->resolveDefaultUnitKey())
                    ->searchable()
                    ->native(false)
                    ->query(static function (Builder $query, array $data): Builder {
                        $unitKey = is_string($data['value'] ?? null) ? trim($data['value']) : '';

                        if ($unitKey === '') {
                            return $query;
                        }

                        $programIds = app(FinalThesisService::class)->resolveLeafStudyProgramIds($unitKey);

                        if ($programIds === []) {
                            return $query->whereRaw('1 = 0');
                        }

                        return $query->whereHas('student', static fn (Builder $q): Builder => $q
                            ->withoutUnitScope()
                            ->whereIn('study_program_id', $programIds));
                    }),

                SelectFilter::make('start_academic_period_id')
                    ->label(__('academic.final_theses.filters.start_period'))
                    ->placeholder(__('academic.final_theses.filters.select_period'))
                    ->options(static fn (): array => app(FinalThesisService::class)->getAcademicPeriodOptions())
                    ->searchable()
                    ->native(false),

                SelectFilter::make('entry_period')
                    ->label(__('academic.final_theses.filters.entry_period'))
                    ->placeholder(__('academic.final_theses.filters.all_entry_periods'))
                    ->options(static fn (): array => app(FinalThesisService::class)->getEntryPeriodOptions())
                    ->searchable()
                    ->native(false)
                    ->query(static function (Builder $query, array $data): Builder {
                        $entryPeriod = is_string($data['value'] ?? null) ? trim($data['value']) : '';

                        if ($entryPeriod === '') {
                            return $query;
                        }

                        return $query->whereHas('student', static function (Builder $q) use ($entryPeriod): void {
                            $q->withoutUnitScope();
                            app(FinalThesisService::class)->applyEntryPeriodFilter($q, [$entryPeriod]);
                        });
                    }),

                SelectFilter::make('completeness')
                    ->label(__('academic.final_theses.filters.completeness'))
                    ->placeholder(__('academic.final_theses.filters.select_completeness'))
                    ->options(static fn (): array => FinalThesisService::completenessOptions())
                    ->native(false)
                    ->query(static function (Builder $query, array $data): Builder {
                        $completeness = is_string($data['value'] ?? null) ? trim($data['value']) : null;

                        if ($completeness === null || $completeness === '') {
                            return $query;
                        }

                        return app(FinalThesisService::class)->applyCompletenessFilter($query, $completeness);
                    }),

                SelectFilter::make('status')
                    ->label(__('academic.final_theses.filters.status'))
                    ->options(static fn (): array => FinalThesisService::statusOptions())
                    ->default(FinalThesis::STATUS_ACTIVE)
                    ->native(false),

                SelectFilter::make('stage_rule_status')
                    ->label(__('academic.final_theses.filters.stage_rule_status'))
                    ->placeholder(__('academic.final_theses.filters.all_stage_rules'))
                    ->options(static fn (): array => FinalThesisService::ruleFilterOptions())
                    ->native(false)
                    ->query(static function (Builder $query, array $data): Builder {
                        $value = is_string($data['value'] ?? null) ? trim($data['value']) : '';

                        return match ($value) {
                            'normal' => $query->where('is_rule_changed', false),
                            'changed' => $query->where('is_rule_changed', true),
                            default => $query,
                        };
                    }),

                Filter::make('stage')
                    ->schema([
                        Select::make('value')
                            ->label(__('academic.final_theses.filters.stage'))
                            ->options(static fn (): array => FinalThesisService::defaultStageOptions())
                            ->placeholder(static fn (mixed $livewire): string => self::isStartPeriodSelected($livewire)
                                ? __('academic.final_theses.filters.all_stages')
                                : __('academic.final_theses.filters.select_unit_period_first'))
                            ->disabled(static fn (mixed $livewire): bool => ! self::isStartPeriodSelected($livewire))
                            ->searchable()
                            ->native(false),
                    ])
                    ->query(static function (Builder $query, array $data): Builder {
                        $stage = is_string($data['value'] ?? null) ? trim($data['value']) : '';

                        if ($stage === '') {
                            return $query;
                        }

                        return $query->where('current_stage_name', $stage);
                    }),
            ], layout: FiltersLayout::AboveContent)
            ->filtersFormColumns(['default' => 1, 'md' => 2])
            ->recordActions([])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->label(__('academic.final_theses.actions.bulk_delete'))
                        ->color('danger')
                        ->requiresConfirmation()
                        ->visible(static fn (): bool => self::canManage()),
                ]),
            ])
            ->emptyStateHeading(__('academic.final_theses.empty_table'));
    }

    /**
     * Determine whether the Periode Mulai filter is currently selected on the list component.
     */
    private static function isStartPeriodSelected(mixed $livewire): bool
    {
        if (! is_object($livewire) || ! property_exists($livewire, 'tableFilters')) {
            return false;
        }

        $filters = is_array($livewire->tableFilters) ? $livewire->tableFilters : [];
        $period = $filters['start_academic_period_id']['value'] ?? null;

        return filled($period);
    }

    /**
     * Build escaped stacked HTML summary for Dosen Pembimbing dan Penguji column.
     */
    private static function formatMembersColumnHtml(FinalThesis $record): HtmlString
    {
        $advisors = $record->advisors;
        $examiners = $record->examiners;

        if ($advisors->isEmpty() && $examiners->isEmpty()) {
            return new HtmlString(
                '<span style="color: #d97706; font-weight: 600;">'.e(__('academic.final_theses.missing_both_members')).'</span>',
            );
        }

        $parts = [];

        if ($advisors->isNotEmpty()) {
            $lines = ['<div style="font-weight: 600;">'.e(__('academic.final_theses.advisors_heading')).'</div>'];
            foreach ($advisors->values() as $idx => $member) {
                /** @var FinalThesisMember $member */
                $lines[] = '<div>'.e(($idx + 1).'. '.($member->lecturer?->full_name_with_titles ?? '-')).'</div>';
            }
            $parts[] = '<div>'.implode('', $lines).'</div>';
        } else {
            $parts[] = '<div style="color: #d97706; font-weight: 600;">'.e(__('academic.final_theses.missing_supervisor')).'</div>';
        }

        if ($examiners->isNotEmpty()) {
            $lines = ['<div style="font-weight: 600; margin-top: 4px;">'.e(__('academic.final_theses.examiners_heading')).'</div>'];
            foreach ($examiners->values() as $idx => $member) {
                /** @var FinalThesisMember $member */
                $lines[] = '<div>'.e(($idx + 1).'. '.($member->lecturer?->full_name_with_titles ?? '-')).'</div>';
            }
            $parts[] = '<div>'.implode('', $lines).'</div>';
        } else {
            $parts[] = '<div style="color: #d97706; font-weight: 600; margin-top: 4px;">'.e(__('academic.final_theses.missing_examiner')).'</div>';
        }

        return new HtmlString(implode('', $parts));
    }

    public static function getPages(): array
    {
        return [
            'index' => ListFinalTheses::route('/'),
            'create' => CreateFinalThesis::route('/tambah'),
        ];
    }
}
