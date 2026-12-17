# SIAKAD Core — Technical & Product Blueprint

**Versi Dokumen:** 1.1  
**Status:** Locked Scope (Phase 1 — Standalone, SaaS-Ready)  
**Target Stack:** PHP 8.3+, Laravel 13, Filament 5, MySQL 8+  
**Bahasa UI:** Bahasa Indonesia (Utama) + Bahasa Inggris (Opsional)  
**Bahasa Kode & Database:** 100% Bahasa Inggris

---

## 1. Ringkasan Eksekutif & Prinsip Arsitektur

**SIAKAD Core** adalah sistem informasi akademik perguruan tinggi berbasis web yang mengadopsi standar alur operasional **SEVIMA Platform** dan kepatuhan pelaporan **Neo Feeder PDDikti**.

Pada Fase 1, sistem dibangun sebagai **aplikasi *standalone* (satu perguruan tinggi per instalasi)** dengan arsitektur **Modular Monolith** agar pengembangan cepat, stabil, dan minim risiko kompleksitas *tenant scoping*. Meski berdiri sendiri, seluruh identitas kampus, aturan akademik, kredensial *payment gateway*, dan koneksi Neo Feeder dirancang **100% *config-driven*** sehingga siap dikloning ke kampus lain atau ditingkatkan ke arsitektur *Multi-Database SaaS* di masa depan tanpa membongkar ulang kode inti.

### Prinsip Desain Utama
1. **Neo Feeder First:** Struktur kolom, tipe data, dan relasi tabel master mengacu pada kebutuhan *dictionary* Web Service Neo Feeder PDDikti sejak migrasi pertama, namun tetap menggunakan penamaan internal 100% Bahasa Inggris.
2. **Config-Driven, Zero Hardcode:** Tidak ada nama kampus, format NIM, skala nilai, ambang batas SKS, atau kunci API yang ditulis permanen di dalam kode.
3. **Strict Financial & Academic Integrity:** Setiap transisi kritis (Enrollment Mahasiswa, pelunasan webhook Midtrans, kunci KRS, dan sinkronisasi Neo Feeder) dilindungi transaksi database (`DB::transaction`), *locking*, dan audit log.
4. **Profeeder Automation:** Sinkronisasi PDDikti dilindungi oleh **Pre-Flight Check Engine** sebelum antrean (*Queue*) berjalan serta dilengkapi penerjemah *error* yang mudah dipahami operator.

---

## 2. Batasan Ruang Lingkup (Scope Boundaries)

### 2.1 In-Scope (Fase 1 — 5 Modul Inti)
1. **Gate (Application Administration):** Manajemen user, multi-role, *permission* berbasis *Unit Scope* (Faculty/Study Program), *Activity Log*, *Impersonate* (*Login As*), pengaturan periode aktif, dan konfigurasi sistem.
2. **Admission (PMB Dasar):** Periode/gelombang, jalur masuk (Reguler, Beasiswa, KIP-K), portal pendaftaran, verifikasi berkas, seleksi & kelulusan, daftar ulang, serta alur 2 tahap ala SEVIMA (**Generate Student Number / NIM → Enroll Student** + **Cancel Enrollment**).
3. **Finance (Keuangan Mahasiswa):** Master tarif, *generate* tagihan massal, **Beasiswa & KIP-K terstruktur** (terhubung ke `id_pembiayaan` Neo Feeder), **Cicilan model *Split Invoice* / Termin**, integrasi **Midtrans Snap** (dengan *toggle pass-on fee* biaya admin), verifikasi transfer manual, dan mesin *auto-blocking* akademik.
4. **Academic Core (+ Course Evaluation / EDOM & Final Project / Graduation Ringkas):** Master Fakultas/Prodi/Kurikulum/Mata Kuliah/Prasyarat, penawaran kelas & jadwal, KRS (`StudyPlan` — validasi prasyarat, bentrok jadwal, batas SKS by IPS, *blocking* keuangan, ACC Dosen PA), presensi & BAP, input nilai, **EDOM ringkas** (`CourseEvaluation` — syarat buka KHS), KHS, transkrip nilai, **Tugas Akhir (`FinalProject`) & Yudisium (`Graduation`) ringkas**, kelulusan/DO, serta cetak dokumen PDF.
5. **Profeeder Bridge & Pre-Flight Check:** Integrasi langsung ke Web Service Neo Feeder (`sandbox2.php` & `live2.php`) via Laravel Queue, tarik referensi & data awal (termasuk `GetWilayah` untuk *cascading region*), validasi pra-kirim otomatis, *push* berurutan sesuai dependensi PDDikti, *error log*, dan kamus penerjemah *error*.

### 2.2 Out-of-Scope (Diparkir ke Fase 2+)
* Akuntansi internal kampus (Jurnal Umum, Buku Besar, RKAT, *Payroll*).
* LMS / E-Learning (*EdLink*) dan CBT (*Computer Based Test*).
* SDM & Kepegawaian lengkap (Presensi pegawai, Cuti, BKD, Serdos, Jabatan Fungsional — Fase 1 hanya menyimpan data induk dosen & penugasan mengajar untuk jadwal dan Neo Feeder).
* LPPM (Penelitian & Pengabdian), Perpustakaan (cukup kolom status centang `library_cleared` di Yudisium), Aset & Inventaris, E-Office/Persuratan, Karirlink, Tracer Study, dan SKPI.
* Portal asesmen portofolio RPL otomatis (mahasiswa pindahan/RPL ditangani lewat input konversi nilai manual oleh Admin Prodi).
* Matriks perhitungan otomatis kurikulum OBE (CPL/CPMK/Sub-CPMK).
* Aplikasi *mobile native* Android/iOS dan lapisan *Multi-Tenant SaaS*.

---

## 3. Arsitektur Teknis & Tech Stack

### 3.1 Stack Utama
* **Runtime & Framework:** PHP 8.3+, Laravel 13, Filament 5, Livewire, Alpine.js, Tailwind CSS.
* **Database Engine:** **MySQL 8+** (`DB_CONNECTION=mysql`, menimpa bawaan default SQLite Laravel 13).
  * Konvensi isolasi modul menggunakan **prefix nama tabel 100% Bahasa Inggris**: `gate_`, `admission_`, `finance_`, `academic_`, `ref_`, `feeder_`.
  * *Automated testing* dijalankan pada database uji **MySQL terpisah** (bukan SQLite *in-memory*) agar perilaku *migration*, *foreign key*, *enum*, dan `lockForUpdate()` identik dengan *production*.
* **Queue & Scheduler:** Laravel Queue (`database` atau `redis` driver) dijalankan oleh Supervisor pada VPS untuk pemrosesan *batch sync* Neo Feeder dan pengiriman notifikasi.
* **PDF Generator:** `barryvdh/laravel-dompdf` untuk cetak Kartu KRS, Kartu Ujian, KHS, Transkrip Nilai, dan Bukti Pembayaran.

### 3.2 Paket Inti (Core Packages)
| Paket | Fungsi |
| :--- | :--- |
| `spatie/laravel-permission` + `bezhansalleh/filament-shield` | Manajemen *Role* & *Permission* lintas modul dan panel. |
| `spatie/laravel-activitylog` | *Audit trail* perubahan data sensitif (nilai, tagihan, KRS, kelulusan) dan riwayat *login*. |
| `spatie/laravel-settings` | Penyimpanan konfigurasi kampus, aturan akademik, serta kunci Midtrans & Neo Feeder terenkripsi. |
| `stechstudio/filament-impersonate` | Fitur *Login As* bagi Superadmin untuk *troubleshooting* akun staf/dosen/mahasiswa. |
| `midtrans/midtrans-php` | Integrasi Midtrans Snap (pembayaran PMB, daftar ulang, dan UKT/SPP). |

### 3.3 Arsitektur Multi-Panel Filament 5 (4 Panel)
| Panel ID | Path URL | Target Pengguna | Cakupan Akses |
| :--- | :--- | :--- | :--- |
| `admin` | `/admin` | Superadmin, Academic Operator, Admission Admin, Finance Admin, Study Program Head / Dean | Modul Gate, Admission, Finance, Academic, Profeeder Bridge (dibatasi *Role*, *Permission*, dan *Unit Scope*). |
| `lecturer` | `/lecturer` | Dosen Pengampu & Dosen Pembimbing Akademik (PA) | Jadwal mengajar, Presensi & BAP, Input Nilai, Perwalian (ACC KRS), Bimbingan & Nilai Tugas Akhir. |
| `student` | `/student` | Mahasiswa Aktif / Cuti / Tugas Akhir | Biodata, Tagihan & Pembayaran Midtrans Snap, Pengisian KRS, Jadwal & Presensi, EDOM, KHS, Transkrip, Pengajuan TA & Yudisium. |
| `admission` | `/admission` | Calon Mahasiswa Baru (Pendaftar) | Registrasi akun, pengisian formulir biodata (standar PDDikti + *cascading region*), unggah berkas, bayar formulir/daftar ulang via Midtrans Snap, cek kelulusan & status NIM. |

### 3.4 Dukungan Bilingual (Indonesia Utama + Inggris Opsional)
* Locale bawaan aplikasi: `id` (`APP_LOCALE=id`, `APP_FALLBACK_LOCALE=id`).
* Tersedia **Language Switcher** (`ID` / `EN`) di *topbar* seluruh 4 panel Filament (tersimpan di *session* / preferensi user).
* Seluruh label navigasi, field form, kolom tabel, pesan validasi, notifikasi, serta kamus terjemahan *error* Neo Feeder wajib menggunakan *translation keys* di `lang/id/*.php` dan `lang/en/*.php` — dilarang *hardcode* teks UI langsung di Resource/Blade.

---

## 4. Engineering Rules & Standar Kode

Aturan berikut wajib dipatuhi secara konsisten di seluruh *stage* pengembangan:
1. **100% English Codebase & Database:** Seluruh nama *class*, *method/function*, variabel, *route*, *enum*, *event/job*, nama tabel, nama kolom, serta komentar kode wajib **100% Bahasa Inggris** (`/** ... */` untuk PHPDoc di PHP, `<!-- ... -->` di Blade).
   * **Satu-satunya pengecualian:** *Key* JSON berbahasa Indonesia milik PDDikti (seperti `nama_mahasiswa`, `id_wilayah`, `id_registrasi_mahasiswa`) **hanya diperbolehkan berada di dalam lapisan Payload Mapper/DTO** (`App\Services\Feeder\Mappers\*`) saat menerjemahkan model lokal ke/dari Web Service Neo Feeder.
2. **Clean Blade & Filament 5:** Dilarang keras menggunakan blok `@php ... @endphp` di dalam *template* Blade. Gunakan komponen bawaan Filament 5, *computed properties*, *ViewModel*, atau *accessor* model.
3. **Thin Controllers/Resources, Fat Services:** Seluruh logika bisnis kritis (generator NIM, enrollment 2 tahap, perhitungan tagihan/beasiswa/termin, validasi KRS, kalkulasi IPS/IPK, *webhook* Midtrans, *Pre-Flight Check*, dan *Neo Feeder client*) wajib dipisahkan ke dalam *Service Class* di `app/Services/{Module}/` atau *Action Class* di `app/Actions/{Module}/`.
4. **Kredensial & Keamanan Repositori Privat:**
   * File *seeder* kredensial lokal (`database/seeders/MidtransCredentialSeeder.php` dan `database/seeders/NeoFeederCredentialSeeder.php`) wajib didaftarkan ke `.gitignore` (sediakan versi `.example` tanpa rahasia jika diperlukan).
   * Nilai sensitif (*Server Key* Midtrans, *password* Neo Feeder) dienkripsi menggunakan `Crypt::encryptString` saat disimpan pada *Spatie Laravel Settings*.
5. **Kebijakan Pengujian & Verifikasi (Testing Opsional):**
   * *Automated testing* (`php artisan test`) bersifat **opsional** selama pengembangan fitur untuk menghemat waktu eksekusi dan token.
   * **Jangan** menjalankan seluruh *suite* `php artisan test` secara otomatis setelah setiap perubahan.
   * Jalankan *test* **hanya** apabila diminta secara eksplisit oleh pengguna (atau secara opsional saat menyiapkan *merge* besar ke `main` / mengubah *shared auth*, migrasi inti, atau layanan utama).
   * Saat pengujian diminta, jalankan **targeted tests saja** untuk panel, *resource*, atau fitur yang diubah (contoh: `php artisan test tests/Feature/Path/ExampleTest.php --stop-on-failure` atau `php artisan test --filter=ClassName --stop-on-failure`).
   * **Verifikasi ringan bawaan (*default*) setelah implementasi:** jalankan `php artisan migrate:fresh --seed` (hanya jika migrasi/seeder berubah), pengecekan sintaks/rute cepat (`php -l` pada berkas PHP yang diubah atau `php artisan route:list --path=<panel>`), dan pastikan tidak ada direktif `@php` pada berkas Blade yang disentuh — tanpa ketergantungan pengecekan browser otomatis.

---

## 5. Spesifikasi Fungsional per Modul

