<?php

use App\Models\Assignee;
use App\Models\Demand;
use App\Models\DemandType;
use App\Models\ImportBatch;
use App\Models\Priority;
use App\Models\Status;
use App\Models\User;

beforeEach(fn () => $this->seed());

test('relacionamentos da demanda estão ligados', function () {
    $user = User::factory()->create();
    $demand = Demand::factory()->imported()->create([
        'assignee_id' => Assignee::factory(),
        'priority_id' => Priority::first()->id,
        'created_by' => $user->id,
    ]);

    expect($demand->type)->toBeInstanceOf(DemandType::class)
        ->and($demand->status)->toBeInstanceOf(Status::class)
        ->and($demand->priority)->toBeInstanceOf(Priority::class)
        ->and($demand->assignee)->toBeInstanceOf(Assignee::class)
        ->and($demand->importBatch)->toBeInstanceOf(ImportBatch::class)
        ->and($demand->creator->is($user))->toBeTrue();

    expect($demand->type->demands)->toHaveCount(1);
    expect($demand->status->demands)->toHaveCount(1);
    expect($demand->assignee->demands)->toHaveCount(1);
    expect($demand->importBatch->demands)->toHaveCount(1);
    expect($user->createdDemands)->toHaveCount(1);
    expect($demand->importBatch->user->importBatches)->toHaveCount(1);
});

test('excluir uma demanda é lógico', function () {
    $demand = Demand::factory()->create();

    $demand->delete();

    expect(Demand::count())->toBe(0);
    expect(Demand::withTrashed()->count())->toBe(1);
    expect(Demand::withTrashed()->first()->trashed())->toBeTrue();
    expect(Demand::find($demand->id))->toBeNull();
});

test('prazo vencido só vale para demandas em aberto', function () {
    $vencida = Demand::factory()->overdue()->create();
    $concluida = Demand::factory()->completed()->create(['due_date' => now()->subDays(5)]);
    $cancelada = Demand::factory()->cancelled()->create(['due_date' => now()->subDays(5)]);
    $hoje = Demand::factory()->open()->create(['due_date' => today()]);
    $futura = Demand::factory()->open()->create(['due_date' => now()->addDays(2)]);
    $semPrazo = Demand::factory()->open()->create();

    expect($vencida->is_overdue)->toBeTrue()
        ->and($concluida->is_overdue)->toBeFalse()
        ->and($cancelada->is_overdue)->toBeFalse()
        ->and($hoje->is_overdue)->toBeFalse()
        ->and($futura->is_overdue)->toBeFalse()
        ->and($semPrazo->is_overdue)->toBeFalse();
});

test('origem formata arquivo e linha', function () {
    $batch = ImportBatch::factory()->create(['file_name' => 'jira.csv']);
    $importada = Demand::factory()->create(['import_batch_id' => $batch->id, 'source_line' => 12]);
    $manual = Demand::factory()->create();

    expect($importada->origin)->toBe('jira.csv · linha 12')
        ->and($manual->origin)->toBeNull();
});

test('abas separam abertas, concluídas e todas', function () {
    Demand::factory()->open()->create();
    Demand::factory()->create(['status_id' => Status::findBySlug('em-andamento')->id]);
    Demand::factory()->completed()->create();
    Demand::factory()->cancelled()->create();

    expect(Demand::tab(Demand::TAB_OPEN)->count())->toBe(2)
        ->and(Demand::tab(Demand::TAB_COMPLETED)->count())->toBe(1)
        ->and(Demand::tab(Demand::TAB_ALL)->count())->toBe(4)
        ->and(Demand::tab(null)->count())->toBe(2)
        ->and(Demand::tab('invalida')->count())->toBe(2);
});

