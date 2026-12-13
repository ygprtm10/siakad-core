<?php

namespace App\Models\Admission;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Dynamic Information & News announcement published by PMB administrators for the public storefront.
 */
class AdmissionAnnouncement extends Model
{
    use LogsActivity;

    /**
     * The table associated with the model.
     */
    protected $table = 'admission_announcements';

    /**
     * Supported category identifiers for admission announcements.
     *
     * @var list<string>
     */
    public const CATEGORIES = [
        'Information',
        'Announcement',
        'Scholarship',
        'Schedule',
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'title',
        'slug',
        'category',
        'excerpt',
        'thumbnail_path',
        'content',
        'is_published',
        'published_at',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_published' => 'boolean',
            'published_at' => 'datetime',
        ];
    }

    /**
     * Auto-generate a unique URL slug when saving an announcement without one.
     */
    protected static function booted(): void
    {
        static::saving(static function (self $announcement): void {
            if (filled($announcement->slug)) {
                $announcement->slug = Str::slug((string) $announcement->slug);

                return;
            }

            $base = Str::slug($announcement->title ?: 'announcement');
            $candidate = $base;
            $counter = 2;

            while (
                static::query()
                    ->where('slug', $candidate)
                    ->when($announcement->exists, static fn ($q) => $q->whereKeyNot($announcement->getKey()))
                    ->exists()
            ) {
                $candidate = sprintf('%s-%d', $base, $counter);
                $counter++;
            }

            $announcement->slug = $candidate;
        });
    }

    /**
     * Resolve the public URL for the uploaded announcement thumbnail, or null if none is uploaded.
     *
     * @return Attribute<?string, never>
     */
    protected function thumbnailUrl(): Attribute
    {
        return Attribute::get(function (): ?string {
            if (blank($this->thumbnail_path)) {
                return null;
            }

            $path = (string) $this->thumbnail_path;

            if (Str::startsWith($path, ['http://', 'https://', '/'])) {
                return $path;
            }

            return Storage::disk('public')->url($path);
        });
    }

    /**
     * Configure activity logging options for admission announcements.
     */
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('admission')
            ->logFillable()
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }

    /**
     * Scope query to published announcements whose publish date has arrived (or is unset).
     *
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopePublished(Builder $query): Builder
    {
        return $query
            ->where('is_published', true)
            ->where(static function (Builder $subQuery): void {
                $subQuery
                    ->whereNull('published_at')
                    ->orWhere('published_at', '<=', now());
            });
    }
}
