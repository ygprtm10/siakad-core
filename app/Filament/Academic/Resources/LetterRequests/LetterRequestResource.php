<?php

namespace App\Filament\Academic\Resources\LetterRequests;

use App\Filament\Academic\Resources\LetterRequests\Pages\CreateLetterRequest;
use App\Filament\Academic\Resources\LetterRequests\Pages\EditLetterRequest;
use App\Filament\Academic\Resources\LetterRequests\Pages\ListLetterRequests;
use App\Filament\Academic\Resources\LetterRequests\Pages\ViewLetterRequest;
use App\Models\Academic\Announcement;
use App\Models\Academic\Employee;
use App\Models\Academic\LetterRequest;
use App\Models\Academic\LetterTemplate;
use App\Models\Academic\LetterTemplateNumbering;
use App\Models\Academic\Student;
use App\Models\Reference\AcademicPeriod;
use App\Services\Academic\LetterRequestService;
use App\Services\Academic\LetterTemplateService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

/**
 * Native Filament 5 Resource for SIM Akademik (/academic) Portal > Pengajuan Surat
 * (SEVIMA list-pengajuansurat / data-pengajuansurat) integrated dynamically with
 * Setting > Setting Persuratan templates and numbering rules.
 */
class LetterRequestResource extends Resource
{
    protected static ?string $model = LetterRequest::class;

    protected static ?string $slug = 'list-pengajuansurat';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected static ?int $navigationSort = 8;

    protected static ?string $recordTitleAttribute = 'applicant_name';

    /**
     * Per-request memoized work-unit label map to prevent N+1 queries during table rendering.
     *
     * @var array<string, string>|null
     */
    private static ?array $unitLabelCache = null;

    public static function getNavigationGroup(): ?string
    {
        return __('academic.nav_groups.portal');
    }

    public static function getNavigationLabel(): string
    {
        return __('academic.letter_requests.navigation_label');
    }

