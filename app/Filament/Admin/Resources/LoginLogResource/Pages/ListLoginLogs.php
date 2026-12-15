<?php

namespace App\Filament\Admin\Resources\LoginLogResource\Pages;

use App\Filament\Admin\Pages\LoginLogReportPage;
use App\Filament\Admin\Resources\LoginLogResource;
use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Http\RedirectResponse;
use Livewire\Features\SupportRedirects\Redirector;

/**
 * List page for User Login Activity (Aktivitas Login Pengguna) with Print Report redirect action.
 */
class ListLoginLogs extends ListRecords
{
    protected static string $resource = LoginLogResource::class;

    public function getTitle(): string|Htmlable
    {
        return __('gate.login_logs.plural_label');
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('printReport')
                ->label(__('gate.login_logs.actions.print'))
                ->icon(Heroicon::OutlinedPrinter)
                ->color('info')
                ->action(static fn (): RedirectResponse|Redirector => redirect()->to(LoginLogReportPage::getUrl())),
        ];
    }
}