### Modul 1: Gate / Application Administration (`gate_`)
* **Multi-Role & Polymorphic Identity:** Satu akun di `users` dapat memiliki banyak *role* sekaligus dan terhubung secara opsional ke profil dosen (`academic_lecturers`), mahasiswa (`academic_students`), atau pendaftar (`admission_applicants`), sehingga satu orang (misal Dosen + Kaprodi) cukup memakai satu akun.
* **Admin Panel Governance (`/admin`, Top-Navigation SEVIMA):**
  * **Pengguna > Unit Kerja (`WorkUnitResource`):** Hierarki unit kerja *read-only* (`ref_work_units`) yang tersinkron otomatis dari `CampusSettings`, `ref_faculties`, dan `ref_study_programs`.
  * **Pengguna > User (`UserResource`) & Laporan > Daftar User (`UserReportPage`):** Manajemen akun lengkap (Sandi Default 8-karakter, Reset/Ganti Kata Sandi, masa berlaku `expired_at`, cakupan unit kerja, dan ekspor laporan HTML/PDF/CSV dengan opsi KOP).
  * **Pengguna > Role (`RoleResource` — `/admin/roles`):** CRUD berbasis modal native Filament 5 dengan ekstensi metadata SEVIMA pada tabel `roles` (`code`, `display_name`, `admin_level`, `has_live_chat`, `is_system`) serta proteksi hapus untuk *role* sistem inti (`super_admin` / `admpt`, dll.).
  * **Pengguna > Hak Akses (`RoleAccessMatrixPage` — `/admin/set-akses`):** Matriks hak akses dinamis per **Aplikasi (Panel Filament)** dan **Role** yang didukung oleh `RoleMenuAccessService` untuk mengintrospeksi grup navigasi, *Resource*, dan *Page* tiap panel, menyimpan visibilitas menu & granularitas (`show_in_menu`, `can_read`, `can_insert`, `can_update`, `can_delete`, `can_validate`, `can_other`) ke tabel `role_menu_permissions`, serta menyinkronkan izin Spatie (`{panel}.{menu}.{action}` dan *policy* Filament) secara langsung.
  * **Log > Log Login (`LoginLogResource` — `/admin/list-log`) & Laporan > Log Login User (`LoginLogReportPage` — `/admin/repp-log`):** Pencatatan otomatis setiap *event* `Login` dan `Logout` ke tabel `admin_login_logs` (termasuk urutan per pengguna `activity_sequence`, alamat IP, dan *user agent*), tabel *read-only* `Aktivitas Login Pengguna` dengan filter Role dan tombol `Cetak`, serta laporan cetak/ekspor HTML/PDF/CSV dengan filter Role, rentang tanggal, dan opsi KOP.
  * **Log > Log Transaksi (`TransactionLogResource` — `/admin/list-trxlog`):** Audit *read-only* transaksi integrasi dan sistem (`admin_transaction_logs`) yang terhubung otomatis ke operasi sinkronisasi BridgeFeeder dan *webhook* Midtrans melalui `AdminTransactionLog::record(...)`, dilengkapi filter Tipe Transaksi, Tanggal Transaksi, dan Status (`Sukses`/`Gagal`), unduhan CSV terfilter (`Unduh`), serta modal inspeksi **`Detail Payload Log Transaksi`** (`Data Masuk` & `Respon`).
  * **Pengaturan > Aplikasi (`SystemSettingResource` — `/admin/ms-setting`):** Konfigurasi kunci-nilai terpadu berbasis tabel `system_settings` dan layanan ter-*cache* `SystemSettingService` dengan 7 tab native Filament 5 (`Perguruan Tinggi`, `Penerimaan Mahasiswa Baru`, `Halaman`, `Email`, `Aplikasi`, `Plugin / Addon`, `Label`), modal edit dinamis (`RichEditor`, `Select` boolean/opsi, dan `secret` terenkripsi `Crypt::encryptString` dengan preservasi rahasia saat kosong), serta modal uji coba SMTP **`Kirim Email`**. Halaman pengaturan warisan `Profil Kampus` & `Integrasi` telah dikonsolidasikan ke `system_settings` dan `bridgefeeder_connections`, `ManageFinanceSettings` dipindahkan ke `/finance` (`Pengaturan`), `Fakultas`/`Program Studi`/`Periode Akademik` dipindahkan ke `/academic` (`SIM Akademik`), dan referensi `Agama`/`Jenis Pendaftaran`/`Wilayah` dipusatkan di `/spmb` (`Referensi`).
* **Unit Scope (Isolasi Fakultas/Prodi):** Tabel `gate_user_unit_scopes` membatasi akses data *admin/operator* berdasarkan `faculty_id` atau `study_program_id`. Operator Prodi A hanya dapat melihat dan mengelola kelas, KRS, dan nilai milik Prodi A.
* **Activity Log:** Mencatat otomatis *event* `created`, `updated`, `deleted` pada model krusial (nilai, KRS, tagihan, pembayaran, status mahasiswa, konfigurasi) lengkap dengan nilai lama vs baru, pelaku (`causer_id`), dan alamat IP.
* **Impersonate:** Superadmin dapat melakukan *Login As* ke akun dosen/mahasiswa/operator dengan pencatatan audit log.
* **Manajemen Periode Akademik:** Mengatur periode aktif (`20261` Ganjil, `20262` Genap, `20263` Pendek), jendela tanggal KRS, perubahan KRS, perkuliahan, UTS/UAS, dan batas akhir input nilai.

### Modul 2: Admission / PMB Dasar (`admission_`) & Region Selector (`ref_regions`)
* **Cascading Region Selector (Tanpa Ketik Manual & 100% Valid Neo Feeder):**
  * **Dilarang menggunakan API wilayah publik pihak ketiga** (Kemendagri/BPS/Wilayah.id) karena kode wilayahnya sering tidak cocok dengan `id_wilayah` Neo Feeder (terutama daerah pemekaran & luar negeri).
  * Sumber data wilayah menggunakan tabel lokal **`ref_regions`** (`feeder_code`, `parent_code`, `name`, `level`) yang diisi lewat *sync* resmi **`GetWilayah`** Neo Feeder (plus *seeder* snapshot PDDikti untuk *development*).
  * Pada form biodata di panel `/admission`, `/student`, dan `/admin`, gunakan **Cascading Dependent Select** Filament 5 (`live()`, `searchable()`): pilih **Province** (`level = 1`) → otomatis filter **City / Regency** (`level = 2`) → otomatis filter **District / Kecamatan** (`level = 3`, menyimpan `region_id` / `feeder_code`).
  * Sediakan juga *endpoint* API internal ter-*cache* (`GET /api/v1/regions?parent_code=...`) yang membaca dari `ref_regions` agar siap dipakai halaman pendaftaran publik di luar Filament.
  * Kolom **Sub-district / Kelurahan**, **RT/RW**, dan **Street Address** tetap berupa input teks biasa sesuai struktur Neo Feeder.
* **Pengaturan Seleksi:** Manajemen periode PMB, gelombang, jalur masuk (`Reguler`, `Beasiswa`, `KIP-K`), kuota per prodi, syarat berkas pendaftaran & daftar ulang, serta *prefix* NIM per periode/prodi.
* **Portal Pendaftar (`/admission`):** Pendaftaran akun, pengisian formulir biodata lengkap (NIK 16 digit, NISN, nama ibu kandung, *cascading region* Provinsi → Kab/Kota → Kecamatan), pilihan prodi, unggah berkas, dan tombol **Finalisasi Data**.
* **Seleksi & Kelulusan:** Verifikasi berkas pendaftaran oleh Admin PMB, input skor/status seleksi, dan penetapan prodi kelulusan (`passed`).
* **Daftar Ulang:** Begitu `passed`, sistem men-*generate* tagihan daftar ulang di modul Keuangan (otomatis menghitung potongan jika jalur Beasiswa/KIP-K). Status `is_reregistered = true` terpenuhi otomatis saat tagihan daftar ulang `paid`/`waived` **dan** seluruh berkas daftar ulang berstatus `verified`.
* **Alur 2 Tahap SEVIMA (Wajib Dipisah):**
  1. **Action `Generate Student Number` (NIM)** (satuan/kolektif via `StudentNumberGeneratorService`):
     * Prasyarat: status `passed`, `is_reregistered = true`, *prefix* NIM periode sudah dikonfigurasi, dan belum memiliki NIM.
     * Menjalankan *pessimistic lock* (`lockForUpdate`) untuk menerbitkan nomor urut NIM berdasarkan urutan kelulusan daftar ulang.
     * Hasil: kolom `admission_applicants.student_number` terisi, tetapi data **masih berstatus *Draft* di modul Admission** (belum masuk tabel mahasiswa). Masih tersedia aksi **Cancel Student Number** selama belum masuk ke Akademik.
  2. **Action `Enroll Student` (Generate Mahasiswa)** (satuan/kolektif via `StudentEnrollmentService` dalam `DB::transaction`):
     * Validasi 1: Cek *Setting Prodi* (`academic_study_program_settings`) memastikan **Kurikulum Mahasiswa Baru** untuk periode & prodi terkait sudah ditetapkan. Jika kosong, proses ditolak.
     * Validasi 2: Cek tabel `gate_users` memastikan belum ada `username` yang sama dengan `student_number`. Jika bentrok, proses ditolak.
     * Eksekusi: Buat record di `academic_students` (terikat ke kurikulum & periode masuk), buat akun di `gate_users` (`username = student_number`, *password* awal `YYYYMMDD` dari tanggal lahir, role `student`), tautkan seluruh `finance_invoices` pendaftar ke `student_id` baru, dan ubah status pendaftar menjadi `enrolled`.
  3. **Action `Cancel Enrollment`:** Hanya diizinkan apabila mahasiswa tersebut **belum memiliki transaksi akademik apa pun** (belum ada KRS, presensi, nilai, dan `feeder_student_id` masih `null`).

### Modul 3: Finance / Keuangan Mahasiswa (`finance_`)
* **Master Tarif:** Komponen biaya (`Admission Form`, `Reregistration`, `Tuition / UKT`, `Practicum`, `Graduation`) dan jadwal tarif berdasarkan prodi, angkatan, serta jalur masuk.
* **Beasiswa & KIP-Kuliah Terstruktur:**
  * Master `finance_scholarships` menyimpan jenis potongan (`percentage` / `fixed`), besaran nilai, dan kode **`feeder_financing_code`** (`1` = Mandiri, `2` = Beasiswa Tidak Penuh, `3` = Beasiswa Penuh).
  * Relasi `finance_student_scholarships` mengikat penerima ke rentang periode berlaku.
  * Saat *generate* tagihan massal: $\text{net\_amount} = \max(0,\; \text{gross\_amount} - \text{discount\_amount})$. Jika $\text{net\_amount} = 0$ (KIP-K / Beasiswa 100%), tagihan langsung berstatus `waived` sehingga mahasiswa lolos *blocking* tanpa melalui Midtrans.
* **Skema Cicilan (*Split Invoice* / Termin):**
  * Admin Keuangan dapat memecah 1 tagihan `unpaid` menjadi beberapa *invoice* termin terpisah (misal Termin 1 untuk syarat `study_plan`, Termin 2 untuk syarat `final_exam`) dengan tanggal jatuh tempo masing-masing dan validasi total nominal termin sama persis dengan nominal tagihan induk.
  * Setiap termin menjadi 1 *invoice* independen sehingga 1 *invoice* = 1 *Midtrans Snap Token*.
* **Integrasi Midtrans Snap & *Pass-on Fee*:**
  * Di pengaturan keuangan tersedia *toggle* `charge_admin_fee_to_student` (boolean) beserta konfigurasi nominal/persentase biaya admin.
  * Jika aktif, total transaksi Snap adalah $\text{total\_payable} = \text{net\_amount} + \text{admin\_fee}$ dengan `admin_fee` dicatat pada kolom terpisah.
  * **Webhook Midtrans** (`/api/webhooks/midtrans`): Memverifikasi `signature_key` (SHA512), menjaga *idempotency* (tidak memproses ulang *order_id* yang sudah `paid`), mengubah status tagihan ke `paid` saat status `settlement`/`capture`, dan memicu *event* pembaruan kelayakan daftar ulang / *auto-unlock* KRS.
* **Fallback Verifikasi Manual:** Mahasiswa/pendaftar dapat mengunggah bukti transfer manual; Admin Keuangan melakukan *Approve* atau *Reject* dengan catatan alasan (tercatat di *activity log*).
* **Mesin *Auto-Blocking* (`FinancialClearanceService`):** Mengevaluasi tunggakan jatuh tempo berdasarkan `blocking_stage` (`reregistration`, `study_plan`, `midterm_exam`, `final_exam`, `graduation`) sesuai saklar kebijakan di *Settings*.

### Modul 4: Academic Core, Course Evaluation (EDOM) & Final Project (`academic_`)
* **Master & Kurikulum:** Fakultas, Prodi, Dosen, Kurikulum, Mata Kuliah, Prasyarat Mata Kuliah (wajib lulus / pernah ambil), serta **Setting Prodi** (Kurikulum Maba per periode).
* **Penawaran Kelas & Jadwal:** Pembuatan kelas kuliah per periode-prodi, plotting ruang, hari/jam, kuota kapasitas, dan penugasan tim dosen pengampu (disertai bobot SKS ajar untuk Neo Feeder).
* **KRS (`StudyPlan`) & Perwalian:**
  * Pengisian KRS oleh mahasiswa dengan validasi berantai: (1) Periode KRS aktif, (2) Lolos *FinancialClearanceService* tahap `study_plan`, (3) Kelas belum penuh, (4) Tidak bentrok jadwal, (5) Prasyarat MK terpenuhi, (6) Total SKS $\le$ batas maksimal SKS berdasarkan **IPS semester sebelumnya** (diambil dari tabel aturan SKS `academic_credit_rules`; mahasiswa semester 1 mengambil paket kurikulum).
  * Status KRS: `draft` → `submitted` → `approved` (oleh Dosen PA) / `rejected` (dengan catatan revisi).
