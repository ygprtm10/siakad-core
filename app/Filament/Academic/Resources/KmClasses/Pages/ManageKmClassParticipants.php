<?php

namespace App\Filament\Academic\Resources\KmClasses\Pages;

use App\Filament\Academic\Resources\KmClasses\KmClassResource;
use App\Models\Academic\KmClass;
use App\Models\Academic\KmClassEnrollment;
use App\Models\Academic\KmStudent;
use App\Services\Academic\KampusBerdampakService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use InvalidArgumentException;

/**
 * 3rd Record Sub-Navigation Tab (Peserta Kelas) for KmClassResource ({record}/peserta).
 */
class ManageKmClassParticipants extends Page implements HasTable
{
    use InteractsWithRecord;
    use InteractsWithTable;

    protected static string $resource = KmClassResource::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected string $view = 'filament.academic.pages.km-classes.table-tab';

    /**
     * Logic-free class summary strip payload.
     *
     * @var array<string, mixed>
     */
    public array $summaryStrip = [];

    public static function getNavigationLabel(): string
    {
        return __('kampus_berdampak.classes.tabs.participants');
    }

    public function getTitle(): string|Htmlable
    {
        return __('kampus_berdampak.classes.participants.title');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('kampus_berdampak.classes.participants.subheading');
    }

    public function getBreadcrumb(): string
    {
        return __('kampus_berdampak.classes.tabs.participants');
    }

    /**
     * @param  array<string, mixed>  $parameters
     */
    public static function canAccess(array $parameters = []): bool
    {
        $record = $parameters['record'] ?? null;

        return $record instanceof KmClass && KmClassResource::canView($record);
    }

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);
        $this->mountCanAuthorizeAccess();

        /** @var KmClass $class */
        $class = $this->record;
        $this->summaryStrip = app(KampusBerdampakService::class)->buildClassSummaryStrip($class);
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
                ->url(static fn (): string => KmClassResource::getUrl('index', panel: 'academic')),

            Action::make('addParticipant')
                ->label(__('kampus_berdampak.actions.add_participant'))
                ->icon(Heroicon::OutlinedPlus)
                ->color('success')
                ->visible(fn (): bool => $this->record instanceof KmClass && KmClassResource::canEdit($this->record))
                ->modalHeading(__('kampus_berdampak.classes.participants.modal_add_heading'))
                ->modalSubmitActionLabel(__('kampus_berdampak.actions.save'))
                ->modalCancelActionLabel(__('kampus_berdampak.actions.cancel'))
                ->schema([
                    Select::make('km_student_id')
                        ->label(__('kampus_berdampak.classes.participants.fields.student'))
                        ->options(function (): array {
                            /** @var KmClass $class */
                            $class = $this->record;
                            $enrolledIds = KmClassEnrollment::query()
                                ->where('km_class_id', $class->getKey())
                                ->pluck('km_student_id')
                                ->all();

                            return KmStudent::query()
                                ->withoutUnitScope()
                                ->whereNotIn('id', $enrolledIds)
                                ->orderBy('nim')
                                ->get(['id', 'nim', 'name', 'origin_university_name'])
                                ->mapWithKeys(static fn (KmStudent $s): array => [
                                    (int) $s->getKey() => sprintf('%s - %s (%s)', (string) $s->nim, (string) $s->name, (string) $s->origin_university_name),
                                ])
                                ->all();
                        })
                        ->searchable()
                        ->native(false)
                        ->required(),
                ])
                ->action(function (array $data): void {
                    /** @var KmClass $class */
                    $class = $this->record;
                    abort_unless(KmClassResource::canEdit($class), 403);

                    $student = KmStudent::query()->withoutUnitScope()->findOrFail((int) $data['km_student_id']);

                    try {
                        app(KampusBerdampakService::class)->enrollStudentInClass($student, $class);
                    } catch (InvalidArgumentException $exception) {
                        Notification::make()
                            ->danger()
                            ->title($exception->getMessage())
                            ->send();

                        return;
                    }

                    $this->summaryStrip = app(KampusBerdampakService::class)->buildClassSummaryStrip($class->fresh());
                    $this->resetTable();

                    Notification::make()
                        ->success()
                        ->title(__('kampus_berdampak.classes.participants.notifications.added'))
                        ->send();
                }),
        ];
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(function (): Builder {
                /** @var KmClass $class */
                $class = $this->record;

                return KmClassEnrollment::query()
                    ->with('kmStudent')
                    ->where('km_class_id', $class->getKey())
                    ->orderBy('id');
            })
            ->columns([
                TextColumn::make('kmStudent.nim')
                    ->label(__('kampus_berdampak.classes.participants.columns.nim'))
                    ->weight('semibold')
                    ->placeholder('-'),

                TextColumn::make('kmStudent.name')
                    ->label(__('kampus_berdampak.classes.participants.columns.name'))
                    ->wrap()
                    ->placeholder('-'),

                TextColumn::make('kmStudent.origin_university_name')
                    ->label(__('kampus_berdampak.classes.participants.columns.origin_university'))
                    ->wrap()
                    ->placeholder('-'),

                TextColumn::make('kmStudent.origin_study_program_name')
                    ->label(__('kampus_berdampak.classes.participants.columns.origin_study_program'))
                    ->wrap()
                    ->placeholder('-'),

                TextColumn::make('kmStudent.status_label')
                    ->label(__('kampus_berdampak.classes.participants.columns.status'))
                    ->badge()
                    ->color(static fn (KmClassEnrollment $record): string => $record->kmStudent?->status_color ?? 'gray'),
            ])
            ->recordActionsColumnLabel(__('kampus_berdampak.classes.columns.actions'))
            ->recordActions([
                Action::make('removeParticipant')
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->color('danger')
                    ->icon('heroicon-m-trash')
                    ->tooltip(__('kampus_berdampak.actions.delete'))
                    ->requiresConfirmation()
                    ->modalIcon(Heroicon::OutlinedTrash)
                    ->modalCancelActionLabel(__('kampus_berdampak.actions.cancel'))
                    ->visible(fn (): bool => $this->record instanceof KmClass && KmClassResource::canEdit($this->record))
                    ->action(function (KmClassEnrollment $record): void {
                        app(KampusBerdampakService::class)->unenrollStudent($record);

                        /** @var KmClass $class */
                        $class = $this->record;
                        $this->summaryStrip = app(KampusBerdampakService::class)->buildClassSummaryStrip($class->fresh());
                        $this->resetTable();

                        Notification::make()
                            ->success()
                            ->title(__('kampus_berdampak.classes.participants.notifications.deleted'))
                            ->send();
                    }),
            ])
            ->emptyStateHeading(__('kampus_berdampak.classes.participants.empty'));
    }
}
