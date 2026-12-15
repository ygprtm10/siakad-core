<?php

namespace App\Filament\Resources\Gate\Users\Pages;

use App\Filament\Admin\Pages\UserReportPage;
use App\Filament\Resources\Gate\Users\UserResource;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * List page for user accounts (Daftar Akun Pengguna (User)) with Print -> User List shortcut.
 */
class ListUsers extends ListRecords
{
    protected static string $resource = UserResource::class;

    public function getTitle(): string|Htmlable
    {
        return __('gate.users.list_title');
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label(__('gate.users.actions.create'))
                ->icon(Heroicon::OutlinedPlus),
            ActionGroup::make([
                Action::make('printUserList')
                    ->label(__('gate.users.actions.print_user_list'))
                    ->icon(Heroicon::OutlinedDocumentText)
                    ->url(static fn (): string => UserReportPage::getUrl()),
            ])
                ->label(__('gate.users.actions.print'))
                ->icon(Heroicon::OutlinedPrinter)
                ->color('info')
                ->button(),
        ];
    }
}
