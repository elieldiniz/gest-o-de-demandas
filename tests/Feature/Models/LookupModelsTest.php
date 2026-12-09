<?php

use App\Models\Assignee;
use App\Models\Demand;
use App\Models\DemandType;
use App\Models\ImportBatch;
use App\Models\Status;
use App\Models\User;

beforeEach(fn () => $this->seed());

test('scope open exclui Concluída e Cancelada', function () {
    expect(Status::open()->pluck('slug')->all())
        ->not->toContain('concluida', 'cancelada')
        ->toContain('aberta', 'em-andamento', 'em-revisao');
});

test('scope pending retorna Aberta, Em triagem e A fazer', function () {
    expect(Status::pending()->ordered()->pluck('name')->all())
        ->toBe(['Aberta', 'Em triagem', 'A fazer']);
});

test('tipo é localizado sem diferenciar caixa e normaliza espaços', function () {
    $existente = DemandType::where('name', 'Chamado')->first();

    expect(DemandType::findOrCreateByName('  chamado ')->id)->toBe($existente->id)
        ->and(DemandType::count())->toBe(9);

    $novo = DemandType::findOrCreateByName('  Ticket   Novo ');
    expect($novo->name)->toBe('Ticket Novo')
        ->and(DemandType::findOrCreateByName('ticket novo')->id)->toBe($novo->id)
        ->and(DemandType::count())->toBe(10);
});

test('tipo vazio resolve para o tipo traço', function () {
    $a = DemandType::findOrCreateByName('');
    $b = DemandType::findOrCreateByName(null);
    $c = DemandType::findOrCreateByName(' — ');

    expect($a->name)->toBe('—')
        ->and($b->id)->toBe($a->id)
        ->and($c->id)->toBe($a->id);
});

test('responsável é reaproveitado ignorando caixa', function () {
    $ana = Assignee::findOrCreateByName('  Ana   Costa ');

    expect($ana->name)->toBe('Ana Costa')
        ->and(Assignee::findOrCreateByName('ana costa')->id)->toBe($ana->id)
        ->and(Assignee::count())->toBe(1);
});

test('responsável vazio ou traço resolve para null', function () {
    expect(Assignee::findOrCreateByName(''))->toBeNull()
        ->and(Assignee::findOrCreateByName(null))->toBeNull()
        ->and(Assignee::findOrCreateByName('—'))->toBeNull()
        ->and(Assignee::count())->toBe(0);
});

test('senha do usuário é gravada com hash', function () {
    $user = User::factory()->create(['password' => 'segredo-123']);

    expect($user->password)->not->toBe('segredo-123')
        ->and(Hash::check('segredo-123', $user->password))->toBeTrue();
});

test('última importação devolve o lote mais recente', function () {
    expect(ImportBatch::latestOne())->toBeNull();

    ImportBatch::factory()->create(['file_name' => 'antigo.csv', 'created_at' => now()->subDay()]);
    $novo = ImportBatch::factory()->create(['file_name' => 'novo.csv', 'created_at' => now()]);

    expect(ImportBatch::latestOne()->id)->toBe($novo->id);
});

test('factory de demanda gera registros válidos', function () {
    $d = Demand::factory()->imported()->create();

    expect($d->exists)->toBeTrue()
        ->and($d->importBatch)->not->toBeNull()
        ->and($d->jira_status)->toBe('Em andamento');
});
