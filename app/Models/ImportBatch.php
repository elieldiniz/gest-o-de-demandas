<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ImportBatch extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id', 'file_name', 'file_size_bytes', 'total_rows',
        'imported_rows', 'skipped_rows', 'duplicate_mode',
    ];

    protected function casts(): array
    {
        return [
            'file_size_bytes' => 'integer',
            'total_rows' => 'integer',
            'imported_rows' => 'integer',
            'skipped_rows' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function demands(): HasMany
    {
        return $this->hasMany(Demand::class);
    }

    /** Importação mais recente (base do rótulo "Última importação"). */
    public static function latestOne(): ?self
    {
        return static::query()->orderByDesc('created_at')->orderByDesc('id')->first();
    }
}
