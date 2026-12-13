<?php

namespace App\Services\Admission;

use App\Enums\AdmissionBroadcastStatus;
use App\Enums\ApplicantStatus;
use App\Enums\BroadcastDeliveryStatus;
use App\Enums\BroadcastRecipientType;
use App\Enums\FeeBlockingStage;
use App\Enums\InvoiceStatus;
use App\Mail\BroadcastMessageMail;
use App\Models\Admission\AdmissionBroadcast;
use App\Models\Admission\AdmissionBroadcastRecipient;
use App\Models\Admission\AdmissionInterest;
use App\Models\Admission\Applicant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Orchestrates SPMB broadcast recipient searching, deduplicated attachment,
 * pending recipient removal, count synchronization, and email dispatch.
 */
class AdmissionBroadcastService
{
    /**
     * Search filterable applicant or prospective lead candidates for a broadcast.
     *
     * @return array{
     *     total: int,
     *     items: list<array{id: int, type: string, code: string, full_name: string, email: ?string, display_label: string}>
     * }
     */
    public function searchCandidates(
        string $recipientType,
        ?int $trackId,
        ?string $statusFilter,
        string $search,
        int $limit = 100,
    ): array {
        $normalizedSearch = mb_strtolower(trim($search));

        if ($recipientType === BroadcastRecipientType::Interest->value) {
            return $this->searchInterestCandidates($trackId, $statusFilter, $normalizedSearch, $limit);
        }

        return $this->searchApplicantCandidates($trackId, $statusFilter, $normalizedSearch, $limit);
    }

    /**
     * Attach selected applicant or prospective lead IDs to a broadcast without creating duplicates.
     *
     * @param  array<int, int|string>  $recipientIds
     * @return array{added: int, skipped: int, total: int}
     */
    public function addRecipients(
        AdmissionBroadcast $broadcast,
        string $recipientType,
        array $recipientIds,
    ): array {
        $type = $recipientType === BroadcastRecipientType::Interest->value
            ? BroadcastRecipientType::Interest
            : BroadcastRecipientType::Applicant;

        $normalizedIds = collect($recipientIds)
            ->map(static fn (mixed $id): int => (int) $id)
            ->filter(static fn (int $id): bool => $id > 0)
            ->unique()
            ->values()
            ->all();

        if ($normalizedIds === []) {
            return [
                'added' => 0,
                'skipped' => 0,
                'total' => (int) $broadcast->total_recipients,
            ];
        }

        return DB::transaction(function () use ($broadcast, $type, $normalizedIds): array {
            $existingIds = AdmissionBroadcastRecipient::query()
                ->where('admission_broadcast_id', $broadcast->getKey())
                ->where('recipient_type', $type->value)
                ->whereIn('recipient_id', $normalizedIds)
                ->pluck('recipient_id')
                ->map(static fn (mixed $id): int => (int) $id)
                ->all();

            $newIds = array_values(array_diff($normalizedIds, $existingIds));
            $skippedCount = count($normalizedIds) - count($newIds);
            $addedCount = 0;

            if ($newIds !== []) {
                $now = now();
                $rowsToInsert = [];

                if ($type === BroadcastRecipientType::Interest) {
                    $interests = AdmissionInterest::query()
                        ->whereIn('id', $newIds)
                        ->get();

                    foreach ($interests as $interest) {
                        $rowsToInsert[] = [
                            'admission_broadcast_id' => $broadcast->getKey(),
                            'recipient_type' => $type->value,
                            'recipient_id' => $interest->getKey(),
                            'recipient_code' => (string) $interest->getKey(),
                            'recipient_name' => mb_substr((string) $interest->full_name, 0, 150),
                            'recipient_email' => filled($interest->email) ? mb_substr((string) $interest->email, 0, 150) : null,
                            'delivery_status' => BroadcastDeliveryStatus::Pending->value,
                            'sent_at' => null,
                            'created_at' => $now,
                            'updated_at' => $now,
                        ];
                    }
                } else {
                    $applicants = Applicant::query()
                        ->with('user')
                        ->whereIn('id', $newIds)
                        ->get();

                    foreach ($applicants as $applicant) {
                        $email = filled($applicant->email) ? $applicant->email : $applicant->user?->email;
                        $code = filled($applicant->registration_number)
                            ? (string) $applicant->registration_number
                            : (string) $applicant->getKey();

                        $rowsToInsert[] = [
                            'admission_broadcast_id' => $broadcast->getKey(),
                            'recipient_type' => $type->value,
                            'recipient_id' => $applicant->getKey(),
                            'recipient_code' => mb_substr($code, 0, 50),
                            'recipient_name' => mb_substr((string) $applicant->full_name, 0, 150),
                            'recipient_email' => filled($email) ? mb_substr((string) $email, 0, 150) : null,
                            'delivery_status' => BroadcastDeliveryStatus::Pending->value,
                            'sent_at' => null,
                            'created_at' => $now,
                            'updated_at' => $now,
                        ];
                    }
                }

                if ($rowsToInsert !== []) {
                    AdmissionBroadcastRecipient::query()->insert($rowsToInsert);
                    $addedCount = count($rowsToInsert);
                }
            }

            $this->syncCounters($broadcast, resetStatusToInProgress: $addedCount > 0);

            return [
                'added' => $addedCount,
                'skipped' => $skippedCount,
                'total' => (int) $broadcast->total_recipients,
            ];
        });
    }