* **Presensi & BAP:** Dosen membuka pertemuan (1–16), mengisi topik Berita Acara Perkuliahan (`topic`), dan mencatat status kehadiran mahasiswa (`present`, `excused`, `sick`, `absent`). Persentase kehadiran dipakai untuk validasi syarat Kartu Ujian (konfigurasi minimal kehadiran di *Settings*, misal 75%).
* **Penilaian, KHS & Transkrip:**
  * Komposisi bobot nilai (misal Attendance, Assignment, Midterm, Final dengan total $100\%$) dapat diatur per kelas atau mengikuti default kampus.
  * Konversi nilai angka ke huruf mutu dan indeks bobot menggunakan skala nilai *config-driven* (`academic_grade_scales`).
  * Perhitungan IPS (`semester_gpa`) dan IPK (`cumulative_gpa`) otomatis:
    $$\text{Semester GPA} = \frac{\sum (\text{Credits}_i \times \text{GradePoint}_i)}{\sum \text{Credits}_i}$$
  * Transkrip mengambil nilai terbaik apabila mata kuliah diulang (konfigurasi kebijakan `best` vs `latest`).
* **Course Evaluation / EDOM Ringkas (Fase 1):**
  * Form kuesioner statis (skala Likert 1–5 + kolom saran opsional) per kelas yang diambil mahasiswa pada periode terkait.
  * Apabila saklar `require_evaluation_for_grade_report` aktif di *Settings*, mahasiswa wajib menyelesaikan seluruh EDOM mata kuliahnya pada periode tersebut sebelum halaman KHS dan tombol unduh PDF KHS terbuka.
* **Tugas Akhir & Yudisium Ringkas (Fase 1):**
  * Pengajuan judul skripsi/TA (`academic_final_projects`), penunjukan dosen pembimbing & penguji, pencatatan log tanggal & ringkasan bimbingan (`academic_final_project_logs`), penjadwalan & input nilai sidang.
  * Pendaftaran Yudisium (`academic_graduations`) dengan *checklist* syarat administratif (lulus minimal SKS, IPK minimal, lulus TA, lolos *blocking* keuangan `graduation`, serta centang manual `library_cleared`).
  * Penetapan status kelulusan (`graduated`, `withdrawn`, `dropped_out`), pencatatan Nomor SK Yudisium, Tanggal SK, dan Nomor Ijazah Nasional (`national_diploma_number` / PISN).
* **Cetak PDF:** Kartu KRS, Kartu UTS/UAS, KHS, Transkrip Sementara/Akhir, dan Kwitansi Pembayaran (menggunakan kop kampus dari *Settings*).

### Modul 5: Profeeder Bridge & Pre-Flight Check (`feeder_`)
* **Koneksi Langsung (Direct Bridge):** `NeoFeederClient` memanggil Web Service Neo Feeder (`POST` JSON ke `sandbox2.php` atau `live2.php`), mengelola caching *token* (`GetToken`), inspeksi skema (`GetDictionary` / `ListFungsi`), serta dukungan *retry* otomatis saat jaringan tidak stabil.
* **Payload Mapper Layer (`App\Services\Feeder\Mappers\*`):** Bertanggung jawab penuh menerjemahkan atribut model Bahasa Inggris ke/dari *key* JSON PDDikti berbahasa Indonesia.
* **Tarik Data (Pull Sync):**
  * Tarik Referensi Nasional ke `ref_regions` (`GetWilayah`) dan `ref_feeder_items` (`GetAgama`, `GetJenisPendaftaran`, `GetPembiayaan`, `GetProdi`, `GetSemester`, dll.).
  * Tarik Data Awal (*Initial Onboarding Pull*) untuk menyinkronkan mahasiswa/dosen lama yang sudah ada di Neo Feeder dan mencocokkan `feeder_id` tanpa duplikasi.
* **Pre-Flight Check Engine (`FeederPreFlightService`):** Menjalankan aturan validasi ketat sebelum antrean *push* dijalankan. Operator melihat ringkasan status `READY` vs `BLOCKED` beserta daftar data bermasalah dan tautan langsung untuk memperbaikinya.
* **Push Sync Asynchronous (Laravel Queue `Bus::batch`):**
  * Mendorong data sesuai urutan dependensi ketat Neo Feeder (lihat Bagian 8).
  * Kegagalan 1 baris data tidak menghentikan seluruh *batch*; setiap hasil dicatat di `feeder_sync_logs` beserta *payload*, respons mentah, dan pesan terjemahan yang manusiawi.

---

## 6. Rancangan Database & Skema Tabel Utama (MySQL — 100% English)

Seluruh tabel menggunakan *prefix* modul berbahasa Inggris dan tipe `bigint unsigned` untuk *primary key* internal, dilengkapi `feeder_id` (`char(36)`, nullable, indexed) dan `feeder_synced_at` (`timestamp`, nullable) pada entitas yang dilaporkan ke PDDikti.

### 6.1 Modul Gate (`gate_`)
* `gate_users`: `id`, `name`, `username` (unique — NIM/NIDN/Email), `email` (unique, nullable), `password`, `locale` (`id`/`en`), `is_active`, `profileable_type`, `profileable_id`, `last_login_at`.
* `roles`, `permissions`, `model_has_roles`, `model_has_permissions`, `role_has_permissions` (tabel Spatie Permission; `roles` diperluas aditif dengan `code`, `display_name`, `admin_level`, `has_live_chat`, `is_system`).
* `role_menu_permissions`: `id`, `role_id` (FK `roles`), `panel_id`, `menu_group`, `menu_key`, `menu_label`, `is_group_header`, `show_in_menu`, `can_read`, `can_insert`, `can_update`, `can_delete`, `can_validate`, `can_other`, unique(`role_id`, `panel_id`, `menu_key`).
* `gate_user_unit_scopes`: `id`, `user_id`, `scope_type` (`faculty`/`study_program`), `scope_id`.
* `gate_activity_logs` (tabel Spatie Activitylog).
* `gate_settings` (tabel Spatie Settings).
* `system_settings`: `id`, `group` (`university`/`spmb`/`page`/`email`/`application`/`plugin`/`label`, indexed), `key` (unique), `name`, `value` (`longText`, nullable), `input_type` (`text`/`rich_text`/`boolean`/`select`/`secret`), `options` (`json`, nullable), `is_encrypted` (bool), `work_unit_code` (nullable), `sort_order`.
* `gate_academic_periods`: `id`, `code` (unique, contoh `20261`), `name`, `academic_year`, `semester_type` (`1`=Odd, `2`=Even, `3`=Short), `start_date`, `end_date`, `study_plan_start_at`, `study_plan_end_at`, `grading_end_at`, `is_active`, `feeder_id`.

### 6.2 Modul Referensi (`ref_`)
* `ref_regions`: `id`, `feeder_code` (unique, kode `id_wilayah` PDDikti), `parent_code` (nullable, indexed), `name`, `level` (`1`=Province, `2`=City/Regency, `3`=District), `synced_at`.
* `ref_feeder_items`: `id`, `category` (`religion`/`registration_type`/`financing`/`exit_type`), `feeder_code`, `name`, `parent_code` (nullable), `synced_at`, unique(`category`, `feeder_code`).

### 6.3 Modul Admission (`admission_`)
* `admission_periods`: `id`, `academic_period_id`, `name`, `wave_number`, `start_date`, `end_date`, `is_active`.
* `admission_tracks`: `id`, `code`, `name`, `default_scholarship_id` (nullable FK), `feeder_registration_type_code`, `is_active`.
* `admission_student_number_rules`: `id`, `admission_period_id`, `study_program_id`, `prefix_pattern` (misal `{YYYY}{PRODI}`), `sequence_length` (default `4`), `last_sequence` (integer, default `0`).
* `admission_document_types`: `id`, `name`, `stage` (`registration`/`reregistration`), `is_required`.
* `admission_applicants`: `id`, `user_id` (FK `gate_users`), `admission_period_id`, `admission_track_id`, `registration_number` (unique), `full_name`, `national_id_number` (`char(16)` — NIK), `national_student_id` (NISN, nullable), `gender`, `birth_place`, `birth_date`, `religion_code`, `mother_name`, `phone`, `email`, `province_code`, `city_code`, `district_code` (FK/ref ke `ref_regions.feeder_code` level 3), `sub_district` (kelurahan), `rt`, `rw`, `street_address`, `first_choice_program_id`, `second_choice_program_id`, `accepted_program_id`, `selection_score`, `status` (`draft`/`submitted`/`verified`/`passed`/`failed`/`enrolled`), `is_reregistered` (bool), `reregistered_at`, `student_number` (unique, nullable — NIM), `student_id` (nullable FK `academic_students`).
* `admission_applicant_documents`: `id`, `applicant_id`, `document_type_id`, `file_path`, `verification_status` (`pending`/`verified`/`rejected`), `rejection_note`, `verified_by`, `verified_at`.

### 6.4 Modul Finance (`finance_`)
* `finance_fee_types`: `id`, `code`, `name`, `blocking_stage` (`reregistration`/`study_plan`/`midterm_exam`/`final_exam`/`graduation`/`none`).
* `finance_fee_schedules`: `id`, `fee_type_id`, `study_program_id`, `cohort_year`, `admission_track_id` (nullable), `amount` (`decimal(15,2)`).
* `finance_scholarships`: `id`, `code`, `name`, `discount_type` (`percentage`/`fixed`), `discount_value` (`decimal(15,2)`), `feeder_financing_code` (`1`/`2`/`3`), `is_active`.
* `finance_student_scholarships`: `id`, `scholarship_id`, `student_id` (nullable), `applicant_id` (nullable), `start_period_id`, `end_period_id` (nullable), `is_active`.
* `finance_invoices`: `id`, `invoice_number` (unique), `parent_invoice_id` (nullable self-FK untuk *Split Invoice* / Termin), `installment_number` (nullable tinyint), `academic_period_id`, `fee_type_id`, `blocking_stage`, `applicant_id` (nullable), `student_id` (nullable), `gross_amount`, `discount_amount`, `net_amount`, `admin_fee`, `total_payable`, `due_date`, `status` (`unpaid`/`paid`/`waived`/`split`/`expired`/`cancelled`), `paid_at`.
* `finance_payments`: `id`, `invoice_id`, `payment_method` (`midtrans_snap`/`manual_transfer`), `midtrans_order_id` (unique, nullable), `midtrans_snap_token` (nullable), `midtrans_transaction_id` (nullable), `midtrans_payment_type` (nullable), `amount_paid`, `admin_fee_paid`, `proof_file_path` (nullable), `status` (`pending`/`verified`/`rejected`/`expired`/`failed`), `raw_webhook_payload` (json, nullable), `verified_by` (nullable), `verified_at` (nullable), `notes`.

### 6.5 Modul Academic, Course Evaluation & Final Project (`academic_`)
* `academic_faculties`: `id`, `code`, `name`, `dean_lecturer_id` (nullable).
* `academic_study_programs`: `id`, `faculty_id`, `code`, `name`, `degree_level` (S1/D3/S2), `head_lecturer_id` (nullable), `feeder_id` (unique UUID Prodi PDDikti).
* `academic_curriculums`: `id`, `study_program_id`, `academic_period_id`, `name`, `total_credits_required`, `mandatory_credits`, `elective_credits`, `is_active`, `feeder_id`.
* `academic_study_program_settings`: `id`, `study_program_id`, `academic_period_id`, `default_new_student_curriculum_id` (wajib terisi sebelum *Enroll Student*), unique(`study_program_id`, `academic_period_id`).
* `academic_courses`: `id`, `study_program_id`, `code`, `name`, `theory_credits`, `practice_credits`, `total_credits`, `course_type` (`mandatory`/`elective`/`final_project`), `feeder_id`.
* `academic_curriculum_courses`: `id`, `curriculum_id`, `course_id`, `semester_number`, `is_mandatory`.
* `academic_course_prerequisites`: `id`, `course_id`, `prerequisite_course_id`, `min_grade_point` (`decimal(3,2)`).
* `academic_lecturers`: `id`, `user_id`, `homebase_program_id`, `national_lecturer_id` (NIDN, unique, nullable), `nuptk` (unique, nullable), `full_name`, `front_title`, `back_title`, `national_id_number`, `email`, `phone`, `is_active`, `feeder_id`, `feeder_assignment_id`.
* `academic_students`: `id`, `user_id`, `study_program_id`, `curriculum_id`, `entry_period_id`, `advisor_lecturer_id`, `student_number` (unique — NIM), `full_name`, `national_id_number` (`char(16)`), `national_student_id`, `gender`, `birth_place`, `birth_date`, `religion_code`, `mother_name`, `province_code`, `city_code`, `district_code` (kode kecamatan PDDikti), `sub_district`, `rt`, `rw`, `street_address`, `feeder_registration_type_code`, `feeder_financing_code`, `status` (`active`/`leave`/`inactive`/`graduated`/`dropped_out`/`withdrawn`), `feeder_student_id`, `feeder_registration_id`, `feeder_synced_at`.
* `academic_course_classes`: `id`, `academic_period_id`, `study_program_id`, `course_id`, `ref_classroom_id` (nullable FK `ref_classrooms`), `name`, `capacity`, `day_of_week`, `start_time`, `end_time`, `grade_weights` (json: attendance/assignment/midterm/final), `feeder_id`, `feeder_synced_at`.
* `academic_class_lecturers`: `id`, `course_class_id`, `lecturer_id`, `credit_allocation`, `planned_meetings`, `actual_meetings`, `feeder_id`, `feeder_synced_at`.
* `academic_study_plans`: `id`, `student_id`, `academic_period_id`, `max_credits_allowed`, `total_credits`, `status` (`draft`/`submitted`/`approved`/`rejected`), `approved_by`, `approved_at`, `rejection_note`, unique(`student_id`, `academic_period_id`).
* `academic_study_plan_items`: `id`, `study_plan_id`, `course_class_id`, `course_id`, `credits`, `attendance_score`, `assignment_score`, `midterm_score`, `final_score`, `numeric_score`, `grade_letter`, `grade_point`, `is_grade_locked`, `feeder_enrollment_synced_at`, `feeder_grade_synced_at`, unique(`study_plan_id`, `course_class_id`).
* `academic_class_meetings`: `id`, `course_class_id`, `lecturer_id`, `meeting_number`, `meeting_date`, `topic`, `notes`.
* `academic_attendances`: `id`, `class_meeting_id`, `student_id`, `status` (`present`/`excused`/`sick`/`absent`), unique(`class_meeting_id`, `student_id`).
* `academic_grade_scales`: `id`, `min_score`, `max_score`, `grade_letter`, `grade_point`, `is_passing`.
* `academic_credit_rules`: `id`, `min_gpa`, `max_gpa`, `max_credits`.
* `academic_student_activities` (AKM): `id`, `student_id`, `academic_period_id`, `status` (`active`/`leave`/`inactive`), `semester_credits`, `total_credits`, `semester_gpa`, `cumulative_gpa`, `tuition_fee`, `feeder_financing_code`, `feeder_synced_at`, unique(`student_id`, `academic_period_id`).
* `academic_evaluation_questions` (EDOM): `id`, `code`, `question_id_text`, `question_en_text`, `sort_order`, `is_active`.
* `academic_evaluation_responses` (EDOM): `id`, `academic_period_id`, `student_id`, `course_class_id`, `lecturer_id`, `answers` (json: `question_id => 1..5`), `comment`, `submitted_at`, unique(`academic_period_id`, `student_id`, `course_class_id`).
* `academic_final_projects`: `id`, `student_id`, `academic_period_id`, `title`, `first_supervisor_id`, `second_supervisor_id` (nullable), `first_examiner_id` (nullable), `second_examiner_id` (nullable), `defense_date`, `final_score`, `grade_letter`, `status` (`proposed`/`approved`/`in_progress`/`defended`/`passed`/`failed`), `feeder_activity_id`.
* `academic_final_project_logs`: `id`, `final_project_id`, `lecturer_id`, `guidance_date`, `notes`, `is_verified`.
* `academic_graduations`: `id`, `student_id` (unique), `academic_period_id`, `exit_type` (`graduated`/`dropped_out`/`withdrawn`), `decree_number` (SK), `decree_date`, `national_diploma_number` (PISN), `library_cleared` (bool), `finance_cleared` (bool), `final_gpa`, `total_credits`, `graduation_date`, `feeder_synced_at`.

