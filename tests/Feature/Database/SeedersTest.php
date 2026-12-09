<?php

use App\Models\DemandType;
use App\Models\Priority;
use App\Models\Status;
use Database\Seeders\DemandTypeSeeder;
use Database\Seeders\PrioritySeeder;
use Database\Seeders\StatusSeeder;

test('status são semeados com flags de aberto e pendente corretas', function () {
    $this->seed(StatusSeeder::class);

    expect(Status::count())->toBe(8);
    expect(Status::orderBy('sort_order')->pluck('name')->all())->toBe([
        'Aberta', 'Em triagem', 'A fazer', 'Em andamento',
        'Aguardando terceiros', 'Em revisão', 'Concluída', 'Cancelada',
    ]);
    expect(Status::where('is_open', false)->orderBy('sort_order')->pluck('name')->all())
        ->toBe(['Concluída', 'Cancelada']);
    expect(Status::where('is_pending', true)->orderBy('sort_order')->pluck('name')->all())
        ->toBe(['Aberta', 'Em triagem', 'A fazer']);
    expect(Status::where('slug', 'em-andamento')->first())
        ->color_dot->toBe('#3B82F6');
});

test('seeder de status é idempotente', function () {
    $this->seed(StatusSeeder::class);
    $this->seed(StatusSeeder::class);

    expect(Status::count())->toBe(8);
});

test('prioridades são semeadas na ordem Baixa a Urgente', function () {
    $this->seed(PrioritySeeder::class);
    $this->seed(PrioritySeeder::class);

    expect(Priority::orderBy('sort_order')->pluck('name')->all())
        ->toBe(['Baixa', 'Média', 'Alta', 'Urgente']);
});

test('tipos de demanda da base inicial são semeados com slugs únicos', function () {
    $this->seed(DemandTypeSeeder::class);
    $this->seed(DemandTypeSeeder::class);

    expect(DemandType::count())->toBe(9);
    expect(DemandType::pluck('slug')->unique()->count())->toBe(9);
    expect(DemandType::pluck('name')->all())->toContain('Tarefa | E-mail', 'Ticket CobranSaaS');
});

test('DatabaseSeeder semeia todas as tabelas de apoio', function () {
    $this->seed();

    expect(Status::count())->toBe(8);
    expect(Priority::count())->toBe(4);
    expect(DemandType::count())->toBe(9);
});
