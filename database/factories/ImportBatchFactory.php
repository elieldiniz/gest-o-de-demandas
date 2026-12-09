<?php

namespace Database\Factories;

use App\Models\ImportBatch;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ImportBatch>
 */
class ImportBatchFactory extends Factory
{
    protected $model = ImportBatch::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'file_name' => fake()->word().'.csv',
            'file_size_bytes' => fake()->numberBetween(1_000, 500_000),
            'total_rows' => 10,
            'imported_rows' => 10,
            'skipped_rows' => 0,
            'duplicate_mode' => 'first',
        ];
    }
}
