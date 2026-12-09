<?php

namespace App\Models;

use App\Support\Text;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Assignee extends Model
{
    use HasFactory;

    protected $fillable = ['name'];

    public function demands(): HasMany
    {
        return $this->hasMany(Demand::class);
    }

    /**
     * Reutiliza o responsável existente (sem diferenciar caixa) ou cria um novo.
     * Vazio ou "—" resolve para null (demanda sem responsável).
     */
    public static function findOrCreateByName(?string $name): ?self
    {
        if (Text::isBlank($name)) {
            return null;
        }

        $name = Text::normalize($name);

        $existing = static::where('name', $name)->first()
            ?? static::whereRaw('LOWER(name) = ?', [mb_strtolower($name)])->first();

        return $existing ?? static::create(['name' => $name]);
    }
}
