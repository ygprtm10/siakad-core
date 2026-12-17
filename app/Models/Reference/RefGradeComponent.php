<?php

namespace App\Models\Reference;

use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Master reference model for grade components (Unsur Nilai / ms-refnilai).
 */
class RefGradeComponent extends Model
{
    use LogsActivity;

    /**
     * Canonical SEVIMA / IKU evaluation method values.
     *
     * @var list<string>
     */
    public const EVALUATION_METHODS = [
        'Aktivitas Partisipatif',
        'Hasil Proyek',
        'Kognitif/Pengetahuan - Tugas',
        'Kognitif/Pengetahuan - Quiz',
        'Kognitif/Pengetahuan - Ujian Tengah Semester',
        'Kognitif/Pengetahuan - Ujian Akhir Semester',
    ];

    /**
     * Canonical optional component group values.
     *
     * @var list<string>
     */
    public const COMPONENT_GROUPS = [
        'Aktivitas Partisipatif',
        'Hasil Proyek',
        'Kognitif/Pengetahuan',
        'Praktikum',
        'Tugas Akhir / Skripsi',
        'Kehadiran',
    ];

    /**
     * The table associated with the model.
     */
    protected $table = 'ref_grade_components';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'code',
        'name',
        'short_name',
        'component_group',
        'evaluation_method',
    ];

    /**
     * Get select options for evaluation methods.
     *
     * @return array<string, string>
     */
    public static function evaluationMethodOptions(): array
    {
        $options = [];

        foreach (self::EVALUATION_METHODS as $method) {
            $options[$method] = $method;
        }

        return $options;
    }

    /**
     * Get select options for component groups.
     *
     * @return array<string, string>
     */
    public static function componentGroupOptions(): array
    {
        $options = [];

        foreach (self::COMPONENT_GROUPS as $group) {
            $options[$group] = $group;
        }

        return $options;
    }

    /**
     * Configure activity logging options for grade components.
     */
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('reference')
            ->logFillable()
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }
}
