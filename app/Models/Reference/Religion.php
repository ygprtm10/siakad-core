<?php

namespace App\Models\Reference;

use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Master reference model for religions aligned with Neo Feeder GetAgama.
 */
class Religion extends Model
{
    use LogsActivity;

    /**
     * The table associated with the model.
     */
    protected $table = 'ref_religions';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'code',
        'feeder_code',
        'name',
        'is_active',
        'feeder_synced_at',
    ];

    /**
     * Keep canonical code and Neo Feeder feeder_code synchronized bidirectionally
     * so both SIM Akademik (/academic) and SPMB (/spmb) share the exact same rows.
     */
    protected static function booted(): void
    {
        static::saving(static function (self $religion): void {
            if ($religion->isDirty('code') && filled($religion->code) && ! $religion->isDirty('feeder_code')) {
                $religion->feeder_code = trim((string) $religion->code);
            } elseif ($religion->isDirty('feeder_code') && filled($religion->feeder_code) && ! $religion->isDirty('code')) {
                $religion->code = trim((string) $religion->feeder_code);
            } elseif (blank($religion->feeder_code) && filled($religion->code)) {
                $religion->feeder_code = trim((string) $religion->code);
            } elseif (blank($religion->code) && filled($religion->feeder_code)) {
                $religion->code = trim((string) $religion->feeder_code);
            }

            if (filled($religion->code)) {
                $religion->code = trim((string) $religion->code);
            }

            if (filled($religion->feeder_code)) {
                $religion->feeder_code = trim((string) $religion->feeder_code);
            }

            if ($religion->is_active === null) {
                $religion->is_active = true;
            }
        });
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'feeder_synced_at' => 'datetime',
        ];
    }

    /**
     * Configure activity logging options for religions.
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
