<?php

namespace App\Filament\Finance\Clusters\VoucherReference\Resources\Vouchers\Pages;

use App\Filament\Finance\Clusters\VoucherReference\Resources\Vouchers\VoucherResource;
use App\Models\Finance\FinVoucher;
use Filament\Actions\Action;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Str;

class CreateVoucher extends CreateRecord
{
    use HasVoucherDetails;

    protected static string $resource = VoucherResource::class;

    protected function getDetailAction(): Action
    {
        return $this->getCreateFormAction()
            ->formId('form')
            ->label(__('vouchers.actions.save'))
            ->color('success');
    }

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        if ($this->data['auto_generate_code'] ?? false) {
            do {
                $data['code'] = Str::upper(Str::random(10));
            } while (FinVoucher::query()->where('code', $data['code'])->exists());
        }

        return $data;
    }

    protected function handleRecordCreation(array $data): Model
    {
        if (! ($this->data['auto_generate_code'] ?? false)) {
            return parent::handleRecordCreation($data);
        }

        // Another request can claim a generated code between lookup and insert.
        return retry(
            3,
            fn (int $attempt): Model => parent::handleRecordCreation(
                $attempt === 1 ? $data : $this->mutateFormDataBeforeCreate($data)
            ),
            when: fn (\Throwable $error): bool => $error instanceof UniqueConstraintViolationException,
        );
    }
}
