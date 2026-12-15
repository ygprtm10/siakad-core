<?php

namespace App\Models\Reference;

use App\Models\Concerns\HasUnitScope;
use App\Models\Gate\UserUnitScope;
use App\Models\User;
use App\Services\Gate\WorkUnitSyncService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Master reference model for study programs, protected by study program unit scope.
 */
class StudyProgram extends Model
{
    use HasUnitScope;
    use LogsActivity;

    /**
     * The table associated with the model.
     */
    protected $table = 'ref_study_programs';

    /**
     * Default attribute values for storefront metadata fields.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'degree_level' => 'S1',
        'total_credits' => 144,
        'is_featured' => true,
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'faculty_id',
        'code',
        'name',
        'slug',
        'degree_level',
        'degree_title',
        'study_duration',
        'total_credits',
        'accreditation',
        'learning_system',
        'short_career_summary',
        'description',
        'curriculum_overview',
        'career_prospects',
        'admission_requirements',
        'tuition_overview',
        'hero_image_path',
        'is_featured',
        'feeder_id',
        'feeder_synced_at',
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
            'total_credits' => 'integer',
            'is_featured' => 'boolean',
            'feeder_synced_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Auto-generate a unique URL slug when creating or updating a study program without one.
     */
    protected static function booted(): void
    {
        static::saving(static function (self $program): void {
            if (filled($program->slug)) {
                $program->slug = Str::slug((string) $program->slug);

                return;
            }

            $base = Str::slug($program->name ?: $program->code ?: 'program');
            $candidate = $base;
            $counter = 2;

            while (
                static::query()
                    ->withoutUnitScope()
                    ->where('slug', $candidate)
                    ->when($program->exists, static fn ($q) => $q->whereKeyNot($program->getKey()))
                    ->exists()
            ) {
                $candidate = sprintf('%s-%d', $base, $counter);
                $counter++;
            }

            $program->slug = $candidate;
        });

        static::saved(static function (): void {
            app(WorkUnitSyncService::class)->sync();
        });

        static::deleted(static function (): void {
            app(WorkUnitSyncService::class)->sync();
        });
    }

    /**
     * Return the column name used for unit scope filtering on this model.
     */
    public function getUnitScopeColumn(): string
    {
        return 'id';
    }

    /**
     * Configure activity logging options for study programs.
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
     * Get the parent faculty of this study program.
     *
     * @return BelongsTo<Faculty, $this>
     */
    public function faculty(): BelongsTo
    {
        return $this->belongsTo(Faculty::class, 'faculty_id');
    }

    /**
     * Get unit scope pivot records referencing this study program.
     *
     * @return HasMany<UserUnitScope, $this>
     */
    public function userUnitScopes(): HasMany
    {
        return $this->hasMany(UserUnitScope::class, 'study_program_id');
    }

    /**
     * Get users assigned to manage this study program.
     *
     * @return BelongsToMany<User, $this>
     */
    public function scopedUsers(): BelongsToMany
    {
        return $this->belongsToMany(
            User::class,
            'gate_user_unit_scopes',
            'study_program_id',
            'user_id',
        )->withTimestamps();
    }
}
