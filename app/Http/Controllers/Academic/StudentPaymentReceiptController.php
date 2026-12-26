<?php

namespace App\Http\Controllers\Academic;

use App\Enums\UserRole;
use App\Filament\Academic\Resources\StudentResource;
use App\Http\Controllers\Controller;
use App\Models\Academic\Student;
use App\Models\Academic\StudentPayment;
use App\Models\User;
use App\Services\Academic\StudentFinanceService;
use Barryvdh\DomPDF\Facade\Pdf;
use Filament\Facades\Filament;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Auth;

/**
 * Authenticated printable A4 Kwitansi Pembayaran controller for SIM Akademik
 * Portal > Mahasiswa > Riwayat Keuangan (/academic/rep-kwitansi/{payment}).
 */
class StudentPaymentReceiptController extends Controller
{
    public function __construct(
        private readonly StudentFinanceService $financeService,
    ) {}

    /**
     * Render printable HTML (or ?format=pdf) Kwitansi Pembayaran for a StudentPayment.
     */
    public function show(Request $request, int|string $payment): Response
    {
        $user = Auth::user();

        if (
            ! $user instanceof User
            || ! $user->is_active
            || $user->isExpired()
            || ! $user->canAccessPanel(Filament::getPanel('academic'))
            || (
                ! StudentResource::canViewAny()
                && ! $user->hasAnyRole(UserRole::academicStaffRoles())
            )
        ) {
            abort(403);
        }

        $locale = (string) ($request->session()->get('locale') ?: $user->locale ?: config('app.locale', 'id'));

        if (in_array($locale, ['id', 'en'], true)) {
            App::setLocale($locale);
        }

        /** @var StudentPayment $paymentModel */
        $paymentModel = StudentPayment::query()
            ->with(['student.studyProgram', 'academicPeriod', 'items'])
            ->findOrFail((int) $payment);

        $studentModel = $paymentModel->student;

        if (! $studentModel instanceof Student || ! StudentResource::canView($studentModel)) {
            abort(403);
        }

        $report = $this->financeService->buildReceiptData($paymentModel);
        $format = strtolower((string) $request->query('format', 'html'));
        $slug = (string) ($report['filename_slug'] ?? 'kwitansi-pembayaran');

        if ($format === 'pdf') {
            return Pdf::loadView('academic.reports.rep_kwitansi', [
                'report' => $report,
                'isPdf' => true,
            ])
                ->setPaper('a4', 'portrait')
                ->stream("{$slug}.pdf")
                ->header('Cache-Control', 'private, no-store');
        }

        $report['pdf_url'] = route('academic.student-payments.receipt', [
            'payment' => $paymentModel->getKey(),
            'format' => 'pdf',
        ]);

        return response()->view('academic.reports.rep_kwitansi', [
            'report' => $report,
            'isPdf' => false,
        ])->header('Cache-Control', 'private, no-store');
    }
}