### 6.6 Modul Profeeder Bridge (`feeder_`)
* `feeder_sync_batches`: `id`, `laravel_batch_id` (nullable), `academic_period_id` (nullable), `entity_type`, `direction` (`pull`/`push`), `total_records`, `success_count`, `failed_count`, `status` (`preflight_failed`/`queued`/`running`/`completed`/`completed_with_errors`), `triggered_by`, `started_at`, `finished_at`.
* `feeder_sync_logs`: `id`, `sync_batch_id`, `entity_type`, `local_model_type`, `local_model_id`, `action`, `status` (`success`/`failed`/`skipped`), `feeder_error_code` (nullable), `raw_error_message` (nullable), `friendly_error_key` (nullable), `request_payload` (json), `response_payload` (json), `synced_at`.

---

## 7. State Machine & Alur Transisi Kritis

### 7.1 Admission Applicant Lifecycle
~~~text
[draft] --(Finalize)--> [submitted] --(Admin Verify Docs)--> [verified]
   [verified] --(Input Selection Score & Pass)--> [passed]
   [verified] --(Fail)--> [failed]
   [passed] --(Reregistration Invoice paid/waived + Reregistration Docs verified)--> is_reregistered = true
   [passed + is_reregistered] --(Action: Generate Student Number)--> student_number filled (Draft in Admission)
   [passed + student_number != null] --(Action: Enroll Student)--> [enrolled] (inserted to academic_students + gate_users)
   [enrolled + no academic/feeder records]--> (Action: Cancel Enrollment)--> [passed] (student & user removed cleanly)
~~~

### 7.2 Invoice & Split Termin Lifecycle
~~~text
[unpaid] --(Midtrans Webhook settlement / Manual Approve)--> [paid]
[unpaid] --(100% Scholarship / net_amount == 0)--> [waived]
[unpaid] --(Admin Split Invoice into Installments 1..N)--> [split] (child invoices created as unpaid)
[unpaid] --(Past due / cancelled)--> [expired] / [cancelled]
~~~

### 7.3 Study Plan (KRS) Lifecycle
~~~text
[draft] --(Student Submit: passes blocking, prerequisites, schedule, credit limit)--> [submitted]
[submitted] --(Advisor Approve)--> [approved]
[submitted] --(Advisor Reject + Note)--> [rejected] --(Student Revise)--> [submitted]
~~~

---

## 8. Matriks Validasi Pra-Kirim (Pre-Flight Check) & Urutan Push Neo Feeder

Setiap aksi *Push* ke Neo Feeder wajib dieksekusi dalam urutan dependensi berikut dan lolos aturan *Pre-Flight Check*:

| Urutan | Entitas & Fungsi Neo Feeder (`act`) | Aturan Validasi Pre-Flight Check (Blocker jika Gagal) |
| :---: | :--- | :--- |
| **1** | **Student Biodata** (`InsertBiodataMahasiswa` / `Update`) | `national_id_number` wajib tepat 16 digit numerik; `mother_name` tidak kosong; `birth_date` valid (`YYYY-MM-DD`); `district_code` cocok dengan `ref_regions` level 3; `religion_code` valid. |
| **2** | **Student Registration / NIM** (`InsertRiwayatPendidikanMahasiswa`) | `feeder_student_id` sudah ada; `student_number` unik & tidak kosong; Study Program punya `feeder_id`; `entry_period_id` valid; `feeder_financing_code` (`1`/`2`/`3`) terisi. |
| **3** | **Curriculum & Courses** (`InsertKurikulum`, `InsertMataKuliah`, `InsertMatkulKurikulum`) | Study Program punya `feeder_id`; total SKS wajib + pilihan konsisten; kode MK unik per prodi; `total_credits` $> 0$. |
| **4** | **Classes & Teaching Lecturers** (`InsertKelasKuliah`, `InsertDosenPengajarKelasKuliah`) | Course punya `feeder_id`; Lecturer memiliki `national_lecturer_id`/`nuptk` & `feeder_assignment_id` pada tahun ajaran aktif; total `credit_allocation` tidak melebihi `total_credits`. |
| **5** | **Study Plan / Class Participants** (`InsertPesertaKelasKuliah`) | Status `academic_study_plans` adalah `approved`; Student punya `feeder_registration_id`; Course Class punya `feeder_id`. |
| **6** | **Course Grades** (`UpdateNilaiPerkuliahanKelas`) | Peserta kelas sudah tersinkron; `numeric_score` berada pada rentang $0$–$100$; `grade_letter` & `grade_point` cocok dengan skala nilai prodi. |
| **7** | **Semester Activity / AKM** (`InsertPerkuliahanMahasiswa`) | Student punya `feeder_registration_id`; `semester_gpa` & `cumulative_gpa` berada pada rentang $0.00$–$4.00$; `semester_credits` $\le 24$; `feeder_financing_code` & `tuition_fee` terisi. |
| **8** | **Graduation / Drop Out** (`InsertMahasiswaLulusDO`) | Seluruh AKM semester sebelumnya sudah tersinkron; jika `graduated`, wajib ada `decree_number`, `decree_date`, `national_diploma_number`, dan `final_gpa`. |

### Kamus Penerjemah Error Neo Feeder (Bilingual)
`FeederErrorTranslator` memetakan `error_code` atau pola pesan dari Neo Feeder ke *translation key* (`lang/id/feeder_errors.php` & `lang/en/feeder_errors.php`):
* `code 211 / NIM sudah ada` → *"NIM sudah terdaftar di Neo Feeder. Jalankan aksi 'Tarik & Cocokkan UUID' untuk menyambungkan data lokal."*
* `code 100 / Token expired` → *Otomatis refresh token dan retry job (transparan bagi operator).*
* `id_wilayah tidak ditemukan` → *"Kode wilayah kecamatan belum sesuai referensi Neo Feeder. Perbarui data alamat mahasiswa."*
* `Penugasan dosen tidak ditemukan` → *"Dosen belum memiliki penugasan aktif di Neo Feeder untuk tahun ajaran ini."*

---

## 9. Konfigurasi Config-Driven (Spatie Laravel Settings)

1. **`CampusSettings`:** `campus_name`, `foundation_name`, `campus_code`, `address`, `phone`, `email`, `logo_path`, `rector_name`, `rector_national_id`, `default_locale`.
2. **`AcademicSettings`:** `require_evaluation_for_grade_report` (bool), `min_attendance_percentage` (default `75`), `repeat_course_grade_policy` (`best`/`latest`), `block_study_plan_on_unpaid_invoice` (bool), `block_exam_on_unpaid_invoice` (bool), `block_graduation_on_unpaid_invoice` (bool), `min_graduation_credits` (default `144`), `min_graduation_gpa` (default `2.00`).
3. **`PaymentSettings`:** `midtrans_environment` (`sandbox`/`production`), `midtrans_merchant_id`, `midtrans_client_key`, `midtrans_server_key_encrypted`, `charge_admin_fee_to_student` (bool — *toggle pass-on fee*), `admin_fee_type` (`fixed`/`percentage`), `admin_fee_value`, `enable_manual_transfer` (bool), `manual_bank_accounts` (json array).
4. **`FeederSettings`:** `feeder_environment` (`sandbox`/`live`), `feeder_base_url`, `feeder_username`, `feeder_password_encrypted`, `auto_sync_enabled` (bool), `batch_chunk_size` (default `50`).

---

## 10. Roadmap Pengerjaan (Stage 1 – Stage 6)

| Stage | Fokus Utama | Modul & Output Kunci |
| :---: | :--- | :--- |
| **Stage 1** | Foundation & Gate | Setup Laravel 13 + MySQL + Filament 5 (4 Panel), Bilingual (`id`/`en`), Gate (User, Multi-Role, Unit Scope, Activity Log, Impersonate), 4 Settings Group, `ref_regions` (`GetWilayah` + API `/api/v1/regions`) & `ref_feeder_items`. |
| **Stage 2** | Admission & 2-Stage Enrollment | Admission Dasar (`/admission` & `/admin` + *cascading region*), Midtrans Snap untuk PMB/Daftar Ulang, alur `Generate Student Number` → `Enroll Student` + `Cancel Enrollment`. |
| **Stage 3** | Finance & Auto-Blocking | Master Tarif, Generate Tagihan Massal, Beasiswa/KIP-K (`feeder_financing_code`), *Split Invoice*/Termin, Midtrans Snap UKT (+ *pass-on fee* & webhook), Verifikasi Manual, `FinancialClearanceService`. |
| **Stage 4** | Academic Core & Course Evaluation | Master Prodi/Kurikulum/MK/Prasyarat, Kelas/Jadwal, `StudyPlan` (KRS + validasi & ACC PA), Presensi/BAP, Input Nilai, `CourseEvaluation` (EDOM syarat KHS), KHS, Transkrip, AKM. |
| **Stage 5** | Profeeder & Pre-Flight Check | `NeoFeederClient`, Payload Mappers, Pull Referensi (`GetWilayah`, dll.) & Initial Match, `FeederPreFlightService`, Queue Batching Push Sync (urutan 1–7), `FeederErrorTranslator`, Dashboard Sync. |
| **Stage 6** | Final Project, Graduation, PDF & Hardening | `FinalProject` Ringkas, `Graduation` (Yudisium & Kelulusan/DO + Push `InsertMahasiswaLulusDO`), Cetak PDF (KRS, KHS, Transkrip, Kartu Ujian, Kwitansi), *Full-Cycle Seeder* & *Integration Tests*. |

---

## Stage 7 Addendum: SEVIMA-Style UX Overhaul (SSO Gate, Public PMB & Custom Pages)

### 1. Unified Single Login (SSO) & Module Launcher (`/login` & `/gate`)
- Replace separate panel login entry points with a single central login page (`/login`) supporting **Email or Username/NIM**.
- Unauthenticated visits to `/admin`, `/lecturer`, `/student`, or `/admission` redirect to `/login`; legacy panel login URLs also redirect to `/login`.
- After authentication, users land on `/gate` (**Module Launcher**) displaying visual module cards dynamically filtered by their assigned roles and unit scopes (e.g., `super_admin` sees all modules; dual-role users see both their Lecturer and Admin Prodi cards).
- Every Filament panel includes a **"Switch Module"** topbar action linking back to `/gate` without logging out.

### 2. Public PMB Storefront, 3-Step Wizard & Applicant Journey (`/pmb` & `/admission`)
- Extend `ref_study_programs` with marketing metadata (`slug`, `degree_level`, `degree_title`, `study_duration`, `total_credits`, `accreditation`, `learning_system`, `short_career_summary`, `description`, `curriculum_overview`, `career_prospects`, `admission_requirements`, `tuition_overview`, `hero_image_path`, `is_featured`).
- Extend Campus/PMB settings with hero banner copy, brochure URL/file, and floating WhatsApp support number.
- Public responsive portal (Blade + Livewire 4 + Tailwind CSS, bilingual `ID`/`EN`):
  1. **PMB Home (`/pmb`):** Top navbar, hero banner ("Register Now" & "Brochure"), Registration Tracks grouped by degree level with period/track filters, fee range, dates, and Study Program highlights.
  2. **Program Catalog (`/pmb/programs`):** Degree filter tabs (`All`, `S1`, `S2`, etc.), career summary, accreditation badge, and "Select Program" action.
  3. **Program Detail (`/pmb/programs/{slug}`):** Hero with accreditation badge, 3 summary cards (Degree Title, Duration, Total SKS), tabbed info (About, Curriculum, Career Prospects, Requirements & Schedule, Tuition), and sticky right CTA card showing starting form fee + post-payment benefits + "Register" button.
  4. **3-Step Registration Wizard (`/pmb/register`):** "One step, one question" card-based flow (`1. Select Program & Period` -> `2. Select Track & Wave` -> `3. Fill Initial Form`) that creates the applicant account, initial form invoice (or auto-waived for free/KIP-K tracks), logs in the applicant, and redirects to `/admission`.
