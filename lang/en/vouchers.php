<?php

return [
    'label' => 'Voucher',
    'list' => 'Voucher List',
    'details' => 'Voucher Details',
    'rule' => 'Voucher Rule',
    'rules' => 'Voucher Rules',
    'fields' => [
        'code' => 'Voucher Code',
        'auto_generate_code' => 'Generate Code Automatically',
        'name' => 'Voucher Name',
        'start_period_id' => 'Start Period',
        'end_period_id' => 'End Period',
        'expired_at' => 'Expiry Date',
        'nominal_amount' => 'Amount',
        'budget_amount' => 'Budget',
        'realized_amount' => 'Realized Amount',
        'fin_transaction_account_id' => 'Account Type',
        'max_nominal' => 'Maximum Amount',
    ],
    'actions' => [
        'add' => 'Add',
        'delete' => 'Delete',
        'back' => 'Back to List',
        'save' => 'Save',
        'edit' => 'Edit',
    ],
    'duplicate_account' => 'This account type already has a rule for the selected voucher.',
];
