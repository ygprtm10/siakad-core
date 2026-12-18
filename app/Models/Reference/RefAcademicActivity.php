<?php

namespace App\Models\Reference;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Master reference model for academic activity types (Kegiatan Akademik / ms-kegiatan).
 */
class RefAcademicActivity extends Model
{
    use LogsActivity;

    public const NAME_ACADEMIC_HOLIDAY = 'Libur Akademik';

    public const NAME_NATIONAL_HOLIDAY = 'Libur Nasional';

    /**
     * The table associated with the model.
     */
    protected $table = 'ref_academic_activities';

    /**
     * Default attribute values.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'is_active' => true,
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'code',
        'name',
        'background_color',
        'is_active',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    /**
     * Configure activity logging options for academic activities.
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
     * Get the academic calendar entries associated with this activity.
     *
     * @return HasMany<RefAcademicCalendar, $this>
     */
    public function academicCalendars(): HasMany
    {
        return $this->hasMany(RefAcademicCalendar::class, 'ref_academic_activity_id');
    }

    /**
     * Determine whether this activity type represents a holiday category.
     */
    public function isHolidayActivity(): bool
    {
        return in_array($this->name, [
            self::NAME_ACADEMIC_HOLIDAY,
            self::NAME_NATIONAL_HOLIDAY,
        ], true);
    }

    /**
     * Normalize hex background color to #RRGGBB format when valid.
     */
    public function normalizedBackgroundColor(): ?string
    {
        $hex = is_string($this->background_color) ? trim($this->background_color) : '';

        if ($hex === '') {
            return null;
        }

        if (preg_match('/^#(?:[0-9a-fA-F]{3}|[0-9a-fA-F]{6})$/', $hex) !== 1) {
            return null;
        }

        return strtoupper($hex);
    }
}
