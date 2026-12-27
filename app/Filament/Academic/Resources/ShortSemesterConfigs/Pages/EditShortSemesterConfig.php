<?php

namespace App\Filament\Academic\Resources\ShortSemesterConfigs\Pages;

use App\Filament\Academic\Resources\ShortSemesterConfigs\ShortSemesterConfigResource;
use App\Models\Academic\ShortSemesterConfig;
use App\Models\Reference\StudyProgram;
use App\Services\Academic\ShortSemesterConfigService;
use Filament\Actions\Action;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Edit page for SIM Akademik Perkuliahan > Semester Pendek > Konfigurasi Semester Pendek
 * (list-settingsemesterpendek/{record}/edit), including reactive per-system tariff inputs.
 *
 * @property-read Schema $form
 */
class EditShortSemesterConfig extends Page implements HasForms
{
    use InteractsWithForms;
    use InteractsWithRecord;

    protected static string $resource = ShortSemesterConfigResource::class;

    protected string $view = 'filament.academic.pages.short-semester-configs.edit-short-semester-config';

    /**
     * Form state bound to $this->form.
     *
     * @var array<string, mixed>|null
     */
    public ?array $data = [];

    /**
     * Per-lecture-system tariff input values keyed by lecture_system_id.
     *
     * @var array<int|string, mixed>
     */
    public array $tariffs = [];

    /**
     * Pre-computed reactive rows for the neutral fi-ta-* tariff table.
     *
     * @var list<array{no: int, lecture_system_id: int, lecture_system_name: string}>
     */
    public array $tariffRowsView = [];

    public function getTitle(): string|Htmlable
    {
        return __('short_semester.detail_title');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('short_semester.detail_subheading');
    }

    public function getBreadcrumb(): string
    {
        return __('short_semester.actions.edit');
    }

    /**
     * @param  array<string, mixed>  $parameters
     */
    public static function canAccess(array $parameters = []): bool
    {
        $record = $parameters['record'] ?? null;

        return $record instanceof StudyProgram && ShortSemesterConfigResource::canEdit($record);
    }

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);
        $this->mountCanAuthorizeAccess();

        /** @var StudyProgram $program */
        $program = $this->record;
        $service = app(ShortSemesterConfigService::class);
        $config = $service->getOrCreateConfigForProgram($program);
        $config->loadMissing('systemRules');

        $selectedSystemIds = $config->systemRules
            ->pluck('lecture_system_id')
            ->map(static fn (mixed $id): string => (string) (int) $id)
            ->values()
            ->all();

        $this->tariffs = [];

        foreach ($config->systemRules as $rule) {
            $this->tariffs[(int) $rule->lecture_system_id] = $rule->tariff_amount !== null
                ? (string) (int) round((float) $rule->tariff_amount)
                : '';
        }

        $this->form->fill([
            'unit_name' => $program->formatted_name,
            'is_open' => (bool) $config->is_open,
            'course_scope' => $config->course_scope ?: ShortSemesterConfig::SCOPE_RETAKE_ONLY,
            'lecture_system_ids' => $selectedSystemIds,
        ]);

        $this->refreshTariffRows();
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->columns(1)
            ->components([
                Section::make()
                    ->schema([
                        Grid::make(['default' => 1, 'md' => 2])
                            ->schema([
                                Group::make([
                                    TextInput::make('unit_name')
                                        ->label(__('short_semester.fields.unit'))
                                        ->disabled()
                                        ->dehydrated(false),

                                    Toggle::make('is_open')
                                        ->label(__('short_semester.fields.is_open'))
                                        ->live(),

                                    Radio::make('course_scope')
                                        ->label(__('short_semester.fields.course_scope'))
                                        ->options(static fn (): array => ShortSemesterConfigService::courseScopeOptions())
                                        ->inline(),
                                ]),

                                Group::make([
                                    CheckboxList::make('lecture_system_ids')
                                        ->label(__('short_semester.fields.lecture_systems'))
                                        ->helperText(__('short_semester.fields.lecture_systems_helper'))
                                        ->options(static fn (): array => app(ShortSemesterConfigService::class)->getLectureSystemOptions())
                                        ->bulkToggleable()
                                        ->live()
                                        ->afterStateUpdated(fn (): mixed => $this->refreshTariffRows())
                                        ->columns(2),
                                ]),
                            ]),
                    ]),
            ]);
    }

    /**
     * Save ShortSemesterConfig and per-system tariff rules, then redirect to ViewShortSemesterConfig.
     */
    public function saveConfig(): void
    {
        /** @var StudyProgram $program */
        $program = $this->record;
        abort_unless(ShortSemesterConfigResource::canEdit($program), 403);

        $state = $this->form->getState();
        $service = app(ShortSemesterConfigService::class);
        $config = $service->getOrCreateConfigForProgram($program);

        $lectureSystemIds = is_array($state['lecture_system_ids'] ?? null)
            ? $state['lecture_system_ids']
            : [];

        $service->updateProgramConfig(
            config: $config,
            data: $state,
            lectureSystemIds: $lectureSystemIds,
            tariffsBySystemId: $this->tariffs,
        );

        Notification::make()
            ->success()
            ->title(__('short_semester.notifications.updated'))
            ->send();

        $this->redirect(ShortSemesterConfigResource::getUrl('view', ['record' => $program], panel: 'academic'));
    }

    /**
     * Register all header actions unconditionally.
     *
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('backToList')
                ->label(__('short_semester.actions.back_to_list'))
                ->color('gray')
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->url(static fn (): string => ShortSemesterConfigResource::getUrl('index', panel: 'academic')),

            Action::make('save')
                ->label(__('short_semester.actions.save'))
                ->color('success')
                ->icon(Heroicon::OutlinedCheck)
                ->visible(fn (): bool => $this->record instanceof StudyProgram && ShortSemesterConfigResource::canEdit($this->record))
                ->action('saveConfig'),

            Action::make('cancel')
                ->label(__('short_semester.actions.cancel'))
                ->color('warning')
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->url(fn (): string => ShortSemesterConfigResource::getUrl('view', ['record' => $this->record], panel: 'academic')),
        ];
    }

    /**
     * Rebuild the reactive tariff table rows from currently checked lecture_system_ids.
     */
    protected function refreshTariffRows(): void
    {
        $selectedIds = is_array($this->data['lecture_system_ids'] ?? null)
            ? $this->data['lecture_system_ids']
            : [];

        $this->tariffRowsView = app(ShortSemesterConfigService::class)->buildEditTariffRows($selectedIds);

        foreach ($this->tariffRowsView as $row) {
            $systemId = (int) $row['lecture_system_id'];

            if (! array_key_exists($systemId, $this->tariffs)) {
                $this->tariffs[$systemId] = '';
            }
        }
    }
}
