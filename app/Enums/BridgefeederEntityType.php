<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * Reporting and mirror entity types managed inside the BridgeFeeder panel.
 */
enum BridgefeederEntityType: string implements HasLabel
{
    case Biodata = 'biodata';
    case EducationHistory = 'riwayat_pendidikan';
    case Achievement = 'prestasi';
    case LecturePeriod = 'periode_perkuliahan';
    case Course = 'mata_kuliah';
    case Curriculum = 'kurikulum';
    case LearningPlan = 'rencana_pembelajaran';
    case CourseClass = 'kelas';
    case ClassParticipant = 'peserta_kelas';
    case GradeScale = 'skala_nilai';
    case StudentActivity = 'akm';
    case GraduationDropOut = 'lulusan_do';
    case NonAcademicActivity = 'aktivitas_mahasiswa';
    case ActivityMember = 'anggota_aktivitas';
    case Supervisor = 'pembimbing';
    case Examiner = 'penguji';
    case ActivityGrade = 'nilai_aktivitas';
    case Lecturer = 'dosen';

    public function getLabel(): string
    {
        return __('bridgefeeder.entities.'.$this->value);
    }

    /**
     * Entities exposed under the SEVIMA Pelaporan submenu (17 reporting entities).
     *
     * @return list<self>
     */
    public static function reportingCases(): array
    {
        return [
            self::Biodata,
            self::EducationHistory,
            self::Achievement,
            self::LecturePeriod,
            self::Course,
            self::Curriculum,
            self::LearningPlan,
            self::CourseClass,
            self::ClassParticipant,
            self::GradeScale,
            self::StudentActivity,
            self::GraduationDropOut,
            self::NonAcademicActivity,
            self::ActivityMember,
            self::Supervisor,
            self::Examiner,
            self::ActivityGrade,
        ];
    }

    /**
     * Entities exposed in the Data Feeder mirror selector.
     *
     * @return list<self>
     */
    public static function feederMirrorCases(): array
    {
        return [
            self::Biodata,
            self::EducationHistory,
            self::Lecturer,
            self::CourseClass,
            self::ClassParticipant,
            self::StudentActivity,
            self::NonAcademicActivity,
            self::GraduationDropOut,
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function feederMirrorOptions(): array
    {
        $options = [];

        foreach (self::feederMirrorCases() as $case) {
            $options[$case->value] = __('bridgefeeder.feeder_mirror.entities.'.$case->value);
        }

        return $options;
    }

    /**
     * Resolve the Filament page route slug for a reporting entity.
     */
    public function reportingSlug(): string
    {
        return 'pelaporan/'.str_replace('_', '-', $this->value);
    }
}
