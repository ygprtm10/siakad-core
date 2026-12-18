<?php

namespace App\Models\Academic;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Master category for SIM Akademik service questionnaires (Kategori Kuesioner Layanan).
 */
class ServiceQuestionnaireCategory extends Model
{
    use LogsActivity;

    /**
     * The table associated with the model.
     */
    protected $table = 'service_questionnaire_categories';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
    ];

    /**
     * Configure activity logging options.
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
     * Get questionnaire questions belonging to this category.
     *
     * @return HasMany<ServiceQuestionnaireQuestion, $this>
     */
    public function questions(): HasMany
    {
        return $this->hasMany(ServiceQuestionnaireQuestion::class, 'category_id');
    }
}
