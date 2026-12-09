<?php

namespace Database\Factories;

use App\Models\Demand;
use App\Models\DemandType;
use App\Models\ImportBatch;
use App\Models\Status;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Demand>
 */
class DemandFactory extends Factory
{
    protected $model = Demand::class;

    public function definition(): array
    {
        return [
            'title' => fake()->sentence(4),
            'description' => fake()->optional()->paragraph(),
            'demand_type_id' => DemandType::factory(),
            'status_id' => self::status('aberta', 'Aberta', true, true),
            'priority_id' => null,
            'assignee_id' => null,
            'requester' => null,
            'due_date' => null,
        ];
    }

    /** Demanda em aberto (status Aberta). */
    public function open(): static
    {
        return $this->state(fn () => ['status_id' => self::status('aberta', 'Aberta', true, true)]);
    }

    /** Demanda concluída (status Concluída). */
    public function completed(): static
    {
        return $this->state(fn () => ['status_id' => self::status('concluida', 'Concluída', false, false)]);
    }

    /** Demanda cancelada (status Cancelada). */
    public function cancelled(): static
    {
        return $this->state(fn () => ['status_id' => self::status('cancelada', 'Cancelada', false, false)]);
    }

    /** Demanda em aberto com prazo vencido. */
    public function overdue(): static
    {
        return $this->open()->state(fn () => ['due_date' => now()->subDays(3)->toDateString()]);
    }

    /** Demanda importada do Jira (lote + linha de origem + status original). */
    public function imported(): static
    {
        return $this->state(fn () => [
            'import_batch_id' => ImportBatch::factory(),
            'source_line' => fake()->numberBetween(2, 500),
            'jira_status' => 'Em andamento',
        ]);
    }

    private static function status(string $slug, string $name, bool $open, bool $pending): int
    {
        return Status::firstOrCreate(
            ['slug' => $slug],
            ['name' => $name, 'is_open' => $open, 'is_pending' => $pending, 'is_active' => true],
        )->id;
    }
}
