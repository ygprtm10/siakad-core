<?php

return [
    'panels' => [
        'gate' => 'SIAKAD Core — Gerbang Aplikasi',
        'admin' => 'SIAKAD Core — Administrasi Aplikasi',
        'academic' => 'SIAKAD Core — SIM Akademik',
        'finance' => 'SIAKAD Core — SIM Keuangan',
        'spmb' => 'SIAKAD Core — SIM Seleksi Penerimaan Mahasiswa Baru',
        'admission' => 'SIAKAD Core — SIM Seleksi Penerimaan Mahasiswa Baru',
        'student' => 'SIAKAD Core — Portal Mahasiswa',
        'spmbfront' => 'SIAKAD Core — Portal Pendaftar PMB',
    ],

    'auth' => [
        'title' => 'Masuk ke SIAKAD Core',
        'heading' => 'Masuk Satu Pintu (SSO)',
        'subheading' => 'Gunakan email atau username / NIM / NIDN untuk mengakses seluruh modul.',
        'fields' => [
            'login' => 'Email atau Username / NIM',
            'login_placeholder' => 'email@kampus.ac.id atau NIM / NIDN',
        ],
    ],

    'launcher' => [
        'title' => 'Gerbang Modul',
        'heading' => 'Selamat datang, :name',
        'subheading' => 'Pilih modul yang ingin Anda akses sesuai peran dan cakupan unit Anda.',
        'switch_module' => 'Ganti Modul',
        'open_module' => 'Buka Modul',
        'active_period' => 'Periode Aktif: :period',
        'roles_label' => 'Peran Aktif',
        'unit_scopes_label' => 'Cakupan Unit',
        'all_units' => 'Semua Program Studi (Akses Penuh)',
        'no_unit_scope' => 'Akses Personal',
        'available_modules_heading' => 'Daftar Modul Tersedia',
        'available_modules_description' => 'Klik salah satu modul di bawah ini untuk langsung masuk tanpa login ulang.',
        'empty_heading' => 'Belum Ada Modul Tersedia',
        'empty_description' => 'Akun Anda belum memiliki peran aktif yang terhubung ke modul mana pun. Hubungi administrator kampus.',
        'modules' => [
            'gate_admin' => [
                'title' => 'Administrasi Aplikasi',
                'description' => 'Kelola pengguna, peran, cakupan unit, log aktivitas, pengaturan sistem, dan master referensi.',
                'badge' => 'Admin',
            ],
            'academic' => [
                'title' => 'SIM Akademik',
                'description' => 'Layanan akademik terpadu: kurikulum, kelas, nilai, presensi BAP, perwalian, dan sinkronisasi Neo Feeder.',
                'badge' => 'Akademik',
            ],
            'finance' => [
                'title' => 'SIM Keuangan',
                'description' => 'Kelola komponen biaya, tarif, beasiswa/KIP-K, tagihan UKT massal, termin, dan monitoring blocking.',
                'badge' => 'Keuangan',
            ],
            'admission_staff' => [
                'title' => 'SIM SPMB (Admisi)',
                'description' => 'Kelola gelombang, jalur masuk, verifikasi berkas pendaftar, seleksi, generate NIM, dan enrollment.',
                'badge' => 'SPMB',
            ],
            'student' => [
                'title' => 'Portal Mahasiswa',
                'description' => 'KRS interaktif, KHS & EDOM langsung, tagihan & pembayaran Midtrans, kartu ujian, dan tugas akhir.',
                'badge' => 'Mahasiswa',
            ],
        ],
    ],

    'navigation' => [
        'gate' => 'Administrasi & Akses',
        'settings' => 'Pengaturan Sistem',
        'reference' => 'Master Referensi',
        'admission' => 'Penerimaan Mahasiswa Baru (PMB)',
        'finance' => 'Keuangan',
        'academic' => 'Akademik',
        'feeder' => 'Profeeder / Neo Feeder',
    ],

    'roles' => [
        'super_admin' => 'Super Admin',
        'academic_admin' => 'Admin Akademik',
        'faculty_admin' => 'Admin Fakultas / Prodi',
        'admission_admin' => 'Admin PMB',
        'finance_admin' => 'Admin Keuangan',
        'lecturer' => 'Dosen',
        'student' => 'Mahasiswa',
        'applicant' => 'Pendaftar PMB',
    ],

    'admin_dashboard' => [
        'total_users' => 'Total Pengguna',
        'active_users_count' => ':count akun aktif',
        'recent_logins' => 'Login Aktif',
        'last_7_days' => '7 hari terakhir',
        'roles_count' => 'Peran Sistem',
        'configured_roles' => 'Peran RBAC terdaftar',
        'recent_activities' => 'Log Aktivitas',
        'recent_login_heading' => 'Aktivitas Login Pengguna Terbaru',
    ],

    'locales' => [
        'id' => 'Bahasa Indonesia',
        'en' => 'English',
    ],

    'users' => [
        'label' => 'Pengguna',
        'plural_label' => 'Manajemen Pengguna',
        'navigation_label' => 'Pengguna',
        'sections' => [
            'account' => 'Informasi Akun',
            'access' => 'Peran & Cakupan Unit',
        ],
        'fields' => [
            'name' => 'Nama Lengkap',
            'username' => 'Username (NIM / NIDN / Staf)',
            'email' => 'Email',
            'password' => 'Kata Sandi',
            'locale' => 'Bahasa Antarmuka',
            'is_active' => 'Akun Aktif',
            'roles' => 'Peran (Role)',
            'study_programs' => 'Cakupan Program Studi',
            'study_programs_helper' => 'Batasi akses operator hanya pada program studi terpilih. Super Admin otomatis memiliki akses penuh.',
            'last_login_at' => 'Login Terakhir',
            'created_at' => 'Dibuat Pada',
        ],
        'filters' => [
            'role' => 'Filter Peran',
            'is_active' => 'Status Aktif',
            'study_program' => 'Program Studi',
        ],
        'actions' => [
            'impersonate' => 'Masuk Sebagai',
        ],
    ],

    'activity_logs' => [
        'label' => 'Log Aktivitas',
        'plural_label' => 'Log Aktivitas',
        'navigation_label' => 'Log Aktivitas',
        'sections' => [
            'summary' => 'Ringkasan Aktivitas',
            'changes' => 'Perubahan Data',
            'properties' => 'Properti Tambahan',
        ],
        'fields' => [
            'log_name' => 'Kategori',
            'event' => 'Aksi',
            'description' => 'Deskripsi',
            'causer' => 'Pelaku',
            'subject_type' => 'Model Subjek',
            'subject_id' => 'ID Subjek',
            'attribute_changes' => 'Perubahan Atribut',
            'properties' => 'Properti',
            'created_at' => 'Waktu',
            'from_date' => 'Dari Tanggal',
            'until_date' => 'Sampai Tanggal',
        ],
        'filters' => [
            'causer' => 'Pengguna (Pelaku)',
            'subject_type' => 'Tipe Subjek',
            'event' => 'Jenis Aksi',
            'date_range' => 'Rentang Tanggal',
        ],
        'events' => [
            'created' => 'Dibuat',
            'updated' => 'Diubah',
            'deleted' => 'Dihapus',
            'impersonate_enter' => 'Mulai Impersonate',
            'impersonate_leave' => 'Akhiri Impersonate',
        ],
        'system' => 'Sistem',
    ],

    'settings' => [
        'saved_notification' => 'Pengaturan berhasil disimpan.',

        'campus' => [
            'title' => 'Profil Kampus',
            'navigation_label' => 'Profil Kampus',
            'sections' => [
                'identity' => 'Identitas Institusi',
                'contact' => 'Kontak & Alamat',
                'letterhead' => 'Kop Surat & Penandatangan',
                'pmb_storefront' => 'Portal PMB Publik & Bantuan',
            ],
            'fields' => [
                'institution_name' => 'Nama Perguruan Tinggi',
                'institution_code' => 'Kode Perguruan Tinggi (PDDikti)',
                'foundation_name' => 'Nama Yayasan / Badan Penyelenggara',
                'address' => 'Alamat Kampus',
                'phone' => 'Nomor Telepon',
                'email' => 'Email Resmi',
                'website' => 'Situs Web',
                'logo_path' => 'Path / File Logo Kampus',
                'letterhead_title' => 'Judul Kop Surat',
                'letterhead_subtitle' => 'Subjudul Kop Surat',
                'signatory_name' => 'Nama Pejabat Penandatangan',
                'signatory_title' => 'Jabatan Penandatangan',
                'signatory_id_number' => 'NIDN / NIP Penandatangan',
                'default_locale' => 'Bahasa Bawaan Aplikasi',
                'pmb_hero_headline' => 'Judul Utama Hero PMB',
                'pmb_hero_subheadline' => 'Subjudul Hero PMB',
                'pmb_brochure_url' => 'URL Brosur Resmi PMB',
                'pmb_whatsapp_number' => 'Nomor WhatsApp Bantuan PMB',
                'pmb_whatsapp_number_helper' => 'Gunakan format internasional tanpa tanda + (contoh: 6281200008899).',
            ],
        ],

        'finance' => [
            'title' => 'Pengaturan Keuangan',
            'navigation_label' => 'Keuangan',
            'sections' => [
                'midtrans_fee' => 'Biaya Admin Midtrans',
                'manual_transfer' => 'Transfer Manual',
                'blocking_rules' => 'Aturan Auto-Blocking Akademik',
            ],
            'fields' => [
                'pass_on_fee' => 'Bebankan Biaya Admin ke Mahasiswa (Pass-On Fee)',
                'pass_on_fee_helper' => 'Jika aktif, biaya admin Midtrans ditambahkan ke total tagihan mahasiswa.',
                'admin_fee_type' => 'Tipe Biaya Admin',
                'admin_fee_value' => 'Nilai Biaya Admin',
                'enable_manual_transfer' => 'Aktifkan Verifikasi Transfer Manual',
                'manual_bank_accounts' => 'Rekening Bank Kampus',
                'bank_name' => 'Nama Bank',
                'account_number' => 'Nomor Rekening',
                'account_holder' => 'Atas Nama',
                'block_study_plan_on_unpaid_invoice' => 'Blokir KRS Jika Ada Tunggakan',
                'block_exam_on_unpaid_invoice' => 'Blokir Kartu Ujian Jika Ada Tunggakan',
                'block_graduation_on_unpaid_invoice' => 'Blokir Yudisium Jika Ada Tunggakan',
            ],
            'fee_types' => [
                'fixed' => 'Nominal Tetap (IDR)',
                'percentage' => 'Persentase (%)',
            ],
        ],

        'integration' => [
            'title' => 'Pengaturan Integrasi',
            'navigation_label' => 'Integrasi (Midtrans & Neo Feeder)',
            'sections' => [
                'midtrans' => 'Payment Gateway Midtrans',
                'feeder' => 'Web Service Neo Feeder PDDikti',
            ],
            'fields' => [
                'midtrans_environment' => 'Lingkungan Midtrans',
                'midtrans_merchant_id' => 'Merchant ID',
                'midtrans_client_key' => 'Client Key (Terenkripsi)',
                'midtrans_server_key' => 'Server Key (Terenkripsi)',
                'feeder_sandbox_mode' => 'Mode Sandbox Neo Feeder',
                'feeder_sandbox_mode_helper' => 'Gunakan endpoint sandbox2.php saat aktif dan live2.php saat nonaktif.',
                'feeder_base_url' => 'URL Endpoint Neo Feeder',
                'feeder_username' => 'Username Neo Feeder',
                'feeder_password' => 'Kata Sandi Neo Feeder (Terenkripsi)',
                'feeder_auto_sync_enabled' => 'Aktifkan Sinkronisasi Otomatis',
                'feeder_batch_chunk_size' => 'Ukuran Batch Sinkronisasi',
            ],
            'environments' => [
                'sandbox' => 'Sandbox (Uji Coba)',
                'production' => 'Production (Live)',
            ],
        ],
    ],
];
