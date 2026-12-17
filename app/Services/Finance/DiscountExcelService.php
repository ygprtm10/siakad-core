<?php

namespace App\Services\Finance;

use App\Models\Finance\FinDiscount;
use App\Models\Finance\FinPartner;
use App\Models\Finance\FinTransactionAccount;
use App\Models\Reference\AcademicPeriod;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use OpenSpout\Common\Entity\Cell\StringCell;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Reader\XLSX\Options;
use OpenSpout\Reader\XLSX\Reader;
use OpenSpout\Reader\XLSX\Sheet;
use OpenSpout\Writer\XLSX\Writer;
use UnexpectedValueException;

/**
 * Generate and import the fixed Indonesian discount workbook in either UI locale.
 */
class DiscountExcelService
{
    public const MIME_TYPE = 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet';

    public function writeTemplate(string $path): void
    {
        $format = __('discounts.workbook', [], 'id');
        $writer = new Writer;
        $writer->openToFile($path);

        try {
            $sheet = $writer->getCurrentSheet()->setName($format['input']);
            $sheet->setColumnWidth(30, 1, 2, 3, 4);
            $sheet->setColumnWidth(21, 5, 6);
            $sheet->setColumnWidth(30, 7);
            $sheet->setColumnWidth(21, 8);
            $sheet->setColumnWidth(30, 9, 10, 11);
            $required = (new Style)->setFontBold()->setShouldWrapText()->setBackgroundColor('92D050');
            $optional = (new Style)->setFontBold()->setShouldWrapText()->setBackgroundColor('FEBF00');
            $styles = array_fill(0, 11, $optional);
            foreach ([0, 1, 2, 3, 7] as $index) {
                $styles[$index] = $required;
            }

            $writer->addRow(Row::fromValuesWithStyles($format['headers'], null, $styles)->setHeight(60));

            $this->writeReference($writer, $format['periods'], AcademicPeriod::query()->orderByDesc('code')->pluck('name', 'code'));
            $this->writeReference($writer, $format['partners'], FinPartner::query()->orderBy('name')->pluck('name', 'id'));
            $this->writeReference($writer, $format['types'], __('discounts.types', [], 'id'));
            $this->writeReference($writer, $format['methods'], __('discounts.methods', [], 'id'));
            $this->writeReference($writer, $format['accounts'], FinTransactionAccount::query()->orderBy('code')->pluck('name', 'code'));
        } finally {
            $writer->close();
        }
    }

    private function writeReference(Writer $writer, array $definition, iterable $options): void
    {
        [$title, $codeHeader, $nameHeader] = $definition;
        $sheet = $writer->addNewSheetAndMakeItCurrent()->setName($title);
        $sheet->setColumnWidth(26, 1);
        $sheet->setColumnWidth(55, 2);
        $writer->addRow(Row::fromValues([$codeHeader, $nameHeader], (new Style)->setFontBold()));

        foreach ($options as $code => $name) {
            // Preserve leading zeros and treat reference text literally, including a leading equals sign.
            $writer->addRow(new Row([new StringCell((string) $code, null), new StringCell($name, null)]));
        }
    }

    /**
     * Commit valid rows together. Workbook and database failures roll back the entire batch.
     *
     * @return array{imported: int, skipped: int, errors: list<string>}
     */
    public function import(string $path): array
    {
        $options = new Options;
        $options->SHOULD_PRESERVE_EMPTY_ROWS = true;
        $reader = new Reader($options);
        $reader->open($path);

        try {
            foreach ($reader->getSheetIterator() as $sheet) {
                if ($sheet->getName() === __('discounts.workbook.input', [], 'id')) {
                    return DB::transaction(fn (): array => $this->importRows($sheet));
                }
            }

            throw new UnexpectedValueException(__('discounts.import.missing_sheet'));
        } finally {
            $reader->close();
        }
    }

    private function importRows(Sheet $sheet): array
    {
        $periods = AcademicPeriod::query()->pluck('id', 'code')->all();
        $partners = FinPartner::query()->pluck('id', 'id')->all();
        $accounts = FinTransactionAccount::query()->pluck('id', 'code')->all();
        $imported = $skipped = 0;
        $errors = [];

        foreach ($sheet->getRowIterator() as $number => $row) {
            if ($number === 1 || $row->isEmpty()) {
                continue;
            }

            $cells = array_map(static function ($value): ?string {
                if (is_bool($value)) {
                    return $value ? '1' : '0';
                }

                return is_object($value) ? null : trim((string) $value);
            }, $row->toArray());

            if (! array_filter($cells, static fn ($value) => $value !== '')) {
                continue;
            }

            $error = in_array(null, $cells, true)
                ? __('discounts.import.invalid_cell')
                : $this->importRow(array_pad($cells, 11, ''), $periods, $partners, $accounts);

            if ($error !== null) {
                $skipped++;
                if (count($errors) < 5) {
                    $errors[] = __('discounts.import.row', ['number' => $number, 'error' => $error]);
                }

                continue;
            }

            $imported++;
        }

        return compact('imported', 'skipped', 'errors');
    }

    private function importRow(array $cells, array $periods, array $partners, array $accounts): ?string
    {
        [$name, $start, $end, $method, $nominal, $percentage, $account, $budget, $deduct, $type, $partner] = $cells;
        $data = [
            'name' => $name,
            'start_period_id' => $start,
            'end_period_id' => $end,
            'calculation_method' => $method,
            'nominal_amount' => $method === 'N' ? $nominal : 0,
            'percentage_value' => $method === 'P' ? $percentage : 0,
            'budget_amount' => $budget,
            'deducts_bill' => $deduct === '' ? '1' : $deduct,
            'discount_type' => $type === '' ? 'PR' : $type,
        ];

        $amountRules = ['required', 'numeric', 'min:0', 'max:'.FinDiscount::MAX_AMOUNT];
        $validator = Validator::make($data, [
            'name' => ['required', 'string', 'max:180'],
            'start_period_id' => ['required'],
            'end_period_id' => ['required'],
            'calculation_method' => ['required', 'in:N,P'],
            'nominal_amount' => $amountRules,
            'percentage_value' => ['required', 'numeric', 'min:0', 'max:100'],
            'budget_amount' => $amountRules,
            'deducts_bill' => ['regex:/^[01]$/'],
            'discount_type' => ['in:PR,PA'],
        ], __('discounts.import.messages'), __('discounts.fields'));

        if ($validator->fails()) {
            return $validator->errors()->first();
        }

        if (! isset($periods[$start])) {
            return __('discounts.import.invalid_start');
        }

        if (! isset($periods[$end])) {
            return __('discounts.import.invalid_end');
        }

        if ($partner !== '' && ! isset($partners[$partner])) {
            return __('discounts.import.invalid_partner');
        }

        $hasRule = $method === 'P' && $account !== '';
        if ($hasRule && ! isset($accounts[$account])) {
            return __('discounts.import.invalid_account');
        }

        $data['start_period_id'] = $periods[$start];
        $data['end_period_id'] = $periods[$end];
        $data['fin_partner_id'] = $partners[$partner] ?? null;
        $data['deducts_bill'] = $data['deducts_bill'] === '1';
        $discount = FinDiscount::query()->create($data);

        if ($hasRule) {
            $discount->rules()->create(['sort_order' => 1, 'fin_transaction_account_id' => $accounts[$account]]);
        }

        return null;
    }
}
