<?php

namespace App\Models\Academic;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Audit history entry tracking before/after changes on a YudisiumApplication record,
 * powering SIM Akademik Perkuliahan > Data Yudisium > Daftar Yudisium > Histori Perubahan.
 */
class YudisiumApplicationHistory extends Model
{
    public const ACTION_CREATE = 'Tambah Data';

    public const ACTION_UPDATE = 'Ubah Data';

    public const ACTION_IMPORT_PISN = 'Import PISN';

    public const ACTION_IMPORT_YUDISIUM = 'Import Yudisium';

    public const ACTION_DOCUMENT_NUMBERING = 'Penomoran Dokumen';

    protected $table = 'yudisium_application_histories';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'yudisium_application_id',
        'action_label',
        'user_id',
        'user_name',
        'old_values',
        'new_values',
        'occurred_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'yudisium_application_id' => 'integer',
            'user_id' => 'integer',
            'old_values' => 'array',
            'new_values' => 'array',
            'occurred_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<YudisiumApplication, $this>
     */
    public function application(): BelongsTo
    {
        return $this->belongsTo(YudisiumApplication::class, 'yudisium_application_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
