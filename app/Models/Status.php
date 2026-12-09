<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Status extends Model
{
    use HasFactory;

    public const SLUG_COMPLETED = 'concluida';

    protected $fillable = [
        'name', 'slug', 'color_bg', 'color_fg', 'color_dot',
        'is_open', 'is_pending', 'sort_order', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_open' => 'boolean',
            'is_pending' => 'boolean',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function demands(): HasMany
    {
        return $this->hasMany(Demand::class);
    }

    /** Status de demandas em aberto (todos exceto Concluída e Cancelada). */
    public function scopeOpen(Builder $query): Builder
    {
        return $query->where('is_open', true);
    }

    /** Status do KPI "Pendentes": Aberta, Em triagem e A fazer. */
    public function scopePending(Builder $query): Builder
    {
        return $query->where('is_pending', true);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('id');
    }

    public static function findBySlug(string $slug): ?self
    {
        return static::where('slug', $slug)->first();
    }
}
