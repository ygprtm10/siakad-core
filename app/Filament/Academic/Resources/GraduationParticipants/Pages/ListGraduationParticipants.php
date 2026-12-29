<?php

namespace App\Filament\Academic\Resources\GraduationParticipants\Pages;

use App\Filament\Academic\Resources\GraduationParticipants\GraduationParticipantResource;
use App\Services\Academic\GraduationManagementService;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\View as SchemaView;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

/**
 * List page for SIM Akademik Perkuliahan > Data Wisuda > Peserta Wisuda (slug: list-pesertawisuda).
 */
class ListGraduationParticipants extends ListRecords
{
    protected static string $resource = GraduationParticipantResource::class;

    public function getTitle(): string|Htmlable
    {
        return __('graduation_participant.list_title');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('graduation_participant.list_subheading');
    }

    /**
     * Register ALL header actions unconditionally.
     *
     * @return array<int, Action|ActionGroup>
     */
    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label(__('graduation_participant.actions.add'))
                ->icon(Heroicon::OutlinedPlus)
                ->color('success')
                ->visible(static fn (): bool => GraduationParticipantResource::canCreate()),

            ActionGroup::make([
                Action::make('generateParticipants')
                    ->label(__('graduation_participant.actions.generate_participants'))
                    ->icon(Heroicon::OutlinedSparkles)
                    ->color('success')
                    ->visible(static fn (): bool => GraduationParticipantResource::canManage())
                    ->modalHeading(__('graduation_participant.modals.generate.heading'))
                    ->modalWidth('2xl')
                    ->modalSubmitActionLabel(__('graduation_participant.actions.save'))
                    ->modalSubmitAction(static fn (Action $action): Action => $action->color('success'))
                    ->modalCancelActionLabel(__('graduation_participant.actions.close'))
                    ->schema([
                        Select::make('graduation_period_id')
                            ->label(__('graduation_participant.modals.generate.graduation_period'))
                            ->options(static fn (): array => app(GraduationManagementService::class)->getGraduationPeriodOptions())
                            ->default(fn (): ?int => $this->activeGraduationPeriodFilter()
                                ?? app(GraduationManagementService::class)->resolveDefaultGraduationPeriodId())
                            ->searchable()
                            ->native(false)
                            ->live()
                            ->required(),

                        SchemaView::make('filament.academic.components.graduation-generate-preview-table')
                            ->viewData(static function (Get $get): array {
                                $graduationPeriodId = is_numeric($get('graduation_period_id'))
                                    ? (int) $get('graduation_period_id')
                                    : (app(GraduationManagementService::class)->resolveDefaultGraduationPeriodId() ?? 0);

                                return [
                                    'preview' => app(GraduationManagementService::class)
                                        ->previewGenerateParticipants($graduationPeriodId),
                                ];
                            }),
                    ])
                    ->action(function (array $data): void {
                        abort_unless(GraduationParticipantResource::canManage(), 403);

                        $graduationPeriodId = is_numeric($data['graduation_period_id'] ?? null)
                            ? (int) $data['graduation_period_id']
                            : 0;

                        try {
                            $result = app(GraduationManagementService::class)
                                ->generateParticipants($graduationPeriodId);
                        } catch (ValidationException $exception) {
                            $message = collect($exception->errors())->flatten()->first();

                            Notification::make()
                                ->danger()
                                ->title(is_string($message) ? $message : __('graduation_participant.validation.graduation_period_not_found'))
                                ->send();

                            return;
                        }

                        $this->resetTable();

                        Notification::make()
                            ->success()
                            ->title(__('graduation_participant.notifications.generated', [
                                'created' => $result['created'],
                                'skipped' => $result['skipped'],
                            ]))
                            ->send();
                    }),

                Action::make('validateSelectedParticipants')
                    ->label(__('graduation_participant.actions.validate_participants'))
                    ->icon(Heroicon::OutlinedCheckBadge)
                    ->color('success')
                    ->visible(static fn (): bool => GraduationParticipantResource::canManage())
                    ->requiresConfirmation()
                    ->modalIcon(Heroicon::OutlinedCheckBadge)
                    ->modalHeading(__('graduation_participant.modals.validate.heading'))
                    ->modalDescription(__('graduation_participant.modals.validate.description'))
                    ->modalCancelActionLabel(__('graduation_participant.actions.cancel'))
                    ->action(function (): void {
                        abort_unless(GraduationParticipantResource::canManage(), 403);

                        $selected = $this->getSelectedTableRecords();

                        if ($selected->isEmpty()) {
                            Notification::make()
                                ->warning()
                                ->title(__('graduation_participant.notifications.select_at_least_one'))
                                ->send();

                            return;
                        }

                        $updated = app(GraduationManagementService::class)->validateParticipants(
                            $selected,
                            Auth::id() !== null ? (int) Auth::id() : null,
                        );

                        $this->deselectAllTableRecords();

                        Notification::make()
                            ->success()
                            ->title(__('graduation_participant.notifications.validated', ['count' => $updated]))
                            ->send();
                    }),

                Action::make('setSelectedPresent')
                    ->label(__('graduation_participant.actions.set_present'))
                    ->icon(Heroicon::OutlinedUserCircle)
                    ->color('info')
                    ->visible(static fn (): bool => GraduationParticipantResource::canManage())
                    ->requiresConfirmation()
                    ->modalIcon(Heroicon::OutlinedUserCircle)
                    ->modalHeading(__('graduation_participant.modals.set_present.heading'))
                    ->modalDescription(__('graduation_participant.modals.set_present.description'))
                    ->modalCancelActionLabel(__('graduation_participant.actions.cancel'))
                    ->action(function (): void {
                        abort_unless(GraduationParticipantResource::canManage(), 403);

                        $selected = $this->getSelectedTableRecords();

                        if ($selected->isEmpty()) {
                            Notification::make()
                                ->warning()
                                ->title(__('graduation_participant.notifications.select_at_least_one'))
                                ->send();

                            return;
                        }

                        $updated = app(GraduationManagementService::class)->markParticipantsPresent($selected);

                        $this->deselectAllTableRecords();

                        Notification::make()
                            ->success()
                            ->title(__('graduation_participant.notifications.marked_present', ['count' => $updated]))
                            ->send();
                    }),

                Action::make('printParticipantsList')
                    ->label(__('graduation_participant.actions.print_list'))
                    ->icon(Heroicon::OutlinedPrinter)
                    ->color('primary')
                    ->visible(static fn (): bool => GraduationParticipantResource::canViewAny())
                    ->url(fn (): string => route('academic.graduation.participants.print', $this->currentPrintQueryParams()))
                    ->openUrlInNewTab(),
            ])
                ->label(__('graduation_participant.actions.action_group'))
                ->icon(Heroicon::OutlinedCog6Tooth)
                ->color('warning')
                ->button(),
        ];
    }

    /**
     * Resolve currently selected graduation_period_id table filter value if any.
     */
    public function activeGraduationPeriodFilter(): ?int
    {
        $filters = is_array($this->tableFilters ?? null) ? $this->tableFilters : [];
        $val = $filters['graduation_period_id']['value'] ?? null;

        return is_numeric($val) && (int) $val > 0 ? (int) $val : null;
    }

    /**
     * Collect active table filter values forwarded to /academic/rep-pesertawisuda.
     *
     * @return array<string, mixed>
     */
    public function currentPrintQueryParams(): array
    {
        $filters = is_array($this->tableFilters ?? null) ? $this->tableFilters : [];

        return array_filter([
            'graduation_period_id' => $filters['graduation_period_id']['value'] ?? null,
            'graduation_group_id' => $filters['graduation_group_id']['value'] ?? null,
            'yudisium_period_id' => $filters['yudisium_period_id']['value'] ?? null,
            'unit_key' => $filters['unit_key']['value'] ?? null,
            'agrees_to_attend' => $filters['agrees_to_attend']['value'] ?? null,
            'is_present' => $filters['is_present']['value'] ?? null,
        ], static fn (mixed $v): bool => $v !== null && $v !== '');
    }
}
