# SIAKAD Core — Panduan & Prompt Eksekusi Bertahap (Stage 1–6)

Dokumen ini berisi rangkaian prompt siap pakai untuk membangun **SIAKAD Core** secara bertahap. Setiap prompt mengacu langsung pada **`docs/SIAKAD_CORE_BLUEPRINT.md`** (v1.1) sebagai *Single Source of Truth*.

## Aturan Pemakaian

1. Simpan kedua file (`SIAKAD_CORE_BLUEPRINT.md` dan `SIAKAD_CORE_STAGE_PROMPTS.md`) di folder `docs/` pada repositori proyek.
2. Eksekusi **hanya satu stage per sesi/cabang git** (misal `feat/stage-1-foundation-gate`). Jangan melompat ke stage berikutnya sebelum seluruh *checklist deliverable* dan *Feature/Unit Test* pada stage berjalan lulus 100% (`php artisan test`).
3. Selalu lampirkan atau referensikan `docs/SIAKAD_CORE_BLUEPRINT.md` setiap kali memulai prompt baru.

---

## STAGE 1: Foundation, 4 Panel Filament 5, Bilingual, Gate & Region/Feeder References

### Prompt Eksekusi Stage 1

```
Bacalah dokumen `docs/SIAKAD_CORE_BLUEPRINT.md` secara menyeluruh sebagai acuan tunggal. Kita mulai mengerjakan **Stage 1: Foundation, Multi-Panel Filament 5, Bilingual, Gate Module, Settings, dan Master Referensi (`ref_regions` & `ref_feeder_items`)**.

Batasan ketat:
- Hanya kerjakan ruang lingkup Stage 1. Jangan membuat tabel atau Resource untuk Admission, Finance, Academic, atau Sync Batch dulu.
- Konfigurasi database wajib menggunakan **MySQL** (`DB_CONNECTION=mysql`), bukan SQLite, dan siapkan konfigurasi database MySQL terpisah di `phpunit.xml` untuk pengujian otomatis.
- Patuhi seluruh Engineering Rules di Blueprint: **100% penamaan class, method/function, variabel, route, tabel, kolom, dan komentar wajib dalam Bahasa Inggris** (`/** ... */` di PHP, `<!-- ... -->` di Blade), TANPA blok `@php` di template Blade, dan maksimalkan komponen bawaan Filament 5.
- Seluruh teks UI wajib menggunakan translation keys (`lang/id` sebagai default utama dan `lang/en` sebagai opsi) dengan Language Switcher di seluruh panel.

Tugas yang harus diselesaikan di Stage 1:
1. Setup & instalasi paket inti: Filament 5, `spatie/laravel-permission`, `bezhansalleh/filament-shield`, `spatie/laravel-activitylog`, `spatie/laravel-settings`, `stechstudio/filament-impersonate`, dan `midtrans/midtrans-php`. Konfigurasikan nama tabel Spatie agar memakai prefix `gate_` (`gate_roles`, `gate_permissions`, `gate_activity_logs`, `gate_settings`, dst.).
2. Bangun arsitektur **4 Panel Filament 5**:
   - `/admin` (`AdminPanelProvider`)
   - `/lecturer` (`LecturerPanelProvider`)
   - `/student` (`StudentPanelProvider`)
   - `/admission` (`AdmissionPanelProvider`)
   Pasang Language Switcher (`id`/`en`) dan middleware locale yang konsisten pada keempat panel.
3. Bangun **Modul Gate (`gate_`)**:
   - Migrasi & Model: `gate_users` (kolom `username` unik, `locale`, `is_active`, polymorphic `profileable`), `gate_user_unit_scopes`, dan `gate_academic_periods`.
   - Filament Resource di `/admin`: `UserResource` (multi-role, pengaturan Unit Scope, dan aksi Impersonate), `RoleResource` (Shield), `ActivityLogResource` (read-only dengan filter model & user), dan `AcademicPeriodResource` (aksi aktivasi periode agar hanya 1 periode aktif dalam satu waktu).
   - Trait / Global Scope helper (`HasUnitScope`) yang siap dipakai ulang oleh model modul Academic/Admission pada stage selanjutnya.
4. Bangun **4 Settings Class** (Spatie Laravel Settings) beserta halaman pengaturannya di `/admin`:
   - `CampusSettings`, `AcademicSettings`, `PaymentSettings` (termasuk toggle `charge_admin_fee_to_student` dan enkripsi Server Key Midtrans), dan `FeederSettings` (enkripsi password Neo Feeder).
   - Tambahkan `database/seeders/MidtransCredentialSeeder.php` dan `database/seeders/NeoFeederCredentialSeeder.php` ke `.gitignore`, lalu buat versi `.example`-nya tanpa rahasia.
5. Bangun **Modul Referensi (`ref_`)**:
   - Migrasi, Model, dan Resource read-only untuk **`ref_regions`** (`feeder_code`, `parent_code`, `name`, `level` 1=Province / 2=City / 3=District) dan **`ref_feeder_items`** (`religion`, `registration_type`, `financing`, `exit_type`).
   - Buat endpoint API internal ter-cache **`GET /api/v1/regions`** (filter `level` dan `parent_code`) agar mendukung cascading dropdown secara cepat.
   - Buat seeder snapshot PDDikti untuk `ref_regions` (minimal beberapa provinsi, kab/kota, dan kecamatan contoh) serta `ref_feeder_items` (`1`=Mandiri, `2`=Beasiswa Tidak Penuh, `3`=Beasiswa Penuh, agama, jenis pendaftaran).
6. Tulis **Feature & Unit Tests** wajib dan jalankan `php artisan test` hingga seluruh test hijau.
```

