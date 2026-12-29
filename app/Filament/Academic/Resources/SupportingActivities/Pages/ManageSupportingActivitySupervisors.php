<?php

namespace App\Filament\Academic\Resources\SupportingActivities\Pages;

use App\Filament\Academic\Resources\SupportingActivities\SupportingActivityResource;
use App\Models\Academic\Lecturer;
use App\Models\Academic\SupportingActivity;
use App\Models\Academic\SupportingActivitySupervisor;
use App\Services\Academic\SupportingActivityService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\ValidationException;

/**
 * Record Sub-Navigation Tab 3 (Pembimbing) for SupportingActivityResource ({record}/pembimbing).
 */
class ManageSupportingActivitySupervisors extends Page implements HasTable
{
    use InteractsWithRecord;
    use InteractsWithTable;

    protected static string $resource = SupportingActivityResource::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAcademicCap;

    protected string $view = 'filament.academic.pages.supporting-activities.manage-supervisors';

    /**
     * Logic-free Activity Summary Strip payload.
     *
     * @var array<string, string>
     */
    public array $summaryViewData = [];

    public static function getNavigationLabel(): string
    {
        return __('supporting_activity.subnav.supervisors');
    }

    public function getTitle(): string|Htmlable
    {
        return __('supporting_activity.supervisors.title');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('supporting_activity.supervisors.subheading');
    }

    public function getBreadcrumb(): string
    {
        return __('supporting_activity.subnav.supervisors');
    }

