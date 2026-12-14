<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * Supported source reference categories mapped between SIAKAD and Neo Feeder PDDikti.
 */
enum BridgefeederSourceCategory: string implements HasLabel
{
    case AdmissionTrack = 'jalur_daftar';
    case RegistrationType = 'jenis_pendaftaran';
    case ExitType = 'jenis_keluar';
    case ActivityType = 'jenis_aktivitas';
    case AchievementType = 'jenis_prestasi';
    case Religion = 'agama';
    case IncomeBracket = 'penghasilan';
    case Occupation = 'pekerjaan';

    public function getLabel(): string
    {
        return __('bridgefeeder.source_categories.'.$this->value);
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        $options = [];

        foreach (self::cases() as $case) {
            $options[$case->value] = $case->getLabel();
        }

        return $options;
    }
}
