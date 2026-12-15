<?php

namespace App\Filament\Admin\Resources\TransactionLogResource\Pages;

use App\Filament\Admin\Resources\TransactionLogResource;
use App\Models\Gate\AdminTransactionLog;
use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * List page for Integration & System Transaction Logs (Aktivitas Transaksi)
 * with filtered UTF-8 CSV streaming download.
 */
class ListTransactionLogs extends ListRecords
{
    protected static string $resource = TransactionLogResource::class;

    public function getTitle(): string|Htmlable
    {
        return __('gate.transaction_logs.plural_label');
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('downloadCsv')
                ->label(__('gate.transaction_logs.actions.download'))
                ->icon(Heroicon::OutlinedArrowDownTray)
                ->color('info')
                ->action(fn (): StreamedResponse => $this->streamFilteredCsv()),
        ];
    }

    /**
     * Stream a UTF-8 CSV download reflecting the currently active table filters and search query.
     */
    protected function streamFilteredCsv(): StreamedResponse
    {
        $query = $this->getFilteredTableQuery();
        $records = $query !== null
            ? $query->reorder('executed_at', 'desc')->orderByDesc('id')->get()
            : AdminTransactionLog::query()->orderByDesc('executed_at')->orderByDesc('id')->get();

        $filename = sprintf('log-transaksi-%s.csv', now()->format('Ymd-His'));

        return response()->streamDownload(static function () use ($records): void {
            $handle = fopen('php://output', 'wb');

            if ($handle === false) {
                return;
            }

            fputcsv($handle, [
                __('gate.transaction_logs.columns.number'),
                __('gate.transaction_logs.filters.transaction_type'),
                __('gate.transaction_logs.columns.executed_at'),
                __('gate.login_logs.columns.ip_address'),
                __('gate.transaction_logs.columns.code'),
                __('gate.transaction_logs.columns.request_payload'),
                __('gate.transaction_logs.columns.is_success'),
                __('gate.transaction_logs.columns.response_payload'),
                __('gate.transaction_logs.columns.execution_time'),
            ]);

            $number = 1;

            foreach ($records as $record) {
                fputcsv($handle, [
                    $number++,
                    $record->transaction_type,
                    $record->executed_at?->format('Y-m-d H:i:s') ?? '-',
                    $record->ip_address ?: '-',
                    $record->transaction_code,
                    $record->request_payload ?? '-',
                    $record->is_success
                        ? __('gate.transaction_logs.statuses.success')
                        : __('gate.transaction_logs.statuses.failed'),
                    $record->response_payload ?? '-',
                    number_format((float) $record->execution_time_seconds, 4, '.', ''),
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
