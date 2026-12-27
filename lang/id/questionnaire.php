<?php

return [
    'parent_label' => 'Kuesioner',

    'actions' => [
        'add' => 'Tambah',
        'edit' => 'Edit',
        'delete' => 'Hapus',
        'save' => 'Simpan',
        'cancel' => 'Batal',
        'copy_data' => 'Salin Data',
        'copy_submit' => 'Salin',
    ],

    'filters' => [
        'academic_period' => 'Periode Akademik',
        'education_level' => 'Tk. Pendidikan',
        'category' => 'Kategori',
        'all_categories' => '-- Semua Kategori --',
    ],

    'locked_callout' => 'Saat ini kuesioner pada :period telah diisi oleh mahasiswa sehingga anda tidak dapat mengubah data ini.',

    'validation' => [
        'copy_same_target' => 'Periode tujuan dan Tk. Pendidikan tujuan harus berbeda dari data sumber.',
        'copy_target_locked' => 'Data tujuan pada :period sudah terkunci karena kuesioner telah diisi oleh mahasiswa.',
        'copy_source_empty_questions' => 'Tidak ada pertanyaan kuesioner pada periode dan Tk. Pendidikan sumber untuk disalin.',
        'copy_source_empty_answers' => 'Tidak ada jawaban kuesioner pada periode dan Tk. Pendidikan sumber untuk disalin.',
        'period_locked' => 'Data kuesioner pada periode ini sudah terkunci karena telah diisi oleh mahasiswa.',
    ],

    'questions' => [
        'nav_label' => 'Daftar Pertanyaan',
        'title' => 'Daftar Pertanyaan',
        'label' => 'Pertanyaan Kuesioner',
        'plural_label' => 'Daftar Pertanyaan',
        'search_placeholder' => 'Cari Pertanyaan',
        'empty_table' => 'Belum ada daftar pertanyaan kuesioner untuk periode dan tingkat pendidikan ini.',
        'columns' => [
            'no' => 'No.',
            'question' => 'Pertanyaan',
            'category' => 'Kategori',
            'is_essay' => 'Essay ?',
            'actions' => 'Aksi',
        ],
        'fields' => [
            'sort_order' => 'No.',
            'question_text' => 'Pertanyaan',
            'edom_category' => 'Kategori',
            'is_essay' => 'Essay ?',
            'target_period' => 'Periode Tujuan',
            'target_education_level' => 'Tk. Pendidikan Tujuan',
        ],
        'modals' => [
            'create_heading' => 'Tambah Pertanyaan Kuesioner',
            'edit_heading' => 'Edit Pertanyaan Kuesioner',
            'delete_heading' => 'Hapus Pertanyaan Kuesioner',
            'delete_description' => 'Apakah Anda yakin ingin menghapus pertanyaan kuesioner ini?',
            'copy_heading' => 'Salin Data Pertanyaan Kuesioner',
        ],
        'notifications' => [
            'created' => 'Pertanyaan kuesioner berhasil ditambahkan.',
            'updated' => 'Pertanyaan kuesioner berhasil diperbarui.',
            'deleted' => 'Pertanyaan kuesioner berhasil dihapus.',
            'copied' => ':count pertanyaan kuesioner berhasil disalin.',
        ],
    ],

    'answers' => [
        'nav_label' => 'Daftar Jawaban',
        'title' => 'Daftar Jawaban',
        'label' => 'Jawaban Kuesioner',
        'plural_label' => 'Daftar Jawaban',
        'search_placeholder' => 'Cari Jawaban',
        'empty_table' => 'Belum ada daftar jawaban kuesioner untuk periode dan tingkat pendidikan ini.',
        'columns' => [
            'no' => 'No.',
            'label' => 'Jawaban',
            'score' => 'Nilai',
            'actions' => 'Aksi',
        ],
        'fields' => [
            'sort_order' => 'No.',
            'label' => 'Jawaban',
            'score' => 'Nilai',
            'target_period' => 'Periode Tujuan',
            'target_education_level' => 'Tk. Pendidikan Tujuan',
        ],
        'modals' => [
            'create_heading' => 'Tambah Jawaban Kuesioner',
            'edit_heading' => 'Edit Jawaban Kuesioner',
            'delete_heading' => 'Hapus Jawaban Kuesioner',
            'delete_description' => 'Apakah Anda yakin ingin menghapus jawaban kuesioner ini?',
            'copy_heading' => 'Salin Data Jawaban Kuesioner',
        ],
        'notifications' => [
            'created' => 'Jawaban kuesioner berhasil ditambahkan.',
            'updated' => 'Jawaban kuesioner berhasil diperbarui.',
            'deleted' => 'Jawaban kuesioner berhasil dihapus.',
            'copied' => ':count jawaban kuesioner berhasil disalin.',
        ],
    ],

    'categories' => [
        'nav_label' => 'Kategori Edom',
        'title' => 'Kategori Edom',
        'label' => 'Kategori Edom',
        'plural_label' => 'Kategori Edom',
        'search_placeholder' => 'Cari Kategori Edom',
        'empty_table' => 'Belum ada data kategori EDOM.',
        'columns' => [
            'no' => 'No.',
            'name' => 'Nama Kategori',
            'actions' => 'Aksi',
        ],
        'fields' => [
            'sort_order' => 'No.',
            'name' => 'Nama Kategori',
        ],
        'modals' => [
            'create_heading' => 'Tambah Kategori Edom',
            'edit_heading' => 'Edit Kategori Edom',
            'delete_heading' => 'Hapus Kategori Edom',
            'delete_description' => 'Apakah Anda yakin ingin menghapus kategori EDOM ini?',
        ],
        'notifications' => [
            'created' => 'Kategori EDOM berhasil ditambahkan.',
            'updated' => 'Kategori EDOM berhasil diperbarui.',
            'deleted' => 'Kategori EDOM berhasil dihapus.',
        ],
    ],
];