### Checklist Deliverable & Test Wajib Stage 1
* [ ] 4 Panel Filament (`/admin`, `/lecturer`, `/student`, `/admission`) dapat diakses sesuai guard/role dan memiliki *Language Switcher* `ID`/`EN`.
* [ ] Seluruh nama class, function, tabel, dan kolom 100% Bahasa Inggris.
* [ ] *Audit log* otomatis mencatat perubahan pada user, periode akademik, dan settings.
* [ ] **Test Wajib Lulus:**
  * `AcademicPeriodTest`: mengaktifkan 1 periode otomatis menonaktifkan periode lain.
  * `UnitScopeTest`: user dengan *scope* Prodi A tidak dapat mengakses data milik Prodi B.
  * `SettingsEncryptionTest`: Midtrans Server Key dan password Neo Feeder tersimpan terenkripsi di database dan dapat didekripsi via Settings class.
  * `RegionApiAndHierarchyTest`: `GET /api/v1/regions` mengembalikan hierarki Province → City → District dengan benar dan ter-cache.
  * `LocaleSwitcherTest`: perpindahan bahasa `id` ↔ `en` mengubah label terjemahan secara konsisten.

---

## STAGE 2: Admission Dasar, Cascading Region, Midtrans Snap & Alur 2 Tahap SEVIMA

### Prompt Eksekusi Stage 2

