<?php

namespace Database\Seeders;

use App\Models\Gate\SystemSetting;
use App\Services\Gate\SystemSettingService;
use App\Settings\CampusSettings;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Idempotent seeder populating SEVIMA-aligned key-value rows across all 7 system_settings groups
 * and syncing legacy CampusSettings / IntegrationSettings / FinanceSettings values.
 */
class SystemSettingSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $rootUnitCode = $this->resolveRootUnitCode();
        $defaultUniversityName = $this->resolveDefaultUniversityName();

        $definitions = $this->buildSettingDefinitions($rootUnitCode, $defaultUniversityName);

        SystemSetting::withoutEvents(static function () use ($definitions): void {
            DB::transaction(static function () use ($definitions): void {
                $existingByKey = SystemSetting::query()->get()->keyBy('key');

                foreach ($definitions as $group => $items) {
                    foreach ($items as $index => $item) {
                        $key = (string) $item['key'];
                        $isEncrypted = (bool) ($item['is_encrypted'] ?? false);
                        $defaultValue = $item['value'] ?? null;

                        $existing = $existingByKey->get($key);

                        if ($existing instanceof SystemSetting) {
                            $existing->forceFill([
                                'group' => $group,
                                'name' => (string) $item['name'],
                                'input_type' => (string) ($item['input_type'] ?? SystemSetting::INPUT_TEXT),
                                'options' => $item['options'] ?? null,
                                'is_encrypted' => $isEncrypted,
                                'work_unit_code' => $item['work_unit_code'] ?? $existing->work_unit_code,
                                'sort_order' => $index + 1,
                            ])->save();

                            continue;
                        }

                        $storedValue = $defaultValue;

                        if ($isEncrypted && filled($defaultValue)) {
                            $storedValue = Crypt::encryptString((string) $defaultValue);
                        }

                        SystemSetting::query()->create([
                            'group' => $group,
                            'key' => $key,
                            'name' => (string) $item['name'],
                            'value' => $storedValue,
                            'input_type' => (string) ($item['input_type'] ?? SystemSetting::INPUT_TEXT),
                            'options' => $item['options'] ?? null,
                            'is_encrypted' => $isEncrypted,
                            'work_unit_code' => $item['work_unit_code'] ?? null,
                            'sort_order' => $index + 1,
                        ]);
                    }
                }
            });
        });

        $service = app(SystemSettingService::class);
        SystemSetting::withoutEvents(static fn () => $service->syncFromLegacySettings());
        $service->forgetAll();
    }

    /**
     * Resolve the institution root unit code from CampusSettings when available.
     */
    private function resolveRootUnitCode(): string
    {
        try {
            return (string) (app(CampusSettings::class)->institution_code ?: '001001');
        } catch (Throwable) {
            return '001001';
        }
    }

    /**
     * Resolve the institution name from CampusSettings when available.
     */
    private function resolveDefaultUniversityName(): string
    {
        try {
            return (string) (app(CampusSettings::class)->institution_name ?: 'SIAKAD Core University');
        } catch (Throwable) {
            return 'SIAKAD Core University';
        }
    }

    /**
     * Build the full catalog of SEVIMA application settings across all 7 tabs.
     *
     * @return array<string, list<array<string, mixed>>>
     */
    private function buildSettingDefinitions(string $rootUnitCode, string $universityName): array
    {
        $defaultLetterhead = sprintf(
            '<div style="text-align:center;"><h3><strong>%s</strong></h3><p>Jl. Pendidikan Tinggi No. 1, Indonesia &bull; Telp. (021) 555-0100 &bull; Email: info@siakad.test</p><hr /></div>',
            e($universityName),
        );

        return [
            SystemSetting::GROUP_UNIVERSITY => [
                [
                    'key' => 'report_header',
                    'name' => 'Kop Surat / Header Laporan Resmi',
                    'value' => $defaultLetterhead,
                    'input_type' => SystemSetting::INPUT_RICH_TEXT,
                ],
                [
                    'key' => 'university_name',
                    'name' => 'Nama Perguruan Tinggi',
                    'value' => $universityName,
                    'input_type' => SystemSetting::INPUT_TEXT,
                ],
                [
                    'key' => 'university_address',
                    'name' => 'Alamat Perguruan Tinggi',
                    'value' => null,
                    'input_type' => SystemSetting::INPUT_TEXT,
                ],
                [
                    'key' => 'university_city',
                    'name' => 'Kota Perguruan Tinggi',
                    'value' => 'Jakarta',
                    'input_type' => SystemSetting::INPUT_TEXT,
                ],
                [
                    'key' => 'university_email',
                    'name' => 'Email Resmi Perguruan Tinggi',
                    'value' => null,
                    'input_type' => SystemSetting::INPUT_TEXT,
                ],
                [
                    'key' => 'university_fax',
                    'name' => 'Nomor Fax Perguruan Tinggi',
                    'value' => null,
                    'input_type' => SystemSetting::INPUT_TEXT,
                ],
                [
                    'key' => 'university_logo',
                    'name' => 'Path / URL Logo Perguruan Tinggi',
                    'value' => null,
                    'input_type' => SystemSetting::INPUT_TEXT,
                ],
            ],

            SystemSetting::GROUP_SPMB => [
                [
                    'key' => 'fb_pixel',
                    'name' => 'Facebook Pixel ID',
                    'value' => null,
                    'input_type' => SystemSetting::INPUT_TEXT,
                ],
                [
                    'key' => 'set_required_npsn',
                    'name' => 'Wajib Mengisi NPSN Sekolah Asal',
                    'value' => '1',
                    'input_type' => SystemSetting::INPUT_BOOLEAN,
                ],
                [
                    'key' => 'spmb_bidikmisi',
                    'name' => 'Label Program Bidikmisi / KIP-Kuliah',
                    'value' => 'KIP-Kuliah',
                    'input_type' => SystemSetting::INPUT_TEXT,
                ],
                [
                    'key' => 'spmb_dashboard_jenis_riwayat',
                    'name' => 'Jenis Riwayat pada Dashboard SPMB',
                    'value' => 'all',
                    'input_type' => SystemSetting::INPUT_SELECT,
                    'options' => [
                        'all' => 'Semua Riwayat',
                        'payment' => 'Riwayat Pembayaran',
                        'selection' => 'Riwayat Seleksi',
                    ],
                ],
                [
                    'key' => 'spmb_fax',
                    'name' => 'Nomor Fax Layanan PMB',
                    'value' => null,
                    'input_type' => SystemSetting::INPUT_TEXT,
                ],
                [
                    'key' => 'spmbf_pengaturan_pemilihan_jalur',
                    'name' => 'Pengaturan Pemilihan Jalur Pendaftaran',
                    'value' => 'single',
                    'input_type' => SystemSetting::INPUT_SELECT,
                    'options' => [
                        'single' => 'Satu Jalur Aktif per Pendaftar',
                        'multiple' => 'Multi Jalur Aktif per Periode',
                    ],
                ],
                [
                    'key' => 'spmbf_pengaturan_pengisian_formulir',
                    'name' => 'Pengaturan Alur Pengisian Formulir PMB',
                    'value' => 'step_by_step',
                    'input_type' => SystemSetting::INPUT_SELECT,
                    'options' => [
                        'step_by_step' => 'Bertahap (Wizard)',
                        'single_page' => 'Satu Halaman Lengkap',
                    ],
                ],
                [
                    'key' => 'spmbf_tampilkan_alert_tgl_daftar_ulang',
                    'name' => 'Tampilkan Peringatan Tanggal Daftar Ulang',
                    'value' => '1',
                    'input_type' => SystemSetting::INPUT_BOOLEAN,
                ],
                [
                    'key' => 'spmbf_tampilkan_cetak_kartu_seleksi',
                    'name' => 'Tampilkan Tombol Cetak Kartu Seleksi',
                    'value' => '1',
                    'input_type' => SystemSetting::INPUT_BOOLEAN,
                ],
                [
                    'key' => 'spmbf_tampilkan_rep_loa',
                    'name' => 'Tampilkan Cetak Letter of Acceptance (LoA)',
                    'value' => '1',
                    'input_type' => SystemSetting::INPUT_BOOLEAN,
                ],
                [
                    'key' => 'spmbf_tampilkan_rep_pernyataan',
                    'name' => 'Tampilkan Cetak Surat Pernyataan',
                    'value' => '1',
                    'input_type' => SystemSetting::INPUT_BOOLEAN,
                ],
                [
                    'key' => 'spmbf_tampilkan_tgl_jatuhtempo',
                    'name' => 'Tampilkan Tanggal Jatuh Tempo Tagihan',
                    'value' => '1',
                    'input_type' => SystemSetting::INPUT_BOOLEAN,
                ],
                [
                    'key' => 'spmbf_tunda_kelulusan',
                    'name' => 'Tunda Pengumuman Kelulusan Pendaftar',
                    'value' => '0',
                    'input_type' => SystemSetting::INPUT_BOOLEAN,
                ],
                [
                    'key' => 'spmbf_widget_jalur_aktif',
                    'name' => 'Aktifkan Widget Jalur Pendaftaran Aktif',
                    'value' => '1',
                    'input_type' => SystemSetting::INPUT_BOOLEAN,
                ],
                [
                    'key' => 'spmbf_widget_jalur_embed_aktif',
                    'name' => 'Aktifkan Embed Widget Jalur Pendaftaran',
                    'value' => '0',
                    'input_type' => SystemSetting::INPUT_BOOLEAN,
                ],
                [
                    'key' => 'spmb_google_analytic_id',
                    'name' => 'Google Analytics ID Portal PMB',
                    'value' => null,
                    'input_type' => SystemSetting::INPUT_TEXT,
                ],
                [
                    'key' => 'spmb_home_title',
                    'name' => 'Judul Beranda Portal PMB',
                    'value' => 'Penerimaan Mahasiswa Baru',
                    'input_type' => SystemSetting::INPUT_TEXT,
                ],
                [
                    'key' => 'spmb_jam_layanan',
                    'name' => 'Jam Layanan Admisi PMB',
                    'value' => 'Senin - Jumat, 08:00 - 16:00 WIB',
                    'input_type' => SystemSetting::INPUT_TEXT,
                ],
                [
                    'key' => 'spmb_pengaturan_seleksi_berkas_administrasi',
                    'name' => 'Catatan Pengaturan Seleksi Berkas Administrasi',
                    'value' => 'Verifikasi kelengkapan dokumen wajib sebelum jadwal seleksi.',
                    'input_type' => SystemSetting::INPUT_TEXT,
                ],
                [
                    'key' => 'spmb_pengumuman_seleksi',
                    'name' => 'Informasi Pengumuman Hasil Seleksi',
                    'value' => 'Hasil seleksi diumumkan secara daring melalui portal pendaftar.',
                    'input_type' => SystemSetting::INPUT_TEXT,
                ],
                [
                    'key' => 'spmb_university_name_en',
                    'name' => 'Nama Perguruan Tinggi (Bahasa Inggris)',
                    'value' => 'SIAKAD Core University',
                    'input_type' => SystemSetting::INPUT_TEXT,
                ],
            ],

            SystemSetting::GROUP_PAGE => [
                [
                    'key' => 'favicon',
                    'name' => 'Favicon Aplikasi',
                    'value' => '/favicon.ico',
                    'input_type' => SystemSetting::INPUT_TEXT,
                    'work_unit_code' => $rootUnitCode,
                ],
                [
                    'key' => 'google_analytics',
                    'name' => 'Google Analytics Tracking ID',
                    'value' => null,
                    'input_type' => SystemSetting::INPUT_TEXT,
                    'work_unit_code' => $rootUnitCode,
                ],
                [
                    'key' => 'ipk_dashboard',
                    'name' => 'Tampilan Grafik IPK Dashboard',
                    'value' => '3.00',
                    'input_type' => SystemSetting::INPUT_TEXT,
                    'work_unit_code' => $rootUnitCode,
                ],
                [
                    'key' => 'meta_author',
                    'name' => 'Meta Author HTML',
                    'value' => $universityName,
                    'input_type' => SystemSetting::INPUT_TEXT,
                    'work_unit_code' => $rootUnitCode,
                ],
                [
                    'key' => 'meta_description',
                    'name' => 'Meta Description HTML',
                    'value' => 'Sistem Informasi Akademik Terpadu',
                    'input_type' => SystemSetting::INPUT_TEXT,
                    'work_unit_code' => $rootUnitCode,
                ],
                [
                    'key' => 'meta_keywords',
                    'name' => 'Meta Keywords HTML',
                    'value' => 'siakad, akademik, pmb, keuangan, pddikti',
                    'input_type' => SystemSetting::INPUT_TEXT,
                    'work_unit_code' => $rootUnitCode,
                ],
                [
                    'key' => 'page_background',
                    'name' => 'Gambar Latar Halaman Login',
                    'value' => null,
                    'input_type' => SystemSetting::INPUT_TEXT,
                    'work_unit_code' => $rootUnitCode,
                ],
                [
                    'key' => 'page_title',
                    'name' => 'Judul Halaman Aplikasi',
                    'value' => 'SIAKAD Core',
                    'input_type' => SystemSetting::INPUT_TEXT,
                    'work_unit_code' => $rootUnitCode,
                ],
                [
                    'key' => 'pmb_background',
                    'name' => 'Gambar Latar Portal PMB',
                    'value' => null,
                    'input_type' => SystemSetting::INPUT_TEXT,
                    'work_unit_code' => $rootUnitCode,
                ],
            ],

            SystemSetting::GROUP_EMAIL => [
                [
                    'key' => 'email_host',
                    'name' => 'SMTP Host',
                    'value' => 'smtp.mailtrap.io',
                    'input_type' => SystemSetting::INPUT_TEXT,
                ],
                [
                    'key' => 'email_port',
                    'name' => 'SMTP Port',
                    'value' => '587',
                    'input_type' => SystemSetting::INPUT_TEXT,
                ],
                [
                    'key' => 'email_secure',
                    'name' => 'Enkripsi SMTP (SSL / TLS)',
                    'value' => 'tls',
                    'input_type' => SystemSetting::INPUT_SELECT,
                    'options' => [
                        'ssl' => 'SSL',
                        'tls' => 'TLS',
                    ],
                ],
                [
                    'key' => 'email_username',
                    'name' => 'SMTP Username / Alamat Pengirim',
                    'value' => 'noreply@siakad.test',
                    'input_type' => SystemSetting::INPUT_TEXT,
                ],
                [
                    'key' => 'email_password',
                    'name' => 'SMTP Password (Terenkripsi)',
                    'value' => null,
                    'input_type' => SystemSetting::INPUT_SECRET,
                    'is_encrypted' => true,
                ],
                [
                    'key' => 'email_using_google_workspace_education',
                    'name' => 'Gunakan Google Workspace for Education',
                    'value' => '0',
                    'input_type' => SystemSetting::INPUT_BOOLEAN,
                ],
            ],

            SystemSetting::GROUP_APPLICATION => [
                [
                    'key' => 'alumni_can_login',
                    'name' => 'Izinkan Alumni Login ke Portal',
                    'value' => '0',
                    'input_type' => SystemSetting::INPUT_BOOLEAN,
                ],
                [
                    'key' => 'app_env',
                    'name' => 'Lingkungan Aplikasi',
                    'value' => 'production',
                    'input_type' => SystemSetting::INPUT_SELECT,
                    'options' => [
                        'production' => 'Production',
                        'staging' => 'Staging',
                        'development' => 'Development',
                    ],
                ],
                [
                    'key' => 'app_env_expired',
                    'name' => 'Batas Masa Berlaku Environment',
                    'value' => null,
                    'input_type' => SystemSetting::INPUT_TEXT,
                ],
                [
                    'key' => 'app_language',
                    'name' => 'Bahasa Bawaan Aplikasi',
                    'value' => 'id',
                    'input_type' => SystemSetting::INPUT_SELECT,
                    'options' => [
                        'id' => 'Bahasa Indonesia',
                        'en' => 'English',
                    ],
                ],
                [
                    'key' => 'app_name',
                    'name' => 'Nama Aplikasi',
                    'value' => 'SIAKAD Core',
                    'input_type' => SystemSetting::INPUT_TEXT,
                ],
                [
                    'key' => 'app_version',
                    'name' => 'Versi Aplikasi',
                    'value' => '1.0.0',
                    'input_type' => SystemSetting::INPUT_TEXT,
                ],
                [
                    'key' => 'auto_gentagihan_kelulusan',
                    'name' => 'Generate Tagihan Otomatis Saat Kelulusan PMB',
                    'value' => '1',
                    'input_type' => SystemSetting::INPUT_BOOLEAN,
                ],
                [
                    'key' => 'auto_presensi_dosen',
                    'name' => 'Otomatis Catat Presensi Dosen',
                    'value' => '1',
                    'input_type' => SystemSetting::INPUT_BOOLEAN,
                ],
                [
                    'key' => 'auto_sendemail_kelulusan',
                    'name' => 'Kirim Email Otomatis Pengumuman Kelulusan',
                    'value' => '1',
                    'input_type' => SystemSetting::INPUT_BOOLEAN,
                ],
                [
                    'key' => 'close_jadwal_dosen',
                    'name' => 'Kunci Perubahan Jadwal oleh Dosen',
                    'value' => '0',
                    'input_type' => SystemSetting::INPUT_BOOLEAN,
                ],
                [
                    'key' => 'close_nilai_catatan_ta',
                    'name' => 'Kunci Nilai & Catatan Tugas Akhir',
                    'value' => '0',
                    'input_type' => SystemSetting::INPUT_BOOLEAN,
                ],
                [
                    'key' => 'dosen_page_version',
                    'name' => 'Versi Halaman Dosen',
                    'value' => 'v2',
                    'input_type' => SystemSetting::INPUT_TEXT,
                ],
                [
                    'key' => 'email_notifikasi',
                    'name' => 'Email Penerima Notifikasi Sistem',
                    'value' => 'admin@siakad.test',
                    'input_type' => SystemSetting::INPUT_TEXT,
                ],
                [
                    'key' => 'enable_cekal_keuangan',
                    'name' => 'Aktifkan Cekal Keuangan Akademik',
                    'value' => '1',
                    'input_type' => SystemSetting::INPUT_BOOLEAN,
                ],
                [
                    'key' => 'esign_provider',
                    'name' => 'Penyedia Tanda Tangan Elektronik (e-Sign)',
                    'value' => null,
                    'input_type' => SystemSetting::INPUT_TEXT,
                ],
                [
                    'key' => 'ipwhitelist_pegawai',
                    'name' => 'Daftar IP Whitelist Pegawai',
                    'value' => null,
                    'input_type' => SystemSetting::INPUT_TEXT,
                ],
                [
                    'key' => 'ipwhitelist_pt',
                    'name' => 'Daftar IP Whitelist Perguruan Tinggi',
                    'value' => null,
                    'input_type' => SystemSetting::INPUT_TEXT,
                ],
                [
                    'key' => 'kartu_ujian_notes',
                    'name' => 'Catatan pada Kartu Ujian Mahasiswa',
                    'value' => 'Bawa kartu ujian dan KTM asli saat mengikuti UTS/UAS.',
                    'input_type' => SystemSetting::INPUT_TEXT,
                ],
                [
                    'key' => 'kelas_gabungan_active',
                    'name' => 'Aktifkan Fitur Kelas Gabungan',
                    'value' => '0',
                    'input_type' => SystemSetting::INPUT_BOOLEAN,
                ],
                [
                    'key' => 'kemahasiswaan_di_cek_yudisium',
                    'name' => 'Cek Syarat Kemahasiswaan pada Yudisium',
                    'value' => '0',
                    'input_type' => SystemSetting::INPUT_BOOLEAN,
                ],
                [
                    'key' => 'krs_cek_kuesioner',
                    'name' => 'Wajib Isi Kuesioner EDOM Sebelum KRS/KHS',
                    'value' => '1',
                    'input_type' => SystemSetting::INPUT_BOOLEAN,
                ],
                [
                    'key' => 'krs_isi_biodata',
                    'name' => 'Wajib Lengkapi Biodata Sebelum KRS',
                    'value' => '1',
                    'input_type' => SystemSetting::INPUT_BOOLEAN,
                ],
                [
                    'key' => 'kustomisasi_word_v2_active',
                    'name' => 'Aktifkan Kustomisasi Template Word v2',
                    'value' => '0',
                    'input_type' => SystemSetting::INPUT_BOOLEAN,
                ],
                [
                    'key' => 'max_dosen_pengajar',
                    'name' => 'Maksimal Dosen Pengajar per Kelas',
                    'value' => '4',
                    'input_type' => SystemSetting::INPUT_TEXT,
                ],
                [
                    'key' => 'mhs_lihat_komposisi_nilai_ta',
                    'name' => 'Izinkan Mahasiswa Melihat Komposisi Nilai TA',
                    'value' => '1',
                    'input_type' => SystemSetting::INPUT_BOOLEAN,
                ],
                [
                    'key' => 'open_mhs_edit',
                    'name' => 'Buka Akses Ubah Biodata oleh Mahasiswa',
                    'value' => '1',
                    'input_type' => SystemSetting::INPUT_BOOLEAN,
                ],
                [
                    'key' => 'presensi_dosen_pengganti_active',
                    'name' => 'Aktifkan Presensi Dosen Pengganti',
                    'value' => '1',
                    'input_type' => SystemSetting::INPUT_BOOLEAN,
                ],
                [
                    'key' => 'presensi_tercekal_tunggakan',
                    'name' => 'Cekal Presensi Mahasiswa dengan Tunggakan',
                    'value' => '0',
                    'input_type' => SystemSetting::INPUT_BOOLEAN,
                ],
                [
                    'key' => 'session_lifetime',
                    'name' => 'Masa Berlaku Sesi Login (Menit)',
                    'value' => '120',
                    'input_type' => SystemSetting::INPUT_TEXT,
                ],
                [
                    'key' => 'tampilkan_icon_sevi',
                    'name' => 'Tampilkan Ikon Asisten Virtual',
                    'value' => '0',
                    'input_type' => SystemSetting::INPUT_BOOLEAN,
                ],
                [
                    'key' => 'template',
                    'name' => 'Tema Antarmuka Aplikasi',
                    'value' => 'default',
                    'input_type' => SystemSetting::INPUT_TEXT,
                ],
                [
                    'key' => 'template_login',
                    'name' => 'Template Halaman Login',
                    'value' => 'sevima',
                    'input_type' => SystemSetting::INPUT_SELECT,
                    'options' => [
                        'default' => 'Default',
                        'sevima' => 'SEVIMA Modern',
                        'minimal' => 'Minimal',
                    ],
                ],
                [
                    'key' => 'tgl_aktif_mhs',
                    'name' => 'Tanggal Acuan Status Aktif Mahasiswa',
                    'value' => null,
                    'input_type' => SystemSetting::INPUT_TEXT,
                ],
                [
                    'key' => 'transcript_re-course',
                    'name' => 'Kebijakan Nilai Mata Kuliah Ulang di Transkrip',
                    'value' => 'best',
                    'input_type' => SystemSetting::INPUT_SELECT,
                    'options' => [
                        'best' => 'Nilai Terbaik (Best)',
                        'latest' => 'Nilai Terakhir (Latest)',
                    ],
                ],
                [
                    'key' => 'transkrip_smt_no',
                    'name' => 'Nomor Awal Transkrip Sementara',
                    'value' => '001',
                    'input_type' => SystemSetting::INPUT_TEXT,
                ],
                [
                    'key' => 'university_ktm_front',
                    'name' => 'Template Sisi Depan KTM',
                    'value' => null,
                    'input_type' => SystemSetting::INPUT_TEXT,
                ],
                [
                    'key' => 'university_ktm_back',
                    'name' => 'Template Sisi Belakang KTM',
                    'value' => null,
                    'input_type' => SystemSetting::INPUT_TEXT,
                ],
            ],

            SystemSetting::GROUP_PLUGIN => [
                [
                    'key' => 'midtrans_merchant_id',
                    'name' => 'Midtrans Merchant ID',
                    'value' => null,
                    'input_type' => SystemSetting::INPUT_TEXT,
                ],
                [
                    'key' => 'midtrans_client_key',
                    'name' => 'Midtrans Client Key',
                    'value' => null,
                    'input_type' => SystemSetting::INPUT_TEXT,
                ],
                [
                    'key' => 'midtrans_server_key',
                    'name' => 'Midtrans Server Key (Terenkripsi)',
                    'value' => null,
                    'input_type' => SystemSetting::INPUT_SECRET,
                    'is_encrypted' => true,
                ],
                [
                    'key' => 'midtrans_is_production',
                    'name' => 'Midtrans Mode Production (Live)',
                    'value' => '0',
                    'input_type' => SystemSetting::INPUT_BOOLEAN,
                ],
                [
                    'key' => 'midtrans_pass_on_fee',
                    'name' => 'Bebankan Biaya Admin Midtrans ke Mahasiswa',
                    'value' => '0',
                    'input_type' => SystemSetting::INPUT_BOOLEAN,
                ],
            ],

            SystemSetting::GROUP_LABEL => [
                ['key' => 'Dekan', 'name' => 'Label Dekan', 'value' => 'Dekan', 'input_type' => SystemSetting::INPUT_TEXT],
                ['key' => 'jabatan_akademik', 'name' => 'Label Jabatan Akademik', 'value' => 'Jabatan Akademik', 'input_type' => SystemSetting::INPUT_TEXT],
                ['key' => 'jabatan_fungsional', 'name' => 'Label Jabatan Fungsional', 'value' => 'Jabatan Fungsional', 'input_type' => SystemSetting::INPUT_TEXT],
                ['key' => 'Mahasiswa', 'name' => 'Label Mahasiswa', 'value' => 'Mahasiswa', 'input_type' => SystemSetting::INPUT_TEXT],
                ['key' => 'NIDN', 'name' => 'Label NIDN', 'value' => 'NIDN', 'input_type' => SystemSetting::INPUT_TEXT],
                ['key' => 'NIM', 'name' => 'Label NIM', 'value' => 'NIM', 'input_type' => SystemSetting::INPUT_TEXT],
                ['key' => 'NIP', 'name' => 'Label NIP', 'value' => 'NIP', 'input_type' => SystemSetting::INPUT_TEXT],
                ['key' => 'Perusahaan', 'name' => 'Label Perusahaan', 'value' => 'Perusahaan', 'input_type' => SystemSetting::INPUT_TEXT],
                ['key' => 'Pesantren', 'name' => 'Label Pesantren', 'value' => 'Pesantren', 'input_type' => SystemSetting::INPUT_TEXT],
                ['key' => 'Rektor', 'name' => 'Label Rektor', 'value' => 'Rektor', 'input_type' => SystemSetting::INPUT_TEXT],
                ['key' => 'Wakil Dekan', 'name' => 'Label Wakil Dekan', 'value' => 'Wakil Dekan', 'input_type' => SystemSetting::INPUT_TEXT],
                ['key' => 'Wakil Rektor', 'name' => 'Label Wakil Rektor', 'value' => 'Wakil Rektor', 'input_type' => SystemSetting::INPUT_TEXT],
                ['key' => 'Wakil Rektor 1', 'name' => 'Label Wakil Rektor 1', 'value' => 'Wakil Rektor I', 'input_type' => SystemSetting::INPUT_TEXT],
                ['key' => 'Wakil Rektor 2', 'name' => 'Label Wakil Rektor 2', 'value' => 'Wakil Rektor II', 'input_type' => SystemSetting::INPUT_TEXT],
                ['key' => 'Wakil Rektor 3', 'name' => 'Label Wakil Rektor 3', 'value' => 'Wakil Rektor III', 'input_type' => SystemSetting::INPUT_TEXT],
                ['key' => 'Wakil Rektor 4', 'name' => 'Label Wakil Rektor 4', 'value' => 'Wakil Rektor IV', 'input_type' => SystemSetting::INPUT_TEXT],
            ],
        ];
    }
}
