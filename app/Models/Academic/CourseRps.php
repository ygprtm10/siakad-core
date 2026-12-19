<?php

namespace App\Models\Academic;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Semester Learning Plan (RPS — Rencana Pembelajaran Semester) record linked 1:1 to a course.
 */
class CourseRps extends Model
{
    use LogsActivity;

    /**
     * The table associated with the model.
     */
    protected $table = 'course_rps';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'course_id',
        'compiled_date',
        'rps_version',
        'description_id',
        'description_en',
        'objectives',
        'learning_materials',
        'primary_references',
        'secondary_references',
        'software_media',
        'hardware_media',
        'document_path',
        'document_original_filename',
    ];

    /**
     * Clean up replaced or orphaned public RPS documents safely without removing shared paths.
     */
    protected static function booted(): void
    {
        static::updating(static function (self $rps): void {
            if ($rps->isDirty('document_path')) {
                $previousPath = $rps->getOriginal('document_path');

                if (is_string($previousPath) && $previousPath !== '' && $previousPath !== $rps->document_path) {
                    self::deleteDocumentIfUnreferenced($previousPath, (int) $rps->getKey());
                }
            }
        });

        static::deleted(static function (self $rps): void {
            if (is_string($rps->document_path) && $rps->document_path !== '') {
                self::deleteDocumentIfUnreferenced($rps->document_path, (int) $rps->getKey());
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
            'compiled_date' => 'date',
        ];
    }

    /**
     * Configure activity logging options for course RPS records.
     */
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('academic')
            ->logFillable()
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }

    /**
     * Get the owning course record.
     *
     * @return BelongsTo<Course, $this>
     */
    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class, 'course_id')->withoutUnitScope();
    }

    /**
     * Return a safe public URL for the uploaded RPS document only when the file exists on disk.
     */
    public function getDocumentUrlAttribute(): ?string
    {
        $path = trim((string) ($this->document_path ?? ''));

        if ($path === '' || ! Storage::disk('public')->exists($path)) {
            return null;
        }

        return Storage::disk('public')->url($path);
    }

    /**
     * Return the user-facing filename for the uploaded RPS document.
     */
    public function getDocumentDisplayNameAttribute(): ?string
    {
        $original = trim((string) ($this->document_original_filename ?? ''));

        if ($original !== '') {
            return $original;
        }

        $path = trim((string) ($this->document_path ?? ''));

        return $path !== '' ? basename($path) : null;
    }

    /**
     * Delete a public-disk RPS document file only if no other course_rps row still references it.
     */
    private static function deleteDocumentIfUnreferenced(string $path, int $ignoreId): void
    {
        $stillReferenced = self::query()
            ->where('document_path', $path)
            ->whereKeyNot($ignoreId)
            ->exists();

        if (! $stillReferenced && Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }
    }
}