```
Lanjutkan pengembangan **SIAKAD Core** ke **Stage 2: Admission Dasar (`admission_`), Cascading Region Selector berbasis `ref_regions`, Midtrans Snap PMB/Daftar Ulang, dan Alur 2 Tahap SEVIMA (`Generate Student Number` → `Enroll Student` + `Cancel Enrollment`)** dengan tetap mengacu penuh pada `docs/SIAKAD_CORE_BLUEPRINT.md`.

Tugas yang harus diselesaikan di Stage 2:
1. Buat tabel master minimum yang dibutuhkan agar relasi Admission dan Enrollment valid: `academic_faculties`, `academic_study_programs`, `academic_curriculums`, `academic_study_program_settings` (berisi `default_new_student_curriculum_id` per prodi & periode), dan `academic_students` (dengan seluruh kolom standar Neo Feeder dalam Bahasa Inggris + `feeder_student_id` & `feeder_registration_id`).
2. Buat tabel dasar keuangan untuk transaksi Admission yang kompatibel dengan Stage 3: `finance_fee_types`, `finance_scholarships`, `finance_invoices`, dan `finance_payments`.
3. Bangun migrasi, Model, dan Policy untuk **Modul Admission (`admission_`)**: `admission_periods`, `admission_tracks`, `admission_student_number_rules`, `admission_document_types`, `admission_applicants`, dan `admission_applicant_documents`.
4. Bangun **Portal Pendaftar (`/admission`)**:
   - Registrasi akun pendaftar baru (`role: applicant`).
   - Form wizard biodata lengkap (validasi `national_id_number` 16 digit, `mother_name`, pilihan prodi 1 & 2).
   - **Cascading Dependent Select** untuk alamat menggunakan `ref_regions` (`province_code` → `city_code` → `district_code`) dengan Filament `live()` & `searchable()` sehingga user tidak mengetik manual, sementara `sub_district`, `rt`, `rw`, dan `street_address` tetap input teks.
   - Unggah berkas pendaftaran & daftar ulang, tombol **Finalize Data**, tampilan status seleksi, dan tombol bayar tagihan PMB/Daftar Ulang via **Midtrans Snap** (atau unggah bukti transfer manual).
5. Bangun **Service Classes** (100% English):
   - `MidtransSnapService` (membuat Snap token, menghitung `admin_fee` berdasarkan toggle `PaymentSettings::charge_admin_fee_to_student`, dan menangani webhook `/api/webhooks/midtrans` dengan verifikasi SHA512 signature & idempotency).
   - `ApplicantReregistrationService` (otomatis mengevaluasi & menandai `is_reregistered = true` saat tagihan daftar ulang `paid`/`waived` dan semua berkas daftar ulang `verified`).
   - `StudentNumberGeneratorService` (aksi **Generate Student Number** satuan/kolektif dengan `lockForUpdate()`, memvalidasi 4 prasyarat: status `passed`, `is_reregistered = true`, aturan prefix NIM tersedia, belum punya NIM; hasil tetap berstatus Draft di `admission_applicants`, disertai aksi **Cancel Student Number**).
   - `StudentEnrollmentService` (aksi **Enroll Student** dalam `DB::transaction`: validasi `academic_study_program_settings` memiliki kurikulum default, validasi `gate_users.username` tidak bentrok dengan `student_number`, buat `academic_students`, buat akun `gate_users` dengan username=`student_number` & password awal `YYYYMMDD`, tautkan `finance_invoices` pendaftar ke `student_id`, ubah status pendaftar ke `enrolled`; serta aksi **Cancel Enrollment** yang hanya diizinkan jika belum ada transaksi akademik/feeder).
6. Bangun Resource & Bulk Actions di panel `/admin` untuk pengelolaan Admission lengkap dengan terjemahan `lang/id` & `lang/en`.
7. Buat seeder data contoh (fakultas, prodi, kurikulum, setting prodi, jalur reguler/beasiswa/KIP-K, pendaftar) dan tulis seluruh **Feature & Unit Tests** wajib.
```

