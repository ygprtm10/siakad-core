<?php

namespace App\Models\Reference;

use App\Enums\SelectionPassingBasis;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Master reference model for SPMB selection types (Jenis Seleksi).
 */
class RefSelectionType extends Model
{
    use LogsActivity;

    /**
     * The table associated with the model.
     */
    protected $table = 'ref_selection_types';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'code',
        'name',
        'passing_basis',
        'is_mandatory',
        'uses_room',
        'is_test_free',
        'is_cbt',
        'requires_scheduled_upload',
        'description',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'passing_basis' => SelectionPassingBasis::class,
            'is_mandatory' => 'boolean',
            'uses_room' => 'boolean',
            'is_test_free' => 'boolean',
            'is_cbt' => 'boolean',
            'requires_scheduled_upload' => 'boolean',
        ];
    }

    /**
     * Configure activity logging options for selection type references.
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
