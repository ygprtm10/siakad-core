<?php

namespace App\Filament\Finance\Resources\Discounts\Schemas;

use App\Models\Finance\FinDiscount;
use App\Models\Reference\AcademicPeriod;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Repeater\TableColumn;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;

/**
 * Shared discount details and ordered account rules for create and edit.
 */
class DiscountForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            Group::make([
                TextInput::make('name')
                    ->label(__('discounts.fields.name'))
                    ->required()->maxLength(180),
                Select::make('discount_type')
                    ->label(__('discounts.fields.discount_type'))
                    ->options(__('discounts.types'))
                    ->default('PR')->required(),
                Select::make('calculation_method')
                    ->label(__('discounts.fields.calculation_method'))
                    ->options(__('discounts.methods'))
                    ->default('N')->live()->required(),
                self::amount('nominal_amount')
                    ->visible(fn (Get $get): bool => $get('calculation_method') === 'N')
                    ->required(),
                TextInput::make('percentage_value')
                    ->label(__('discounts.fields.percentage_value'))
                    ->numeric()->minValue(0)->maxValue(100)->step(0.01)->suffix('%')
                    ->visible(fn (Get $get): bool => $get('calculation_method') === 'P')
                    ->required(),
                self::amount('budget_amount')->required(),
            ]),
            Group::make([
                self::period('start_period_id', 'startPeriod'),
                self::period('end_period_id', 'endPeriod'),
                Select::make('discount_category')
                    ->label(__('discounts.fields.discount_category'))
                    ->options(__('discounts.categories'))
                    ->default('discount')->required(),
                Select::make('fin_partner_id')
                    ->label(__('discounts.fields.fin_partner_id'))
                    ->relationship('partner', 'name')
                    ->placeholder(__('discounts.choose_partner'))
                    ->searchable()->preload(),
                TextInput::make('recipient_count')
                    ->label(__('discounts.fields.recipient_count'))
                    ->default(0)->disabled()->dehydrated(false),
                TextInput::make('realized_amount')
                    ->label(__('discounts.fields.realized_amount'))
                    ->default(0)->disabled()->dehydrated(false),
                Checkbox::make('deducts_bill')
                    ->label(__('discounts.fields.deducts_bill'))
                    ->default(true),
            ]),
            Section::make(__('discounts.rules'))
                ->columnSpanFull()
                ->schema([self::rules()]),
        ]);
    }

    private static function amount(string $field): TextInput
    {
        return TextInput::make($field)
            ->label(__("discounts.fields.{$field}"))
            ->numeric()->minValue(0)->maxValue(FinDiscount::MAX_AMOUNT)->step(0.01);
    }

    private static function period(string $field, string $relationship): Select
    {
        return Select::make($field)
            ->label(__("discounts.fields.{$field}"))
            ->relationship($relationship, 'name', fn (Builder $query) => $query->orderByDesc('code'))
            ->default(fn () => AcademicPeriod::query()->orderByDesc('is_active')->orderByDesc('code')->value('id'))
            ->searchable()->preload()->required();
    }

    private static function rules(): Repeater
    {
        return Repeater::make('rules')
            ->hiddenLabel()
            ->relationship('rules')
            ->orderColumn('sort_order')
            ->defaultItems(0)
            ->addActionLabel(__('discounts.actions.add_rule'))
            ->table([
                TableColumn::make(__('discounts.fields.sort_order'))->width('8rem'),
                TableColumn::make(__('discounts.fields.fin_transaction_account_id'))->markAsRequired(),
                TableColumn::make(__('discounts.fields.max_nominal')),
            ])
            ->schema([
                TextInput::make('sort_order')
                    ->label(__('discounts.fields.sort_order'))
                    ->numeric()->readOnly(),
                Select::make('fin_transaction_account_id')
                    ->label(__('discounts.fields.fin_transaction_account_id'))
                    ->relationship('account', 'name')
                    ->searchable(['code', 'name'])->preload()->required(),
                self::amount('max_nominal'),
            ])
            ->afterStateUpdated(static function (Repeater $component, array $rawState): void {
                // Mirror the one-based positions persisted by orderColumn().
                foreach (array_keys($rawState) as $index => $key) {
                    $rawState[$key]['sort_order'] = $index + 1;
                }

                $component->rawState($rawState);
            });
    }
}