### Checklist Deliverable & Test Wajib Stage 2
* [ ] Portal `/admission` berjalan penuh tanpa blok `@php` di Blade dengan *cascading region* berbasis `ref_regions`.
* [ ] Alur 2 tahap `Generate Student Number` (Draft di Admission) dan `Enroll Student` (Posting ke `academic_students` & `gate_users`) terpisah tegas dengan validasi ketat.
* [ ] **Test Wajib Lulus:**
  * `MidtransWebhookAdmissionTest`: verifikasi signature valid/invalid, idempotency webhook ganda, toggle pass-on fee aktif vs nonaktif.
  * `StudentNumberGeneratorTest`: menolak jika belum lunas/berkas belum valid/prefix kosong; menghasilkan nomor urut bebas bentrok.
  * `StudentEnrollmentTest`: menolak jika kurikulum prodi belum diatur; menolak jika username NIM sudah dipakai di `gate_users`; sukses memindahkan data + menautkan invoice + membuat akun password `YYYYMMDD`.
  * `CancelEnrollmentTest`: sukses membatalkan enrollment mahasiswa baru; menolak pembatalan jika `feeder_student_id` sudah terisi atau memiliki transaksi akademik.

---

## STAGE 3: Finance, Beasiswa/KIP-K, Split Termin & Auto-Blocking

### Prompt Eksekusi Stage 3

```
Lanjutkan pengembangan **SIAKAD Core** ke **Stage 3: Modul Finance (`finance_`), Beasiswa & KIP-K Terstruktur, Cicilan Split Invoice/Termin, Midtrans Snap UKT, Verifikasi Manual, dan Auto-Blocking Engine** berdasarkan `docs/SIAKAD_CORE_BLUEPRINT.md`.

Tugas yang harus diselesaikan di Stage 3:
1. Lengkapi migrasi & Model Finance: `finance_fee_schedules` dan `finance_student_scholarships` (dengan relasi ke `finance_scholarships` yang menyimpan `feeder_financing_code`: 1/2/3).
2. Bangun **Service Classes Finance** (100% English):
   - `MassInvoiceGeneratorService`: men-generate tagihan UKT/SPP massal per periode/prodi/angkatan secara idempotent (tidak membuat tagihan ganda untuk komponen & periode yang sama). Otomatis memeriksa `finance_student_scholarships` aktif: menghitung `discount_amount` (persentase/nominal), `net_amount`, menyinkronkan `academic_students.feeder_financing_code`, dan langsung menandai tagihan `waived` jika `net_amount == 0` (KIP-K / Beasiswa 100%).
   - `InvoiceSplitService`: memecah 1 tagihan `unpaid` menjadi $N$ invoice termin (`parent_invoice_id`, `installment_number`, `due_date`, dan `blocking_stage` spesifik per termin seperti Termin 1 = `study_plan`, Termin 2 = `final_exam`). Wajib memvalidasi jumlah nominal semua termin sama persis dengan `net_amount` induk, lalu mengubah status induk menjadi `split`.
   - `ManualPaymentVerificationService`: alur unggah bukti transfer manual oleh mahasiswa/pendaftar serta aksi *Approve* / *Reject* oleh Admin Keuangan (tercatat di `gate_activity_logs`).
   - `FinancialClearanceService`: mengevaluasi apakah mahasiswa lolos *blocking* untuk tahap tertentu (`reregistration`, `study_plan`, `midterm_exam`, `final_exam`, `graduation`) berdasarkan tagihan `unpaid` yang relevan dan saklar pada `AcademicSettings`.
3. Perluas `MidtransSnapService` agar mendukung pembayaran tagihan UKT dan *invoice* termin di panel `/student` menggunakan komponen Filament 5 (tanpa `@php` di Blade).
4. Bangun Filament Resources di `/admin` (Fee Types, Fee Schedules, Scholarships, Student Scholarships, Invoices dengan aksi Generate Massal & Split Termin, serta Manual Payment Verifications) dan halaman Keuangan di `/student`.
5. Pastikan seluruh label & notifikasi tersedia di `lang/id` dan `lang/en`, lalu tulis & jalankan seluruh **Feature & Unit Tests** wajib.
```

