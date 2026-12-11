<?php

namespace App\Models\Finance;

use App\Enums\FeeBlockingStage;
use App\Enums\InvoiceStatus;
use App\Models\Academic\Student;
use App\Models\Admission\Applicant;
use App\Models\Reference\AcademicPeriod;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Invoice model shared across Admission and Student Finance modules.
 */
class Invoice extends Model
{
    use LogsActivity;

    /**
     * The table associated with the model.
     */
    protected $table = 'finance_invoices';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'invoice_number',
        'parent_invoice_id',
        'installment_number',
        'academic_period_id',
        'fee_type_id',
        'blocking_stage',
        'applicant_id',
        'student_id',
        'scholarship_id',
        'gross_amount',
        'discount_amount',
        'net_amount',
        'admin_fee',
        'total_payable',
        'due_date',
        'status',
        'paid_at',
        'waived_by',
        'waived_reason',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'installment_number' => 'integer',
            'blocking_stage' => FeeBlockingStage::class,
            'gross_amount' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'net_amount' => 'decimal:2',
            'admin_fee' => 'decimal:2',
            'total_payable' => 'decimal:2',
            'due_date' => 'date',
            'status' => InvoiceStatus::class,
            'paid_at' => 'datetime',
        ];
    }

    /**
     * Configure activity logging options for invoices.
     */
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('finance')
            ->logFillable()
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }

    /**
     * Get the parent invoice when this record represents a split installment.
     *
     * @return BelongsTo<self, $this>
     */
    public function parentInvoice(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_invoice_id');
    }

    /**
     * Get child installment invoices split from this invoice.
     *
     * @return HasMany<self, $this>
     */
    public function installments(): HasMany
    {
        return $this->hasMany(self::class, 'parent_invoice_id');
    }

    /**
     * Get the academic period for this invoice.
     *
     * @return BelongsTo<AcademicPeriod, $this>
     */
    public function academicPeriod(): BelongsTo
    {
        return $this->belongsTo(AcademicPeriod::class, 'academic_period_id');
    }

    /**
     * Get the fee component type.
     *
     * @return BelongsTo<FeeType, $this>
     */
    public function feeType(): BelongsTo
    {
        return $this->belongsTo(FeeType::class, 'fee_type_id');
    }

    /**
     * Get the associated admission applicant, if any.
     *
     * @return BelongsTo<Applicant, $this>
     */
    public function applicant(): BelongsTo
    {
        return $this->belongsTo(Applicant::class, 'applicant_id');
    }

    /**
     * Get the associated enrolled student, if any.
     *
     * @return BelongsTo<Student, $this>
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'student_id')->withoutUnitScope();
    }

    /**
     * Get the scholarship applied to this invoice, if any.
     *
     * @return BelongsTo<Scholarship, $this>
     */
    public function scholarship(): BelongsTo
    {
        return $this->belongsTo(Scholarship::class, 'scholarship_id');
    }

    /**
     * Get the administrator who waived this invoice, if applicable.
     *
     * @return BelongsTo<User, $this>
     */
    public function waivedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'waived_by');
    }

    /**
     * Get all payment attempts associated with this invoice.
     *
     * @return HasMany<Payment, $this>
     */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class, 'invoice_id');
    }

    /**
     * Scope query to invoices belonging to a given academic period.
     *
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeForPeriod(Builder $query, int $academicPeriodId): Builder
    {
        return $query->where('academic_period_id', $academicPeriodId);
    }

    /**
     * Scope query to unpaid or expired invoices that still block academic clearance.
     *
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeBlockingUnsettled(Builder $query): Builder
    {
        return $query->whereIn('status', [
            InvoiceStatus::Unpaid->value,
            InvoiceStatus::Expired->value,
        ]);
    }

    /**
     * Determine whether this invoice is a child installment of a split parent invoice.
     */
    public function isInstallment(): bool
    {
        return $this->parent_invoice_id !== null;
    }

    /**
     * Determine whether this invoice is eligible to be split into installments.
     */
    public function canBeSplit(): bool
    {
        return $this->status === InvoiceStatus::Unpaid
            && $this->parent_invoice_id === null
            && (float) $this->net_amount > 0.0;
    }
}
