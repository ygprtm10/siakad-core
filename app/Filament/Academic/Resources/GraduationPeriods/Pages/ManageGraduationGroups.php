<?php

namespace App\Filament\Academic\Resources\GraduationPeriods\Pages;

use App\Filament\Academic\Resources\GraduationPeriods\GraduationPeriodResource;
use App\Models\Academic\GraduationGroup;
use App\Models\Academic\GraduationPeriod;
use App\Services\Academic\GraduationManagementService;
use App\Services\Academic\GraduationPeriodService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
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

/**
 * Record Sub-Navigation Tab 3 (Kelompok Wisuda) for GraduationPeriodResource
 * (list-wisuda/{record}/kelompok-wisuda).
 */
class ManageGraduationGroups extends Page implements HasTable
{
    use InteractsWithRecord;
    use InteractsWithTable;

    protected static string $resource = GraduationPeriodResource::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected string $view = 'filament.academic.pages.graduation-periods.manage-groups';

    /**
     * Logic-free 2-column summary strip payload.
     *
     * @var array{name: string, academic_period_name: string}
     */
    public array $summaryViewData = [
        'name' => '-',
        'academic_period_name' => '-',
    ];

    public static function getNavigationLabel(): string
    {
        return __('graduation_period.subnav.groups');
    }

    public function getTitle(): string|Htmlable
    {
        return __('graduation_period.groups.title');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('graduation_period.groups.subheading');
    }

    public function getBreadcrumb(): string
    {
        return __('graduation_period.subnav.groups');
    }

    /**
     * @param  array<string, mixed>  $parameters
     */
    public static function canAccess(array $parameters = []): bool
    {
        $record = $parameters['record'] ?? null;

        return $record instanceof GraduationPeriod && GraduationPeriodResource::canView($record);
    }

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);
        $this->mountCanAuthorizeAccess();

        /** @var GraduationPeriod $graduation */
        $graduation = $this->record;
        $this->summaryViewData = app(GraduationPeriodService::class)->buildSummaryHeader($graduation);
    }

    public function canManage(): bool
    {
        return $this->record instanceof GraduationPeriod
            && GraduationPeriodResource::canEdit($this->record);
    }

    /**
     * Register header actions unconditionally (Kembali ke Daftar + green + Tambah).
     *
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('backToList')
                ->label(__('graduation_period.actions.back_to_list'))
                ->color('gray')
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->url(static fn (): string => GraduationPeriodResource::getUrl('index', panel: 'academic')),

            Action::make('addGroup')
                ->label(__('graduation_period.actions.add'))
                ->color('success')
                ->icon(Heroicon::OutlinedPlus)
                ->visible(fn (): bool => $this->canManage())
                ->url(fn (): string => GraduationPeriodResource::getUrl('create-group', ['record' => $this->record], panel: 'academic')),
        ];
    }

    public function table(Table $table): Table
    {
        /** @var GraduationPeriod $graduation */
        $graduation = $this->record;

        return $table
            ->query(fn (): Builder => GraduationGroup::query()
                ->where('graduation_period_id', (int) $graduation->getKey())
                ->orderBy('ceremony_date')
                ->orderBy('start_time')
                ->orderBy('id'))
            ->recordActionsColumnLabel(__('graduation_period.groups.columns.actions'))
            ->columns([
                TextColumn::make('name')
                    ->label(__('graduation_period.groups.columns.name'))
                    ->searchable()
                    ->sortable()
                    ->wrap(),

                TextColumn::make('ceremony_date')
                    ->label(__('graduation_period.groups.columns.ceremony_date'))
                    ->formatStateUsing(static fn (GraduationGroup $record): string => $record->formatted_ceremony_date)
                    ->sortable()
                    ->wrap(false)
                    ->extraAttributes(['style' => 'white-space: nowrap;']),

                TextColumn::make('venue')
                    ->label(__('graduation_period.groups.columns.venue'))
                    ->placeholder('-')
                    ->wrap(),

                TextColumn::make('time_display')
                    ->label(__('graduation_period.groups.columns.time'))
                    ->state(static fn (GraduationGroup $record): string => $record->time_display)
                    ->wrap(false)
                    ->extraAttributes(['style' => 'white-space: nowrap;']),

                TextColumn::make('quota')
                    ->label(__('graduation_period.groups.columns.quota'))
                    ->numeric()
                    ->alignEnd()
                    ->sortable()
                    ->wrap(false)
                    ->extraAttributes(['style' => 'white-space: nowrap;']),

                TextColumn::make('participants_count')
                    ->label(__('graduation_period.groups.columns.participants_count'))
                    ->numeric()
                    ->alignEnd()
                    ->sortable()
                    ->wrap(false)
                    ->extraAttributes(['style' => 'white-space: nowrap;']),
            ])
            ->recordActions([
                Action::make('detail')
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->color('info')
                    ->icon('heroicon-m-eye')
                    ->tooltip(__('graduation_period.actions.detail'))
                    ->url(fn (GraduationGroup $record): string => GraduationPeriodResource::getUrl('view-group', [
                        'record' => $this->record,
                        'group' => $record,
                    ], panel: 'academic')),

                DeleteAction::make()
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->color('danger')
                    ->icon('heroicon-m-trash')
                    ->tooltip(__('graduation_period.actions.delete'))
                    ->visible(fn (): bool => $this->canManage())
                    ->requiresConfirmation()
                    ->modalIcon(Heroicon::OutlinedTrash)
                    ->modalHeading(__('graduation_period.modals.delete_group_heading'))
                    ->modalDescription(__('graduation_period.modals.delete_group_description'))
                    ->modalCancelActionLabel(__('graduation_period.actions.cancel'))
                    ->action(static function (GraduationGroup $record): void {
                        app(GraduationManagementService::class)->deleteGraduationGroup($record);

                        Notification::make()
                            ->success()
                            ->title(__('graduation_period.notifications.group_deleted'))
                            ->send();
                    }),
            ])
            ->emptyStateHeading(__('graduation_period.groups.empty_table'));
    }
}