### Checklist Deliverable & Test Wajib Stage 3
* [ ] Generate tagihan massal otomatis menerapkan KIP-K (100% → `waived`) dan Beasiswa Parsial, serta memperbarui `feeder_financing_code`.
* [ ] Fitur *Split Invoice* / Termin berjalan rapi dan tiap termin dapat dibayar mandiri via Midtrans Snap atau transfer manual.
* [ ] **Test Wajib Lulus:**
  * `MassInvoiceGenerationTest`: idempotency generate ulang, kalkulasi beasiswa parsial (persen & nominal), KIP-K 100% auto-`waived` + `feeder_financing_code = 3`.
  * `InvoiceSplitInstallmentTest`: menolak split jika total termin tidak cocok; menandai induk `split`; Termin 1 `paid` membuka `study_plan` sementara Termin 2 `unpaid` tetap memblokir `final_exam`.
  * `FinancialClearanceTest`: perilaku *auto-blocking* saat saklar di `AcademicSettings` aktif vs nonaktif, serta efek webhook Midtrans `settlement` dan verifikasi manual.

---

## STAGE 4: Academic Core, Study Plan (KRS), Attendance, Grading, Course Evaluation (EDOM) & AKM

### Prompt Eksekusi Stage 4

```
Lanjutkan pengembangan **SIAKAD Core** ke **Stage 4: Modul Academic Core (`academic_`), Study Plan (KRS) & Perwalian, Presensi & BAP, Penilaian, Course Evaluation (EDOM) Ringkas, KHS, Transkrip, dan Kalkulasi AKM** sesuai `docs/SIAKAD_CORE_BLUEPRINT.md`.

Tugas yang harus diselesaikan di Stage 4:
1. Bangun migrasi & Model Academic lengkap: `academic_courses`, `academic_curriculum_courses`, `academic_course_prerequisites`, `academic_lecturers`, `academic_rooms`, `academic_course_classes`, `academic_class_lecturers`, `academic_study_plans`, `academic_study_plan_items`, `academic_class_meetings`, `academic_attendances`, `academic_grade_scales`, `academic_credit_rules`, `academic_student_activities` (AKM), `academic_evaluation_questions`, dan `academic_evaluation_responses`.
2. Bangun **Service Classes Academic** (100% English):
   - `StudyPlanValidationService`: validasi berantai (jendela tanggal KRS aktif, lolos `FinancialClearanceService::check($student, 'study_plan')`, kapasitas kelas, deteksi bentrok hari & jam, kelulusan mata kuliah prasyarat, serta batas maksimal SKS dari `academic_credit_rules` berdasarkan IPS semester lalu atau paket kurikulum semester 1).
   - `GradeCalculationService`: menghitung nilai angka dari bobot kelas (validasi total bobot = 100%), memetakan huruf mutu & bobot dari `academic_grade_scales`, menghitung `semester_gpa` (IPS), menghitung `cumulative_gpa` (IPK, mematuhi kebijakan `best` vs `latest` di `AcademicSettings`), dan memutakhirkan `academic_student_activities` (AKM).
   - `CourseEvaluationGateService`: memeriksa apakah seluruh kelas yang diambil mahasiswa pada suatu periode telah memiliki `academic_evaluation_responses` jika `AcademicSettings::require_evaluation_for_grade_report` aktif.
   - `AttendanceSummaryService`: menghitung persentase kehadiran mahasiswa per kelas terhadap ambang `AcademicSettings::min_attendance_percentage` untuk kelayakan Kartu Ujian.
3. Bangun antarmuka lintas 3 panel (semua bilingual `id`/`en`, tanpa `@php` di Blade, menerapkan `HasUnitScope` di `/admin`, dan *cascading region* pada form edit profil mahasiswa):
   - `/admin`: Master Faculties, Study Programs, Curriculums, Courses & Prerequisites, Lecturers, Rooms, Course Classes & Schedules, Grade Scales, Credit Rules, Evaluation Questions, Student Activities (AKM), dan Monitoring Study Plans/Grades.
   - `/lecturer`: Teaching Schedule, Class Meetings/BAP & Bulk Attendance, Grade Input & Locking, serta Academic Advising (Approve/Reject Study Plans).
   - `/student`: Study Plan (KRS) submission, Schedule & Attendance Summary, Course Evaluation (EDOM — Likert 1–5), Grade Report / KHS (terkunci otomatis oleh `CourseEvaluationGateService` bila belum mengisi EDOM), dan Transcript.
4. Tulis dan jalankan seluruh **Feature & Unit Tests** wajib hingga lulus 100%.
```

