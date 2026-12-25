<?php

namespace Database\Seeders;

use App\Models\Academic\Course;
use App\Models\Academic\Student;
use App\Models\Academic\StudentBill;
use App\Models\Academic\StudentGradeConversion;
use App\Models\Academic\StudentPayment;
use App\Models\Academic\StudentPaymentItem;
use App\Models\Reference\AcademicPeriod;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;

/**
 * Idempotent sanitized seeder populating dummy student bills, payments, payment receipt items,
 * and a sample transfer grade conversion for SIM Akademik Portal > Mahasiswa detail sub-pages.
 */
class StudentRemainingClustersSeeder extends Seeder
{
    /**
     * Run the seeder safely and idempotently.
     */
    public function run(): void
    {
        if (
            ! Schema::hasTable('academic_students')
            || ! Schema::hasTable('student_bills')
            || ! Schema::hasTable('student_payments')
            || ! Schema::hasTable('student_payment_items')
        ) {
            return;
        }

        $period = AcademicPeriod::query()
            ->where('code', '20261')
            ->orWhere('name', '2026 Ganjil')
            ->first()
            ?? AcademicPeriod::query()->active()->orderByDesc('code')->first()
            ?? AcademicPeriod::query()->orderByDesc('code')->first();

        $primaryStudent = Student::query()
            ->withoutUnitScope()
            ->where('nim', '202601001')
            ->first()
            ?? Student::query()->withoutUnitScope()->orderBy('id')->first();

        if (! $primaryStudent instanceof Student) {
            return;
        }

        // Ensure first student has default non-transfer status and zero grade conversions
        $primaryStudent->forceFill([
            'transfer_status' => $primaryStudent->transfer_status ?: 'Peserta Didik Baru',
        ])->save();

        // 1. Seed 1 unpaid bill (INV/20261/0000092 — UK / Uang Kuliah — Rp 2.000.000)
        StudentBill::query()->updateOrCreate(
            ['bill_code' => 'INV/20261/0000092'],
            [
                'student_id' => $primaryStudent->getKey(),
                'ref_academic_period_id' => $period?->getKey(),
                'bill_month' => '2026-09',
                'bill_type_code' => 'UK',
                'bill_type_name' => 'Uang Kuliah',
                'bill_group' => 'Kuliah',
                'installment_number' => 1,
                'due_date' => '2026-10-31',
                'amount' => 2000000.00,
                'fine_amount' => 0.00,
                'discount_amount' => 0.00,
                'paid_amount' => 0.00,
                'is_paid' => false,
            ],
        );

        // 2. Seed 3 paid bills (AM, FRM, PI totaling Rp 850.000)
        $billAm = StudentBill::query()->updateOrCreate(
            ['bill_code' => 'INV/20261/0000041'],
            [
                'student_id' => $primaryStudent->getKey(),
                'ref_academic_period_id' => $period?->getKey(),
                'bill_month' => '2026-08',
                'bill_type_code' => 'AM',
                'bill_type_name' => 'Almamater',
                'bill_group' => 'Registrasi',
                'installment_number' => 1,
                'due_date' => '2026-08-31',
                'amount' => 250000.00,
                'fine_amount' => 0.00,
                'discount_amount' => 0.00,
                'paid_amount' => 250000.00,
                'is_paid' => true,
            ],
        );

        $billFrm = StudentBill::query()->updateOrCreate(
            ['bill_code' => 'INV/20261/0000042'],
            [
                'student_id' => $primaryStudent->getKey(),
                'ref_academic_period_id' => $period?->getKey(),
                'bill_month' => '2026-07',
                'bill_type_code' => 'FRM',
                'bill_type_name' => 'Formulir',
                'bill_group' => 'PMB',
                'installment_number' => 1,
                'due_date' => '2026-07-31',
                'amount' => 100000.00,
                'fine_amount' => 0.00,
                'discount_amount' => 0.00,
                'paid_amount' => 100000.00,
                'is_paid' => true,
            ],
        );

        $billPi = StudentBill::query()->updateOrCreate(
            ['bill_code' => 'INV/20261/0000043'],
            [
                'student_id' => $primaryStudent->getKey(),
                'ref_academic_period_id' => $period?->getKey(),
                'bill_month' => '2026-08',
                'bill_type_code' => 'PI',
                'bill_type_name' => 'Pengembangan Institusi',
                'bill_group' => 'Registrasi',
                'installment_number' => 1,
                'due_date' => '2026-08-31',
                'amount' => 500000.00,
                'fine_amount' => 0.00,
                'discount_amount' => 0.00,
                'paid_amount' => 500000.00,
                'is_paid' => true,
            ],
        );

        // 3. Seed 2 StudentPayment records + StudentPaymentItem receipt lines
        $paymentOne = StudentPayment::query()->updateOrCreate(
            ['payment_code' => 'PAY/20261/0000146'],
            [
                'student_id' => $primaryStudent->getKey(),
                'ref_academic_period_id' => $period?->getKey(),
                'paid_at' => '2026-08-18 10:15:00',
                'payment_method' => 'Midtrans',
                'payment_channel' => 'QRIS',
                'is_online' => true,
                'admin_fee' => 1500.00,
                'amount' => 750000.00,
                'operator_name' => 'Sistem Pembayaran Online',
            ],
        );

        StudentPaymentItem::query()->updateOrCreate(
            [
                'student_payment_id' => $paymentOne->getKey(),
                'bill_code' => $billAm->bill_code,
            ],
            [
                'student_bill_id' => $billAm->getKey(),
                'bill_type_label' => 'AM - Almamater',
                'installment_number' => 1,
                'bill_month' => '2026-08',
                'amount' => 250000.00,
                'fine_amount' => 0.00,
                'discount_amount' => 0.00,
                'paid_amount' => 250000.00,
            ],
        );

        StudentPaymentItem::query()->updateOrCreate(
            [
                'student_payment_id' => $paymentOne->getKey(),
                'bill_code' => $billPi->bill_code,
            ],
            [
                'student_bill_id' => $billPi->getKey(),
                'bill_type_label' => 'PI - Pengembangan Institusi',
                'installment_number' => 1,
                'bill_month' => '2026-08',
                'amount' => 500000.00,
                'fine_amount' => 0.00,
                'discount_amount' => 0.00,
                'paid_amount' => 500000.00,
            ],
        );

        $paymentTwo = StudentPayment::query()->updateOrCreate(
            ['payment_code' => 'PAY/20261/0000103'],
            [
                'student_id' => $primaryStudent->getKey(),
                'ref_academic_period_id' => $period?->getKey(),
                'paid_at' => '2026-07-12 14:30:00',
                'payment_method' => 'Midtrans',
                'payment_channel' => 'ShopeePay',
                'is_online' => true,
                'admin_fee' => 4000.00,
                'amount' => 100000.00,
                'operator_name' => 'Sistem Pembayaran Online',
            ],
        );

        StudentPaymentItem::query()->updateOrCreate(
            [
                'student_payment_id' => $paymentTwo->getKey(),
                'bill_code' => $billFrm->bill_code,
            ],
            [
                'student_bill_id' => $billFrm->getKey(),
                'bill_type_label' => 'FRM - Formulir',
                'installment_number' => 1,
                'bill_month' => '2026-07',
                'amount' => 100000.00,
                'fine_amount' => 0.00,
                'discount_amount' => 0.00,
                'paid_amount' => 100000.00,
            ],
        );

        // 4. Optional sample grade conversion on a separate transfer dummy student (not primaryStudent)
        if (! Schema::hasTable('student_grade_conversions')) {
            return;
        }

        $transferStudent = Student::query()
            ->withoutUnitScope()
            ->where('id', '!=', $primaryStudent->getKey())
            ->orderBy('id')
            ->first();

        if (! $transferStudent instanceof Student) {
            return;
        }

        $transferStudent->forceFill([
            'transfer_status' => 'Pindahan',
            'origin_nim' => 'TR20240012',
        ])->save();

        $sampleCourse = Course::query()
            ->withoutUnitScope()
            ->where('study_program_id', $transferStudent->study_program_id)
            ->orderBy('code')
            ->first();

        StudentGradeConversion::query()->updateOrCreate(
            [
                'student_id' => $transferStudent->getKey(),
                'origin_course_code' => 'MKU101',
            ],
            [
                'ref_academic_period_id' => $period?->getKey(),
                'origin_course_name' => 'Pendidikan Pancasila',
                'origin_credits' => 2,
                'origin_grade' => 'A',
                'course_id' => $sampleCourse?->getKey(),
                'target_course_code' => (string) ($sampleCourse?->code ?? 'UNI101'),
                'target_course_name' => (string) ($sampleCourse?->name ?? 'Pendidikan Pancasila'),
                'target_credits' => (int) ($sampleCourse?->total_credits ?: 2),
                'grade_letter' => 'A',
                'grade_point' => 4.00,
                'is_passed' => true,
            ],
        );
    }
}
