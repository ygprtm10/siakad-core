<?php

namespace App\Models\Admission;

use App\Enums\AdmissionDocumentStage;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Defines required or optional document types for registration and re-registration stages.
 */
class DocumentType extends Model
{
    use LogsActivity;

    /**
     * The table associated with the model.
     */
    protected $table = 'admission_document_types';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'code',
        'name',
        'stage',
        'is_required',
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
            'stage' => AdmissionDocumentStage::class,
            'is_required' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Configure activity logging options for document types.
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
     * Get uploaded applicant documents matching this type.
     *
     * @return HasMany<ApplicantDocument, $this>
     */
    public function documents(): HasMany
    {
        return $this->hasMany(ApplicantDocument::class, 'document_type_id');
    }

    /**
     * Scope query to active document types for a specific stage.
     *
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeForStage(Builder $query, AdmissionDocumentStage $stage): Builder
    {
        return $query->where('stage', $stage->value)->where('is_active', true);
    }
}
