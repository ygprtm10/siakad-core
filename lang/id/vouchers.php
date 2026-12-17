<?php

return [
    'label' => 'Voucher',
    'list' => 'Daftar Voucher',
    'details' => 'Detail Voucher',
    'rule' => 'Aturan Voucher',
    'rules' => 'Aturan Voucher',
    'fields' => [
        'code' => 'Kode Voucher',
        'auto_generate_code' => 'Generate Kode Otomatis',
        'name' => 'Nama Voucher',
        'start_period_id' => 'Periode Awal',
        'end_period_id' => 'Periode Akhir',
        'expired_at' => 'Tgl. Expired',
        'nominal_amount' => 'Nominal',
        'budget_amount' => 'Anggaran',
        'realized_amount' => 'Realisasi',
        'fin_transaction_account_id' => 'Jenis Akun',
        'max_nominal' => 'Maksimal Nominal',
    ],
    'actions' => [
        'add' => 'Tambah',
        'delete' => 'Hapus',
        'back' => 'Kembali ke Daftar',
        'save' => 'Simpan',
        'edit' => 'Edit',
    ],
    'duplicate_account' => 'Jenis akun ini sudah memiliki aturan untuk voucher yang dipilih.',
];