    public static function getModelLabel(): string
    {
        return __('academic.letter_requests.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('academic.letter_requests.plural_label');
    }

    /**
     * Eager-load relations needed for zero-N+1 list rendering and modal inspection.
     *
     * @return Builder<LetterRequest>
     */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with([
            'academicPeriod',
            'letterTemplate.numberings',
            'student',
            'employee',
            'validator',
        ]);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Grid::make(['default' => 1, 'lg' => 12])
                    ->schema([
                        Group::make()
                            ->columnSpan(['default' => 1, 'lg' => 7])
                            ->schema([
                                Section::make(__('academic.letter_requests.sections.applicant_role'))
                                    ->schema([
                                        ToggleButtons::make('applicant_role')
                                            ->hiddenLabel()
                                            ->options(static fn (): array => LetterRequest::applicantRoleOptions())
                                            ->default(LetterRequest::ROLE_STUDENT)
                                            ->inline()
                                            ->live()
                                            ->required()
                                            ->afterStateUpdated(static function (Set $set): void {
                                                $set('student_id', null);
                                                $set('employee_id', null);
                                                $set('unit_type', null);
                                                $set('unit_id', null);
                                                $set('letter_template_id', null);
                                            }),
                                    ]),

                                Section::make(__('academic.letter_requests.sections.applicant_info'))
                                    ->schema([
                                        Select::make('student_id')
                                            ->label(__('academic.letter_requests.fields.student'))
                                            ->placeholder(__('academic.letter_requests.placeholders.student'))
                                            ->visible(static fn (Get $get): bool => ($get('applicant_role') ?? LetterRequest::ROLE_STUDENT) === LetterRequest::ROLE_STUDENT)
                                            ->required(static fn (Get $get): bool => ($get('applicant_role') ?? LetterRequest::ROLE_STUDENT) === LetterRequest::ROLE_STUDENT)
                                            ->searchable()
                                            ->native(false)
                                            ->live()
                                            ->options(static fn (): array => self::getInitialStudentOptions())
                                            ->getSearchResultsUsing(static fn (string $search): array => self::searchStudentOptions($search))
                                            ->getOptionLabelUsing(static fn (mixed $value): ?string => self::resolveStudentOptionLabel($value))
                                            ->afterStateUpdated(static function (mixed $state, Set $set): void {
                                                $resolved = app(LetterRequestService::class)->resolveApplicantUnit(
                                                    LetterRequest::ROLE_STUDENT,
                                                    is_numeric($state) ? (int) $state : null,
                                                    null,
                                                );

                                                $set('unit_type', $resolved['unit_type']);
                                                $set('unit_id', $resolved['unit_id']);
                                                $set('letter_template_id', null);
                                            }),

                                        Select::make('employee_id')
                                            ->label(__('academic.letter_requests.fields.lecturer'))
                                            ->placeholder(__('academic.letter_requests.placeholders.lecturer'))
                                            ->visible(static fn (Get $get): bool => $get('applicant_role') === LetterRequest::ROLE_LECTURER)
                                            ->required(static fn (Get $get): bool => $get('applicant_role') === LetterRequest::ROLE_LECTURER)
                                            ->searchable()
                                            ->native(false)
                                            ->live()
                                            ->options(static fn (): array => self::getInitialEmployeeOptions())
                                            ->getSearchResultsUsing(static fn (string $search): array => self::searchEmployeeOptions($search))
                                            ->getOptionLabelUsing(static fn (mixed $value): ?string => self::resolveEmployeeOptionLabel($value))
                                            ->afterStateUpdated(static function (mixed $state, Set $set): void {
                                                $resolved = app(LetterRequestService::class)->resolveApplicantUnit(
                                                    LetterRequest::ROLE_LECTURER,
                                                    null,
                                                    is_numeric($state) ? (int) $state : null,
                                                );

                                                $set('unit_type', $resolved['unit_type']);
                                                $set('unit_id', $resolved['unit_id']);
                                                $set('letter_template_id', null);
                                            }),

                                        Hidden::make('unit_type'),
                                        Hidden::make('unit_id'),

                                        TextEntry::make('unit_label_display')
                                            ->label(__('academic.letter_requests.fields.unit'))
                                            ->state(static function (Get $get): string {
                                                $unitType = $get('unit_type');
                                                $unitId = $get('unit_id');

                                                if (filled($unitType) && is_numeric($unitId)) {
                                                    return self::resolveMemoizedUnitLabel((string) $unitType, (int) $unitId);
                                                }

                                                $role = (string) ($get('applicant_role') ?? LetterRequest::ROLE_STUDENT);
                                                $studentId = is_numeric($get('student_id')) ? (int) $get('student_id') : null;
                                                $employeeId = is_numeric($get('employee_id')) ? (int) $get('employee_id') : null;

                                                return app(LetterRequestService::class)
                                                    ->resolveApplicantUnit($role, $studentId, $employeeId)['unit_label'];
                                            }),
                                    ]),

                                Section::make(__('academic.letter_requests.sections.letter_choice'))
                                    ->schema([
                                        Radio::make('letter_template_id')
                                            ->hiddenLabel()
                                            ->options(static fn (Get $get): array => self::getAvailableTemplateOptions($get))
                                            ->visible(static fn (Get $get): bool => self::getAvailableTemplateOptions($get) !== [])
                                            ->required(static fn (Get $get): bool => self::getAvailableTemplateOptions($get) !== []),

                                        TextEntry::make('no_letter_templates_notice')
                                            ->hiddenLabel()
                                            ->state(__('academic.letter_requests.empty.no_templates'))
                                            ->helperText(__('academic.letter_requests.empty.no_templates_helper'))
                                            ->color('gray')
                                            ->visible(static fn (Get $get): bool => self::getAvailableTemplateOptions($get) === []),
                                    ]),

                                Section::make(__('academic.letter_requests.sections.letter_detail'))
                                    ->schema([
                                        Select::make('ref_academic_period_id')
                                            ->label(__('academic.letter_requests.fields.academic_period'))
                                            ->options(static fn (): array => app(LetterTemplateService::class)->getPreviewPeriodOptions())
                                            ->default(static fn (): ?int => app(LetterTemplateService::class)->resolveDefaultPreviewPeriodId())
                                            ->searchable()
                                            ->native(false)
                                            ->required(),

                                        Textarea::make('applicant_notes')
                                            ->label(__('academic.letter_requests.fields.applicant_notes'))
                                            ->rows(3)
                                            ->nullable(),

                                        FileUpload::make('attachment_path')
                                            ->label(__('academic.letter_requests.fields.attachment_path'))
                                            ->disk('public')
                                            ->directory('letter-requests')
                                            ->visibility('public')
                                            ->acceptedFileTypes(['application/pdf'])
                                            ->maxSize(2048)
                                            ->storeFileNamesIn('attachment_original_filename')
                                            ->helperText(__('academic.letter_requests.helpers.attachment_path'))
                                            ->downloadable()
                                            ->openable()
                                            ->nullable(),
                                    ]),
                            ]),

                        Group::make()
                            ->columnSpan(['default' => 1, 'lg' => 5])
                            ->schema([
                                Section::make(__('academic.letter_requests.sections.processing_status'))
                                    ->schema([
                                        TextEntry::make('status_display')
                                            ->label(__('academic.letter_requests.fields.status'))
                                            ->badge()
                                            ->state(static fn (?LetterRequest $record): string => LetterRequest::statusOptions()[$record?->status ?? LetterRequest::STATUS_PROCESSING]
                                                ?? __('academic.letter_requests.statuses.processing'))
                                            ->color(static fn (?LetterRequest $record): string => LetterRequest::statusColor($record?->status ?? LetterRequest::STATUS_PROCESSING)),

                                        TextEntry::make('validation_display')
                                            ->label(__('academic.letter_requests.fields.validation'))
                                            ->state(static fn (?LetterRequest $record): string => $record?->is_validated
                                                ? __('academic.letter_requests.validation_labels.validated')
                                                : __('academic.letter_requests.validation_labels.not_validated'))
                                            ->icon(static fn (?LetterRequest $record): Heroicon => $record?->is_validated
                                                ? Heroicon::OutlinedCheckCircle
                                                : Heroicon::OutlinedXCircle)
                                            ->iconColor(static fn (?LetterRequest $record): string => $record?->is_validated ? 'success' : 'danger')
                                            ->color(static fn (?LetterRequest $record): string => $record?->is_validated ? 'success' : 'danger'),

                                        TextEntry::make('letter_number_display')
                                            ->label(__('academic.letter_requests.fields.letter_number'))
                                            ->state(static fn (?LetterRequest $record): string => filled($record?->letter_number)
                                                ? (string) $record->letter_number
                                                : '-'),

                                        TextEntry::make('admin_notes_display')
                                            ->label(__('academic.letter_requests.fields.admin_notes'))
                                            ->state(static fn (?LetterRequest $record): string => filled($record?->admin_notes)
                                                ? (string) $record->admin_notes
                                                : '-'),
                                    ]),
                            ]),
                    ]),
            ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        $labels = __('academic.letter_requests');
        $extra = __('academic.portal_details');

        return $schema->components([
            Section::make($labels['sections']['applicant_info'])->columns(2)->schema([
                TextEntry::make('applicant_name_display')->label($extra['applicant_name_display'])->placeholder('-'),
                TextEntry::make('applicant_code_display')->label($extra['applicant_code_display'])->placeholder('-'),
                TextEntry::make('applicant_role')->label($extra['applicant_role'])->placeholder('-')->badge()->formatStateUsing(fn ($state) => LetterRequest::applicantRoleOptions()[$state] ?? $state),
                TextEntry::make('unit_label')->label($labels['fields']['unit'])->placeholder('-'),
            ]),
            Section::make($labels['sections']['letter_detail'])->columns(2)->schema([
                TextEntry::make('letter_type_label')->label($labels['columns']['letter_type'])->placeholder('-'),
                TextEntry::make('academicPeriod.name')->label($labels['fields']['academic_period'])->placeholder('-'),
                TextEntry::make('submitted_at')->label($labels['columns']['submitted_at'])->placeholder('-')->dateTime(),
                TextEntry::make('estimated_completion')->label($labels['columns']['estimated_completion'])->placeholder('-')->date(),
                TextEntry::make('applicant_notes')->label($labels['fields']['applicant_notes'])->placeholder('-'),
                TextEntry::make('attachment_original_filename')->label($labels['fields']['attachment_path'])->placeholder('-')
                    ->url(fn (LetterRequest $record) => $record->attachment_path
                        ? Storage::disk('public')->url($record->attachment_path)
                        : null)->openUrlInNewTab(),
            ]),
            Section::make($labels['sections']['processing_status'])->columns(2)->schema([
                TextEntry::make('status')->label($labels['fields']['status'])->placeholder('-')->badge()->formatStateUsing(fn ($state) => LetterRequest::statusOptions()[$state] ?? $state)->color(fn ($state) => LetterRequest::statusColor($state)),
                TextEntry::make('letter_number')->label($labels['fields']['letter_number'])->placeholder('-'),
                TextEntry::make('is_validated')->label($labels['fields']['validation'])->placeholder('-')->formatStateUsing(fn ($state) => $state ? $extra['yes'] : $extra['no']),
                TextEntry::make('validator.name')->label($extra['validator'])->placeholder('-'),
                TextEntry::make('validated_at')->label($extra['validated_at'])->placeholder('-')->dateTime(),
                TextEntry::make('completed_at')->label($extra['completed_at'])->placeholder('-')->dateTime(),
                TextEntry::make('admin_notes')->label($labels['fields']['admin_notes'])->placeholder('-'),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('submitted_at', 'desc')
            ->emptyStateHeading(__('academic.letter_requests.empty.table'))
            ->columns([
                TextColumn::make('applicant_name_display')
                    ->label(__('academic.letter_requests.columns.applicant'))
                    ->weight(FontWeight::SemiBold)
                    ->getStateUsing(static fn (LetterRequest $record): string => $record->applicant_name_display)
                    ->description(static fn (LetterRequest $record): string => $record->applicant_code_display)
                    ->searchable(query: static function (Builder $query, string $search): Builder {
                        return $query->where(static function (Builder $subQuery) use ($search): void {
                            $subQuery->where('applicant_name', 'like', "%{$search}%")
                                ->orWhere('applicant_code', 'like', "%{$search}%")
                                ->orWhereHas('student', static function (Builder $studentQuery) use ($search): void {
                                    $studentQuery->where('full_name', 'like', "%{$search}%")
                                        ->orWhere('nim', 'like', "%{$search}%");
                                })
                                ->orWhereHas('employee', static function (Builder $employeeQuery) use ($search): void {
                                    $employeeQuery->where('full_name', 'like', "%{$search}%")
                                        ->orWhere('nip', 'like', "%{$search}%");
                                });
                        });
                    })
                    ->wrap(),

                TextColumn::make('letter_type')
                    ->label(__('academic.letter_requests.columns.letter_type'))
                    ->formatStateUsing(static fn (LetterRequest $record): string => $record->letter_type_label)
                    ->wrap(),

                TextColumn::make('unit_label')
                    ->label(__('academic.letter_requests.columns.unit'))
                    ->getStateUsing(static fn (LetterRequest $record): string => self::resolveMemoizedUnitLabel(
                        (string) $record->unit_type,
                        (int) $record->unit_id,
                    ))
                    ->wrap(),

                TextColumn::make('academicPeriod.name')
                    ->label(__('academic.letter_requests.columns.academic_period'))
                    ->placeholder('-'),

                TextColumn::make('submitted_at')
                    ->label(__('academic.letter_requests.columns.submitted_at'))
                    ->formatStateUsing(static fn (LetterRequest $record): string => Announcement::formatDisplayDateTime($record->submitted_at))
                    ->sortable(),

                TextColumn::make('estimated_completion')
                    ->label(__('academic.letter_requests.columns.estimated_completion'))
                    ->formatStateUsing(static fn (LetterRequest $record): string => $record->estimated_completion !== null
                        ? $record->estimated_completion->copy()->locale(app()->getLocale())->translatedFormat('j M Y')
                        : '-')
                    ->placeholder('-'),

                TextColumn::make('letter_number')
                    ->label(__('academic.letter_requests.columns.letter_number'))
                    ->searchable()
                    ->wrap(),

                TextColumn::make('status')
                    ->label(__('academic.letter_requests.columns.status'))
                    ->badge()
                    ->formatStateUsing(static fn (?string $state): string => LetterRequest::statusOptions()[$state ?? ''] ?? (string) $state)
                    ->color(static fn (?string $state): string => LetterRequest::statusColor($state)),

                TextColumn::make('applicant_notes')
                    ->label(__('academic.letter_requests.columns.applicant_notes'))
                    ->wrap(),
            ])
            ->filters([
                SelectFilter::make('applicant_role')
                    ->label(__('academic.letter_requests.filters.applicant_role'))
                    ->placeholder(__('academic.letter_requests.placeholders.all_applicant_roles'))
                    ->options(static fn (): array => LetterRequest::applicantRoleOptions())
                    ->native(false),

                SelectFilter::make('unit_key')
                    ->label(__('academic.letter_requests.filters.unit'))
                    ->placeholder(__('academic.letter_requests.placeholders.all_units'))
                    ->options(static fn (): array => app(LetterTemplateService::class)->getUnitOptions())
                    ->searchable()
                    ->native(false)
                    ->query(static function (Builder $query, array $data): Builder {
                        $unitKey = $data['value'] ?? null;

                        if (blank($unitKey)) {
                            return $query;
                        }

                        $tuples = app(LetterRequestService::class)->getMatchingUnitFilterTuples((string) $unitKey);

                        if ($tuples === []) {
                            return $query;
                        }

                        return $query->where(static function (Builder $subQuery) use ($tuples): void {
                            foreach ($tuples as $index => [$unitType, $unitId]) {
                                $method = $index === 0 ? 'where' : 'orWhere';
                                $subQuery->{$method}(static function (Builder $pairQuery) use ($unitType, $unitId): void {
                                    $pairQuery->where('unit_type', $unitType)
                                        ->where('unit_id', $unitId);
                                });
                            }
                        });
                    }),

                SelectFilter::make('letter_type')
                    ->label(__('academic.letter_requests.filters.letter_type'))
                    ->placeholder(__('academic.letter_requests.placeholders.all_letter_types'))
                    ->options(static fn (): array => LetterTemplate::pageFileOptions())
                    ->native(false),

                SelectFilter::make('ref_academic_period_id')
                    ->label(__('academic.letter_requests.filters.academic_period'))
                    ->placeholder(__('academic.letter_requests.placeholders.all_periods'))
                    ->options(static fn (): array => AcademicPeriod::query()
                        ->orderByDesc('code')
                        ->pluck('name', 'id')
                        ->all())
                    ->searchable()
                    ->native(false),

                SelectFilter::make('status')
                    ->label(__('academic.letter_requests.filters.status'))
                    ->placeholder(__('academic.letter_requests.placeholders.all_statuses'))
                    ->options(static fn (): array => LetterRequest::statusOptions())
                    ->native(false),
            ], layout: FiltersLayout::AboveContent)
            ->filtersFormColumns(3)
            ->recordActions([
                ViewAction::make()->button()->hiddenLabel()->size('sm')->color('info')
                    ->icon(Heroicon::OutlinedEye)->tooltip(__('academic.letter_requests.titles.detail')),
                Action::make('validateAndGenerate')
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->label(__('academic.letter_requests.actions.validate_generate'))
                    ->icon(Heroicon::OutlinedCheckCircle)
                    ->color('success')
                    ->tooltip(__('academic.letter_requests.actions.validate_generate'))
                    ->visible(static fn (LetterRequest $record): bool => $record->status === LetterRequest::STATUS_PROCESSING && blank($record->letter_number))
                    ->modalIcon(Heroicon::OutlinedCheckCircle)
                    ->modalIconColor('success')
                    ->modalHeading(__('academic.letter_requests.modals.validate.heading'))
                    ->modalCancelActionLabel(__('academic.letter_requests.modals.cancel'))
                    ->modalSubmitActionLabel(__('academic.letter_requests.modals.validate.submit'))
                    ->schema(static function (LetterRequest $record): array {
                        $context = app(LetterRequestService::class)->resolveValidationNumberingContext($record);

                        if ($context['mode'] === LetterTemplateNumbering::TYPE_AUTO && filled($context['preview_number'])) {
                            return [
                                Callout::make(__('academic.letter_requests.modals.validate.auto_heading'))
                                    ->description(__('academic.letter_requests.modals.validate.auto_notice', [
                                        'format' => $context['number_format'] ?? '-',
                                        'preview' => $context['preview_number'],
                                    ]))
                                    ->info(),
                            ];
                        }

                        return [
                            Callout::make(__('academic.letter_requests.modals.validate.manual_heading'))
                                ->description(__('academic.letter_requests.modals.validate.manual_notice'))
                                ->info(),

                            TextInput::make('letter_number')
                                ->label(__('academic.letter_requests.fields.letter_number'))
                                ->placeholder(__('academic.letter_requests.placeholders.letter_number'))
                                ->required()
                                ->maxLength(120)
                                ->dehydrateStateUsing(static fn (?string $state): string => trim((string) $state)),
                        ];
                    })
                    ->action(static function (LetterRequest $record, array $data): void {
                        $updated = app(LetterRequestService::class)->validateAndAssignNumber(
                            $record,
                            isset($data['letter_number']) ? (string) $data['letter_number'] : null,
                            Auth::id(),
                        );

                        Notification::make()
                            ->success()
                            ->title(__('academic.letter_requests.notifications.validated_title'))
                            ->body(__('academic.letter_requests.notifications.validated_body', [
                                'number' => $updated->letter_number ?? '-',
                            ]))
                            ->send();
                    }),

                Action::make('reject')
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->label(__('academic.letter_requests.actions.reject'))
                    ->icon(Heroicon::OutlinedXMark)
                    ->color('danger')
                    ->tooltip(__('academic.letter_requests.actions.reject'))
                    ->visible(static fn (LetterRequest $record): bool => $record->status === LetterRequest::STATUS_PROCESSING && blank($record->letter_number))
                    ->modalIcon(Heroicon::OutlinedXCircle)
                    ->modalIconColor('danger')
                    ->modalHeading(__('academic.letter_requests.modals.reject.heading'))
                    ->modalDescription(__('academic.letter_requests.modals.reject.description'))
                    ->modalCancelActionLabel(__('academic.letter_requests.modals.cancel'))
                    ->modalSubmitActionLabel(__('academic.letter_requests.modals.reject.submit'))
                    ->schema([
                        Textarea::make('admin_notes')
                            ->label(__('academic.letter_requests.fields.admin_notes'))
                            ->placeholder(__('academic.letter_requests.placeholders.admin_notes'))
                            ->rows(3)
                            ->nullable(),
                    ])
                    ->action(static function (LetterRequest $record, array $data): void {
                        app(LetterRequestService::class)->rejectRequest(
                            $record,
                            isset($data['admin_notes']) ? (string) $data['admin_notes'] : null,
                        );

                        Notification::make()
                            ->warning()
                            ->title(__('academic.letter_requests.notifications.rejected_title'))
                            ->send();
                    }),

                Action::make('markCompleted')
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->label(__('academic.letter_requests.actions.mark_completed'))
                    ->icon(Heroicon::OutlinedFlag)
                    ->color('success')
                    ->tooltip(__('academic.letter_requests.actions.mark_completed'))
                    ->visible(static fn (LetterRequest $record): bool => $record->status === LetterRequest::STATUS_PROCESSING && filled($record->letter_number))
                    ->requiresConfirmation()
                    ->modalIcon(Heroicon::OutlinedExclamationTriangle)
                    ->modalIconColor('warning')
                    ->modalHeading(__('academic.letter_requests.modals.complete.heading'))
                    ->modalDescription(__('academic.letter_requests.modals.complete.description'))
                    ->modalCancelActionLabel(__('academic.letter_requests.modals.cancel'))
                    ->modalSubmitActionLabel(__('academic.letter_requests.modals.complete.submit'))
                    ->action(static function (LetterRequest $record): void {
                        app(LetterRequestService::class)->markCompleted($record);

                        Notification::make()
                            ->success()
                            ->title(__('academic.letter_requests.notifications.completed_title'))
                            ->send();
                    }),

                Action::make('print')
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->label(__('academic.letter_requests.actions.print'))
                    ->icon(Heroicon::OutlinedPrinter)
                    ->color('warning')
                    ->tooltip(__('academic.letter_requests.actions.print'))
                    ->visible(static fn (LetterRequest $record): bool => filled($record->letter_number)
                        && in_array($record->status, [LetterRequest::STATUS_PROCESSING, LetterRequest::STATUS_COMPLETED], true))
                    ->url(static fn (LetterRequest $record): string => route('academic.letter-requests.print', [
                        'letterRequest' => $record->getKey(),
                    ]))
                    ->openUrlInNewTab(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListLetterRequests::route('/'),
            'create' => CreateLetterRequest::route('/create'),
            'view' => ViewLetterRequest::route('/{record}'),
            'edit' => EditLetterRequest::route('/{record}/edit'),
        ];
    }

    /**
     * Resolve available active letter templates for the currently selected applicant's unit hierarchy.
     *
     * @return array<int, string>
     */
    private static function getAvailableTemplateOptions(Get $get): array
    {
        $unitType = $get('unit_type');
        $unitId = $get('unit_id');

        if (blank($unitType) || ! is_numeric($unitId)) {
            $role = (string) ($get('applicant_role') ?? LetterRequest::ROLE_STUDENT);
            $studentId = is_numeric($get('student_id')) ? (int) $get('student_id') : null;
            $employeeId = is_numeric($get('employee_id')) ? (int) $get('employee_id') : null;

            $resolved = app(LetterRequestService::class)->resolveApplicantUnit($role, $studentId, $employeeId);
            $unitType = $resolved['unit_type'];
            $unitId = $resolved['unit_id'];
        }

        if (blank($unitType) || ! is_numeric($unitId)) {
            return [];
        }

        $templates = app(LetterRequestService::class)->getAvailableTemplatesForApplicant(
            (string) $unitType,
            (int) $unitId,
        );

        return $templates
            ->mapWithKeys(static fn (LetterTemplate $template): array => [
                (int) $template->getKey() => sprintf(
                    '%s — %s',
                    $template->name,
                    self::resolveMemoizedUnitLabel((string) $template->unit_type, (int) $template->unit_id),
                ),
            ])
            ->all();
    }

    /**
     * Load initial student options for the searchable applicant select.
     *
     * @return array<int, string>
     */
    private static function getInitialStudentOptions(): array
    {
        return Student::query()
            ->withoutUnitScope()
            ->orderBy('nim')
            ->limit(50)
            ->get(['id', 'nim', 'full_name'])
            ->mapWithKeys(static fn (Student $student): array => [
                (int) $student->getKey() => sprintf('%s - %s', $student->nim, $student->full_name),
            ])
            ->all();
    }

    /**
     * Search students by NIM or full name for the applicant select.
     *
     * @return array<int, string>
     */
    private static function searchStudentOptions(string $search): array
    {
        $trimmed = trim($search);

        return Student::query()
            ->withoutUnitScope()
            ->where(static function (Builder $query) use ($trimmed): void {
                $query->where('nim', 'like', "%{$trimmed}%")
                    ->orWhere('full_name', 'like', "%{$trimmed}%");
            })
            ->orderBy('nim')
            ->limit(50)
            ->get(['id', 'nim', 'full_name'])
            ->mapWithKeys(static fn (Student $student): array => [
                (int) $student->getKey() => sprintf('%s - %s', $student->nim, $student->full_name),
            ])
            ->all();
    }

    /**
     * Resolve a single student option label by primary key.
     */
    private static function resolveStudentOptionLabel(mixed $value): ?string
    {
        if (! is_numeric($value)) {
            return null;
        }

        $student = Student::query()
            ->withoutUnitScope()
            ->find((int) $value, ['id', 'nim', 'full_name']);

        return $student instanceof Student
            ? sprintf('%s - %s', $student->nim, $student->full_name)
            : null;
    }

    /**
     * Load initial lecturer/employee options for the searchable applicant select.
     *
     * @return array<int, string>
     */
    private static function getInitialEmployeeOptions(): array
    {
        return Employee::query()
            ->withoutUnitScope()
            ->orderBy('full_name')
            ->limit(50)
            ->get(['id', 'nip', 'nidn', 'full_name', 'front_title', 'back_title'])
            ->mapWithKeys(static fn (Employee $employee): array => [
                (int) $employee->getKey() => sprintf(
                    '%s - %s',
                    $employee->nip ?: ($employee->nidn ?: '-'),
                    $employee->full_name_with_titles,
                ),
            ])
            ->all();
    }

    /**
     * Search lecturers/employees by NIP, NIDN, or full name for the applicant select.
     *
     * @return array<int, string>
     */
    private static function searchEmployeeOptions(string $search): array
    {
        $trimmed = trim($search);

        return Employee::query()
            ->withoutUnitScope()
            ->where(static function (Builder $query) use ($trimmed): void {
                $query->where('nip', 'like', "%{$trimmed}%")
                    ->orWhere('nidn', 'like', "%{$trimmed}%")
                    ->orWhere('full_name', 'like', "%{$trimmed}%");
            })
            ->orderBy('full_name')
            ->limit(50)
            ->get(['id', 'nip', 'nidn', 'full_name', 'front_title', 'back_title'])
            ->mapWithKeys(static fn (Employee $employee): array => [
                (int) $employee->getKey() => sprintf(
                    '%s - %s',
                    $employee->nip ?: ($employee->nidn ?: '-'),
                    $employee->full_name_with_titles,
                ),
            ])
            ->all();
    }

    /**
     * Resolve a single lecturer/employee option label by primary key.
     */
    private static function resolveEmployeeOptionLabel(mixed $value): ?string
    {
        if (! is_numeric($value)) {
            return null;
        }

        $employee = Employee::query()
            ->withoutUnitScope()
            ->find((int) $value, ['id', 'nip', 'nidn', 'full_name', 'front_title', 'back_title']);

        return $employee instanceof Employee
            ? sprintf('%s - %s', $employee->nip ?: ($employee->nidn ?: '-'), $employee->full_name_with_titles)
            : null;
    }

    /**
     * Resolve a work-unit label using the per-request memoized label map.
     */
    private static function resolveMemoizedUnitLabel(string $unitType, int $unitId): string
    {
        if (self::$unitLabelCache === null) {
            self::$unitLabelCache = app(LetterTemplateService::class)->buildUnitLabelMap();
        }

        $key = LetterTemplateService::buildUnitKey($unitType, $unitId);

        return self::$unitLabelCache[$key] ?? app(LetterTemplateService::class)->resolveUnitLabel($unitType, $unitId);
    }
}