    /**
     * Remove a pending recipient from the given broadcast and refresh counters.
     */
    public function removePendingRecipient(AdmissionBroadcast $broadcast, int $recipientRecordId): bool
    {
        return DB::transaction(function () use ($broadcast, $recipientRecordId): bool {
            $recipient = AdmissionBroadcastRecipient::query()
                ->where('admission_broadcast_id', $broadcast->getKey())
                ->whereKey($recipientRecordId)
                ->where('delivery_status', BroadcastDeliveryStatus::Pending->value)
                ->first();

            if ($recipient === null) {
                return false;
            }

            $recipient->delete();
            $this->syncCounters($broadcast);

            return true;
        });
    }

    /**
     * Dispatch broadcast emails to pending/failed recipients (or all recipients when resending)
     * and update delivery statuses, sent counts, and broadcast completion status.
     *
     * @return array{sent: int, failed: int, skipped_no_email: int, total_targeted: int, email_disabled: bool}
     */
    public function dispatch(AdmissionBroadcast $broadcast, bool $resendAll = false): array
    {
        $query = $broadcast->recipients()->orderBy('id');

        if (! $resendAll) {
            $query->whereIn('delivery_status', [
                BroadcastDeliveryStatus::Pending->value,
                BroadcastDeliveryStatus::Failed->value,
            ]);
        }

        $targets = $query->get();

        if (! $broadcast->send_email) {
            if ($broadcast->recipients()->exists()) {
                $broadcast->forceFill([
                    'status' => AdmissionBroadcastStatus::Completed,
                ])->save();
            }

            return [
                'sent' => 0,
                'failed' => 0,
                'skipped_no_email' => 0,
                'total_targeted' => $targets->count(),
                'email_disabled' => true,
            ];
        }

        $sent = 0;
        $failed = 0;
        $skippedNoEmail = 0;

        foreach ($targets as $recipient) {
            $email = trim((string) ($recipient->recipient_email ?? ''));

            if ($email === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
                $recipient->forceFill([
                    'delivery_status' => BroadcastDeliveryStatus::Failed,
                ])->save();
                $failed++;
                $skippedNoEmail++;

                continue;
            }

            try {
                Mail::to($email)->send(new BroadcastMessageMail($broadcast, $recipient));

                $recipient->forceFill([
                    'delivery_status' => BroadcastDeliveryStatus::Sent,
                    'sent_at' => now(),
                ])->save();
                $sent++;
            } catch (Throwable) {
                $recipient->forceFill([
                    'delivery_status' => BroadcastDeliveryStatus::Failed,
                ])->save();
                $failed++;
            }
        }

        $this->syncCounters($broadcast);

        if ($broadcast->total_recipients > 0) {
            $broadcast->forceFill([
                'status' => AdmissionBroadcastStatus::Completed,
            ])->save();
        }

        return [
            'sent' => $sent,
            'failed' => $failed,
            'skipped_no_email' => $skippedNoEmail,
            'total_targeted' => $targets->count(),
            'email_disabled' => false,
        ];
    }

    /**
     * Synchronize cached recipient totals and sent counts on the parent broadcast record.
     */
    public function syncCounters(AdmissionBroadcast $broadcast, bool $resetStatusToInProgress = false): void
    {
        $totalRecipients = AdmissionBroadcastRecipient::query()
            ->where('admission_broadcast_id', $broadcast->getKey())
            ->count();

        $sentCount = AdmissionBroadcastRecipient::query()
            ->where('admission_broadcast_id', $broadcast->getKey())
            ->where('delivery_status', BroadcastDeliveryStatus::Sent->value)
            ->count();

        $attributes = [
            'total_recipients' => $totalRecipients,
            'sent_count' => $sentCount,
        ];

        if ($resetStatusToInProgress) {
            $attributes['status'] = AdmissionBroadcastStatus::InProgress;
        }

        $broadcast->forceFill($attributes)->save();
    }

