<?php

namespace App\Models\Reference;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Master reference model for Academic Years (Tahun Ajaran / SEVIMA ms-tahunajaran).
 */
class RefAcademicYear extends Model
{
    use LogsActivity;

    /**
     * The table associated with the model.
     */
    protected $table = 'ref_academic_years';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'year',
        'name',
    ];

    /**
     * Configure activity logging options for academic years.
     */
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('reference')
            ->logFillable()
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }

    /**
     * Build suggested academic year label (e.g. "2026" -> "2026/2027").
     */
    public static function suggestNameForYear(?string $year): ?string
    {
        $trimmed = trim((string) $year);

        if (! ctype_digit($trimmed) || strlen($trimmed) !== 4) {
            return null;
        }

        $numericYear = (int) $trimmed;

        return sprintf('%d/%d', $numericYear, $numericYear + 1);
    }

    /**
     * Determine whether any academic period references this academic year.
     */
    public function isReferencedByAcademicPeriods(): bool
    {
        if (! Schema::hasTable('ref_academic_periods')) {
            return false;
        }

        $year = trim((string) $this->year);
        $name = trim((string) $this->name);

        return AcademicPeriod::query()
            ->where(static function ($query) use ($year, $name): void {
                if ($name !== '') {
                    $query->where('academic_year', $name);
                }

                if ($year !== '') {
                    $query->orWhere('academic_year', 'like', $year.'/%')
                        ->orWhere('code', 'like', $year.'%');
                }
            })
            ->exists();
    }
}
