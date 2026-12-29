<?php

namespace App\Filament\Academic\Resources\KmStudents\Pages;

use App\Filament\Academic\Resources\KmStudents\KmStudentResource;
use App\Models\Academic\KmStudent;
use App\Services\Academic\KampusBerdampakService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * 5th Record Sub-Navigation Tab (Kelulusan) for KmStudentResource ({record}/kelulusan).
 *
 * @property-read Schema $form
 */
class ManageKmStudentGraduation extends Page implements HasForms
{
    use InteractsWithForms;
    use InteractsWithRecord;

    protected static string $resource = KmStudentResource::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAcademicCap;

    protected string $view = 'filament.academic.pages.km-students.graduation-tab';

    /**
     * Logic-free student summary strip payload.
     *
     * @var array<string, string>
     */
    public array $summaryStrip = [];

    /**
     * Graduation form state.
     *
     * @var array<string, mixed>|null
     */
    public ?array $graduationData = [];

    public static function getNavigationLabel(): string
    {
        return __('kampus_berdampak.students.tabs.graduation');
    }

    public function getTitle(): string|Htmlable
    {
        return __('kampus_berdampak.students.graduation.title');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('kampus_berdampak.students.graduation.subheading');
    }

    public function getBreadcrumb(): string
    {
        return __('kampus_berdampak.students.tabs.graduation');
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

        $this->form->fill([
            'status' => $student->status,
            'completion_period_id' => $student->completion_period_id,
            'completion_date' => $student->completion_date?->format('Y-m-d'),
            'completion_sk_number' => $student->completion_sk_number,
            'completion_sk_date' => $student->completion_sk_date?->format('Y-m-d'),
            'completion_notes' => $student->completion_notes,
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('graduationData')
            ->columns(1)
            ->components([
                Section::make(__('kampus_berdampak.students.sections.graduation'))
                    ->columns(2)
                    ->schema([
                        Select::make('status')
                            ->label(__('kampus_berdampak.students.fields.status'))
                            ->options(static fn (): array => KampusBerdampakService::studentStatusOptions())
                            ->native(false)
                            ->required(),

                        Select::make('completion_period_id')
                            ->label(__('kampus_berdampak.students.fields.completion_period'))
                            ->options(static fn (): array => app(KampusBerdampakService::class)->getAcademicPeriodOptions())
                            ->searchable()
                            ->native(false)
                            ->nullable(),

                        DatePicker::make('completion_date')
                            ->label(__('kampus_berdampak.students.fields.completion_date'))
                            ->native(false)
                            ->displayFormat('d F Y'),

                        TextInput::make('completion_sk_number')
                            ->label(__('kampus_berdampak.students.fields.completion_sk_number'))
                            ->maxLength(120),

                        DatePicker::make('completion_sk_date')
                            ->label(__('kampus_berdampak.students.fields.completion_sk_date'))
                            ->native(false)
                            ->displayFormat('d F Y'),

                        Textarea::make('completion_notes')
                            ->label(__('kampus_berdampak.students.fields.completion_notes'))
                            ->rows(3)
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    public function saveGraduation(): void
    {
        /** @var KmStudent $student */
        $student = $this->record;
        abort_unless(KmStudentResource::canEdit($student), 403);

        $state = $this->form->getState();
        $student->forceFill([
            'status' => (string) ($state['status'] ?? KmStudent::STATUS_ACTIVE),
            'completion_period_id' => filled($state['completion_period_id'] ?? null) ? (int) $state['completion_period_id'] : null,
            'completion_date' => $state['completion_date'] ?: null,
            'completion_sk_number' => filled($state['completion_sk_number'] ?? null) ? trim((string) $state['completion_sk_number']) : null,
            'completion_sk_date' => $state['completion_sk_date'] ?: null,
            'completion_notes' => filled($state['completion_notes'] ?? null) ? trim((string) $state['completion_notes']) : null,
        ])->save();

        $this->summaryStrip = app(KampusBerdampakService::class)->buildStudentSummaryStrip($student->fresh());

        Notification::make()
            ->success()
            ->title(__('kampus_berdampak.students.graduation.saved'))
            ->send();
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

            Action::make('saveGraduation')
                ->label(__('kampus_berdampak.actions.save'))
                ->icon(Heroicon::OutlinedCheck)
                ->color('success')
                ->visible(fn (): bool => $this->record instanceof KmStudent && KmStudentResource::canEdit($this->record))
                ->action('saveGraduation'),
        ];
    }
}
