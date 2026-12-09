<?php

namespace App\Models;

use App\Support\Text;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Demand extends Model
{
    use HasFactory, SoftDeletes;

    public const TAB_OPEN = 'abertas';

    public const TAB_COMPLETED = 'concluidas';

    public const TAB_ALL = 'todas';

    public const TABS = [self::TAB_OPEN, self::TAB_COMPLETED, self::TAB_ALL];

    protected $fillable = [
        'title', 'description', 'demand_type_id', 'status_id', 'priority_id', 'assignee_id',
        'requester', 'due_date', 'jira_status', 'import_batch_id', 'source_line', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'due_date' => 'date',
            'source_line' => 'integer',
        ];
    }

    // ---- Relacionamentos -------------------------------------------------

    public function type(): BelongsTo
    {
        return $this->belongsTo(DemandType::class, 'demand_type_id');
    }

    public function status(): BelongsTo
    {
        return $this->belongsTo(Status::class);
    }

    public function priority(): BelongsTo
    {
        return $this->belongsTo(Priority::class);
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(Assignee::class);
    }

    public function importBatch(): BelongsTo
    {
        return $this->belongsTo(ImportBatch::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    // ---- Accessors -------------------------------------------------------

    /** Origem de demandas importadas: "arquivo.csv · linha 12". */
    protected function origin(): Attribute
    {
        return Attribute::get(function () {
            if ($this->import_batch_id === null || $this->source_line === null) {
                return null;
            }

            return $this->importBatch->file_name.' · linha '.$this->source_line;
        });
    }

    /** Prazo vencido: só para demandas em aberto com prazo anterior a hoje. */
    protected function isOverdue(): Attribute
    {
        return Attribute::get(fn () => $this->due_date !== null
            && $this->due_date->lt(today())
            && (bool) $this->status?->is_open);
    }

    // ---- Scopes de consulta ---------------------------------------------

    /** Aba: abertas (padrão), concluidas (só Concluída) ou todas (inclui Cancelada). */
    public function scopeTab(Builder $query, ?string $tab): Builder
    {
        return match ($tab) {
            self::TAB_COMPLETED => $query->whereIn(
                'demands.status_id',
                Status::query()->where('slug', Status::SLUG_COMPLETED)->select('id'),
            ),
            self::TAB_ALL => $query,
            default => $query->whereIn('demands.status_id', Status::query()->open()->select('id')),
        };
    }

    /**
     * Busca em título, descrição, solicitante e nome do responsável,
     * sem diferenciar caixa e acentos.
     */
    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $term = Text::normalize($term);
        if ($term === '') {
            return $query;
        }

        $connection = $query->getConnection();
        $sqlite = $connection->getDriverName() === 'sqlite';

        if ($sqlite) {
            // SQLite não ignora acentos nativamente; em MySQL a collation
            // utf8mb4_unicode_ci já faz isso.
            $connection->getPdo()->sqliteCreateFunction(
                'fold_text',
                fn ($value) => $value === null ? null : Text::fold($value),
                1,
            );
            $term = Text::fold($term);
        }

        $like = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $term).'%';
        $col = fn (string $column) => ($sqlite ? "fold_text($column)" : $column)." LIKE ? ESCAPE '!'";

        return $query->where(function (Builder $w) use ($col, $like) {
            $w->whereRaw($col('demands.title'), [$like])
                ->orWhereRaw($col('demands.description'), [$like])
                ->orWhereRaw($col('demands.requester'), [$like])
                ->orWhereIn(
                    'demands.assignee_id',
                    Assignee::query()->select('id')->whereRaw($col('name'), [$like]),
                );
        });
    }

    public function scopeOfStatus(Builder $query, ?int $statusId): Builder
    {
        return $statusId ? $query->where('demands.status_id', $statusId) : $query;
    }

    public function scopeOfAssignee(Builder $query, ?int $assigneeId): Builder
    {
        return $assigneeId ? $query->where('demands.assignee_id', $assigneeId) : $query;
    }

    public function scopeOfType(Builder $query, ?int $typeId): Builder
    {
        return $query->when($typeId, fn (Builder $q) => $q->where('demands.demand_type_id', $typeId));
    }

    public function scopeOfPriority(Builder $query, ?int $priorityId): Builder
    {
        return $query->when($priorityId, fn (Builder $q) => $q->where('demands.priority_id', $priorityId));
    }

    /** Mais recentes primeiro (cadastro decrescente). */
    public function scopeNewestFirst(Builder $query): Builder
    {
        return $query->orderByDesc('demands.created_at')->orderByDesc('demands.id');
    }

    // ---- Duplicidade -----------------------------------------------------

    /** Chave de duplicidade: tipo + título + status, normalizados. */
    public static function duplicateKey(int $typeId, ?string $title, int $statusId): string
    {
        return $typeId.'|'.Text::fold($title).'|'.$statusId;
    }

    /**
     * Conjunto de chaves das demandas existentes (não excluídas),
     * no formato [chave => true].
     *
     * @return array<string, true>
     */
    public static function existingKeys(): array
    {
        $keys = [];

        static::query()->select(['demand_type_id', 'title', 'status_id'])->cursor()->each(
            function (Demand $d) use (&$keys) {
                $keys[static::duplicateKey($d->demand_type_id, $d->title, $d->status_id)] = true;
            },
        );

        return $keys;
    }
}
