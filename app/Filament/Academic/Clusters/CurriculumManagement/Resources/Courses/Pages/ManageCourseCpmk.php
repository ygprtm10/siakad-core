<?php

namespace App\Filament\Academic\Clusters\CurriculumManagement\Resources\Courses\Pages;

use App\Filament\Academic\Clusters\CurriculumManagement\Resources\Courses\CourseResource;
use App\Models\Academic\Course;
use App\Models\Academic\CourseCpmk;
use App\Services\Academic\CourseCatalogService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;

/**
 * Page 3: Data CPMK ({record}/data-cpmk) inside CourseResource left record sub-navigation.
 * Renders a read-only CPMK table in View Mode and a native Filament 5 Repeater in Edit Mode.
 *
 * @property-read Schema $form
 */
class ManageCourseCpmk extends Page implements HasForms, HasTable
{
    use InteractsWithForms;
    use InteractsWithRecord;
    use InteractsWithTable;

    protected static string $resource = CourseResource::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedListBullet;

    protected string $view = 'filament.academic.pages.courses.manage-course-cpmk';

    public bool $isEditing = false;

    /**
     * Live form state for the CPMK Repeater editor.
     *
     * @var array<string, mixed>|null
     */
    public ?array $cpmkData = [];

    public static function getNavigationLabel(): string
    {
        return __('academic.curriculum_management.courses.sub_navigation.cpmk');
    }

    public function getTitle(): string|Htmlable
    {
        return __('academic.curriculum_management.courses.cpmk.title');
    }

    public function getBreadcrumb(): string
    {
        return __('academic.curriculum_management.courses.sub_navigation.cpmk');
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
            $this->record->loadMissing(['studyProgram', 'courseType']);
        }

        $this->fillCpmkForm();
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
     * Determine whether this course already has CPMK records.
     */
    public function hasCpmks(): bool
    {
        /** @var Course $course */
        $course = $this->record;

        return $course->cpmks()->exists();
    }

    /**
     * Switch to Repeater Edit Mode.
     */
    public function startEditing(): void
    {
        abort_unless(CourseResource::canManageCatalog(), 403);

        $this->fillCpmkForm();
        $this->isEditing = true;
    }

    /**
     * Cancel Edit Mode and reload persisted CPMK items.
     */
    public function cancelEditing(): void
    {
        $this->fillCpmkForm();
        $this->isEditing = false;
    }

    /**
     * Validate and sync all CPMK items inside a transaction, then return to View Mode.
     */
    public function saveCpmks(): void
    {
        abort_unless(CourseResource::canManageCatalog(), 403);

        /** @var Course $course */
        $course = $this->record;
        $state = $this->form->getState();
        $items = array_values((array) ($state['cpmks'] ?? []));

        $count = app(CourseCatalogService::class)->syncCourseCpmks($course, $items);

        $this->isEditing = false;
        $this->resetTable();

        Notification::make()
            ->success()
            ->title(__('academic.curriculum_management.courses.cpmk.notifications.saved', [
                'count' => $count,
            ]))
            ->send();
    }

    /**
     * Header actions dynamically switching between View Mode and Edit Mode.
     *
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        if ($this->isEditing) {
            return [
                Action::make('saveCpmks')
                    ->label(__('academic.curriculum_management.courses.cpmk.actions.save'))
                    ->icon(Heroicon::OutlinedCheck)
                    ->color('success')
                    ->action('saveCpmks'),

                Action::make('cancelEditing')
                    ->label(__('academic.curriculum_management.courses.cpmk.actions.cancel'))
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

            Action::make('editCpmks')
                ->label(fn (): string => $this->hasCpmks()
                    ? __('academic.curriculum_management.courses.cpmk.actions.edit_data')
                    : __('academic.curriculum_management.courses.cpmk.actions.add_data'))
                ->icon(fn (): Heroicon => $this->hasCpmks()
                    ? Heroicon::OutlinedPencilSquare
                    : Heroicon::OutlinedPlus)
                ->color('success')
                ->visible(static fn (): bool => CourseResource::canManageCatalog())
                ->action('startEditing'),
        ];
    }

    /**
     * Native Filament 5 Table displaying saved CPMK records in View Mode.
     */
    public function table(Table $table): Table
    {
        return $table
            ->query(fn (): Builder => $this->getCpmksQuery())
            ->paginated(false)
            ->columns([
                TextColumn::make('code')
                    ->label(__('academic.curriculum_management.courses.cpmk.columns.code'))
                    ->weight(FontWeight::SemiBold),
                TextColumn::make('description_id')
                    ->label(__('academic.curriculum_management.courses.cpmk.columns.description'))
                    ->description(static fn (CourseCpmk $record): ?string => filled($record->description_en)
                        ? (string) $record->description_en
                        : null)
                    ->wrap(),
            ])
            ->emptyStateHeading(__('academic.curriculum_management.courses.cpmk.empty.table'));
    }

    /**
     * Native Filament 5 Repeater form for Edit Mode.
     */
    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('cpmkData')
            ->components([
                Section::make(__('academic.curriculum_management.courses.cpmk.edit_section_heading'))
                    ->schema([
                        Repeater::make('cpmks')
                            ->label(__('academic.curriculum_management.courses.cpmk.fields.items'))
                            ->addActionLabel(__('academic.curriculum_management.courses.cpmk.actions.add_cpmk'))
                            ->reorderableWithButtons()
                            ->defaultItems(1)
                            ->columns(12)
                            ->schema([
                                Hidden::make('id'),
                                TextInput::make('code')
                                    ->label(__('academic.curriculum_management.courses.cpmk.fields.code'))
                                    ->placeholder(__('academic.curriculum_management.courses.cpmk.placeholders.code'))
                                    ->required()
                                    ->distinct()
                                    ->maxLength(30)
                                    ->columnSpan(3),
                                Textarea::make('description_id')
                                    ->label(__('academic.curriculum_management.courses.cpmk.fields.description_id'))
                                    ->placeholder(__('academic.curriculum_management.courses.cpmk.placeholders.description_id'))
                                    ->rows(3)
                                    ->required()
                                    ->columnSpan(5),
                                Textarea::make('description_en')
                                    ->label(__('academic.curriculum_management.courses.cpmk.fields.description_en'))
                                    ->placeholder(__('academic.curriculum_management.courses.cpmk.placeholders.description_en'))
                                    ->rows(3)
                                    ->nullable()
                                    ->columnSpan(4),
                            ]),
                    ]),
            ]);
    }

    /**
     * Build the base query for CPMKs belonging to the current course.
     *
     * @return Builder<CourseCpmk>
     */
    private function getCpmksQuery(): Builder
    {
        /** @var Course $course */
        $course = $this->record;

        return CourseCpmk::query()
            ->where('course_id', $course->getKey())
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    /**
     * Hydrate the Repeater form from saved CPMKs, or initialize 1 blank item when empty.
     */
    private function fillCpmkForm(): void
    {
        /** @var Course $course */
        $course = $this->record;

        $rows = $course->cpmks()
            ->get(['id', 'code', 'description_id', 'description_en'])
            ->map(static fn (CourseCpmk $cpmk): array => [
                'id' => $cpmk->getKey(),
                'code' => (string) $cpmk->code,
                'description_id' => (string) $cpmk->description_id,
                'description_en' => $cpmk->description_en,
            ])
            ->values()
            ->all();

        if ($rows === []) {
            $rows = [[
                'id' => null,
                'code' => '',
                'description_id' => '',
                'description_en' => null,
            ]];
        }

        $this->form->fill([
            'cpmks' => $rows,
        ]);
    }
}