    /**
     * Query and format applicant candidates based on period, status, and search filters.
     *
     * @return array{
     *     total: int,
     *     items: list<array{id: int, type: string, code: string, full_name: string, email: ?string, display_label: string}>
     * }
     */
    private function searchApplicantCandidates(
        ?int $trackId,
        ?string $statusFilter,
        string $normalizedSearch,
        int $limit,
    ): array {
        $query = Applicant::query()
            ->with('user')
            ->when(
                $trackId !== null,
                static fn (Builder $builder): Builder => $builder->where('admission_track_id', $trackId),
            );

        if ($statusFilter === 'form_unpaid') {
            $query
                ->whereHas('invoices', static function (Builder $invoiceQuery): void {
                    $invoiceQuery
                        ->where('blocking_stage', FeeBlockingStage::AdmissionForm->value)
                        ->where('status', InvoiceStatus::Unpaid->value);
                })
                ->whereDoesntHave('invoices', static function (Builder $invoiceQuery): void {
                    $invoiceQuery
                        ->where('blocking_stage', FeeBlockingStage::AdmissionForm->value)
                        ->whereIn('status', [InvoiceStatus::Paid->value, InvoiceStatus::Waived->value]);
                });
        } elseif ($statusFilter === 'form_paid') {
            $query->whereHas('invoices', static function (Builder $invoiceQuery): void {
                $invoiceQuery
                    ->where('blocking_stage', FeeBlockingStage::AdmissionForm->value)
                    ->whereIn('status', [InvoiceStatus::Paid->value, InvoiceStatus::Waived->value]);
            });
        } elseif ($statusFilter === 'needs_verification') {
            $query->where('status', ApplicantStatus::Submitted->value);
        } elseif ($statusFilter === 'passed') {
            $query->whereIn('status', [ApplicantStatus::Passed->value, ApplicantStatus::Enrolled->value]);
        } elseif ($statusFilter === 'reregistered') {
            $query->where('is_reregistered', true);
        }

        if ($normalizedSearch !== '') {
            $like = '%'.$normalizedSearch.'%';
            $query->where(static function (Builder $searchQuery) use ($like): void {
                $searchQuery
                    ->whereRaw('LOWER(full_name) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(registration_number) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(COALESCE(email, \'\')) LIKE ?', [$like]);
            });
        }

        $total = (clone $query)->count();

        $items = $query
            ->orderBy('full_name')
            ->limit($limit)
            ->get()
            ->map(static function (Applicant $applicant): array {
                $code = filled($applicant->registration_number)
                    ? (string) $applicant->registration_number
                    : (string) $applicant->getKey();
                $email = filled($applicant->email) ? (string) $applicant->email : $applicant->user?->email;

                return [
                    'id' => (int) $applicant->getKey(),
                    'type' => BroadcastRecipientType::Applicant->value,
                    'code' => $code,
                    'full_name' => (string) $applicant->full_name,
                    'email' => $email,
                    'display_label' => sprintf('%s - %s', $code, mb_strtoupper((string) $applicant->full_name)),
                ];
            })
            ->values()
            ->all();

        return [
            'total' => $total,
            'items' => $items,
        ];
    }

    /**
     * Query and format prospective lead (AdmissionInterest) candidates.
     *
     * @return array{
     *     total: int,
     *     items: list<array{id: int, type: string, code: string, full_name: string, email: ?string, display_label: string}>
     * }
     */
    private function searchInterestCandidates(
        ?int $trackId,
        ?string $statusFilter,
        string $normalizedSearch,
        int $limit,
    ): array {
        $query = AdmissionInterest::query()
            ->when(
                $trackId !== null,
                static fn (Builder $builder): Builder => $builder->where('admission_track_id', $trackId),
            );

        if ($statusFilter === 'uncontacted') {
            $query->where('is_contacted', false);
        } elseif ($statusFilter === 'contacted') {
            $query->where('is_contacted', true);
        }

        if ($normalizedSearch !== '') {
            $like = '%'.$normalizedSearch.'%';
            $query->where(static function (Builder $searchQuery) use ($like, $normalizedSearch): void {
                $searchQuery
                    ->whereRaw('LOWER(full_name) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(COALESCE(email, \'\')) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(COALESCE(whatsapp_number, \'\')) LIKE ?', [$like]);

                if (ctype_digit($normalizedSearch)) {
                    $searchQuery->orWhere('id', (int) $normalizedSearch);
                }
            });
        }

        $total = (clone $query)->count();

        $items = $query
            ->orderBy('full_name')
            ->limit($limit)
            ->get()
            ->map(static function (AdmissionInterest $interest): array {
                $code = (string) $interest->getKey();

                return [
                    'id' => (int) $interest->getKey(),
                    'type' => BroadcastRecipientType::Interest->value,
                    'code' => $code,
                    'full_name' => (string) $interest->full_name,
                    'email' => filled($interest->email) ? (string) $interest->email : null,
                    'display_label' => sprintf('%s - %s', $code, mb_strtoupper((string) $interest->full_name)),
                ];
            })
            ->values()
            ->all();

        return [
            'total' => $total,
            'items' => $items,
        ];
    }
}
