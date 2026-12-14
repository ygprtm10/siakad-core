<?php

namespace App\Models\BridgeFeeder;

use App\Enums\BridgefeederSourceCategory;
use Illuminate\Database\Eloquent\Model;

/**
 * Mapping between local SIAKAD reference codes and Neo Feeder PDDikti source dictionaries.
 */
class BridgefeederSourceMapping extends Model
{
    /**
     * The table associated with the model.
     */
    protected $table = 'bridgefeeder_source_mappings';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'category',
        'siakad_code',
        'siakad_label',
        'feeder_code',
        'feeder_label',
        'is_mapped',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'category' => BridgefeederSourceCategory::class,
            'is_mapped' => 'boolean',
        ];
    }
}
