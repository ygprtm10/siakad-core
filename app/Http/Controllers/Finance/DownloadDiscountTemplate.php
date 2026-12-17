<?php

namespace App\Http\Controllers\Finance;

use App\Models\Finance\FinDiscount;
use App\Services\Finance\DiscountExcelService;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Download the current reference workbook through the authenticated finance panel.
 */
class DownloadDiscountTemplate
{
    public function __invoke(DiscountExcelService $excel): StreamedResponse
    {
        Gate::authorize('create', FinDiscount::class);

        return response()->streamDownload(
            fn () => $excel->writeTemplate('php://output'),
            'template_import_potongan.xlsx',
            ['Content-Type' => DiscountExcelService::MIME_TYPE],
        );
    }
}
