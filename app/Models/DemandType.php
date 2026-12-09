<?php

namespace App\Models;

use App\Support\Text;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class DemandType extends Model
{
    use HasFactory;

    /** Tipo usado quando o arquivo importado não informa o tipo. */
    public const BLANK_NAME = '—';

    public const BLANK_SLUG = 'sem-tipo';

    protected $fillable = ['name', 'slug', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function demands(): HasMany
    {
        return $this->hasMany(Demand::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('name');
    }

    /**
     * Localiza (pelo slug, sem diferenciar caixa/acentos) ou cria o tipo.
     * Nome vazio resolve para o tipo "—".
     */
    public static function findOrCreateByName(?string $name): self
    {
        $name = Text::normalize($name);

        if (Text::isBlank($name)) {
            $name = self::BLANK_NAME;
            $slug = self::BLANK_SLUG;
        } else {
            $slug = Str::slug($name) ?: self::BLANK_SLUG.'-'.md5($name);
        }

        return static::firstOrCreate(['slug' => $slug], ['name' => $name, 'is_active' => true]);
    }
}
