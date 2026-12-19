<?php

namespace App\Filament\Academic\Clusters\CurriculumManagement\Resources\Courses\Pages;

use App\Filament\Academic\Clusters\CurriculumManagement\Resources\Courses\CourseResource;
use App\Models\Academic\Course;
use App\Models\Academic\CourseRps;
use App\Services\Academic\CourseCatalogService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Wizard;
use Filament\Schemas\Components\Wizard\Step;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Page 4: Detail RPS ({record}/detail-rps) inside CourseResource left record sub-navigation.
 * Supports read-only 11-field view, Ubah RPS RichEditor/FileUpload edit mode, 2-step Salin Data
 * preview modal, and printable A4 Laporan RPS Mata Kuliah (rep-rps).
 *
 * @property-read Schema $form
 * @property-read Schema $rpsInfolist
 */
class ManageCourseRps extends Page implements HasForms
{
    use InteractsWithForms;
    use InteractsWithRecord;

    protected static string $resource = CourseResource::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected string $view = 'filament.academic.pages.courses.manage-course-rps';

    public bool $isEditing = false;

    /**
     * Live form state for Ubah RPS edit mode.
     *
     * @var array<string, mixed>|null
     */
    public ?array $rpsData = [];

    public static function getNavigationLabel(): string
    {
        return __('academic.curriculum_management.courses.sub_navigation.rps_detail');
    }

    public function getTitle(): string|Htmlable
    {
        return __('academic.curriculum_management.courses.rps.title');
    }

    public function getBreadcrumb(): string
    {
        return __('academic.curriculum_management.courses.sub_navigation.rps_detail');
    }

