<?php

namespace Database\Seeders;

use App\Models\Academic\AdvisorConsultation;
use App\Models\Academic\Announcement;
use App\Models\Academic\AnnouncementRecipient;
use App\Models\Academic\Employee;
use App\Models\Academic\Student;
use App\Models\Academic\UniversityProfile;
use App\Models\Reference\AcademicPeriod;
use App\Models\Reference\Faculty;
use App\Models\User;
use App\Services\Academic\UniversityProfileSyncService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Seeder;

/**
 * Idempotently seeds sanitized SIM Akademik Portal > Pengumuman (6 institutional announcements)
 * and Portal > Konsultasi (9 representative academic advisor consultation monitoring records).
 */
class PortalAnnouncementAndConsultationSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->seedAnnouncements();
        $this->seedAdvisorConsultations();
    }

    /**
     * Upsert 6 sanitized institutional announcements with student recipient roles and null file paths.
     */
    private function seedAnnouncements(): void
    {
        $university = app(UniversityProfileSyncService::class)->resolveOrCreateProfile();

        if (! $university instanceof UniversityProfile) {
            return;
        }

        $fkipFaculty = Faculty::query()
            ->where(static function (Builder $query): void {
                $query->where('code', 'FKIP')
                    ->orWhere('name', 'like', '%Fakultas Keguruan%');
            })
            ->orderBy('id')
            ->first();

        $fkipUnitType = $fkipFaculty instanceof Faculty
            ? Announcement::UNIT_TYPE_FACULTY
            : Announcement::UNIT_TYPE_UNIVERSITY;
        $fkipUnitId = $fkipFaculty instanceof Faculty
            ? (int) $fkipFaculty->getKey()
            : (int) $university->getKey();

        $authorUser = User::query()->orderBy('id')->first();
        $authorId = $authorUser instanceof User ? (int) $authorUser->getKey() : null;

        $announcements = [
            [
                'title' => 'PENDAFTARAN YUDISIUM DAN WISUDA',
                'published_at' => '2026-08-14 15:04:31',
                'author_display' => 'adminakad - Admin Akademik',
                'unit_type' => Announcement::UNIT_TYPE_UNIVERSITY,
                'unit_id' => (int) $university->getKey(),
                'content' => '<p>Diberitahukan kepada seluruh mahasiswa calon peserta Yudisium dan Wisuda bahwa ketentuan pendaftaran adalah sebagai berikut:</p>'
                    .'<ol>'
                    .'<li>Pembayaran tagihan <strong>Yudisium</strong> dan <strong>Wisuda</strong> wajib dilunasi sebelum batas akhir pendaftaran.</li>'
                    .'<li>Tagihan biaya Yudisium dan Wisuda digenerate secara resmi melalui <strong>SIAKAD</strong> pada menu tagihan mahasiswa.</li>'
                    .'<li>Bukti pembayaran atau kwitansi pelunasan yang sah menjadi salah satu syarat wajib pendaftaran Yudisium di masing-masing program studi/fakultas.</li>'
                    .'</ol>'
                    .'<p>Harap memperhatikan jadwal akademik dan melengkapi seluruh berkas persyaratan tepat waktu.</p>',
            ],
            [
                'title' => 'FORM CUTI MAHASISWA',
                'published_at' => '2026-07-30 10:21:47',
                'author_display' => 'adminakad - Admin Akademik',
                'unit_type' => Announcement::UNIT_TYPE_UNIVERSITY,
                'unit_id' => (int) $university->getKey(),
                'content' => '<p>Mahasiswa yang berencana mengajukan cuti akademik pada semester berjalan wajib mengisi formulir pengajuan cuti mahasiswa dan memperoleh persetujuan Dosen Pembimbing Akademik, Ketua Program Studi, serta bagian Keuangan sesuai jadwal kalender akademik.</p>',
            ],
            [
                'title' => 'Buku Panduan Penulisan Karya Ilmiah',
                'published_at' => '2025-12-20 19:25:03',
                'author_display' => 'adminakad - Admin Akademik',
                'unit_type' => $fkipUnitType,
                'unit_id' => $fkipUnitId,
                'content' => '<p>Buku Panduan Penulisan Karya Ilmiah terbaru telah diterbitkan sebagai acuan resmi penyusunan proposal, skripsi, dan artikel ilmiah mahasiswa. Seluruh mahasiswa tingkat akhir diwajibkan mengikuti sistematika penulisan dan format sitasi sesuai panduan.</p>',
            ],
            [
                'title' => '[NEW]Cara Pembayaran Kuliah melalui Bank BTN',
                'published_at' => '2023-09-12 15:18:43',
                'author_display' => 'timsistem - Operator Sistem',
                'unit_type' => Announcement::UNIT_TYPE_UNIVERSITY,
                'unit_id' => (int) $university->getKey(),
                'content' => '<p>Pembayaran tagihan kuliah kini dapat dilakukan melalui kanal resmi Bank BTN (teller, ATM, dan BTN Mobile) menggunakan nomor Virtual Account yang tertera pada tagihan SIAKAD mahasiswa. Pastikan nominal dan identitas mahasiswa sesuai sebelum mengonfirmasi transaksi.</p>',
            ],
            [
                'title' => '[NEW]Cara Pembayaran Kuliah melalui Bank BSI',
                'published_at' => '2023-08-14 13:15:48',
                'author_display' => 'timsistem - Operator Sistem',
                'unit_type' => Announcement::UNIT_TYPE_UNIVERSITY,
                'unit_id' => (int) $university->getKey(),
                'content' => '<p>Mahasiswa dapat melakukan pelunasan tagihan akademik melalui Bank Syariah Indonesia (BSI Mobile, ATM BSI, atau teller cabang) menggunakan kode institusi dan nomor Virtual Account aktif yang tersedia di portal tagihan SIAKAD.</p>',
            ],
            [
                'title' => '[NEW]Cara Pembayaran Kuliah melalui Shopee',
                'published_at' => '2022-08-25 15:54:38',
                'author_display' => 'timsistem - Operator Sistem',
                'unit_type' => Announcement::UNIT_TYPE_UNIVERSITY,
                'unit_id' => (int) $university->getKey(),
                'content' => '<p>Pembayaran biaya pendidikan dapat dilakukan melalui menu Biaya Pendidikan pada aplikasi Shopee dengan memilih nama institusi dan memasukkan nomor NIM atau kode pembayaran dari SIAKAD. Simpan bukti transaksi elektronik sebagai arsip pribadi.</p>',
            ],
        ];

        Announcement::withoutEvents(static function () use ($announcements, $authorId): void {
            foreach ($announcements as $item) {
                $announcement = Announcement::query()->updateOrCreate(
                    ['title' => $item['title']],
                    [
                        'author_id' => $authorId,
                        'author_display' => $item['author_display'],
                        'unit_type' => $item['unit_type'],
                        'unit_id' => $item['unit_id'],
                        'content' => $item['content'],
                        'image_path' => null,
                        'image_original_filename' => null,
                        'file_path' => null,
                        'file_original_filename' => null,
                        'is_active' => true,
                        'is_priority' => true,
                        'published_at' => $item['published_at'],
                    ],
                );

                $announcement->recipients()->firstOrCreate([
                    'recipient_role' => AnnouncementRecipient::ROLE_STUDENT,
                ]);
            }
        });
    }

    /**
     * Upsert 9 sanitized academic advisor consultation monitoring records linked dynamically
     * to existing seeded students/employees when available or fictional fallback identities.
     */
    private function seedAdvisorConsultations(): void
    {
        $activePeriod = AcademicPeriod::query()
            ->active()
            ->orderByDesc('code')
            ->first()
            ?? AcademicPeriod::query()->orderByDesc('code')->first();

        $periodId = $activePeriod instanceof AcademicPeriod ? (int) $activePeriod->getKey() : null;

        $students = Student::query()
            ->withoutUnitScope()
            ->orderBy('id')
            ->limit(9)
            ->get()
            ->values();

        $advisors = Employee::query()
            ->withoutUnitScope()
            ->orderBy('id')
            ->limit(6)
            ->get()
            ->values();

        $dummyStudents = [
            ['nim' => 'M0123001', 'name' => 'Raka Pratama'],
            ['nim' => 'M0123002', 'name' => 'Nadia Kusuma'],
            ['nim' => 'M0123003', 'name' => 'Fajar Hidayat'],
            ['nim' => 'M0124004', 'name' => 'Aulia Rahmawati'],
            ['nim' => 'M0124005', 'name' => 'Bagas Saputra'],
            ['nim' => 'M0124006', 'name' => 'Siti Nurhaliza Putri'],
            ['nim' => 'M0125007', 'name' => 'Dimas Kurniawan'],
            ['nim' => 'M0125008', 'name' => 'Putri Maharani'],
            ['nim' => 'M0125009', 'name' => 'Arif Nugroho'],
        ];

        $dummyAdvisors = [
            ['nip' => '198501012015011001', 'name' => 'Dosen Wali A, M.Pd.'],
            ['nip' => '198602022015012002', 'name' => 'Dosen Wali B, M.Si.'],
            ['nip' => '198703032016011003', 'name' => 'Dosen Wali C, M.Kom.'],
            ['nip' => '198804042016012004', 'name' => 'Dosen Wali D, M.M.'],
            ['nip' => '198905052017011005', 'name' => 'Dosen Wali E, M.T.'],
            ['nip' => '199006062018012006', 'name' => 'Dosen Wali F, M.Pd.'],
        ];

        $rows = [
            [
                'topic' => 'PERAN DISIPLIN KERJA DALAM MENINGKATKAN KINERJA KARYAWAN',
                'last_post_at' => '2026-08-24 22:07:41',
                'student_index' => 0,
                'advisor_index' => 0,
            ],
            [
                'topic' => 'Judul proposal',
                'last_post_at' => '2026-08-19 08:52:18',
                'student_index' => 1,
                'advisor_index' => 1,
            ],
            [
                'topic' => 'Judul proposal',
                'last_post_at' => '2026-08-16 15:55:27',
                'student_index' => 2,
                'advisor_index' => 1,
            ],
            [
                'topic' => 'Judul proposal',
                'last_post_at' => '2026-08-16 15:47:49',
                'student_index' => 3,
                'advisor_index' => 2,
            ],
            [
                'topic' => 'Judul Proposal',
                'last_post_at' => '2026-08-16 13:55:09',
                'student_index' => 4,
                'advisor_index' => 2,
            ],
            [
                'topic' => 'Konsultasi KRS',
                'last_post_at' => '2026-08-11 14:49:43',
                'student_index' => 5,
                'advisor_index' => 3,
            ],
            [
                'topic' => 'Bimbingan Proposal Skripsi',
                'last_post_at' => '2026-08-10 08:53:44',
                'student_index' => 6,
                'advisor_index' => 4,
            ],
            [
                'topic' => 'Nilai Yang Tidak Keluar Di Transkrip',
                'last_post_at' => '2026-08-09 22:59:59',
                'student_index' => 7,
                'advisor_index' => 5,
            ],
            [
                'topic' => 'Konsultasi KRS',
                'last_post_at' => '2026-08-09 11:23:04',
                'student_index' => 8,
                'advisor_index' => 0,
            ],
        ];

        foreach ($rows as $row) {
            $studentIndex = $row['student_index'];
            $advisorIndex = $row['advisor_index'];

            $student = $students->get($studentIndex);
            $advisor = $advisors->get($advisorIndex);

            $studentId = $student instanceof Student ? (int) $student->getKey() : null;
            $studentNim = $student instanceof Student && filled($student->nim)
                ? (string) $student->nim
                : $dummyStudents[$studentIndex]['nim'];
            $studentName = $student instanceof Student && filled($student->full_name)
                ? (string) $student->full_name
                : $dummyStudents[$studentIndex]['name'];

            $advisorId = $advisor instanceof Employee ? (int) $advisor->getKey() : null;
            $advisorNip = $advisor instanceof Employee && filled($advisor->nip)
                ? (string) $advisor->nip
                : $dummyAdvisors[$advisorIndex]['nip'];
            $advisorName = $advisor instanceof Employee && filled($advisor->full_name_with_titles)
                ? (string) $advisor->full_name_with_titles
                : $dummyAdvisors[$advisorIndex]['name'];

            AdvisorConsultation::query()->updateOrCreate(
                [
                    'student_nim' => $studentNim,
                    'topic' => $row['topic'],
                    'last_post_at' => $row['last_post_at'],
                ],
                [
                    'ref_academic_period_id' => $periodId,
                    'student_id' => $studentId,
                    'student_name' => $studentName,
                    'employee_id' => $advisorId,
                    'advisor_nip' => $advisorNip,
                    'advisor_name' => $advisorName,
                    'is_krs_approved' => true,
                    'status' => AdvisorConsultation::STATUS_NOT_STARTED,
                ],
            );
        }
    }
}