- Convert `/admission` from raw CRUD tables into a guided **Applicant Journey Custom Page** (Progress Stepper: Form Payment -> Biodata & `ref_regions` -> Documents -> Selection Result & Re-Registration -> NIM/Enrollment Status).

### 3. Task-Oriented Filament Custom Pages (`/student` & `/lecturer`)
- Keep Filament `Resource` CRUD tables strictly for `/admin` back-office operations.
- Replace raw CRUD screens in `/student` with Custom Pages: **Interactive KRS Workspace**, **KHS + Inline EDOM Gate**, and **Tuition & Midtrans Billing**.
- Replace raw CRUD screens in `/lecturer` with Custom Pages: **Class Grid Grading Workspace**, **Bulk Attendance & BAP Workspace**, and **Academic Advisory (Perwalian) Approval Workspace**.

---

## Stage 8 Addendum: Native Filament 5 Application Administration (`/admin`) Polish

### 1. Single-Row Topbar Navigation & Far-Right `Login As` (`set-loginas`)
- The `/admin` panel uses native Filament 5 top navigation ordered strictly as: **`Dashboard | Pengguna | Log | Pengaturan | Laporan | Login As`**.
- `AdminLoginAsPage` (`set-loginas`, `$navigationSort = 99`, iconless, ungrouped) renders a native `<x-filament::callout>` notice and a single `<x-filament::section>` with a searchable `Select` listing only active, non-expired users with assigned roles formatted `"{username} - {name} ({role})"`.
- Executing **Login** stores `admin_impersonator_id` in session via `AdminImpersonationService`, authenticates as the target user, redirects to their primary panel (`/academic`, `/finance`, `/spmb`, `/student`, `/spmbfront`, or `/gate`), and exposes a native topbar return action (**`Kembali ke Panel Admin`**) across all panels to restore the administrator session safely.

### 2. Native Admin Dashboard Login Analytics
- `AdminLoginStatsWidget` (`StatsOverviewWidget`) displays 4 native `Stat::make` cards queried from `admin_login_logs` (`activity = 'login'`): **Mahasiswa Login hari ini**, **Mahasiswa Login 30 hari terakhir**, **Dosen Login hari ini**, and **Dosen Login 30 hari terakhir**.
- `AdminLoginTrendChart` (`ChartWidget`, type `line`) titled **Statistik Login Pengguna 30 Hari Terakhir** (*History Login 1 Bulan Terakhir*) plots 30-day daily login totals across 6 role series: `Mahasiswa`, `Dosen`, `Admin PT`, `Admin Akademik`, `Admin Keuangan`, and `Role Lain`.

### 3. Parameter-Only Admin Report Pages & Standalone Output Endpoints
- Both `UserReportPage` (`repp-user`) and `LoginLogReportPage` (`repp-log`) render solely a clean native Filament `<x-filament::section>` parameter card with **`Tampilkan`** and **`Lihat di Tab Baru`** (`target="_blank"`) actions—eliminating cluttered inline HTML preview tables.
- Standalone authenticated output endpoints (`/admin/reports/users/output` and `/admin/reports/login-logs/output`) serve print-ready HTML (with optional institutional letterhead via `use_letterhead`), A4 landscape DomPDF, and UTF-8 CSV streams.

### 4. Native Filament 5 `Table` + `ToggleColumn` Role Access Matrix (`set-akses`)
- `RoleAccessMatrixPage` (`Pengguna > Hak Akses`) uses native Filament 5 `HasTable` + `InteractsWithTable` backed by `RoleMenuPermission::query()` with automatic row seeding/syncing via `RoleMenuAccessService::ensureMatrixRowsForRole()` whenever the `Aplikasi` or `Role` selector changes.
- Live auto-saving `ToggleColumn` switches (`Tampilkan di Menu`, `Read`, `Insert`, `Update`, `Delete`, `Validate`, `Other`) immediately invoke `RoleMenuAccessService::syncSpatiePermissions()`, accompanied by confirmed table header actions **`Aktifkan Semua`** and **`Nonaktifkan Semua`**.

---

## Stage 9 Addendum: SIM Akademik (`/academic`) — `Portal > Mahasiswa` (`StudentResource`)

### 1. Sidebar Navigation & Ordered SEVIMA Groups on `/academic`
- `AcademicPanelProvider` preserves **sidebar navigation** (without `topNavigation()`) and registers the 8 ordered SEVIMA navigation groups: **`Portal`**, **`Perkuliahan`**, **`Kemahasiswaan`**, **`Kampus Berdampak`**, **`Data Pelengkap`**, **`Laporan`**, **`Setting`**, and **`Monitoring`**.
- `App\Filament\Academic\Resources\StudentResource` (`Portal > Mahasiswa`, `$navigationSort = 1`, slug `students`) replaces the earlier read-only Stage 2 stub and updates `FeederPreFlightService` edit links.

### 2. Additive 5-Tab Student Biodata Schema & SEVIMA Status Codes
- Additive SQLite + MySQL compatible migration `2026_12_28_100000_add_sevima_biodata_columns_to_academic_students_table.php` (every column guarded via `Schema::hasColumn()`) extends `academic_students` across header metrics (`photo_path`, `ref_study_program_id`, `concentration`, `entry_period_code`, `cohort_year`, `curriculum_year`, `learning_system`, `class_group`, `ref_registration_type_id`, `admission_track_id`, `admission_wave_id`, `entry_date`, `reregistration_date`, `special_needs`, `status_code`, `is_biodata_valid`, `campus_name`, `current_semester`, `total_credits`, `gpa`) and all 5 SEVIMA biodata tabs (**`Informasi Umum`**, **`Domisili`**, **`Orang Tua`** for Father & Mother, **`Wali`**, and **`Sekolah`**).
- `App\Enums\StudentStatusCode` models all 17 SEVIMA status codes (`A`, `C`, `D`, `F`, `G`, `H`, `K`, `KM`, `L`, `LL`, `M`, `N`, `P`, `PN`, `T`, `U`, `W`) with automatic bidirectional synchronization to legacy `StudentStatus` and Neo Feeder columns (`study_program_id`, `religion_id`, `registration_type_id`, `national_id_number`, `national_student_id`, KTP address fields) in `Student::booted()`.
- `App\Casts\GenderCast` transparently accepts both canonical `Gender` (`'M'`/`'F'`) and SEVIMA/PDDikti (`'L'`/`'P'`) values.

### 3. Native Filament 5 List Table, Operational Actions (`Aksi`), Print/CSV Reports (`Cetak`), & 5-Tab Detail/Form
- **List Table (`Daftar Mahasiswa`):** Collapsible `AboveContentCollapsible` filter bar covering all 8 SEVIMA filters (`Unit / Program Studi`, `Angkatan`, `Status Mahasiswa` with all 17 status labels, `Sistem Kuliah`, `Jenis Pendaftaran`, `Jalur Pendaftaran`, `Gelombang`, `Kurikulum`), SEVIMA columns (`NIM`, `Nama`, `Jenjang`, `Program Studi`, `Masuk`, `Status` badge, `Smt`, `SKS`, `IPK`), row `View`/`Edit`/`Delete`, and toolbar `DeleteBulkAction` (`Hapus`).
- **`Aksi` (`StudentManagementService`):** Available both as header `ActionGroup` and table `BulkActionGroup`: **`Pindah Program Studi`** (updates study program + records explicit `activity()` audit entry), **`Ubah Data Mahasiswa`** (bulk updates status, learning system, curriculum year, class group, wave), and **`Salin Mahasiswa`** (duplicates full 5-tab biodata into a new `NIM` and target study program with automatic Student `User` account provisioning).
- **`Cetak` (`StudentReportService` & `StudentReportController`):** Authenticated `/academic/reports/students/{reportType}` endpoint serving print-ready zero-`@php` HTML (embedding institutional letterhead from `SystemSettingService::get('report_header')`) and UTF-8 CSV exports for all 5 reports: **`Daftar Mahasiswa`**, **`Daftar Mahasiswa Pindahan`**, **`KRS Mahasiswa`**, **`KHS Mahasiswa`**, and **`Transkrip Sementara`**.
- **View / Create / Edit Layout & Two-Level Left Sub-Navigation (`SubNavigationPosition::Start`):**
  - `StudentResource` configures `SubNavigationPosition::Start` and `getRecordSubNavigation()` with two left vertical sub-navigation items: **`Biodata`** (`ViewStudent` / `EditStudent`) and **`Status Semester`** (`ManageStudentSemesters`, route `/{record}/semesters`), omitting future SEVIMA sub-pages (`Kemajuan Belajar`, `KRS`, `KHS`, etc.) for now.
  - Both `Biodata` (`ViewStudent` / `EditStudent`) and `Status Semester` (`ManageStudentSemesters`) pin the exact same 3-column Student Summary Header Card at the top (`ImageEntry` on `disk('public')` + `visibility('public')` with offline-safe SVG default avatar fallback, `FileUpload` on `disk('public')` + `directory('students/photos')` + `visibility('public')`, middle & right academic metadata, `Biodata Valid`, `Pembimbing Akademik`, `SKS Lulus / IPK Lulus`, and `Total SKS / IPK`).
  - `ViewStudent` and `EditStudent` render **only the 5 horizontal Biodata tabs** (`Informasi Umum`, `Domisili`, `Orang Tua`, `Wali`, `Sekolah`).

### 4. Dedicated `Status Semester` Sub-Page (`ManageStudentSemesters` — `Data per Semester Mahasiswa`) & `Surat Keterangan Aktif`
- **Additive Tables & Models:**
  - `student_semester_statuses` (`App\Models\Academic\StudentSemesterStatus`, SEVIMA `ak_perwalian` / `list_semester`): per-semester snapshot linked to `academic_students`, `ref_academic_periods` (unique per `student_id` + `ref_academic_period_id`), and `users` (`academic_advisor_id`), tracking `semester_number`, `status_code`, `semester_credits`, `ips`, `attempted_credits`, `total_credits`, `passed_credits`, `total_ipk`, `passed_ipk`, `sk_number`, `sk_date`, and `notes`.
  - `student_study_stop_requests` (`App\Models\Academic\StudentStudyStopRequest`, SEVIMA *Daftar Pengajuan Berhenti Studi*): tracks `request_type` (`Cuti`, `Mengundurkan Diri`, `Mutasi`), `requested_at`, `is_advisor_approved` (*Valid Dosen*), `is_dean_approved` (*Valid Dekan*), and `reason`.
- **Academic Recalculation (`StudentSemesterRecalculationService`):** `recalculateForStudent(Student $student)` iterates chronologically over `StudentSemesterStatus` records, computes `semester_credits`, `ips`, `attempted_credits`, `total_credits`, `passed_credits`, `total_ipk`, and `passed_ipk` from approved/graded `StudyPlanItem` records (honoring the repeat-course grade policy and preserving manually entered/seeded values when no KRS grade rows exist yet), and syncs the latest semester's `semester_number`, `total_credits`, `total_ipk` (`gpa`), and `status_code` back onto `Student`.
- **Native Filament 5 `ManageStudentSemesters` (`ManageRelatedRecords`, `/{record}/semesters`):** Renders the pinned 3-column Student Summary Header Card above the **`Data per Semester Mahasiswa`** table:
  - **Header Actions:** Confirmed warning action **`Hitung Ulang`** (`recalculate`) and **`+ Tambah`** (`CreateAction` slideOver with native `Callout` guidance for *Mahasiswa Keluar* / *Data Yudisium* and fields `Periode*`, `Status Semester*`, `Semester Paket*`, `No. SK`, `Tgl. SK`, `Keterangan`).
  - **Columns:** `No.`, `Periode`, `Smt`, `Status` badge, `SKS`, `IPS`, `SKS Tempuh`, `SKS Total`, `SKS Lulus`, `IPK Total`, `IPK Lulus`, `Keterangan`.
  - **Row Actions:** **`Cetak Surat Aktif`** (opens `/academic/students/{student}/semesters/{semester}/active-certificate` in a new tab), **`Pengajuan Berhenti Studi`** (modal **`Daftar Pengajuan Berhenti Studi`** using native `RepeatableEntry::table()`), **`Detail`** (`ViewAction` modal with quick nested `Edit` and `Hapus` footer actions), and **`Hapus`** (`DeleteAction`).
- **Standalone Active Student Certificate (`rep_surataktif`):** Authenticated route `/academic/students/{student}/semesters/{semester}/active-certificate` (`ActiveStudentCertificateController` + `ActiveStudentCertificateService`) renders zero-`@php` Blade template `resources/views/reports/academic/active-student-certificate.blade.php` with print toolbar (`Surat Keterangan Aktif` + `Cetak`), institutional letterhead (`SystemSettingService::get('report_header')`), numbered student & parent biodata lines (`1`–`13` including Roman numeral + localized semester words e.g. `I (Satu)`), and the right-aligned BAAK signature block.

