<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\AdmissionException;
use App\Exceptions\FinanceException;
use App\Http\Controllers\Controller;
use App\Services\Finance\MidtransSnapService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Receives and processes Midtrans Snap payment notification webhooks for Admission and Student Finance invoices.
 */
class MidtransWebhookController extends Controller
{
    /**
     * Handle an incoming Midtrans Snap webhook notification with SHA512 signature verification.
     */
    public function __invoke(Request $request, MidtransSnapService $midtransSnapService): JsonResponse
    {
        try {
            $payment = $midtransSnapService->handleWebhook($request->all());

            return response()->json([
                'status' => 'ok',
                'payment_id' => $payment->getKey(),
                'payment_status' => $payment->status->value,
                'invoice_status' => $payment->invoice->status->value,
            ]);
        } catch (FinanceException|AdmissionException $exception) {
            $statusCode = $exception->getCode() === 403
                || $exception->getMessage() === __('finance.errors.invalid_midtrans_signature')
                || $exception->getMessage() === __('admission.errors.invalid_midtrans_signature')
                ? 403
                : 422;

            return response()->json([
                'status' => 'error',
                'message' => $exception->getMessage(),
            ], $statusCode);
        }
    }
}
