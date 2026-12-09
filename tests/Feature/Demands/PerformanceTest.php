<?php

use App\Models\Assignee;
use App\Models\Demand;
use App\Models\DemandType;
use App\Models\Status;
use App\Models\User;
use Illuminate\Support\Facades\DB;

it('lista e dashboard respondem com poucas queries e rápido com ~10.000 demandas', function () {
    $this->seed();
    $this->actingAs(User::factory()->create());

    $types = DemandType::factory()->count(6)->create();
    $assignees = Assignee::factory()->count(20)->create();
    $statuses = Status::pluck('id');

    $now = now();
    $rows = [];
    for ($i = 0; $i < 10000; $i++) {
        $rows[] = [
            'title' => "Demanda $i",
            'demand_type_id' => $types[$i % 6]->id,
            'status_id' => $statuses[$i % $statuses->count()],
            'assignee_id' => $assignees[$i % 20]->id,
            'created_at' => $now,
            'updated_at' => $now,
        ];
    }
    foreach (array_chunk($rows, 500) as $chunk) {
        Demand::insert($chunk);
    }

    DB::enableQueryLog();
    $start = microtime(true);
    $this->get('/demandas?q=Demanda 99')->assertOk();
    $elapsed = microtime(true) - $start;

    expect(count(DB::getQueryLog()))->toBeLessThan(25)
        ->and($elapsed)->toBeLessThan(2.0);
});