### 5. `Data Pelengkap > Perguruan Tinggi > Data Perguruan Tinggi` (`UniversityProfilePage`)
- **Additive Tables & Models:**
  - `ref_supervising_institutions` (`App\Models\Reference\RefSupervisingInstitution`): PDDikti/SEVIMA supervising institution reference catalog (`code`, `name`, `category` [`ministry`, `agency`, `lldikti`], `is_active`), seeded idempotently by `UniversityProfileSeeder` with Ministries, LPNK agencies, and `LLDIKTI Wilayah I` through `LLDIKTI Wilayah XVI`.
  - `university_profiles` (`App\Models\Academic\UniversityProfile`): singleton institutional master record storing identity (`unit_code`, `name`, `name_en`, `short_name`, `institution_type`, `ref_supervising_institution_id`, `established_period_id`, `establishment_decree_number`, `establishment_decree_date`), officials (`rector_name`, `vice_rector_1_name`–`vice_rector_4_name`), accreditation (`accreditation_agency`, `accreditation_rank`, `accreditation_score`, `accreditation_decree_number`, `accreditation_decree_date`, `accreditation_valid_from`, `accreditation_valid_until`, `accreditation_certificate_path`), rich-text `vision`/`mission`, and contact metadata (`address`, `phone`, `email`, `website`, `fax`).
- **Automatic Synchronization (`UniversityProfileSyncService`):** Saving `UniversityProfile` automatically synchronizes the root university `RefWorkUnit` (`unit_level = 'university'`, cascading child `parent_code` updates when `unit_code` changes), `SystemSetting` (`university_name`, `university_address`, `university_email`, `university_fax`), and `CampusSettings`; `WorkUnitSyncService` likewise respects `UniversityProfile` as the primary root identity source.
- **Native Filament 5 Sidebar Page (`App\Filament\Academic\Pages\UniversityProfilePage`, `/academic/data-universitas`):**
  - Registered inside `AcademicPanelProvider` under sidebar group **`Data Pelengkap`** with parent item **`Perguruan Tinggi`** and child label **`Data Perguruan Tinggi`**, and classified under the `academic` panel in `RoleMenuAccessService`.
  - **View Mode (Default — `Detail Data Perguruan Tinggi`):** Native Filament 5 `Section` + `TextEntry` infolist across all 5 SEVIMA sections (**`Identitas Perguruan Tinggi`**, **`Pejabat Universitas`**, **`Akreditasi Universitas`** with public certificate download link, **`Informasi Universitas`** rendering rich HTML `Visi`/`Misi`, and **`Kontak Universitas`**) with a top-right **`Edit`** action.
  - **Edit Mode (`Ubah Data Perguruan Tinggi`):** Inline native Filament 5 form with **`Simpan`** & **`Batal`** actions, searchable `Lembaga Naungan` & `Periode Berdiri` selects, datalist autocomplete suggestions from active lecturers/staff for `Rektor` & `Wakil Rektor 1–4`, public-disk `FileUpload` for accreditation certificates, and `RichEditor` for `Visi` & `Misi`, rendered via zero-`@php` template `resources/views/filament/academic/pages/university-profile-page.blade.php`.

### 6. `Data Pelengkap > Perguruan Tinggi` Reference Submenus (`Fakultas`, `Program Studi`, `Konsentrasi`, `Tingkat Pendidikan Universitas`, `Sistem Kuliah`)
- **Hierarchical Sidebar Grouping (`/academic`):** All 6 higher-education submenus are grouped cleanly under sidebar group **`Data Pelengkap`** with parent item **`Perguruan Tinggi`** (strictly preserving sidebar navigation without `topNavigation()`): `Data Perguruan Tinggi` (`data-universitas`, sort 1), `Fakultas` (`list-fakultas`, sort 2), `Program Studi` (`list-prodi`, sort 3), `Konsentrasi` (`ms-bidangstudi`, sort 4), `Tingkat Pendidikan Universitas` (`ms-jenjang`, sort 5), and `Sistem Kuliah` (`ms-sistemkuliah`, sort 6).
- **Additive Migrations & Relational Models (SQLite + MySQL Compatible):**
  - `2026_12_31_100000_add_higher_education_columns_to_ref_faculties_table.php` extends `ref_faculties` (`App\Models\Reference\Faculty`) with bilingual name (`name_en`), address/phone, establishment permit (`established_period_id`, `establishment_permit_number`, `establishment_permit_date`), officials (`dean_name`, `vice_dean_1_name`–`vice_dean_4_name`), and rich-text `vision`/`mission` while preserving `WorkUnitSyncService` listeners.
  - `2026_12_31_100100_add_higher_education_columns_to_ref_study_programs_table.php` extends `ref_study_programs` (`App\Models\Reference\StudyProgram`) across identity, bilingual degree titles, SPMB/LPTK flags, program officials (`head_of_program_name`, `secretary_of_program_name`), academic rules (`min_graduation_credits`, `min_graduation_gpa`, `is_thesis_required`, `thesis_type`, `transfer_credit_rule`, `max_thesis_supervisors`, `max_thesis_examiners`, `previous_ips_period_mode`, `has_custom_grading_scale`), accreditation (`accreditation_agency`, `accreditation_rank`, `accreditation_score`, decree/validity dates, `accreditation_certificate_path`), contact fields, and rich-text `vision`/`mission`/`competencies`/`learning_outcomes` while preserving `WorkUnitSyncService` listeners and PMB storefront compatibility.
  - `2026_12_31_100200_create_higher_education_reference_tables.php` creates `ref_study_concentrations` (`App\Models\Reference\RefStudyConcentration`, unique per `ref_study_program_id` + `code`), `ref_university_education_levels` (`App\Models\Reference\RefUniversityEducationLevel`, with `calculateMaxRplCredits()` 70% helper), and ensures `ref_learning_systems` (`App\Models\Reference\RefLearningSystem`) carries `is_active`.
- **5 Native Filament 5 Resources & Seeders:**
  1. **`FacultyResource` (`list-fakultas`):** List columns (`Kode`, `Nama Fakultas`, `Nama Singkat`, `Alamat`, `No. Telepon`, `Aktif?`), View/Edit/Delete + bulk Delete, and 3-section Form/Infolist (`Detail Fakultas`, `Pejabat Fakultas` with `AcademicOfficialSuggestionService` lecturer/staff datalist suggestions, and `Informasi Fakultas` `RichEditor` Visi/Misi).
  2. **`StudyProgramResource` (`list-prodi`):** `FiltersLayout::AboveContent` (`Unit Kerja`, `Jenjang`, `Status`), formatted `"{degree_level} - {name}"` list column and status badge, and full 6-section Form/Infolist (`Identitas Program Studi`, `Pejabat Program Studi`, `Informasi Akademik`, `Akreditasi Program Studi` with public-disk `FileUpload` under `study-programs/accreditation`, `Kontak Program Studi`, and `Informasi Program Studi` with 5 `RichEditor` fields).
  3. **`StudyConcentrationResource` (`ms-bidangstudi`):** Top `Program Studi` `SelectFilter` and modal Create/Edit/Delete for study program concentrations.
  4. **`UniversityEducationLevelResource` (`ms-jenjang`):** Native Filament 5 `Callout` info banner stating the 70% RPL credit rule, modal CRUD, and reactive `min_graduation_credits` field auto-computing `max_rpl_transfer_credits = round($state * 0.70)`.
  5. **`LearningSystemResource` (`ms-sistemkuliah`):** Modal CRUD over `ref_learning_systems` seeded idempotently with `1` Reguler, `2` Pondok Pesantren, `3` Kelas Kerjasama, `4` Kelas Paralel, and `5` RPL alongside default `D3`/`S1`/`S2` `RefUniversityEducationLevel`, enriched `Faculty`/`StudyProgram` metadata, and sample `RefStudyConcentration` records.

### 7. `Data Pelengkap > Perguruan Tinggi` Campus & Partner Submenus (`Ruang Kuliah`, `Kegiatan Akademik`, `Universitas Luar`, `Instansi`, `Contact Person`)
- **Hierarchical Sidebar Continuation (`/academic`, sorts 7–11):** Extends `Data Pelengkap > Perguruan Tinggi` directly after `Sistem Kuliah` (strictly keeping sidebar navigation without `topNavigation()`): `Ruang Kuliah` (`ms-ruang`, sort 7), `Kegiatan Akademik` (`ms-kegiatan`, sort 8), `Universitas Luar` (`ms-universitas`, sort 9), `Instansi` (`ms-perusahaan`, sort 10), and `Contact Person` (`list-cp`, sort 11) — excluding `Kalender Akademik` for a subsequent stage.
- **Additive Migration & Relational Models (`2026_12_31_200000_create_campus_and_partner_reference_tables.php`, SQLite + MySQL compatible):**
  - `ref_classrooms` (`App\Models\Reference\RefClassroom`): campus rooms linked optionally to `ref_work_units` (`nullOnDelete`) with `code` (unique), `name`, `location`, `capacity` (default `40`), and `is_active`.
  - `ref_academic_activities` (`App\Models\Reference\RefAcademicActivity`): activity master catalog with `code` (unique), `name`, hex `background_color`, and `is_active`.
  - `ref_external_universities` (`App\Models\Reference\RefExternalUniversity`): external university master catalog with `code` (unique), `name`, `address`, `phone`, and `is_active`.
  - `ref_institutions` (`App\Models\Reference\RefInstitution`): partner companies/institutions (`name`, `phone`, `address`, `is_active`) owning `contacts()`.
  - `ref_institution_contacts` (`App\Models\Reference\RefInstitutionContact`): unified table shared by `Instansi > Pembimbing` and `Contact Person`, linked to `ref_institutions` (`cascadeOnDelete`) and `ref_religions` (`nullOnDelete`), storing `employee_name`, `front_title`, `back_title`, `gender` (`'L'`/`'P'`), `phone`, `alt_phone`, `email`, `address`, `is_supervisor`, and computed `full_display_name` accessor.
- **5 Native Filament 5 Resources, Policies & Seeders:**
  1. **`ClassroomResource` (`ms-ruang`):** `FiltersLayout::AboveContent` `Unit` `SelectFilter` (`ref_work_unit_id`), table columns (`Kode`, `Nama Ruang`, `Unit`, `Lokasi`, right-aligned `Kap.`, boolean `IconColumn` `Aktif`), and modal CRUD.
  2. **`AcademicActivityResource` (`ms-kegiatan`):** Table columns (`Kode`, `Nama Kegiatan Akademik`, native `ColorColumn` `Background`) and modal CRUD with `ColorPicker`, seeded idempotently with SEVIMA defaults (`01` KKN `#FF0080`, `02` PKL `#ACA253`, `03` Workshop, `14` Perkuliahan `#FF8000`, `16` Yudisium `#AA00AA`, `17` Wisuda `#8080FF`, `18` Libur Akademik `#800000`).
  3. **`ExternalUniversityResource` (`ms-universitas`):** Table columns (`Kode`, `Nama Universitas`, `Alamat`, `No Telp.`) and modal CRUD seeded idempotently with major Indonesian universities (`001001` UGM, `001002` UI, IPB, ITB, UNAIR).
  4. **`InstitutionResource` (`ms-perusahaan`):** `Daftar Instansi` table with `SubNavigationPosition::Start` left sub-navigation exposing **`Detail Instansi`** (`ViewInstitution` / `EditInstitution`) and **`Pembimbing`** (`ManageInstitutionSupervisors`, `ManageRelatedRecords` over `contacts`) pinning a top `Nama Instansi` & `Alamat` summary card above the supervisor CRUD table.
  5. **`InstitutionContactResource` (`list-cp`):** `Daftar Contact Person Instansi` table (`Nama` via `full_display_name`, `Instansi`, `L/P` badge, `No. Telp.`, `Email`) and 2-column `Detail Contact Person Instansi` form/infolist sharing the exact same `ref_institution_contacts` records as `Instansi > Pembimbing`, backed by dedicated `Ref*Policy` classes and `RoleAndPermissionSeeder` grants.

### 8. `Data Pelengkap > Perguruan Tinggi` Final Submenus (`Kalender Akademik`, `Tingkat Pendidikan`, `Jurusan`, `Gedung`, `Lokasi Kampus`)
- **Hierarchical Sidebar Completion (`/academic`, sorts 12–16):** Completes all 16 submenus under `Data Pelengkap > Perguruan Tinggi` right after `Contact Person` (strictly preserving sidebar navigation without `topNavigation()`): `Kalender Akademik` (`ms-kalender`, sort 12), `Tingkat Pendidikan` (`ms-tingkatpendidikan`, sort 13), `Jurusan` (`list-jurusan`, sort 14), `Gedung` (`list-gedung`, sort 15), and `Lokasi Kampus` (`ms-kampus`, sort 16).
- **Additive Migration & Relational Models (`2026_12_31_300000_create_academic_calendar_and_campus_facility_tables.php`, SQLite + MySQL compatible):**
  - `ref_academic_calendars` (`App\Models\Reference\RefAcademicCalendar`): academic schedules linking `ref_academic_periods` (`cascadeOnDelete`) and `ref_academic_activities` (`cascadeOnDelete`) with `start_date`, `end_date`, `notes`, and `is_active`.
  - `ref_education_levels` (`App\Models\Reference\RefEducationLevel`): extended additively with `name_en`, `is_higher_education`, `is_postgraduate`, and `is_rpl_eligible` while retaining existing `institutionTypes()` and `universityStudyPrograms()` relations, seeded idempotently with SEVIMA's 15 canonical education levels (`SD`, `SMP`, `SMA`, `D1`–`D4`, `S1`, `Prof`, `S2`, `MTr`, `Sp-1`, `S3`, `DTr`, `Sp-2`).
  - `ref_departments` (`App\Models\Reference\RefDepartment`): faculty departments linked to `ref_faculties` (`cascadeOnDelete`) and `ref_academic_periods` (`established_period_id`, `nullOnDelete`) with bilingual names, permit metadata, and `head_of_department_name`/`secretary_of_department_name`.
  - `ref_campus_locations` (`App\Models\Reference\RefCampusLocation`, created before `ref_buildings`): campus location master catalog (`code`, `name`, `address`, `phone`, `is_active`) owning `buildings()`.
  - `ref_buildings` (`App\Models\Reference\RefBuilding`): campus buildings linked to `ref_campus_locations` (`cascadeOnDelete`) with `floors_count`, `rooms_count`, `latitude`, `longitude`, and `is_active`.
