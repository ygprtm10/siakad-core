<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\AdmissionException;
use App\Http\Controllers\Controller;
use App\Services\Admission\AdmissionPaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Receives and processes Midtrans payment notification webhooks.
 */
class MidtransWebhookController extends Controller
{
    /**
     * Handle an incoming Midtrans Snap webhook notification.
     */
    public function __invoke(Request $request, AdmissionPaymentService $paymentService): JsonResponse
    {
        try {
            $payment = $paymentService->handleMidtransWebhook($request->all());

            return response()->json([
                'status' => 'ok',
                'payment_id' => $payment->getKey(),
                'payment_status' => $payment->status->value,
                'invoice_status' => $payment->invoice->status->value,
            ]);
        } catch (AdmissionException $exception) {
            $statusCode = $exception->getMessage() === __('admission.errors.invalid_midtrans_signature')
                ? 403
                : 422;

            return response()->json([
                'status' => 'error',
                'message' => $exception->getMessage(),
            ], $statusCode);
        }
    }
}