### Checklist Deliverable & Test Wajib Stage 4
* [ ] Alur 1 semester penuh berjalan end-to-end: Jadwal → KRS + ACC PA → Presensi/BAP → Input Nilai → EDOM → KHS & Transkrip → AKM.
* [ ] *Unit Scope* aktif membatasi Operator Prodi di `/admin`.
* [ ] **Test Wajib Lulus:**
  * `StudyPlanValidationTest`: menolak KRS jika ada tunggakan tahap `study_plan`, bentrok jadwal, prasyarat belum lulus, kelas penuh, atau SKS melebihi batas IPS.
  * `GradeAndGpaCalculationTest`: akurasi hitung nilai angka, konversi skala huruf, IPS, IPK (termasuk skenario mengulang mata kuliah untuk mode `best` dan `latest`), serta konsistensi AKM.
  * `CourseEvaluationGateTest`: KHS terblokir sebelum semua kelas pada periode terkait diisi EDOM, dan langsung terbuka setelah seluruh EDOM terkirim (atau jika saklar setting dimatikan).
  * `AttendanceEligibilityTest`: deteksi kelayakan ujian berdasarkan ambang persentase kehadiran.

---

## STAGE 5: Profeeder Bridge, Payload Mappers & Pre-Flight Check Engine

### Prompt Eksekusi Stage 5