    /**
     * Authorize access using the parent CourseResource view policy.
     *
     * @param  array<string, mixed>  $parameters
     */
    public static function canAccess(array $parameters = []): bool
    {
        $record = $parameters['record'] ?? null;

        if (! $record instanceof Course) {
            return false;
        }

        return CourseResource::canView($record);
    }

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);
        $this->mountCanAuthorizeAccess();

        if ($this->record instanceof Course) {
            $this->record->loadMissing(['studyProgram', 'courseType', 'rps']);
        }

        $this->fillRpsForm();
    }

    /**
     * Prepare logic-free Course Summary Header data for Blade rendering.
     *
     * @return array<string, mixed>
     */
    public function getSummaryStripData(): array
    {
        /** @var Course $course */
        $course = $this->record;

        return app(CourseCatalogService::class)->buildSummaryStripData($course);
    }

    /**
     * Switch into Ubah RPS edit mode.
     */
    public function startEditing(): void
    {
        abort_unless(CourseResource::canManageCatalog(), 403);

        $this->fillRpsForm();
        $this->isEditing = true;
    }

    /**
     * Discard unsaved RPS edits and return to View Mode.
     */
    public function cancelEditing(): void
    {
        $this->fillRpsForm();
        $this->isEditing = false;
    }

    /**
     * Persist RPS fields via CourseRps::updateOrCreate and return to View Mode.
     */
    public function saveRps(): void
    {
        abort_unless(CourseResource::canManageCatalog(), 403);

        /** @var Course $course */
        $course = $this->record;
        $data = $this->form->getState();

        CourseRps::query()->updateOrCreate(
            ['course_id' => $course->getKey()],
            [
                'compiled_date' => $data['compiled_date'],
                'rps_version' => filled($data['rps_version'] ?? null) ? trim((string) $data['rps_version']) : null,
                'description_id' => (string) ($data['description_id'] ?? ''),
                'description_en' => filled($data['description_en'] ?? null) ? (string) $data['description_en'] : null,
                'objectives' => (string) ($data['objectives'] ?? ''),
                'learning_materials' => filled($data['learning_materials'] ?? null) ? (string) $data['learning_materials'] : null,
                'primary_references' => filled($data['primary_references'] ?? null) ? (string) $data['primary_references'] : null,
                'secondary_references' => filled($data['secondary_references'] ?? null) ? (string) $data['secondary_references'] : null,
                'software_media' => filled($data['software_media'] ?? null) ? (string) $data['software_media'] : null,
                'hardware_media' => filled($data['hardware_media'] ?? null) ? (string) $data['hardware_media'] : null,
                'document_path' => filled($data['document_path'] ?? null) ? (string) $data['document_path'] : null,
                'document_original_filename' => filled($data['document_path'] ?? null)
                    ? (filled($data['document_original_filename'] ?? null) ? (string) $data['document_original_filename'] : null)
                    : null,
            ],
        );

        $course->unsetRelation('rps');
        $course->load('rps');

        $this->isEditing = false;

        Notification::make()
            ->success()
            ->title(__('academic.curriculum_management.courses.rps.notifications.saved'))
            ->send();
    }

    /**
     * Header actions switching between View Mode (Kembali, Ubah RPS, Salin Data, Cetak)
     * and Edit Mode (Simpan Data, Batalkan).
     *
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        if ($this->isEditing) {
            return [
                Action::make('saveRps')
                    ->label(__('academic.curriculum_management.courses.rps.actions.save'))
                    ->icon(Heroicon::OutlinedCheck)
                    ->color('success')
                    ->action('saveRps'),

                Action::make('cancelEditing')
                    ->label(__('academic.curriculum_management.courses.rps.actions.cancel'))
                    ->icon(Heroicon::OutlinedXMark)
                    ->color('warning')
                    ->action('cancelEditing'),
            ];
        }

        return [
            Action::make('backToList')
                ->label(__('academic.curriculum_management.courses.detail.actions.back_to_list'))
                ->icon(Heroicon::OutlinedArrowLeft)
                ->color('info')
                ->url(static fn (): string => CourseResource::getUrl('index')),

            Action::make('editRps')
                ->label(__('academic.curriculum_management.courses.rps.actions.edit'))
                ->icon(Heroicon::OutlinedPencilSquare)
                ->color('warning')
                ->visible(static fn (): bool => CourseResource::canManageCatalog())
                ->action('startEditing'),

            Action::make('copyRps')
                ->label(__('academic.curriculum_management.courses.rps.actions.copy'))
                ->icon(Heroicon::OutlinedDocumentDuplicate)
                ->color('warning')
                ->visible(static fn (): bool => CourseResource::canManageCatalog())
                ->modalHeading(__('academic.curriculum_management.courses.rps.copy_modal.heading'))
                ->modalWidth('4xl')
                ->modalSubmitActionLabel(__('academic.curriculum_management.courses.rps.actions.copy'))
                ->modalSubmitAction(static fn (Action $action): Action => $action->color('success'))
                ->modalCancelActionLabel(__('academic.curriculum_management.courses.rps.copy_modal.cancel'))
                ->modalCancelAction(static fn (Action $action): Action => $action->color('danger'))
                ->modifyWizardUsing(static fn (Wizard $wizard): Wizard => $wizard
                    ->nextAction(static fn (Action $action): Action => $action
                        ->label(__('academic.curriculum_management.courses.rps.copy_modal.preview_button'))
                        ->icon(Heroicon::OutlinedEye)
                        ->color('info')))
                ->steps([
                    Step::make(__('academic.curriculum_management.courses.rps.copy_modal.step_select'))
                        ->schema([
                            TextInput::make('course_name')
                                ->label(__('academic.curriculum_management.courses.rps.copy_modal.course'))
                                ->default(fn (): string => (string) $this->record->name)
                                ->disabled()
                                ->dehydrated(false),

                            Select::make('source_course_id')
                                ->label(__('academic.curriculum_management.courses.rps.copy_modal.source_curriculum'))
                                ->options(function (): array {
                                    /** @var Course $course */
                                    $course = $this->record;

                                    return app(CourseCatalogService::class)->getSiblingCoursesWithRps($course);
                                })
                                ->placeholder(__('academic.curriculum_management.courses.rps.copy_modal.no_source_placeholder'))
                                ->searchable()
                                ->native(false)
                                ->live()
                                ->required(),

                            TextInput::make('target_year')
                                ->label(__('academic.curriculum_management.courses.rps.copy_modal.target_curriculum'))
                                ->default(fn (): string => $this->record->curriculum_year_label)
                                ->disabled()
                                ->dehydrated(),

                            Callout::make(__('academic.curriculum_management.courses.rps.copy_modal.notes_heading'))
                                ->info()
                                ->description(implode("\n", [
                                    '• '.__('academic.curriculum_management.courses.rps.copy_modal.note_verify'),
                                    '• '.__('academic.curriculum_management.courses.rps.copy_modal.note_overwrite'),
                                ])),
                        ]),

                    Step::make(__('academic.curriculum_management.courses.rps.copy_modal.step_preview'))
                        ->schema([
                            Section::make(__('academic.curriculum_management.courses.rps.copy_modal.preview_section_heading'))
                                ->columns(2)
                                ->schema([
                                    TextEntry::make('preview_compiled_date')
                                        ->label(__('academic.curriculum_management.courses.rps.fields.compiled_date'))
                                        ->state(static fn (Get $get): string => app(CourseCatalogService::class)
                                            ->buildRpsPreviewData(filled($get('source_course_id')) ? (int) $get('source_course_id') : null)['compiled_date']
                                            ?? __('academic.curriculum_management.courses.rps.empty_value')),
                                    TextEntry::make('preview_rps_version')
                                        ->label(__('academic.curriculum_management.courses.rps.fields.rps_version'))
                                        ->state(static fn (Get $get): string => app(CourseCatalogService::class)
                                            ->buildRpsPreviewData(filled($get('source_course_id')) ? (int) $get('source_course_id') : null)['rps_version']
                                            ?? __('academic.curriculum_management.courses.rps.empty_value')),
                                    TextEntry::make('preview_description_id')
                                        ->label(__('academic.curriculum_management.courses.rps.fields.description_id'))
                                        ->state(static fn (Get $get): string => app(CourseCatalogService::class)
                                            ->buildRpsPreviewData(filled($get('source_course_id')) ? (int) $get('source_course_id') : null)['description_id']
                                            ?? __('academic.curriculum_management.courses.rps.empty_value'))
                                        ->html()
                                        ->columnSpanFull(),
                                    TextEntry::make('preview_description_en')
                                        ->label(__('academic.curriculum_management.courses.rps.fields.description_en'))
                                        ->state(static fn (Get $get): string => app(CourseCatalogService::class)
                                            ->buildRpsPreviewData(filled($get('source_course_id')) ? (int) $get('source_course_id') : null)['description_en']
                                            ?? __('academic.curriculum_management.courses.rps.empty_value'))
                                        ->html()
                                        ->columnSpanFull(),
                                    TextEntry::make('preview_objectives')
                                        ->label(__('academic.curriculum_management.courses.rps.fields.objectives'))
                                        ->state(static fn (Get $get): string => app(CourseCatalogService::class)
                                            ->buildRpsPreviewData(filled($get('source_course_id')) ? (int) $get('source_course_id') : null)['objectives']
                                            ?? __('academic.curriculum_management.courses.rps.empty_value'))
                                        ->html()
                                        ->columnSpanFull(),
                                    TextEntry::make('preview_learning_materials')
                                        ->label(__('academic.curriculum_management.courses.rps.fields.learning_materials'))
                                        ->state(static fn (Get $get): string => app(CourseCatalogService::class)
                                            ->buildRpsPreviewData(filled($get('source_course_id')) ? (int) $get('source_course_id') : null)['learning_materials']
                                            ?? __('academic.curriculum_management.courses.rps.empty_value'))
                                        ->html()
                                        ->columnSpanFull(),
                                    TextEntry::make('preview_primary_references')
                                        ->label(__('academic.curriculum_management.courses.rps.fields.primary_references'))
                                        ->state(static fn (Get $get): string => app(CourseCatalogService::class)
                                            ->buildRpsPreviewData(filled($get('source_course_id')) ? (int) $get('source_course_id') : null)['primary_references']
                                            ?? __('academic.curriculum_management.courses.rps.empty_value'))
                                        ->html(),
                                    TextEntry::make('preview_secondary_references')
                                        ->label(__('academic.curriculum_management.courses.rps.fields.secondary_references'))
                                        ->state(static fn (Get $get): string => app(CourseCatalogService::class)
                                            ->buildRpsPreviewData(filled($get('source_course_id')) ? (int) $get('source_course_id') : null)['secondary_references']
                                            ?? __('academic.curriculum_management.courses.rps.empty_value'))
                                        ->html(),
                                    TextEntry::make('preview_software_media')
                                        ->label(__('academic.curriculum_management.courses.rps.fields.software_media'))
                                        ->state(static fn (Get $get): string => app(CourseCatalogService::class)
                                            ->buildRpsPreviewData(filled($get('source_course_id')) ? (int) $get('source_course_id') : null)['software_media']
                                            ?? __('academic.curriculum_management.courses.rps.empty_value'))
                                        ->html(),
                                    TextEntry::make('preview_hardware_media')
                                        ->label(__('academic.curriculum_management.courses.rps.fields.hardware_media'))
                                        ->state(static fn (Get $get): string => app(CourseCatalogService::class)
                                            ->buildRpsPreviewData(filled($get('source_course_id')) ? (int) $get('source_course_id') : null)['hardware_media']
                                            ?? __('academic.curriculum_management.courses.rps.empty_value'))
                                        ->html(),
                                    TextEntry::make('preview_document_name')
                                        ->label(__('academic.curriculum_management.courses.rps.fields.document'))
                                        ->state(static fn (Get $get): string => app(CourseCatalogService::class)
                                            ->buildRpsPreviewData(filled($get('source_course_id')) ? (int) $get('source_course_id') : null)['document_name']
                                            ?? __('academic.curriculum_management.courses.rps.empty_value'))
                                        ->columnSpanFull(),
                                ]),
                        ]),
                ])
                ->action(function (array $data, CourseCatalogService $catalogService): void {
                    $sourceCourse = Course::query()
                        ->withoutUnitScope()
                        ->with('rps')
                        ->find((int) ($data['source_course_id'] ?? 0));

                    if (! $sourceCourse instanceof Course || ! $sourceCourse->rps instanceof CourseRps) {
                        Notification::make()
                            ->danger()
                            ->title(__('academic.curriculum_management.courses.rps.copy_source_missing'))
                            ->send();

                        return;
                    }

                    /** @var Course $targetCourse */
                    $targetCourse = $this->record;
                    $catalogService->copyRpsFromCourse($sourceCourse, $targetCourse);

                    $targetCourse->unsetRelation('rps');
                    $targetCourse->load('rps');
                    $this->fillRpsForm();

                    Notification::make()
                        ->success()
                        ->title(__('academic.curriculum_management.courses.rps.notifications.copied', [
                            'source' => $sourceCourse->curriculum_year_label,
                        ]))
                        ->send();
                }),

            Action::make('printRps')
                ->label(__('academic.curriculum_management.courses.rps.actions.print'))
                ->icon(Heroicon::OutlinedPrinter)
                ->color('info')
                ->url(fn (): string => route('academic.courses.rps.print', ['course' => $this->record->getKey()]))
                ->openUrlInNewTab(),
        ];
    }

    /**
     * Native Filament 5 Infolist displaying all 11 RPS fields in exact order in View Mode.
     */
    public function rpsInfolist(Schema $schema): Schema
    {
        /** @var Course $course */
        $course = $this->record;
        $rps = $course->rps;
        $emptyPlaceholder = __('academic.curriculum_management.courses.rps.empty_value');

        $compiledDate = $rps instanceof CourseRps && $rps->compiled_date !== null
            ? $rps->compiled_date->locale(app()->getLocale())->translatedFormat('d F Y')
            : null;

        $documentUrl = $rps instanceof CourseRps ? $rps->document_url : null;
        $documentLabel = $rps instanceof CourseRps ? $rps->document_display_name : null;

        return $schema
            ->columns(1)
            ->components([
                Section::make(__('academic.curriculum_management.courses.rps.section_detail'))
                    ->columns(1)
                    ->schema([
                        TextEntry::make('compiled_date')
                            ->label(__('academic.curriculum_management.courses.rps.fields.compiled_date'))
                            ->state($compiledDate)
                            ->placeholder($emptyPlaceholder),
                        TextEntry::make('rps_version')
                            ->label(__('academic.curriculum_management.courses.rps.fields.rps_version'))
                            ->state($rps instanceof CourseRps && filled($rps->rps_version) ? (string) $rps->rps_version : null)
                            ->placeholder($emptyPlaceholder),
                        TextEntry::make('description_id')
                            ->label(__('academic.curriculum_management.courses.rps.fields.description_id'))
                            ->state($rps instanceof CourseRps && filled($rps->description_id) ? (string) $rps->description_id : null)
                            ->html()
                            ->placeholder($emptyPlaceholder),
                        TextEntry::make('description_en')
                            ->label(__('academic.curriculum_management.courses.rps.fields.description_en'))
                            ->state($rps instanceof CourseRps && filled($rps->description_en) ? (string) $rps->description_en : null)
                            ->html()
                            ->placeholder($emptyPlaceholder),
                        TextEntry::make('objectives')
                            ->label(__('academic.curriculum_management.courses.rps.fields.objectives'))
                            ->state($rps instanceof CourseRps && filled($rps->objectives) ? (string) $rps->objectives : null)
                            ->html()
                            ->placeholder($emptyPlaceholder),
                        TextEntry::make('learning_materials')
                            ->label(__('academic.curriculum_management.courses.rps.fields.learning_materials'))
                            ->state($rps instanceof CourseRps && filled($rps->learning_materials) ? (string) $rps->learning_materials : null)
                            ->html()
                            ->placeholder($emptyPlaceholder),
                        TextEntry::make('primary_references')
                            ->label(__('academic.curriculum_management.courses.rps.fields.primary_references'))
                            ->state($rps instanceof CourseRps && filled($rps->primary_references) ? (string) $rps->primary_references : null)
                            ->html()
                            ->placeholder($emptyPlaceholder),
                        TextEntry::make('secondary_references')
                            ->label(__('academic.curriculum_management.courses.rps.fields.secondary_references'))
                            ->state($rps instanceof CourseRps && filled($rps->secondary_references) ? (string) $rps->secondary_references : null)
                            ->html()
                            ->placeholder($emptyPlaceholder),
                        TextEntry::make('software_media')
                            ->label(__('academic.curriculum_management.courses.rps.fields.software_media'))
                            ->state($rps instanceof CourseRps && filled($rps->software_media) ? (string) $rps->software_media : null)
                            ->html()
                            ->placeholder($emptyPlaceholder),
                        TextEntry::make('hardware_media')
                            ->label(__('academic.curriculum_management.courses.rps.fields.hardware_media'))
                            ->state($rps instanceof CourseRps && filled($rps->hardware_media) ? (string) $rps->hardware_media : null)
                            ->html()
                            ->placeholder($emptyPlaceholder),
                        TextEntry::make('document_path')
                            ->label(__('academic.curriculum_management.courses.rps.fields.document'))
                            ->state($documentUrl !== null ? $documentLabel : null)
                            ->url($documentUrl, shouldOpenInNewTab: true)
                            ->icon($documentUrl !== null ? Heroicon::OutlinedArrowDownTray : null)
                            ->color($documentUrl !== null ? 'primary' : null)
                            ->placeholder($emptyPlaceholder),
                    ]),
            ]);
    }

    /**
     * Native Filament 5 Edit Form for Ubah RPS with DatePicker, RichEditor, and public FileUpload.
     */
    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('rpsData')
            ->components([
                Section::make(__('academic.curriculum_management.courses.rps.edit_section_heading'))
                    ->columns(2)
                    ->schema([
                        DatePicker::make('compiled_date')
                            ->label(__('academic.curriculum_management.courses.rps.fields.compiled_date'))
                            ->displayFormat('d-m-Y')
                            ->placeholder('dd-mm-yyyy')
                            ->native(false)
                            ->required(),

                        TextInput::make('rps_version')
                            ->label(__('academic.curriculum_management.courses.rps.fields.rps_version'))
                            ->maxLength(50)
                            ->nullable(),

                        RichEditor::make('description_id')
                            ->label(__('academic.curriculum_management.courses.rps.fields.description_id'))
                            ->required()
                            ->columnSpanFull(),

                        RichEditor::make('description_en')
                            ->label(__('academic.curriculum_management.courses.rps.fields.description_en'))
                            ->nullable()
                            ->columnSpanFull(),

                        RichEditor::make('objectives')
                            ->label(__('academic.curriculum_management.courses.rps.fields.objectives'))
                            ->nullable()
                            ->columnSpanFull(),

                        RichEditor::make('learning_materials')
                            ->label(__('academic.curriculum_management.courses.rps.fields.learning_materials'))
                            ->nullable()
                            ->columnSpanFull(),

                        RichEditor::make('primary_references')
                            ->label(__('academic.curriculum_management.courses.rps.fields.primary_references'))
                            ->nullable()
                            ->columnSpanFull(),

                        RichEditor::make('secondary_references')
                            ->label(__('academic.curriculum_management.courses.rps.fields.secondary_references'))
                            ->nullable()
                            ->columnSpanFull(),

                        RichEditor::make('software_media')
                            ->label(__('academic.curriculum_management.courses.rps.fields.software_media'))
                            ->nullable()
                            ->columnSpanFull(),

                        RichEditor::make('hardware_media')
                            ->label(__('academic.curriculum_management.courses.rps.fields.hardware_media'))
                            ->nullable()
                            ->columnSpanFull(),

                        FileUpload::make('document_path')
                            ->label(__('academic.curriculum_management.courses.rps.fields.document'))
                            ->disk('public')
                            ->directory('course-rps-documents')
                            ->visibility('public')
                            ->acceptedFileTypes([
                                'application/pdf',
                                'application/msword',
                                'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                            ])
                            ->maxSize(5120)
                            ->storeFileNamesIn('document_original_filename')
                            ->helperText(__('academic.curriculum_management.courses.rps.document_helper'))
                            ->nullable()
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    /**
     * Hydrate the Ubah RPS edit form from the course's persisted CourseRps record.
     */
    private function fillRpsForm(): void
    {
        /** @var Course $course */
        $course = $this->record;
        $rps = $course->rps;

        $this->form->fill([
            'compiled_date' => $rps instanceof CourseRps ? $rps->compiled_date?->format('Y-m-d') : null,
            'rps_version' => $rps instanceof CourseRps ? $rps->rps_version : null,
            'description_id' => $rps instanceof CourseRps ? $rps->description_id : null,
            'description_en' => $rps instanceof CourseRps ? $rps->description_en : null,
            'objectives' => $rps instanceof CourseRps ? $rps->objectives : null,
            'learning_materials' => $rps instanceof CourseRps ? $rps->learning_materials : null,
            'primary_references' => $rps instanceof CourseRps ? $rps->primary_references : null,
            'secondary_references' => $rps instanceof CourseRps ? $rps->secondary_references : null,
            'software_media' => $rps instanceof CourseRps ? $rps->software_media : null,
            'hardware_media' => $rps instanceof CourseRps ? $rps->hardware_media : null,
            'document_path' => $rps instanceof CourseRps ? $rps->document_path : null,
            'document_original_filename' => $rps instanceof CourseRps ? $rps->document_original_filename : null,
        ]);
    }
}