- **5 Native Filament 5 Resources, Policies & Seeders:**
  1. **`AcademicCalendarResource` (`ms-kalender`):** `FiltersLayout::AboveContent` `Periode Akademik` `SelectFilter`, native `Color::hex()` activity badge driven by `academicActivity.background_color`, `d M Y` date columns, boolean `Aktif?` `IconColumn`, and modal CRUD.
  2. **`EducationLevelResource` (`ms-tingkatpendidikan`):** Default ascending `sort_order`, boolean `IconColumn` / `Checkbox` flags (`Perguruan Tinggi?`, `Pasca Sarjana?`, `Jenjang RPL?`), and modal CRUD.
  3. **`DepartmentResource` (`list-jurusan`):** `FiltersLayout::AboveContent` `Fakultas` `SelectFilter`, `Daftar Jurusan` table with bulk `Hapus`, and 2-section `Detail Jurusan` + `Pejabat Jurusan` form/infolist using lecturer autocomplete suggestions via `AcademicOfficialSuggestionService::getNameSuggestions(lecturersOnly: true)`.
  4. **`BuildingResource` (`list-gedung`):** `FiltersLayout::AboveContent` `Lokasi Kampus` `SelectFilter`, `Daftar Gedung Kampus` table with right-aligned `Jml. Lantai` & `Jml. Ruang`, and 2-column `Detail Gedung Kampus` form/infolist with `-7.xxxxxxx` / `112.xxxxxxx` coordinate placeholders.
  5. **`CampusLocationResource` (`ms-kampus`):** `Daftar Lokasi Kampus` table (`Kode`, `Nama`, `Alamat`, `Telepon`) and modal CRUD seeded idempotently with `KMP-01` (`Kampus Utama`), `KMP-02` (`Kampus Timur`), sample buildings (`GD-A`–`GD-C`), departments, and academic calendar entries, backed by dedicated `Ref*Policy` classes and `RoleAndPermissionSeeder` grants.

### 9. Deduplication & Legacy Cleanup Audit (`/academic` Canonical Schema & Navigation)
- **Removed Duplicate Legacy Classroom Stack:** Deleted legacy `App\Filament\Resources\Academic\Rooms\RoomResource` (`/academic/academic/rooms`), `App\Models\Academic\Room`, `App\Policies\Academic\RoomPolicy`, legacy `AcademicSeeder::seedRooms()`, and obsolete `*:Room` permissions (`FacultyAdmin` granted canonical `RefClassroom` permissions).
- **Additive SQLite + MySQL Cleanup Migration (`2026_12_31_400000_deduplicate_legacy_academic_rooms_table.php`):** Adds `academic_course_classes.ref_classroom_id` (nullable FK to `ref_classrooms`, `nullOnDelete`), migrates any existing `academic_rooms` references into `ref_classrooms`, safely removes `academic_course_classes.room_id` (via table rebuild on SQLite and `dropConstrainedForeignId` on MySQL), and drops `academic_rooms`.
- **Canonical Eloquent & UI Re-wiring:** Updated `CourseClass::classroom()` (`BelongsTo<RefClassroom>`), `RefClassroom::courseClasses()` (`HasMany<CourseClass>`), `CourseClassResource`, `AcademicAdvisoryPage`, `BulkAttendanceBapPage`, `ClassGridGradingPage`, `StudentScheduleAttendancePage`, `StudentStudyPlanPage`, `AttendanceService`, `AcademicDocumentService`, and `UatDemoSeeder` to target `ref_classrooms` / `ref_classroom_id`.
- **Cleaned `/academic` Navigation Groups:** Eliminated orphan legacy groups (`Master Referensi` and `Pengaturan Sistem`) by moving `AcademicPeriodResource` into `Data Pelengkap` and `ManageAcademicSettings` into `Setting`. Retained non-overlapping operational resources (`StudyProgramSettingResource` for per-period new-student curriculum mapping required by `StudentEnrollmentService`, `CurriculumResource`, `CourseResource`, `CourseClassResource`, etc.) and SPMB-scoped references (`ref_exam_rooms`, `ref_universities`).
- **Canonical SEVIMA `/academic` Tables & Resources:**
  - `Portal`: `StudentResource` (`students`, `academic_students`, `student_semester_statuses`, `student_study_stop_requests`).
  - `Data Pelengkap > Perguruan Tinggi`: `UniversityProfilePage` (`data-universitas`, `university_profiles`), `FacultyResource` (`list-fakultas`, `ref_faculties`), `StudyProgramResource` (`list-prodi`, `ref_study_programs`), `StudyConcentrationResource` (`ms-bidangstudi`, `ref_study_concentrations`), `UniversityEducationLevelResource` (`ms-jenjang`, `ref_university_education_levels`), `LearningSystemResource` (`ms-sistemkuliah`, `ref_learning_systems`), `ClassroomResource` (`ms-ruang`, `ref_classrooms`), `AcademicActivityResource` (`ms-kegiatan`, `ref_academic_activities`), `ExternalUniversityResource` (`ms-universitas`, `ref_external_universities`), `InstitutionResource` (`ms-perusahaan`, `ref_institutions`), `InstitutionContactResource` (`list-cp`, `ref_institution_contacts`), `AcademicCalendarResource` (`ms-kalender`, `ref_academic_calendars`), `EducationLevelResource` (`ms-tingkatpendidikan`, `ref_education_levels`), `DepartmentResource` (`list-jurusan`, `ref_departments`), `BuildingResource` (`list-gedung`, `ref_buildings`), `CampusLocationResource` (`ms-kampus`, `ref_campus_locations`).
  - `Data Pelengkap > Perkuliahan` (`LectureReferenceCluster`, `lecture-references`, sort 2): `CourseTypeResource` (`ms-jenismk`, `ref_course_types`), `CourseGroupResource` (`ms-kelompokmk`, `ref_course_groups`), `ScienceFieldResource` (`ms-bidangilmu`, `ref_science_fields`), `GradeComponentResource` (`ms-refnilai`, `ref_grade_components`), `ClassSectionResource` (`ms-kelasperkuliahan`, `ref_class_sections`), `TimeSlotResource` (`ms-slotwaktu`, `ref_time_slots`), `AttendanceStatusResource` (`ms-statushadir`, `ref_attendance_statuses`), `MeetingTypeResource` (`ms-jenispertemuan`, `ref_meeting_types`), `LectureGroupResource` (`ms-kelompokperkuliahan`, `ref_lecture_groups`), `RequiredElectiveGroupResource` (`ms-grupmk`, `ref_required_elective_groups`), `SupportingActivityTypeResource` (`ms-jeniskegiatan`, `ref_supporting_activity_types`).
  - `Data Pelengkap > Biodata` (`BiodataReferenceCluster`, `biodata-references`, sort 3): `ReligionResource` (`ms-agama`, shared `ref_religions`), `OccupationResource` (`ms-pekerjaan`, shared `ref_occupations`), `IncomeBracketResource` (`ms-penghasilan`, shared `ref_income_brackets`), `EthnicityResource` (`ms-suku`, `ref_ethnicities`), `AlmamaterSizeResource` (`ms-almamater`, shared `ref_almamater_sizes`).
  - `Data Pelengkap > Mahasiswa` (`StudentReferenceCluster`, `student-references`, sort 4): `StudentStatusResource` (`ms-statusmhs`, `ref_student_statuses`), `ResidenceTypeResource` (`ms-jenistinggal`, `ref_residence_types`), `TransportationResource` (`ms-transport`, `ref_transportations`), `SpecialNeedResource` (`ms-kebutuhankhusus`, `ref_special_needs`, read-only).
  - `Data Pelengkap > Pegawai` (`EmployeeReferenceCluster`, `employee-references`, sort 5): `EmployeeTypeResource` (`ms-jenispeg`, `ref_employee_types`), `RankGradeResource` (`ms-golpangkat`, `ref_rank_grades`), `FunctionalPositionResource` (`ms-jabfung`, `ref_functional_positions`), `StructuralPositionResource` (`ms-jabstruktural`, `ref_structural_positions`), `LecturerPredicateResource` (`ms-predikatdosen`, `ref_lecturer_predicates`), `HonorTypeResource` (`ms-honor`, `ref_honor_types`), `HonorRateResource` (`list-honortarif`, `ref_honor_rates`), `EmployeeActiveStatusResource` (`ms-statusaktif`, `ref_employee_active_statuses`).
  - `Data Pelengkap`: `AcademicPeriodResource` (`academic-periods`, `ref_academic_periods`).
  - `Setting`: `ManageAcademicSettings` (`AcademicSettings`).

### 10. `Data Pelengkap > Perkuliahan` Lecture Reference Cluster (All 11 Submenus)
- **Native Filament 5 Cluster & Sidebar Navigation (`/academic`):** `App\Filament\Academic\Clusters\LectureReferenceCluster` (`slug = 'lecture-references'`, `navigationGroup = 'Data Pelengkap'`, `$navigationSort = 2`, label `'Perkuliahan'` / `'Lectures'`, `SubNavigationPosition::Start`) is discovered via `AcademicPanelProvider::discoverClusters(...)` while strictly preserving sidebar navigation (no `topNavigation()`).
- **Additive SQLite + MySQL Migrations (`2026_12_31_500000_create_lecture_reference_tables.php` & `2026_12_31_600000_create_final_lecture_reference_tables.php`) & 11 `Ref*` Models:**
  - `ref_course_types` (`RefCourseType`, `is_system` delete guard), `ref_course_groups` (`RefCourseGroup`), `ref_science_fields` (`RefScienceField`), `ref_grade_components` (`RefGradeComponent`), `ref_class_sections` (`RefClassSection`, distinct from physical `ref_classrooms`), `ref_time_slots` (`RefTimeSlot`, `HH:MM` normalization & automatic `time_period` derivation: `morning` `< 12:00`, `afternoon` `12:00–17:59`, `evening` `>= 18:00`), `ref_attendance_statuses` (`RefAttendanceStatus`, `is_system` delete guard), `ref_meeting_types` (`RefMeetingType`, `is_system` delete guard), `ref_lecture_groups` (`RefLectureGroup`, ordered by `sort_order`), `ref_required_elective_groups` (`RefRequiredElectiveGroup`, distinct from `RefCourseGroup`), and `ref_supporting_activity_types` (`RefSupportingActivityType`, distinct from `RefAcademicActivity`, with `isProtectedSystemRecord()` guarding `is_system = true` or prefix-`A` codes).
- **11 Native Modal Resources, System Guards, Policies & Idempotent Seeder:**
  - All 11 resources (`CourseTypeResource`, `CourseGroupResource`, `ScienceFieldResource`, `GradeComponentResource`, `ClassSectionResource`, `TimeSlotResource`, `AttendanceStatusResource`, `MeetingTypeResource`, `LectureGroupResource`, `RequiredElectiveGroupResource`, `SupportingActivityTypeResource`) provide modal Create/Edit/Delete management, bilingual `lang/id` + `lang/en` labels, dedicated `Ref*Policy` classes, and `RoleAndPermissionSeeder` grants.
  - `TimeSlotResource` exposes a single HTML `time` input (`slot_time`) in its modal, sorts chronologically ascending, provides native Filament 5 period `Tabs` (`Semua`, `Waktu Pagi (06:00–12:00)`, `Waktu Siang (12:00–18:00)`, `Waktu Malam (18:00–24:00)`) plus collapsible `Group::make('time_period')`, and renders localized `Periode` badges.
  - `CourseTypeResource`, `AttendanceStatusResource`, and `MeetingTypeResource` protect `is_system = true` rows across UI visibility, bulk selection/deletion, Policy `delete()`, and Eloquent `deleting` hooks.
  - `RequiredElectiveGroupResource` (`ms-grupmk`, sort 10) manages unique `Nama Grup MK` records and intentionally starts empty by default to match SEVIMA's empty state.
  - `SupportingActivityTypeResource` (`ms-jeniskegiatan`, sort 11) renders a native Filament 5 `Callout` info banner (`Kode dengan awalan A hanya bisa ditambahkan oleh sistem`) above the searchable `Kode` + `Nama Kegiatan Akademik` table, hides both `EditAction` and `DeleteAction` (plus Policy `update`/`delete` and Eloquent `deleting` guards) for rows where `is_system = true` or `code` starts with `A`, and rejects prefix `A`/`a` codes in modal form validation.
  - `LectureReferenceSeeder` (invoked by `ReferenceSeeder`) idempotently seeds all populated SEVIMA catalogs including the 10 protected `A01`–`A10` `RefSupportingActivityType` records (`Kuliah Kerja Nyata` through `Pertukaran Pelajar (Kampus Berdampak)`), verified by `Tests\Feature\Academic\LectureReferencesTest`.

### 11. `Data Pelengkap > Biodata` Reference Cluster (`Agama`, `Pekerjaan`, `Penghasilan`, `Suku`, `Jas Almamater`)
- **Native Filament 5 Cluster & Sidebar Navigation (`/academic`):** `App\Filament\Academic\Clusters\BiodataReferenceCluster` (`slug = 'biodata-references'`, `navigationGroup = 'Data Pelengkap'`, `$navigationSort = 3`, label `'Biodata'`, `SubNavigationPosition::Start`) is auto-discovered by `AcademicPanelProvider` while preserving sidebar navigation (no `topNavigation()`).
- **Additive Reuse-First Migration (`2026_12_31_700000_create_biodata_reference_tables.php`, SQLite + MySQL compatible):**
  - Reuses existing shared tables without duplication: `ref_religions` (`App\Models\Reference\Religion`, additively adding unique nullable `code` backfilled from `feeder_code` with bidirectional `code`/`feeder_code` sync in `Religion::booted()` so `/academic`, `/spmb`, `academic_students`, and `ref_institution_contacts` stay 100% synchronized), `ref_occupations` (`RefOccupation`), `ref_income_brackets` (`RefIncomeBracket`, preserving `kipk_points`), and `ref_almamater_sizes` (`RefAlmamaterSize`).
  - Creates `ref_ethnicities` (`App\Models\Reference\RefEthnicity` with unique `name`, guarded via `Schema::hasTable`) while keeping the existing `academic_students.ethnicity` string column intact.
