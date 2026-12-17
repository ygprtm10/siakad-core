<?php

namespace Database\Seeders;

use App\Models\Reference\RefAttendanceStatus;
use App\Models\Reference\RefClassSection;
use App\Models\Reference\RefCourseGroup;
use App\Models\Reference\RefCourseType;
use App\Models\Reference\RefGradeComponent;
use App\Models\Reference\RefLectureGroup;
use App\Models\Reference\RefMeetingType;
use App\Models\Reference\RefScienceField;
use App\Models\Reference\RefSupportingActivityType;
use App\Models\Reference\RefTimeSlot;
use Illuminate\Database\Seeder;

/**
 * Idempotently seeds the SIM Akademik Data Pelengkap > Perkuliahan reference catalogs
 * aligned with SEVIMA Platform standards (leaving ref_required_elective_groups empty by default).
 */
class LectureReferenceSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->seedCourseTypes();
        $this->seedCourseGroups();
        $this->seedScienceFields();
        $this->seedGradeComponents();
        $this->seedClassSections();
        $this->seedTimeSlots();
        $this->seedAttendanceStatuses();
        $this->seedMeetingTypes();
        $this->seedLectureGroups();
        $this->seedSupportingActivityTypes();
    }

    /**
     * Seed SEVIMA course types (Jenis Mata Kuliah / ms-jenismk).
     */
    private function seedCourseTypes(): void
    {
        $rows = [
            ['code' => 'A', 'name' => 'Kuliah', 'is_system' => false],
            ['code' => 'KL', 'name' => 'Kuliah Kerja Lapangan', 'is_system' => false],
            ['code' => 'KP', 'name' => 'Kuliah dan Praktikum', 'is_system' => false],
            ['code' => 'MG', 'name' => 'Magang Kerja', 'is_system' => false],
            ['code' => 'P', 'name' => 'Praktikum', 'is_system' => false],
            ['code' => 'PK', 'name' => 'Praktik Kerja', 'is_system' => false],
            ['code' => 'PS', 'name' => 'Proposal Skripsi', 'is_system' => false],
            ['code' => 'S', 'name' => 'Skripsi', 'is_system' => true],
        ];

        foreach ($rows as $row) {
            RefCourseType::query()->updateOrCreate(
                ['code' => $row['code']],
                [
                    'name' => $row['name'],
                    'is_system' => $row['is_system'],
                ],
            );
        }
    }

    /**
     * Seed SEVIMA course groups (Kelompok Mata Kuliah / ms-kelompokmk).
     */
    private function seedCourseGroups(): void
    {
        $rows = [
            ['code' => 'MBB', 'name' => 'Mata Kuliah Berkehidupan Bermasyarakat'],
            ['code' => 'MIKT', 'name' => 'Mata Kuliah Inti Keilmuan dan Teknologi'],
            ['code' => 'MKB', 'name' => 'Mata Kuliah Keahlian Berkarya'],
            ['code' => 'MKDK', 'name' => 'Mata Kuliah Dasar Keahlian'],
            ['code' => 'MKK', 'name' => 'Mata Kuliah Keilmuan dan Keterampilan'],
            ['code' => 'MKKD', 'name' => 'Mata Kuliah Keahlian Dasar'],
            ['code' => 'MPB', 'name' => 'Mata Kuliah Perilaku Berkarya'],
            ['code' => 'MPK', 'name' => 'Mata Kuliah Pengembangan Kepribadian'],
            ['code' => 'MPKK', 'name' => 'Mata Kuliah Pengembangan Keilmuan dan Keahlian'],
        ];

        foreach ($rows as $row) {
            RefCourseGroup::query()->updateOrCreate(
                ['code' => $row['code']],
                ['name' => $row['name']],
            );
        }
    }

    /**
     * Seed SEVIMA science fields (Bidang Ilmu / ms-bidangilmu).
     */
    private function seedScienceFields(): void
    {
        $rows = [
            ['code' => '111', 'name' => 'Fisika'],
            ['code' => '112', 'name' => 'Kimia'],
            ['code' => '113', 'name' => 'Biologi (dan Bioteknologi Umum)'],
            ['code' => '114', 'name' => 'Bidang IPA Lain Yang Belum Tercantum'],
            ['code' => '121', 'name' => 'Matematika'],
            ['code' => '122', 'name' => 'Statistika'],
            ['code' => '123', 'name' => 'Ilmu Komputer'],
            ['code' => '124', 'name' => 'Bidang Matematika Lain Yang Belum Tercantum'],
            ['code' => '131', 'name' => 'Astronomi'],
            ['code' => '132', 'name' => 'Geografi'],
        ];

        foreach ($rows as $row) {
            RefScienceField::query()->updateOrCreate(
                ['code' => $row['code']],
                ['name' => $row['name']],
            );
        }
    }

    /**
     * Seed SEVIMA grade components (Unsur Nilai / ms-refnilai).
     */
    private function seedGradeComponents(): void
    {
        $rows = [
            ['code' => '1', 'name' => 'TUGAS INDIVIDU', 'short_name' => 'TGINV', 'component_group' => null, 'evaluation_method' => 'Kognitif/Pengetahuan - Tugas'],
            ['code' => '2', 'name' => 'UTS', 'short_name' => 'UTS', 'component_group' => null, 'evaluation_method' => 'Kognitif/Pengetahuan - Ujian Tengah Semester'],
            ['code' => '3', 'name' => 'UAS', 'short_name' => 'UAS', 'component_group' => null, 'evaluation_method' => 'Kognitif/Pengetahuan - Ujian Akhir Semester'],
            ['code' => '4', 'name' => 'PRAKTIKUM', 'short_name' => 'PRAK', 'component_group' => null, 'evaluation_method' => null],
            ['code' => '5', 'name' => 'DISKUSI', 'short_name' => 'DICS', 'component_group' => null, 'evaluation_method' => null],
            ['code' => '6', 'name' => 'KEHADIRAN', 'short_name' => 'ABS', 'component_group' => null, 'evaluation_method' => 'Aktivitas Partisipatif'],
            ['code' => '7', 'name' => 'PRILAKU', 'short_name' => 'PRL', 'component_group' => null, 'evaluation_method' => null],
            ['code' => '8', 'name' => 'TUGAS KELOMPOK', 'short_name' => 'TGKLMP', 'component_group' => null, 'evaluation_method' => null],
            ['code' => '9', 'name' => 'SEMINAR PROPOSAL', 'short_name' => 'NSP', 'component_group' => null, 'evaluation_method' => null],
            ['code' => '10', 'name' => 'SEMINAR HASIL', 'short_name' => 'NSH', 'component_group' => null, 'evaluation_method' => null],
            ['code' => '11', 'name' => 'BIMBINGAN', 'short_name' => 'BMB', 'component_group' => null, 'evaluation_method' => null],
            ['code' => '12', 'name' => 'LAPORAN PRAKTIKUM', 'short_name' => 'LAP', 'component_group' => null, 'evaluation_method' => null],
            ['code' => '13', 'name' => 'QUIZ', 'short_name' => 'QZ', 'component_group' => null, 'evaluation_method' => null],
        ];

        foreach ($rows as $row) {
            RefGradeComponent::query()->updateOrCreate(
                ['code' => $row['code']],
                [
                    'name' => $row['name'],
                    'short_name' => $row['short_name'],
                    'component_group' => $row['component_group'],
                    'evaluation_method' => $row['evaluation_method'],
                ],
            );
        }
    }

    /**
     * Seed clean class section labels (Kelas Perkuliahan / ms-kelasperkuliahan).
     */
    private function seedClassSections(): void
    {
        $rows = [
            ['code' => 'A', 'name' => 'Kelas A'],
            ['code' => 'B', 'name' => 'Kelas B'],
            ['code' => 'C', 'name' => 'Kelas C'],
            ['code' => 'D', 'name' => 'Kelas D'],
        ];

        foreach ($rows as $row) {
            RefClassSection::query()->updateOrCreate(
                ['code' => $row['code']],
                ['name' => $row['name']],
            );
        }
    }

    /**
     * Seed sample time slots spanning morning, afternoon, and evening (Slot Waktu / ms-slotwaktu).
     */
    private function seedTimeSlots(): void
    {
        $slots = [
            '06:00',
            '07:00',
            '08:00',
            '09:00',
            '10:00',
            '11:00',
            '12:00',
            '13:00',
            '14:00',
            '15:00',
            '16:00',
            '17:00',
            '18:00',
            '19:00',
            '20:00',
            '21:00',
            '22:00',
            '23:30',
        ];

        foreach ($slots as $slotTime) {
            RefTimeSlot::query()->updateOrCreate(
                ['slot_time' => $slotTime],
                ['time_period' => RefTimeSlot::deriveTimePeriod($slotTime)],
            );
        }
    }

    /**
     * Seed protected core SEVIMA attendance statuses (Status Hadir / ms-statushadir).
     */
    private function seedAttendanceStatuses(): void
    {
        $rows = [
            [
                'code' => 'A',
                'name' => 'Alfa',
                'is_counted_present' => false,
                'applies_to_lecturer' => true,
                'applies_to_student' => true,
                'is_system' => true,
            ],
            [
                'code' => 'H',
                'name' => 'Hadir',
                'is_counted_present' => true,
                'applies_to_lecturer' => true,
                'applies_to_student' => true,
                'is_system' => true,
            ],
            [
                'code' => 'I',
                'name' => 'Ijin',
                'is_counted_present' => false,
                'applies_to_lecturer' => false,
                'applies_to_student' => true,
                'is_system' => true,
            ],
            [
                'code' => 'S',
                'name' => 'Sakit',
                'is_counted_present' => false,
                'applies_to_lecturer' => false,
                'applies_to_student' => true,
                'is_system' => true,
            ],
        ];

        foreach ($rows as $row) {
            RefAttendanceStatus::query()->updateOrCreate(
                ['code' => $row['code']],
                [
                    'name' => $row['name'],
                    'is_counted_present' => $row['is_counted_present'],
                    'applies_to_lecturer' => $row['applies_to_lecturer'],
                    'applies_to_student' => $row['applies_to_student'],
                    'is_system' => $row['is_system'],
                ],
            );
        }
    }

    /**
     * Seed standard SEVIMA meeting types (Jenis Pertemuan / ms-jenispertemuan).
     */
    private function seedMeetingTypes(): void
    {
        $rows = [
            [
                'code' => 'K',
                'name' => 'Kuliah',
                'short_name' => 'K',
                'is_exam' => false,
                'counts_as_meeting' => true,
                'is_system' => true,
            ],
            [
                'code' => 'P',
                'name' => 'Praktikum',
                'short_name' => 'P',
                'is_exam' => false,
                'counts_as_meeting' => true,
                'is_system' => false,
            ],
            [
                'code' => 'R',
                'name' => 'Responsi',
                'short_name' => 'R',
                'is_exam' => false,
                'counts_as_meeting' => true,
                'is_system' => false,
            ],
            [
                'code' => 'UTS',
                'name' => 'Ujian Tengah Semester',
                'short_name' => 'UTS',
                'is_exam' => true,
                'counts_as_meeting' => true,
                'is_system' => true,
            ],
            [
                'code' => 'UAS',
                'name' => 'Ujian Akhir Semester',
                'short_name' => 'UAS',
                'is_exam' => true,
                'counts_as_meeting' => true,
                'is_system' => true,
            ],
        ];

        foreach ($rows as $row) {
            RefMeetingType::query()->updateOrCreate(
                ['code' => $row['code']],
                [
                    'name' => $row['name'],
                    'short_name' => $row['short_name'],
                    'is_exam' => $row['is_exam'],
                    'counts_as_meeting' => $row['counts_as_meeting'],
                    'is_system' => $row['is_system'],
                ],
            );
        }
    }

    /**
     * Seed sample lecture groups (Kelompok Perkuliahan / ms-kelompokperkuliahan).
     */
    private function seedLectureGroups(): void
    {
        $rows = [
            ['sort_order' => 1, 'name' => 'Kelompok 1'],
            ['sort_order' => 2, 'name' => 'Kelompok 2'],
            ['sort_order' => 3, 'name' => 'Kelompok 3'],
        ];

        foreach ($rows as $row) {
            RefLectureGroup::query()->updateOrCreate(
                ['sort_order' => $row['sort_order']],
                ['name' => $row['name']],
            );
        }
    }

    /**
     * Seed the 10 protected SEVIMA system supporting activity types
     * (Jenis Kegiatan Pendukung / ms-jeniskegiatan).
     */
    private function seedSupportingActivityTypes(): void
    {
        $rows = [
            ['code' => 'A01', 'name' => 'Kuliah Kerja Nyata'],
            ['code' => 'A02', 'name' => 'Kerja Praktek/PKL'],
            ['code' => 'A03', 'name' => 'Magang/Praktik Kerja (Kampus Berdampak)'],
            ['code' => 'A04', 'name' => 'Asistensi Mengajar di Satuan Pendidikan (Kampus Berdampak)'],
            ['code' => 'A05', 'name' => 'Penelitian/Riset (Kampus Berdampak)'],
            ['code' => 'A06', 'name' => 'Proyek Kemanusiaan (Kampus Berdampak)'],
            ['code' => 'A07', 'name' => 'Kegiatan Wirausaha (Kampus Berdampak)'],
            ['code' => 'A08', 'name' => 'Studi/Proyek Independen (Kampus Berdampak)'],
            ['code' => 'A09', 'name' => 'Membangun Desa/Kuliah Kerja Nyata Tematik (Kampus Berdampak)'],
            ['code' => 'A10', 'name' => 'Pertukaran Pelajar (Kampus Berdampak)'],
        ];

        foreach ($rows as $row) {
            RefSupportingActivityType::query()->updateOrCreate(
                ['code' => $row['code']],
                [
                    'name' => $row['name'],
                    'is_system' => true,
                ],
            );
        }
    }
}