    /**
     * @param  array<string, mixed>  $parameters
     */
    public static function canAccess(array $parameters = []): bool
    {
        $record = $parameters['record'] ?? null;

        return $record instanceof SupportingActivity && SupportingActivityResource::canView($record);
    }

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);
        $this->mountCanAuthorizeAccess();

        /** @var SupportingActivity $activity */
        $activity = $this->record;
        $this->summaryViewData = app(SupportingActivityService::class)->buildActivitySummaryHeader($activity);
    }

    public function canManage(): bool
    {
        return $this->record instanceof SupportingActivity
            && SupportingActivityResource::canEdit($this->record);
    }

    /**
     * Register ALL header actions unconditionally.
     *
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('backToList')
                ->label(__('supporting_activity.actions.back_to_list'))
                ->color('gray')
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->url(static fn (): string => SupportingActivityResource::getUrl('index', panel: 'academic')),

            Action::make('addSupervisor')
                ->label(__('supporting_activity.actions.add'))
                ->color('success')
                ->icon(Heroicon::OutlinedPlus)
                ->visible(fn (): bool => $this->canManage())
                ->modalHeading(__('supporting_activity.supervisors.modals.create_heading'))
                ->modalWidth('lg')
                ->modalSubmitActionLabel(__('supporting_activity.actions.save'))
                ->modalCancelActionLabel(__('supporting_activity.actions.cancel'))
                ->schema(fn (): array => $this->supervisorFormSchema())
                ->action(function (array $data): void {
                    abort_unless($this->canManage(), 403);

                    /** @var SupportingActivity $activity */
                    $activity = $this->record;

                    try {
                        app(SupportingActivityService::class)->saveSupervisor($activity, $data);
                    } catch (ValidationException $exception) {
                        $message = collect($exception->errors())->flatten()->first();

                        Notification::make()
                            ->danger()
                            ->title(is_string($message) ? $message : __('supporting_activity.validation.lecturer_required'))
                            ->send();

                        throw $exception;
                    }

                    $this->resetTable();

                    Notification::make()
                        ->success()
                        ->title(__('supporting_activity.supervisors.notifications.created'))
                        ->send();
                }),
        ];
    }

    public function table(Table $table): Table
    {
        /** @var SupportingActivity $activity */
        $activity = $this->record;

        return $table
            ->query(fn (): Builder => SupportingActivitySupervisor::query()
                ->where('supporting_activity_id', (int) $activity->getKey())
                ->with('lecturer')
                ->orderBy('sort_order')
                ->orderBy('id'))
            ->recordActionsColumnLabel(__('supporting_activity.supervisors.columns.actions'))
            ->columns([
                TextColumn::make('no')
                    ->label(__('supporting_activity.supervisors.columns.no'))
                    ->rowIndex()
                    ->alignCenter()
                    ->wrap(false)
                    ->extraAttributes(['style' => 'white-space: nowrap; font-variant-numeric: tabular-nums;']),

                TextColumn::make('supervisor_type')
                    ->label(__('supporting_activity.supervisors.columns.supervisor_type'))
                    ->formatStateUsing(static fn (?string $state): string => SupportingActivityService::supervisorTypeLabel($state))
                    ->badge()
                    ->color(static fn (?string $state): string => $state === SupportingActivitySupervisor::TYPE_FIELD ? 'warning' : 'info')
                    ->wrap(false)
                    ->extraAttributes(['style' => 'white-space: nowrap;']),

                TextColumn::make('name')
                    ->label(__('supporting_activity.supervisors.columns.name'))
                    ->searchable()
                    ->wrap(),

                TextColumn::make('phone')
                    ->label(__('supporting_activity.supervisors.columns.phone'))
                    ->placeholder('-')
                    ->wrap(false)
                    ->extraAttributes(['style' => 'white-space: nowrap;']),

                TextColumn::make('email')
                    ->label(__('supporting_activity.supervisors.columns.email'))
                    ->placeholder('-')
                    ->wrap(),

                TextColumn::make('sort_order')
                    ->label(__('supporting_activity.supervisors.columns.sort_order'))
                    ->alignCenter()
                    ->wrap(false)
                    ->extraAttributes(['style' => 'white-space: nowrap; font-variant-numeric: tabular-nums;']),
            ])
            ->recordActions([
                Action::make('editSupervisor')
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->color('warning')
                    ->icon('heroicon-m-pencil-square')
                    ->label(__('supporting_activity.actions.edit'))
                    ->tooltip(__('supporting_activity.actions.edit'))
                    ->visible(fn (): bool => $this->canManage())
                    ->modalHeading(__('supporting_activity.supervisors.modals.edit_heading'))
                    ->modalWidth('lg')
                    ->modalSubmitActionLabel(__('supporting_activity.actions.save'))
                    ->modalCancelActionLabel(__('supporting_activity.actions.cancel'))
                    ->fillForm(static fn (SupportingActivitySupervisor $record): array => [
                        'supervisor_type' => (string) $record->supervisor_type,
                        'employee_id' => $record->employee_id,
                        'name' => (string) $record->name,
                        'phone' => $record->phone,
                        'email' => $record->email,
                        'sort_order' => (int) $record->sort_order,
                    ])
                    ->schema(fn (SupportingActivitySupervisor $record): array => $this->supervisorFormSchema($record))
                    ->action(function (SupportingActivitySupervisor $record, array $data): void {
                        abort_unless($this->canManage(), 403);

                        /** @var SupportingActivity $activity */
                        $activity = $this->record;

                        try {
                            app(SupportingActivityService::class)->saveSupervisor($activity, $data, $record);
                        } catch (ValidationException $exception) {
                            $message = collect($exception->errors())->flatten()->first();

                            Notification::make()
                                ->danger()
                                ->title(is_string($message) ? $message : __('supporting_activity.validation.lecturer_required'))
                                ->send();

                            throw $exception;
                        }

                        Notification::make()
                            ->success()
                            ->title(__('supporting_activity.supervisors.notifications.updated'))
                            ->send();
                    }),

                DeleteAction::make()
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->color('danger')
                    ->icon('heroicon-m-trash')
                    ->label(__('supporting_activity.actions.delete'))
                    ->tooltip(__('supporting_activity.actions.delete'))
                    ->visible(fn (): bool => $this->canManage())
                    ->requiresConfirmation()
                    ->modalIcon(Heroicon::OutlinedTrash)
                    ->modalHeading(__('supporting_activity.supervisors.modals.delete_heading'))
                    ->modalDescription(__('supporting_activity.supervisors.modals.delete_description'))
                    ->modalCancelActionLabel(__('supporting_activity.actions.cancel'))
                    ->action(static function (SupportingActivitySupervisor $record): void {
                        try {
                            app(SupportingActivityService::class)->deleteSupervisor($record);
                        } catch (ValidationException $exception) {
                            $message = collect($exception->errors())->flatten()->first();

                            Notification::make()
                                ->danger()
                                ->title(is_string($message)
                                    ? $message
                                    : __('supporting_activity.validation.cannot_delete_supervisor_with_logs'))
                                ->send();

                            return;
                        }

                        Notification::make()
                            ->success()
                            ->title(__('supporting_activity.supervisors.notifications.deleted'))
                            ->send();
                    }),
            ])
            ->emptyStateHeading(__('supporting_activity.supervisors.empty_table'));
    }

    /**
     * Native Filament 5 modal schema supporting reactive academic lecturer vs manual field supervisor input.
     *
     * @return list<\Filament\Schemas\Components\Component>
     */
    private function supervisorFormSchema(?SupportingActivitySupervisor $editing = null): array
    {
        /** @var SupportingActivity $activity */
        $activity = $this->record;
        $includeId = $editing?->employee_id;

        return [
            Select::make('supervisor_type')
                ->label(__('supporting_activity.supervisors.fields.supervisor_type'))
                ->options(static fn (): array => SupportingActivityService::supervisorTypeOptions())
                ->default(SupportingActivitySupervisor::TYPE_ACADEMIC)
                ->native(false)
                ->live()
                ->required(),

            Select::make('employee_id')
                ->label(__('supporting_activity.supervisors.fields.lecturer'))
                ->placeholder(__('supporting_activity.supervisors.fields.lecturer_placeholder'))
                ->options(static fn (): array => app(SupportingActivityService::class)->getLecturerSelectOptions($includeId))
                ->searchable()
                ->native(false)
                ->live()
                ->visible(static fn (Get $get): bool => ($get('supervisor_type') ?? SupportingActivitySupervisor::TYPE_ACADEMIC) === SupportingActivitySupervisor::TYPE_ACADEMIC)
                ->required(static fn (Get $get): bool => ($get('supervisor_type') ?? SupportingActivitySupervisor::TYPE_ACADEMIC) === SupportingActivitySupervisor::TYPE_ACADEMIC)
                ->afterStateUpdated(static function (mixed $state, Set $set): void {
                    if (! is_numeric($state) || (int) $state <= 0) {
                        return;
                    }

                    $lecturer = Lecturer::query()->withoutUnitScope()->find((int) $state);
                    if (! $lecturer instanceof Lecturer) {
                        return;
                    }

                    if (filled($lecturer->primary_phone)) {
                        $set('phone', $lecturer->primary_phone);
                    }
                    if (filled($lecturer->primary_email)) {
                        $set('email', $lecturer->primary_email);
                    }
                }),

            TextInput::make('name')
                ->label(__('supporting_activity.supervisors.fields.field_name'))
                ->placeholder(__('supporting_activity.supervisors.fields.field_name_placeholder'))
                ->maxLength(180)
                ->visible(static fn (Get $get): bool => ($get('supervisor_type') ?? SupportingActivitySupervisor::TYPE_ACADEMIC) === SupportingActivitySupervisor::TYPE_FIELD)
                ->required(static fn (Get $get): bool => ($get('supervisor_type') ?? SupportingActivitySupervisor::TYPE_ACADEMIC) === SupportingActivitySupervisor::TYPE_FIELD),

            TextInput::make('phone')
                ->label(__('supporting_activity.supervisors.fields.phone'))
                ->maxLength(40)
                ->nullable(),

            TextInput::make('email')
                ->label(__('supporting_activity.supervisors.fields.email'))
                ->email()
                ->maxLength(150)
                ->nullable(),

            TextInput::make('sort_order')
                ->label(__('supporting_activity.supervisors.fields.sort_order'))
                ->numeric()
                ->integer()
                ->minValue(1)
                ->maxValue(99)
                ->default(fn (): int => app(SupportingActivityService::class)->nextSupervisorSortOrder($activity))
                ->required(),
        ];
    }
}
