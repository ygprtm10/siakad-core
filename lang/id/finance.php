<?php

return [
    'navigation' => [
        'reference' => 'Referensi',
        'settings' => 'Pengaturan',
    ],

    'transaction_references' => [
        'cluster_label' => 'Transaksi',
        'actions' => [
            'create' => 'Tambah',
            'delete' => 'Hapus',
        ],
        'user_types' => [
            'student' => 'Mahasiswa',
            'applicant' => 'Pendaftar',
        ],
        'neofeeder_fee_types' => [
            'entry_fee' => 'Biaya Masuk',
            'semester_fee' => 'Biaya Semester',
            'not_reported' => 'Tidak Dilaporkan',
        ],
        'auto_events' => [
            'registration' => 'Pendaftaran',
            'selection' => 'Seleksi Pendaftaran',
            'reregistration' => 'Daftar Ulang',
            'leave_request' => 'Pengajuan Cuti',
            'graduation' => 'Mengikuti Wisuda',
        ],
        'transaction_types' => [
            'label' => 'Jenis Transaksi',
            'plural_label' => 'Jenis Transaksi',
            'navigation_label' => 'Jenis Transaksi',
            'fields' => [
                'code' => 'Kode',
                'name' => 'Nama',
                'number_format' => 'Format Kode Transaksi',
            ],
            'callout_heading' => 'Format Pengkodean Transaksi',
            'callout_sequence_label' => 'Urutan : {{urutan}}',
            'callout_period_label' => 'Periode : {{periode}}',
        ],
        'transaction_groups' => [
            'label' => 'Kelompok',
            'plural_label' => 'Kelompok',
            'navigation_label' => 'Kelompok',
            'filters' => [
                'transaction_type' => 'Jenis Transaksi',
                'all_types' => 'Semua Jenis Transaksi',
            ],
            'fields' => [
                'transaction_type' => 'Jenis Transaksi',
                'code' => 'Kode',
                'name' => 'Nama',
                'user_type' => 'Jenis User',
            ],
        ],
        'frequencies' => [
            'label' => 'Frekuensi',
            'plural_label' => 'Frekuensi',
            'navigation_label' => 'Frekuensi',
            'fields' => [
                'code' => 'Kode',
                'name' => 'Nama',
                'days_count' => 'Jumlah Hari',
            ],
        ],
        'transaction_accounts' => [
            'label' => 'Akun Transaksi',
            'plural_label' => 'Akun Transaksi',
            'navigation_label' => 'Akun Transaksi',
            'filters' => [
                'group' => 'Kelompok',
                'all_groups' => 'Semua Kelompok',
                'frequency' => 'Frekuensi',
                'all_frequencies' => 'Semua Frekuensi',
            ],
            'fields' => [
                'code' => 'Kode',
                'name' => 'Nama Jenis Tagihan',
                'group' => 'Kelompok',
                'neofeeder_fee_type' => 'Jenis Biaya Neofeeder',
                'frequency' => 'Frekuensi',
                'auto_event' => 'Event',
                'applies_to_student' => 'Mahasiswa',
                'applies_to_applicant' => 'Pendaftar',
                'generate_lecture' => 'Generate Kuliah?',
                'use_edufin' => 'EduFin?',
            ],
            'actions' => [
                'assign_neofeeder_fee_type' => 'Pilih Jenis Biaya',
                'assign_neofeeder_fee_type_modal_heading' => 'Pilih Jenis Biaya Neofeeder',
                'assign_neofeeder_fee_type_submit' => 'Simpan',
            ],
            'notifications' => [
                'select_records_first' => 'Silakan centang terlebih dahulu data yang ingin diubah',
                'neofeeder_fee_type_updated' => 'Jenis biaya Neofeeder berhasil diperbarui untuk :count akun transaksi.',
            ],
            'callout_heading' => 'Informasi Penting !',
            'callout_description' => 'Pemetaan Jenis Biaya Neofeeder digunakan untuk pelaporan PDDikti Neo Feeder: Biaya Masuk dilaporkan pada Histori Pendidikan / Riwayat Pendidikan mahasiswa, sedangkan Biaya Semester dilaporkan pada Aktivitas Kuliah Mahasiswa (AKM). Pilih Tidak Dilaporkan jika jenis tagihan tidak termasuk komponen pelaporan Neo Feeder.',
        ],
    ],

    'financing_codes' => [
        '1' => '1 — Mandiri',
        '2' => '2 — Beasiswa Tidak Penuh',
        '3' => '3 — Beasiswa Penuh / KIP-K',
    ],

    'fee_types' => [
        'label' => 'Komponen Biaya',
        'plural_label' => 'Master Komponen Biaya',
        'navigation_label' => 'Komponen Biaya',
        'sections' => [
            'general' => 'Detail Komponen Biaya',
        ],
        'fields' => [
            'code' => 'Kode Biaya',
            'name' => 'Nama Komponen Biaya',
            'blocking_stage' => 'Tahap Blocking Akademik',
            'is_active' => 'Aktif',
        ],
    ],

    'fee_schedules' => [
        'label' => 'Master Tarif',
        'plural_label' => 'Master Tarif UKT/SPP',
        'navigation_label' => 'Master Tarif',
        'all_periods' => 'Semua Periode (Default Angkatan)',
        'sections' => [
            'tariff' => 'Konfigurasi Tarif',
        ],
        'fields' => [
            'fee_type' => 'Komponen Biaya',
            'study_program' => 'Program Studi',
            'cohort_year' => 'Tahun Angkatan',
            'academic_period' => 'Periode Akademik (Opsional)',
            'academic_period_helper' => 'Kosongkan untuk menerapkan tarif ini di seluruh periode akademik pada angkatan terpilih.',
            'amount' => 'Nominal Tarif',
            'is_active' => 'Aktif',
            'notes' => 'Catatan',
        ],
    ],

    'scholarships' => [
        'label' => 'Skema Beasiswa',
        'plural_label' => 'Master Beasiswa & KIP-K',
        'navigation_label' => 'Beasiswa & KIP-K',
        'sections' => [
            'general' => 'Skema Beasiswa & Pemetaan Neo Feeder',
        ],
        'fields' => [
            'code' => 'Kode Beasiswa',
            'name' => 'Nama Beasiswa',
            'discount_type' => 'Tipe Potongan',
            'discount_value' => 'Nilai Potongan',
            'feeder_financing_code' => 'Pembiayaan Neo Feeder (id_pembiayaan)',
            'feeder_financing_code_helper' => 'Pemetaan id_pembiayaan Neo Feeder PDDikti: 1 = Mandiri, 2 = Beasiswa Tidak Penuh, 3 = Beasiswa Penuh / KIP-K.',
            'is_active' => 'Aktif',
        ],
    ],

    'student_scholarships' => [
        'label' => 'Penerima Beasiswa',
        'plural_label' => 'Penerima Beasiswa Mahasiswa',
        'navigation_label' => 'Penerima Beasiswa',
        'ongoing' => 'Berlanjut (Tanpa Batas Periode)',
        'sections' => [
            'assignment' => 'Penetapan Penerima Beasiswa',
        ],
        'fields' => [
            'nim' => 'NIM',
            'student' => 'Mahasiswa',
            'scholarship' => 'Skema Beasiswa',
            'start_period' => 'Periode Mulai',
            'end_period' => 'Periode Berakhir (Opsional)',
            'end_period_helper' => 'Kosongkan apabila beasiswa berlaku terus hingga mahasiswa lulus.',
            'is_active' => 'Aktif',
            'notes' => 'Catatan',
        ],
    ],

    'invoices' => [
        'label' => 'Tagihan',
        'plural_label' => 'Tagihan Mahasiswa & PMB',
        'navigation_label' => 'Tagihan (Invoice)',
        'full_invoice' => 'Penuh',
        'installment_badge' => 'Termin :number',
        'auto_waived_reason' => 'Otomatis dibebaskan melalui beasiswa 100% (:scholarship).',
        'sections' => [
            'details' => 'Ringkasan Tagihan',
        ],
        'relations' => [
            'installments' => 'Cicilan (Termin)',
            'payments' => 'Riwayat Pembayaran',
        ],
        'fields' => [
            'invoice_number' => 'Nomor Tagihan',
            'nim' => 'NIM',
            'payer' => 'Mahasiswa / Pendaftar',
            'academic_period' => 'Periode Akademik',
            'fee_type' => 'Komponen Biaya',
            'installment' => 'Termin',
            'installment_plan' => 'Rencana Cicilan (Termin)',
            'installment_amount' => 'Nominal Termin',
            'blocking_stage' => 'Syarat Tahap',
            'gross_amount' => 'Nominal Bruto',
            'discount_amount' => 'Potongan Beasiswa',
            'net_amount' => 'Nominal Neto',
            'admin_fee' => 'Biaya Admin',
            'total_payable' => 'Total Bayar',
            'due_date' => 'Jatuh Tempo',
            'status' => 'Status',
            'paid_at' => 'Waktu Lunas',
            'waived_reason' => 'Alasan Pembebasan',
        ],
    ],

    'payments' => [
        'label' => 'Pembayaran',
        'plural_label' => 'Pembayaran & Verifikasi Manual',
        'navigation_label' => 'Verifikasi Pembayaran',
        'fields' => [
            'payment_method' => 'Metode',
            'midtrans_order_id' => 'Order ID Midtrans',
            'amount_paid' => 'Nominal Dibayar',
            'admin_fee_paid' => 'Biaya Admin',
            'proof_file' => 'Bukti Transfer',
            'status' => 'Status',
            'verified_by' => 'Diverifikasi Oleh',
            'verified_at' => 'Waktu Verifikasi',
            'notes' => 'Catatan Verifikasi',
        ],
    ],

    'actions' => [
        'generate_bulk_invoices' => 'Generate Tagihan Massal',
        'split_installments' => 'Pecah Cicilan (Termin)',
        'waive_invoice' => 'Bebaskan Tagihan',
        'pay_now' => 'Bayar Sekarang',
        'upload_manual_proof' => 'Unggah Bukti Transfer',
        'approve_manual_payment' => 'Setujui Transfer',
        'reject_manual_payment' => 'Tolak Transfer',
    ],

    'blocking' => [
        'eligible' => 'Memenuhi Syarat',
        'blocked' => 'Terblokir (Ada Tunggakan)',
        'blocked_reason' => 'Terblokir karena terdapat :count tagihan belum lunas sebesar Rp :amount.',
    ],

    'dashboard' => [
        'unpaid_invoices' => 'Tagihan Belum Lunas',
        'collected_revenue' => 'Total Pembayaran Masuk',
        'pending_manual_verifications' => 'Menunggu Verifikasi Manual',
    ],

    'blocking_monitor' => [
        'navigation_label' => 'Monitor Blocking Akademik',
        'title' => 'Monitoring Blocking Akademik Mahasiswa',
        'graduation_eligibility' => 'Kelayakan Yudisium',
        'filter_blocked_only' => 'Memiliki Tunggakan Blocking',
    ],

    'invoice_statuses' => [
        'unpaid' => 'Belum Lunas',
        'paid' => 'Lunas',
        'waived' => 'Dibebaskan',
        'split' => 'Dipecah Termin',
    ],

    'student_portal' => [
        'billing' => [
            'navigation_label' => 'Tagihan & Pembayaran',
            'title' => 'Riwayat Tagihan & Pembayaran Saya',
            'empty_invoices' => 'Belum ada tagihan yang sesuai dengan filter.',
            'manual_transfer_hint' => 'Unggah bukti transfer bank yang jelas untuk diverifikasi Admin Keuangan.',
            'manual_transfer_accounts' => 'Transfer ke rekening resmi kampus: :accounts',
        ],
        'widget' => [
            'clearance_status' => 'Status Bebas Tunggakan',
            'no_student_profile' => 'Profil mahasiswa belum tertaut',
            'active_period' => 'Periode Aktif',
            'outstanding_balance' => 'Total Tunggakan',
            'unpaid_invoices_count' => ':count tagihan belum lunas',
            'krs_eligibility' => 'Kelayakan Pengisian KRS',
            'exam_card_eligibility' => 'Kelayakan Kartu Ujian',
        ],
    ],

    'notifications' => [
        'bulk_generation_complete' => 'Generate tagihan massal selesai',
        'bulk_generation_summary' => 'Dibuat: :created (Bebas biaya otomatis: :waived), Dilewati sudah ada: :skipped_existing, Tanpa master tarif: :skipped_no_tariff.',
        'invoice_split_success' => 'Tagihan berhasil dipecah menjadi :count termin.',
        'invoice_waived' => 'Tagihan berhasil dibebaskan.',
        'snap_token_created' => 'Token pembayaran Midtrans Snap berhasil dibuat',
        'snap_token_body' => 'Order ID: :order_id | Snap Token: :token',
        'manual_proof_uploaded' => 'Bukti transfer manual berhasil diunggah dan menunggu verifikasi Keuangan.',
        'payment_approved' => 'Transfer manual disetujui dan tagihan ditandai lunas.',
        'payment_rejected' => 'Transfer manual ditolak.',
    ],

    'errors' => [
        'invoice_not_unpaid' => 'Aksi ini hanya berlaku untuk tagihan berstatus belum lunas.',
        'invoice_zero_amount' => 'Tagihan dengan nominal neto nol tidak memerlukan pembayaran.',
        'invoice_cannot_be_waived' => 'Tagihan ini tidak dapat dibebaskan karena sudah lunas atau sudah dipecah.',
        'midtrans_not_configured' => 'Server Key Midtrans belum dikonfigurasi pada Pengaturan Integrasi.',
        'invalid_midtrans_signature' => 'Signature webhook Midtrans tidak valid.',
        'payment_not_found' => 'Data pembayaran untuk Order ID Midtrans tersebut tidak ditemukan.',
        'manual_transfer_disabled' => 'Verifikasi transfer bank manual sedang dinonaktifkan.',
        'not_manual_payment' => 'Data pembayaran yang dipilih bukan merupakan transfer manual.',
        'payment_already_processed' => 'Pembayaran ini sudah diverifikasi atau ditolak sebelumnya.',
        'split_minimum_installments' => 'Pemecahan tagihan memerlukan minimal 2 termin.',
        'split_requires_unpaid' => 'Hanya tagihan berstatus belum lunas yang dapat dipecah menjadi termin.',
        'split_already_installment' => 'Tagihan termin atau tagihan yang sudah dipecah tidak dapat dipecah kembali.',
        'split_positive_amount' => 'Nominal setiap termin harus lebih besar dari nol.',
        'split_due_date_required' => 'Setiap termin wajib memiliki tanggal jatuh tempo.',
        'split_sum_mismatch' => 'Total nominal seluruh termin (:actual) harus sama persis dengan nominal neto tagihan induk (:expected).',
        'invalid_blocking_stage' => 'Tahap blocking akademik tidak valid.',
    ],
];
