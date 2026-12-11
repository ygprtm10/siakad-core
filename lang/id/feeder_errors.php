<?php

return [
    'codes' => [
        'token_expired' => 'Token autentikasi Neo Feeder kedaluwarsa. Sistem akan memperbarui token secara otomatis dan mencoba ulang.',
        'invalid_credentials' => 'Kredensial Neo Feeder kosong atau ditolak. Periksa username dan password pada Pengaturan Integrasi.',
        'duplicate_student_biodata' => 'Biodata mahasiswa (NIK) sudah terdaftar di Neo Feeder. Jalankan aksi "Tarik & Cocokkan UUID" untuk menautkan data lokal.',
        'duplicate_nim' => 'NIM sudah terdaftar di Neo Feeder. Jalankan aksi "Tarik & Cocokkan UUID" untuk menyambungkan data lokal tanpa duplikasi.',
        'invalid_region' => 'Kode wilayah kecamatan belum sesuai referensi Neo Feeder. Jalankan "Tarik Referensi (GetWilayah)" lalu perbarui alamat mahasiswa.',
        'invalid_nik' => 'Format NIK ditolak oleh Neo Feeder. Pastikan NIK terdiri dari 16 digit angka yang valid.',
        'duplicate_curriculum' => 'Kurikulum ini sudah terdaftar di Neo Feeder. Cocokkan UUID atau periksa nama dan periode kurikulum.',
        'duplicate_course' => 'Kode mata kuliah ini sudah terdaftar di Neo Feeder untuk prodi terkait. Periksa pemetaan UUID mata kuliah.',
        'duplicate_course_class' => 'Kelas kuliah ini sudah terdaftar di Neo Feeder pada periode terpilih. Periksa pemetaan UUID kelas.',
        'lecturer_assignment_not_found' => 'Dosen belum memiliki penugasan aktif di Neo Feeder untuk tahun ajaran ini. Sinkronkan penugasan dosen terlebih dahulu.',
        'duplicate_class_participant' => 'Mahasiswa sudah terdaftar sebagai peserta pada kelas kuliah ini di Neo Feeder.',
        'invalid_grade' => 'Nilai ditolak oleh Neo Feeder. Pastikan nilai angka, huruf, dan indeks sesuai dengan skala nilai prodi.',
        'duplicate_student_activity' => 'Aktivitas Kuliah Mahasiswa (AKM) untuk periode ini sudah tercatat di Neo Feeder.',
        'invalid_study_program' => 'UUID Program Studi tidak ditemukan di Neo Feeder. Jalankan "Tarik Referensi (GetProdi)" untuk memperbarui UUID.',
        'connection_failed' => 'Gagal terhubung ke Web Service Neo Feeder (:detail). Periksa konektivitas server dan URL endpoint di Pengaturan Integrasi.',
        'unknown' => 'Neo Feeder mengembalikan error :code: :detail. Periksa payload respons mentah lalu perbaiki data sebelum mencoba ulang.',
    ],
];
