<?php

namespace App\Filament\Academic\Resources\StudentExits\Pages;

use App\Filament\Academic\Resources\StudentExits\StudentExitResource;
use App\Services\Academic\StudentExitService;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Contracts\View\View;

/**
 * List page for SIM Akademik Perkuliahan > Administrasi > Mahasiswa Keluar (list-mhskeluar).
 *
 * Registers ALL header actions unconditionally:
 * 1. Green + Tambah dropdown (Satu Mahasiswa & Kolektif)
 * 2. Gray/outlined Riwayat Kolektif modal listing StudentExitBatch history
 */
class ListStudentExits extends ListRecords
{
    protected static string $resource = StudentExitResource::class;

    public function getTitle(): string|Htmlable
    {
        return __('academic.administrasi.student_exit.title');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('academic.administrasi.student_exit.subheading');
    }

    /**
     * @return array<int, Action|ActionGroup>
     */
    protected function getHeaderActions(): array
    {
        return [
            ActionGroup::make([
                Action::make('createSingle')
                    ->label(__('academic.administrasi.student_exit.actions.add_single'))
                    ->tooltip(__('academic.administrasi.student_exit.actions.add_single_tooltip'))
                    ->icon(Heroicon::OutlinedUserMinus)
                    ->url(static fn (): string => StudentExitResource::getUrl('create', panel: 'academic')),

                Action::make('createCollective')
                    ->label(__('academic.administrasi.student_exit.actions.add_collective'))
                    ->tooltip(__('academic.administrasi.student_exit.actions.add_collective_tooltip'))
                    ->icon(Heroicon::OutlinedUserGroup)
                    ->url(static fn (): string => StudentExitResource::getUrl('collective', panel: 'academic')),
            ])
                ->label(__('academic.administrasi.student_exit.actions.add'))
                ->icon(Heroicon::OutlinedPlus)
                ->color('success')
                ->button()
                ->visible(static fn (): bool => StudentExitResource::canManage()),

            Action::make('collectiveHistory')
                ->label(__('academic.administrasi.student_exit.actions.collective_history'))
                ->icon(Heroicon::OutlinedClock)
                ->color('gray')
                ->outlined()
                ->modalHeading(__('academic.administrasi.student_exit.modals.collective_history.heading'))
                ->modalWidth('5xl')
                ->modalSubmitAction(false)
                ->modalCancelActionLabel(__('academic.administrasi.student_exit.actions.close'))
                ->modalContent(static fn (): View => view(
                    'filament.academic.components.student-exit-collective-history-modal',
                    [
                        'batches' => app(StudentExitService::class)->getCollectiveHistoryRows(),
                    ],
                )),
        ];
    }
}