test('busca ignora caixa e acentos e cobre título, descrição, solicitante e responsável', function () {
    $joao = Assignee::factory()->create(['name' => 'João Pereira']);
    Demand::factory()->create(['title' => 'Relatório de Cobrança', 'description' => null]);
    Demand::factory()->create(['title' => 'Outra', 'description' => 'Revisão mensal']);
    Demand::factory()->create(['title' => 'Terceira', 'description' => null, 'requester' => 'Márcia']);
    Demand::factory()->create(['title' => 'Quarta', 'description' => null, 'assignee_id' => $joao->id]);

    expect(Demand::search('relatorio')->count())->toBe(1)
        ->and(Demand::search('COBRANCA')->count())->toBe(1)
        ->and(Demand::search('revisao')->count())->toBe(1)
        ->and(Demand::search('marcia')->count())->toBe(1)
        ->and(Demand::search('joao pereira')->count())->toBe(1)
        ->and(Demand::search('')->count())->toBe(4)
        ->and(Demand::search('inexistente')->count())->toBe(0);
});

test('busca trata % e _ como texto comum', function () {
    Demand::factory()->create(['title' => '100% pronto', 'description' => null]);
    Demand::factory()->create(['title' => 'qualquer coisa', 'description' => null]);

    expect(Demand::search('%')->count())->toBe(1);
    expect(Demand::search('_')->count())->toBe(0);
});

test('filtros combinam por AND', function () {
    $ana = Assignee::factory()->create();
    $bia = Assignee::factory()->create();
    $alta = Priority::where('slug', 'alta')->first();
    $tipo = DemandType::first();
    $em = Status::findBySlug('em-andamento');

    Demand::factory()->create(['assignee_id' => $ana->id, 'priority_id' => $alta->id, 'demand_type_id' => $tipo->id, 'status_id' => $em->id]);
    Demand::factory()->create(['assignee_id' => $bia->id, 'priority_id' => $alta->id, 'demand_type_id' => $tipo->id, 'status_id' => $em->id]);
    Demand::factory()->create(['assignee_id' => $ana->id]);

    expect(Demand::ofAssignee($ana->id)->count())->toBe(2)
        ->and(Demand::ofAssignee($ana->id)->ofPriority($alta->id)->count())->toBe(1)
        ->and(Demand::ofAssignee($ana->id)->ofPriority($alta->id)->ofType($tipo->id)->ofStatus($em->id)->count())->toBe(1)
        ->and(Demand::ofAssignee(null)->ofPriority(null)->ofType(null)->ofStatus(null)->count())->toBe(3);
});

test('mais recentes vêm primeiro', function () {
    $a = Demand::factory()->create(['created_at' => now()->subDays(2)]);
    $b = Demand::factory()->create(['created_at' => now()]);
    $c = Demand::factory()->create(['created_at' => now()->subDay()]);

    expect(Demand::newestFirst()->pluck('id')->all())->toBe([$b->id, $c->id, $a->id]);
});

test('demandas excluídas nunca são retornadas pelos scopes', function () {
    Demand::factory()->create(['title' => 'Visível']);
    Demand::factory()->create(['title' => 'Oculta'])->delete();

    expect(Demand::tab(Demand::TAB_ALL)->count())->toBe(1)
        ->and(Demand::search('oculta')->count())->toBe(0);
});

test('chave de duplicidade normaliza o título', function () {
    expect(Demand::duplicateKey(1, '  Relatório   Mensal ', 2))
        ->toBe(Demand::duplicateKey(1, 'relatorio mensal', 2))
        ->not->toBe(Demand::duplicateKey(2, 'relatorio mensal', 2))
        ->not->toBe(Demand::duplicateKey(1, 'relatorio mensal', 3));
});

test('chaves existentes ignoram demandas excluídas', function () {
    $viva = Demand::factory()->create(['title' => 'Viva']);
    $morta = Demand::factory()->create(['title' => 'Morta']);
    $morta->delete();

    $keys = Demand::existingKeys();

    expect($keys)->toHaveKey(Demand::duplicateKey($viva->demand_type_id, 'viva', $viva->status_id))
        ->and($keys)->not->toHaveKey(Demand::duplicateKey($morta->demand_type_id, 'morta', $morta->status_id));
});