- **5 Native Modal Resources, Policies, Permissions & Seeder:**
  1. **`ReligionResource` (`ms-agama`, sort 1):** Modal CRUD for `Kode` (`code`, max 10, unique) and `Nama Agama` (`name`, max 100).
  2. **`OccupationResource` (`ms-pekerjaan`, sort 2):** Searchable table (`Cari Pekerjaan`) and modal CRUD for `Kode` (`code`, max 10, unique) and `Nama Pekerjaan` (`name`, max 120).
  3. **`IncomeBracketResource` (`ms-penghasilan`, sort 3):** Modal CRUD for `Kode` (`code`, max 10, unique) and `Nama Penghasilan` (`name`, max 120).
  4. **`EthnicityResource` (`ms-suku`, sort 4):** Searchable table (`Daftar Suku`) and single-field modal CRUD for `Nama Suku` (`name`, max 120, unique, no `Kode` field), backed by `RefEthnicityPolicy`.
  5. **`AlmamaterSizeResource` (`ms-almamater`, sort 5):** Modal CRUD for `Kode` (`code`, max 15, unique) and `Jas Almamater` (`name`, max 60).
  - `BiodataReferenceSeeder` (wired into `DatabaseSeeder`) idempotently seeds all 5 catalogs via `updateOrCreate()` without duplicating rows seeded by `ReferenceSeeder` or `SpmbBiodataReferenceSeeder`, with full `AcademicAdmin` CRUD permissions in `RoleAndPermissionSeeder`, bilingual `lang/id/academic.php` + `lang/en/academic.php` labels, and automated verification in `Tests\Feature\Academic\BiodataReferencesTest`.

### 12. `Data Pelengkap > Mahasiswa` Student Reference Cluster (`Status Mahasiswa`, `Jenis Tinggal`, `Transportasi`, `Kebutuhan Khusus`)
- **Native Filament 5 Cluster & Sidebar Navigation (`/academic`):** `App\Filament\Academic\Clusters\StudentReferenceCluster` (`slug = 'student-references'`, `navigationGroup = 'Data Pelengkap'`, `$navigationSort = 4`, right after `Biodata`, label `'Mahasiswa'` / `'Students'`, `SubNavigationPosition::Start`) is auto-discovered by `AcademicPanelProvider` while preserving sidebar navigation (no `topNavigation()`).
- **Additive SQLite + MySQL Migration (`2026_12_31_800000_create_student_reference_tables.php`) & 4 Canonical `Ref*` Models:**
  - `ref_student_statuses` (`App\Models\Reference\RefStudentStatus`): `code` (string 10, unique), `name` (string 120), `can_be_requested`, `is_active`, `is_attending_lecture`, and `is_system` (protecting core codes against deletion via `static::deleting` hook and `RefStudentStatusPolicy::delete()` while keeping them editable).
  - `ref_residence_types` (`App\Models\Reference\RefResidenceType`): `code` (string 10, unique), `name` (string 100).
  - `ref_transportations` (`App\Models\Reference\RefTransportation`): `code` (string 10, unique), `name` (string 100).
  - `ref_special_needs` (`App\Models\Reference\RefSpecialNeed`): `code` (string 10, unique), `name` (string 120), backed by strictly read-only `RefSpecialNeedPolicy`.
  - Existing columns on `academic_students` (`status_code`, `residence_status`, `transportation`, `special_needs`) remain untouched for non-breaking compatibility.
- **4 Native Filament 5 Resources, Non-Breaking `StudentResource` Wiring & Idempotent Seeder:**
  1. **`StudentStatusResource` (`ms-statusmhs`, sort 1):** Ascending `code` sort, modal CRUD (`Kode` disabled on edit when `is_system = true`, `Nama Status Mahasiswa`, `Diajukan Mahasiswa`, `Aktif`, `Kuliah`), boolean `IconColumn` columns, hidden `DeleteAction` and unselectable bulk checkboxes for `is_system = true` rows.
  2. **`ResidenceTypeResource` (`ms-jenistinggal`, sort 2):** Ascending `code` sort, modal CRUD (`Kode`, `Nama Jenis Tinggal`).
  3. **`TransportationResource` (`ms-transport`, sort 3):** Ascending `code` sort, modal CRUD (`Kode`, `Nama Transportasi`).
  4. **`SpecialNeedResource` (`ms-kebutuhankhusus`, sort 4 — Read-Only):** `canCreate() = false`, `canEdit() = false`, `canDelete() = false`, `canDeleteAny() = false`, zero header/row/toolbar actions (no `Aksi` column), searchable/sortable `Kode` + `Nama Kebutuhan Khusus`, and a native Filament 5 `Callout` info banner noting the PDDikti / Neo Feeder classification lock.
  - **`StudentResource` Dynamic Wiring:** `status_code`, `residence_status`, `transportation`, and `special_needs` form/filter selects dynamically query `RefStudentStatus`, `RefResidenceType`, `RefTransportation`, and `RefSpecialNeed` while preserving existing/legacy student values so seeded rows stay valid and editable.
  - **`StudentReferenceSeeder` (wired into `DatabaseSeeder`):** Idempotently seeds all 17 SEVIMA student statuses (with `F`, `M`, `PN` non-system), 4 residence types, 4 transportations, and 16 PDDikti special needs via `updateOrCreate(['code' => ...])`, with Shield permissions in `RoleAndPermissionSeeder`, bilingual `lang/id/academic.php` + `lang/en/academic.php` keys, and full Feature/Livewire verification in `Tests\Feature\Academic\StudentReferencesTest`.

### 13. `Data Pelengkap > Pegawai` Employee Reference Cluster (All 8 Submenus)
- **Native Filament 5 Cluster & Sidebar Navigation (`/academic`):** `App\Filament\Academic\Clusters\EmployeeReferenceCluster` (`slug = 'employee-references'`, `navigationGroup = 'Data Pelengkap'`, `$navigationSort = 5`, right after `Mahasiswa`, label `'Pegawai'` / `'Employees'`, `SubNavigationPosition::Start`) is auto-discovered by `AcademicPanelProvider` while strictly preserving sidebar navigation (no `topNavigation()`).
- **Additive SQLite + MySQL Migrations (`2026_12_31_900000_create_employee_reference_tables.php` & `2026_12_31_950000_create_final_employee_reference_tables.php`) & 8 Canonical `Ref*` Models:**
  - `ref_employee_types` (`App\Models\Reference\RefEmployeeType`): `position_type` (`'lecturer'` [`Dosen`] / `'staff'` [`Tenaga Kependidikan`], default `'lecturer'`), `code` (string 20, unique), `name` (string 120), owning `functionalPositions()`.
  - `ref_rank_grades` (`App\Models\Reference\RefRankGrade`): `rank_code` (string 15, unique), `name` (string 120), `sort_order` (unsignedSmallInteger, default `0`).
  - `ref_functional_positions` (`App\Models\Reference\RefFunctionalPosition`): `ref_employee_type_id` (nullable FK to `ref_employee_types`, `restrictOnDelete`), `code` (string 20, unique), `name` (string 150), `max_credits` (unsignedSmallInteger, default `0`).
  - `ref_structural_positions` (`App\Models\Reference\RefStructuralPosition`): `parent_id` (nullable self-FK to `ref_structural_positions`, `nullOnDelete`), `code` (string 30, unique), `name` (string 180), `sort_order` (unsignedSmallInteger, default `0`), with `parent()`, `children()`, cycle-safe `nesting_depth`, `indented_name` display accessor, and `getDescendantIds()` helper.
  - `ref_lecturer_predicates` (`App\Models\Reference\RefLecturerPredicate`): `ref_academic_period_id` (FK to `ref_academic_periods`, `cascadeOnDelete`), `code` (string 20), `name` (string 120), `name_en` (string 120, nullable), `min_score` (decimal 6,2), `max_score` (decimal 6,2), unique(`ref_academic_period_id`, `code`).
  - `ref_honor_types` (`App\Models\Reference\RefHonorType`): `code` (string 30, unique), `name` (string 120).
  - `ref_honor_rates` (`App\Models\Reference\RefHonorRate`): `ref_honor_type_id` (FK `ref_honor_types`, `restrictOnDelete`), `ref_employee_type_id` (FK `ref_employee_types`, `restrictOnDelete`), nullable `ref_functional_position_id` (FK `ref_functional_positions`, `nullOnDelete`), nullable `ref_structural_position_id` (FK `ref_structural_positions`, `nullOnDelete`), nullable `ref_education_level_id` (FK `ref_education_levels`, `nullOnDelete`), and `rate_amount` (decimal 14,2, default `0.00`), with `honorType()`, `employeeType()`, `functionalPosition()`, `structuralPosition()`, `educationLevel()`, and NULL-aware `hasDuplicateCombination()` validation helper.
  - `ref_employee_active_statuses` (`App\Models\Reference\RefEmployeeActiveStatus`): `code` (string 10, unique), `name` (string 120), `is_exit_status` (boolean, default `false`), `is_system` (boolean, default `false`, guarding protected core codes `AA` and `TA` across UI visibility, bulk actions, Policy `update`/`delete`, and Eloquent `deleting` hook).
- **8 Native Filament 5 Resources, Transactional Copy Service, Policies & Idempotent Seeder:**
  1. **`EmployeeTypeResource` (`ms-jenispeg`, sort 1):** `FiltersLayout::AboveContent` `Jenis Jabatan` `SelectFilter` (`'lecturer'` default), `Kode` & `Nama Jenis Pegawai` columns, and modal CRUD.
  2. **`RankGradeResource` (`ms-golpangkat`, sort 2):** Default sort `sort_order` asc then `rank_code` asc, `Pangkat` & `Nama Golongan` columns, and modal CRUD with auto-incrementing optional `Urutan`.
  3. **`FunctionalPositionResource` (`ms-jabfung`, sort 3):** `FiltersLayout::AboveContent` dynamic `Jabatan Akademik` `SelectFilter` (`employeeType`), `Jabatan Akademik`, `Kode`, `Nama Jabatan Fungsional`, `SKS Maksimal` columns, and modal CRUD.
  4. **`StructuralPositionResource` (`ms-jabstruktural`, sort 4):** Native drag-and-drop `->reorderable('sort_order')`, default sort `sort_order` asc then `code` asc, searchable `Kode`, visually indented `Nama Jabatan Struktural` (`indented_name`), and `Parent Jabatan`, modal CRUD excluding self/descendants on edit, plus row action **`+ Sub-Jabatan`** (`addChild`, success color) creating child rows with `parent_id` pre-set.
  5. **`LecturerPredicateResource` (`ms-predikatdosen`, sort 5):** Nav label `Predikat Pegawai` / page title `Predikat Dosen`, `FiltersLayout::AboveContent` `Periode` `SelectFilter` defaulting to active/latest period, modal CRUD (`max_score` validated `gte:min_score`, period-scoped unique `code`), and amber/warning header action **`Salin Data`** (`LecturerPredicateCopyService::copyPeriod`) copying predicates transactionally via `updateOrCreate` with warning notification when the source period has zero rows.
  6. **`HonorTypeResource` (`ms-honor`, sort 6):** `Kode Honor` & `Nama Honor` columns and modal CRUD.
  7. **`HonorRateResource` (`list-honortarif`, sort 7):** `Daftar Tarif Honor` list table with 2-column `FiltersLayout::AboveContent` filters (`Jenis Honor`, `Jenis Pegawai`, `Jabatan Fungsional`, `Jabatan Struktural`, `Pendidikan Terakhir`), formatted right-aligned `Nominal Tarif` (`20.000,00`), row `ViewAction`/`DeleteAction`, bulk `Hapus`, and dedicated 2-column `Detail Tarif Honor` Create/View/Edit pages (`Kembali ke Daftar`, `Simpan`, `Edit`) enforcing NULL-aware 5-FK duplicate combination validation.
  8. **`EmployeeActiveStatusResource` (`ms-statusaktif`, sort 8):** Ascending `code` sort, modal CRUD (`Kode`, `Nama Status Aktif`, `Status Keluar` boolean `IconColumn`/`Checkbox`), hiding both `EditAction` and `DeleteAction` (and disabling bulk selection/deletion) for `is_system = true` rows (`AA`, `TA`).
  - **`EmployeeReferenceSeeder` (wired into `DatabaseSeeder`):** Idempotently seeds 3 lecturer employee types (`DLB`, `P1`, `UNUKB`), 14 rank grades (`I A`–`IV B`), 10 hierarchical structural positions (`1`–`7.1`), 3 honorarium types (`PRAKTIKUM`, `SKS`, `TRANSPORT`), 2 default `SKS` honorarium rates (`DLB` `20000.00`, `UNUKB` `25000.00`), and 15 employee active statuses (`AA`–`TB`, with `AA` and `TA` flagged `is_system = true`), leaving `ref_functional_positions` and `ref_lecturer_predicates` empty, backed by dedicated `Ref*Policy` classes, `RoleAndPermissionSeeder` grants, and bilingual `lang/id/academic.php` + `lang/en/academic.php` labels.
