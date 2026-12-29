<?php

namespace App\Filament\Academic\Resources\KmClasses\Pages;

use App\Filament\Academic\Resources\KmClasses\KmClassResource;
use App\Models\Academic\KmClass;
use App\Models\Academic\KmClassLecturer;
use App\Services\Academic\KampusBerdampakService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;

/**
 * 2nd Record Sub-Navigation Tab (Dosen Pengajar) for KmClassResource ({record}/pengajar).
 */
class ManageKmClassLecturers extends Page implements HasTable
{
    use InteractsWithRecord;
    use InteractsWithTable;

    protected static string $resource = KmClassResource::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected string $view = 'filament.academic.pages.km-classes.table-tab';

    /**
     * Logic-free class summary strip payload.
     *
     * @var array<string, mixed>
     */
    public array $summaryStrip = [];

    public static function getNavigationLabel(): string
    {
        return __('kampus_berdampak.classes.tabs.lecturers');
    }

    public function getTitle(): string|Htmlable
    {
        return __('kampus_berdampak.classes.lecturers.title');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('kampus_berdampak.classes.lecturers.subheading');
    }

    public function getBreadcrumb(): string
    {
        return __('kampus_berdampak.classes.tabs.lecturers');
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

            Action::make('addLecturer')
                ->label(__('kampus_berdampak.actions.add_lecturer'))
                ->icon(Heroicon::OutlinedPlus)
                ->color('success')
                ->visible(fn (): bool => $this->record instanceof KmClass && KmClassResource::canEdit($this->record))
                ->modalHeading(__('kampus_berdampak.classes.lecturers.modal_add_heading'))
                ->modalSubmitActionLabel(__('kampus_berdampak.actions.save'))
                ->modalCancelActionLabel(__('kampus_berdampak.actions.cancel'))
                ->schema([
                    Select::make('employee_id')
                        ->label(__('kampus_berdampak.classes.lecturers.fields.employee'))
                        ->options(static fn (): array => app(KampusBerdampakService::class)->getEmployeeOptions())
                        ->searchable()
                        ->native(false)
                        ->required(),

                    Toggle::make('is_coordinator')
                        ->label(__('kampus_berdampak.classes.lecturers.fields.is_coordinator'))
                        ->default(false),
                ])
                ->action(function (array $data): void {
                    /** @var KmClass $class */
                    $class = $this->record;
                    abort_unless(KmClassResource::canEdit($class), 403);

                    $employeeId = (int) $data['employee_id'];
                    $exists = KmClassLecturer::query()
                        ->where('km_class_id', $class->getKey())
                        ->where('employee_id', $employeeId)
                        ->exists();

                    if ($exists) {
                        Notification::make()
                            ->warning()
                            ->title(__('kampus_berdampak.classes.lecturers.notifications.duplicate'))
                            ->send();

                        return;
                    }

                    KmClassLecturer::query()->create([
                        'km_class_id' => $class->getKey(),
                        'employee_id' => $employeeId,
                        'is_coordinator' => (bool) ($data['is_coordinator'] ?? false),
                    ]);

                    $this->resetTable();

                    Notification::make()
                        ->success()
                        ->title(__('kampus_berdampak.classes.lecturers.notifications.added'))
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

                return KmClassLecturer::query()
                    ->with('employee')
                    ->where('km_class_id', $class->getKey())
                    ->orderByDesc('is_coordinator')
                    ->orderBy('id');
            })
            ->columns([
                TextColumn::make('employee.nip')
                    ->label(__('kampus_berdampak.classes.lecturers.columns.nip'))
                    ->formatStateUsing(static fn (?string $state, KmClassLecturer $record): string => $state ?: (string) ($record->employee?->nidn ?? '-'))
                    ->weight('semibold'),

                TextColumn::make('employee.full_name_with_titles')
                    ->label(__('kampus_berdampak.classes.lecturers.columns.name'))
                    ->wrap()
                    ->placeholder('-'),

                IconColumn::make('is_coordinator')
                    ->label(__('kampus_berdampak.classes.lecturers.columns.is_coordinator'))
                    ->boolean()
                    ->alignCenter(),
            ])
            ->recordActionsColumnLabel(__('kampus_berdampak.classes.columns.actions'))
            ->recordActions([
                Action::make('editLecturer')
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->color('warning')
                    ->icon('heroicon-m-pencil-square')
                    ->tooltip(__('kampus_berdampak.actions.edit'))
                    ->visible(fn (): bool => $this->record instanceof KmClass && KmClassResource::canEdit($this->record))
                    ->modalHeading(__('kampus_berdampak.classes.lecturers.modal_edit_heading'))
                    ->modalSubmitActionLabel(__('kampus_berdampak.actions.save'))
                    ->modalCancelActionLabel(__('kampus_berdampak.actions.cancel'))
                    ->fillForm(static fn (KmClassLecturer $record): array => [
                        'employee_id' => $record->employee_id,
                        'is_coordinator' => (bool) $record->is_coordinator,
                    ])
                    ->schema([
                        Select::make('employee_id')
                            ->label(__('kampus_berdampak.classes.lecturers.fields.employee'))
                            ->options(static fn (): array => app(KampusBerdampakService::class)->getEmployeeOptions())
                            ->searchable()
                            ->native(false)
                            ->required(),

                        Toggle::make('is_coordinator')
                            ->label(__('kampus_berdampak.classes.lecturers.fields.is_coordinator')),
                    ])
                    ->action(function (KmClassLecturer $record, array $data): void {
                        $record->forceFill([
                            'employee_id' => (int) $data['employee_id'],
                            'is_coordinator' => (bool) ($data['is_coordinator'] ?? false),
                        ])->save();

                        $this->resetTable();

                        Notification::make()
                            ->success()
                            ->title(__('kampus_berdampak.classes.lecturers.notifications.updated'))
                            ->send();
                    }),

                DeleteAction::make()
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
                    ->successNotificationTitle(__('kampus_berdampak.classes.lecturers.notifications.deleted')),
            ])
            ->emptyStateHeading(__('kampus_berdampak.classes.lecturers.empty'));
    }
}