```
Lanjutkan pengembangan **SIAKAD Core** ke **Stage 5: Profeeder Bridge, Payload Mappers & Pre-Flight Check Engine (`feeder_`)** sesuai spesifikasi Bagian 5 dan Bagian 8 pada `docs/SIAKAD_CORE_BLUEPRINT.md`.

Tugas yang harus diselesaikan di Stage 5:
1. Bangun migrasi & Model `feeder_sync_batches` dan `feeder_sync_logs`.
2. Bangun **`NeoFeederClient`** (`app/Services/Feeder/NeoFeederClient.php`) dan **Payload Mappers** (`app/Services/Feeder/Mappers/*`):
   - `NeoFeederClient` memanggil endpoint Web Service Neo Feeder (`sandbox2.php` / `live2.php` dari `FeederSettings`) via Laravel `Http` client, mendukung `GetToken` (caching + auto-refresh), `ListFungsi`, `GetDictionary`, dan `call(string $action, array $params)`.
   - Isolasikan seluruh *key* JSON berbahasa Indonesia milik PDDikti (`nama_mahasiswa`, `id_wilayah`, `id_registrasi_mahasiswa`, `id_pembiayaan`, dll.) **hanya di dalam class Payload Mapper/DTO**.
3. Bangun **`FeederPreFlightService`**:
   - Menjalankan seluruh aturan validasi pra-kirim pada Bagian 8 Blueprint untuk 7 entitas (Student Biodata, Registration/NIM, Curriculum & Courses, Classes & Teaching Lecturers, Study Plan Participants, Course Grades, dan AKM).
   - Mengembalikan laporan terstruktur (`ready_count`, `blocked_count`, daftar item bermasalah lengkap dengan *translation key* alasan serta tautan langsung ke halaman edit data terkait).
4. Bangun **`FeederErrorTranslator`**:
   - Memetakan kode error dan pola pesan umum Neo Feeder ke pesan solusi yang manusiawi pada `lang/id/feeder_errors.php` dan `lang/en/feeder_errors.php`.
5. Bangun **Pull & Push Sync Jobs** menggunakan **Laravel Queue (`Bus::batch`)**:
   - **Pull Sync:** Tarik Referensi Nasional ke `ref_regions` (`GetWilayah`) dan `ref_feeder_items` (`GetAgama`, `GetJenisPendaftaran`, `GetPembiayaan`, `GetProdi`, `GetSemester`) serta fitur **Pull & Match UUID** (*Initial Onboarding Pull*) untuk menyambungkan mahasiswa/dosen yang sudah ada di Neo Feeder tanpa duplikasi.
   - **Push Sync:** Job per entitas yang berjalan berurutan sesuai dependensi Neo Feeder (Urutan 1–7), menyimpan `feeder_id` & `feeder_synced_at` saat sukses, dan mencatat detail kegagalan + pesan terjemahan di `feeder_sync_logs` tanpa menghentikan item lain dalam batch.
6. Bangun **Dashboard Profeeder di Panel `/admin`**:
   - Tombol Test Connection & Check `GetDictionary`.
   - Ringkasan status sinkronisasi per periode dan per entitas (`Not Synced`, `Ready`, `Pre-Flight Blocked`, `Synced`, `Failed`).
   - Aksi jalankan Pre-Flight Check, Push Batch ke Queue, Retry hanya item yang gagal, dan lihat detail log error.
7. Tulis **Feature & Unit Tests** menggunakan `Http::fake()` dan pastikan seluruh test lulus.
```

### Checklist Deliverable & Test Wajib Stage 5
* [ ] *Key* JSON berbahasa Indonesia PDDikti terisolasi sepenuhnya di dalam `App\Services\Feeder\Mappers\*`.
* [ ] `Pre-Flight Check` mencegah pengiriman data cacat (NIK != 16 digit, `district_code` tidak valid di `ref_regions`, dosen tanpa penugasan, KRS belum ACC, dll.).
* [ ] *Push Sync* berjalan *asynchronous* lewat `Bus::batch` dan kegagalan 1 record tidak membatalkan batch.
* [ ] **Test Wajib Lulus:**
  * `NeoFeederClientTest`: caching token, auto-refresh saat error token expired, pemetaan endpoint sandbox vs live.
  * `FeederPreFlightCheckTest`: memverifikasi setiap aturan blocker di urutan 1–7 menangkap data tidak valid dan meloloskan data valid.
  * `FeederPushBatchTest`: simulasi `Http::fake()` untuk skenario sukses simpan UUID `feeder_id`, skenario gagal parsial mencatat `feeder_sync_logs` dengan pesan terjemahan `FeederErrorTranslator`, dan aksi retry item gagal.
  * `FeederPullMatchingTest`: sinkronisasi `GetWilayah` ke `ref_regions` dan pencocokan UUID mahasiswa yang sudah ada di Neo Feeder berdasarkan `student_number` tanpa menduplikasi data lokal.

---

## STAGE 6: Final Project, Graduation, Push Kelulusan, PDF & Hardening

### Prompt Eksekusi Stage 6

```
Lanjutkan pengembangan **SIAKAD Core** ke tahap akhir Fase 1 — **Stage 6: Final Project Ringkas, Graduation (Yudisium & Kelulusan/DO), Push `InsertMahasiswaLulusDO`, Cetak Dokumen PDF, serta Full-Cycle Integration Tests** sesuai `docs/SIAKAD_CORE_BLUEPRINT.md`.

Tugas yang harus diselesaikan di Stage 6:
1. Bangun migrasi & Model untuk **Final Project & Graduation**: `academic_final_projects`, `academic_final_project_logs`, dan `academic_graduations`.
2. Bangun **Service Classes** (100% English):
   - `GraduationEligibilityService`: memvalidasi syarat kelulusan mahasiswa (total SKS lulus $\ge$ `min_graduation_credits`, IPK $\ge$ `min_graduation_gpa`, status `FinalProject` adalah `passed`, lolos `FinancialClearanceService::check($student, 'graduation')`, serta status centang manual `library_cleared`).
   - `GraduationFinalizationService`: menetapkan status mahasiswa pada `academic_students` (`graduated`/`dropped_out`/`withdrawn`) secara transaksional beserta pencatatan `decree_number`, `decree_date`, dan `national_diploma_number` (PISN).
3. Lengkapi **Profeeder Bridge (Urutan 8)**:
   - Tambahkan aturan Pre-Flight Check untuk **Graduation / Drop Out** (seluruh AKM sebelumnya tersinkron; `decree_number`, `decree_date`, & `national_diploma_number` terisi untuk status `graduated`).
   - Tambahkan Payload Mapper & Queue Job push `InsertMahasiswaLulusDO` ke Dashboard Profeeder.
4. Bangun antarmuka lintas panel (bilingual `id`/`en`, tanpa `@php` di Blade):
   - `/student`: Pengajuan Judul TA, riwayat bimbingan, pengajuan Yudisium (menampilkan checklist syarat otomatis).
   - `/lecturer`: Verifikasi log bimbingan TA dan input nilai sidang.
   - `/admin`: Manajemen Final Projects (plotting pembimbing/penguji), Verifikasi Yudisium (termasuk centang `library_cleared`), Penetapan Kelulusan/DO & PISN.
5. Bangun **Modul Cetak Dokumen PDF** (`barryvdh/laravel-dompdf`, template Blade bersih tanpa `@php`, menggunakan kop & pejabat penandatangan dari `CampusSettings`, mendukung bahasa aktif `id`/`en`):
   - Study Plan Card / Kartu KRS (hanya bisa dicetak jika status `approved`).
   - Exam Card / Kartu Ujian UTS & UAS (hanya bisa dicetak jika lolos *blocking* keuangan & ambang kehadiran).
   - Grade Report / KHS (hanya bisa dicetak jika lolos `CourseEvaluationGateService`).
   - Academic Transcript (Sementara/Akhir).
   - Payment Receipt / Kwitansi Pembayaran (`paid`/`waived`).
6. Bangun **`FullCycleAcademicDemoSeeder`** yang menyimulasikan 1 siklus kampus utuh (Gate → Admission + Cascading Region → Midtrans/Beasiswa/Termin → Enrollment → Study Plan/Grades/EDOM → Final Project/Graduation) serta audit menyeluruh untuk memastikan 100% kode/tabel berbahasa Inggris, tidak ada `@php` di Blade, tidak ada hardcoded string UI, dan seluruh test suite dari Stage 1 sampai Stage 6 lulus 100%.
```

### Checklist Deliverable & Test Wajib Stage 6
* [ ] Alur Final Project, Graduation (Yudisium & Kelulusan/DO), dan Push `InsertMahasiswaLulusDO` berfungsi penuh.
* [ ] Seluruh 5 dokumen PDF dapat diunduh dengan kop dinamis dari `CampusSettings` dan tunduk pada aturan gerbang masing-masing.
* [ ] **Test Wajib Lulus:**
  * `GraduationEligibilityTest`: menolak yudisium jika SKS/IPK kurang, TA belum lulus, keuangan belum lunas, atau `library_cleared` belum dicentang.
  * `FeederGraduationSyncTest`: Pre-Flight Check menolak jika AKM belum sinkron atau `national_diploma_number` kosong, dan sukses mengirim `InsertMahasiswaLulusDO` via `Http::fake()`.
  * `PdfDocumentAccessTest`: verifikasi otorisasi & gerbang akses cetak PDF (KRS belum ACC ditolak, KHS sebelum EDOM ditolak, Kartu Ujian di bawah ambang presensi/tunggakan ditolak, dokumen valid menghasilkan respons `application/pdf`).
  * **Full Suite Check:** Menjalankan `php artisan test` untuk seluruh test Stage 1–6 tanpa ada satu pun *failure* atau *skipped test*.