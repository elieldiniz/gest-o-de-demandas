<?php

use App\Models\Assignee;
use App\Models\Demand;
use App\Models\DemandType;
use App\Models\Priority;
use App\Models\Status;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->seed();
    $this->actingAs(User::factory()->create());
});

function titles(Assert $page): array
{
    return collect($page->toArray()['props']['demands'])->pluck('title')->all();
}

test('aba padrão é Em aberto', function () {
    Demand::factory()->open()->create(['title' => 'Aberta 1']);
    Demand::factory()->completed()->create(['title' => 'Concluída 1']);

    $this->get('/demandas')->assertInertia(fn (Assert $p) => $p
        ->component('demandas/index')
        ->where('filters.tab', 'abertas')
        ->where('meta.total', 1)
        ->where('demands.0.title', 'Aberta 1'));
});

test('aba Concluídas mostra só Concluída', function () {
    Demand::factory()->open()->create();
    Demand::factory()->completed()->create(['title' => 'Feita']);
    Demand::factory()->cancelled()->create();

    $this->get('/demandas?tab=concluidas')->assertInertia(fn (Assert $p) => $p
        ->where('meta.total', 1)
        ->where('demands.0.title', 'Feita'));
});

test('aba Todas inclui Cancelada', function () {
    Demand::factory()->open()->create();
    Demand::factory()->completed()->create();
    Demand::factory()->cancelled()->create();

    $this->get('/demandas?tab=todas')->assertInertia(fn (Assert $p) => $p->where('meta.total', 3));
});

test('contagens das abas são retornadas e respeitam a busca e os filtros', function () {
    Demand::factory()->open()->create(['title' => 'Relatório A']);
    Demand::factory()->completed()->create(['title' => 'Relatório B']);
    Demand::factory()->cancelled()->create(['title' => 'Outro']);

    $this->get('/demandas')->assertInertia(fn (Assert $p) => $p
        ->where('tabs.abertas', 1)->where('tabs.concluidas', 1)->where('tabs.todas', 3));

    $this->get('/demandas?q=relatorio')->assertInertia(fn (Assert $p) => $p
        ->where('tabs.abertas', 1)->where('tabs.concluidas', 1)->where('tabs.todas', 2));
});

test('paginação devolve dez por página', function () {
    Demand::factory()->count(25)->open()->create();

    $this->get('/demandas')->assertInertia(fn (Assert $p) => $p
        ->has('demands', 10)
        ->where('meta.total', 25)->where('meta.page', 1)->where('meta.lastPage', 3)
        ->where('meta.from', 1)->where('meta.to', 10));

    $this->get('/demandas?page=3')->assertInertia(fn (Assert $p) => $p
        ->has('demands', 5)->where('meta.page', 3)->where('meta.from', 21)->where('meta.to', 25));
});

test('resultados vêm dos mais recentes aos mais antigos', function () {
    Demand::factory()->open()->create(['title' => 'Velha', 'created_at' => now()->subDays(3)]);
    Demand::factory()->open()->create(['title' => 'Nova', 'created_at' => now()]);
    Demand::factory()->open()->create(['title' => 'Média', 'created_at' => now()->subDay()]);

    $this->get('/demandas')->assertInertia(fn (Assert $p) => expect(titles($p))->toBe(['Nova', 'Média', 'Velha']));
});

test('parâmetros inválidos caem para os padrões sem erro', function () {
    Demand::factory()->count(12)->open()->create();

    $this->get('/demandas?tab=xyz&page=999&status=abc&tipo=-4&prioridade=%00')
        ->assertOk()
        ->assertInertia(fn (Assert $p) => $p
            ->where('filters.tab', 'abertas')
            ->where('meta.page', 2)
            ->where('meta.lastPage', 2)
            ->has('demands', 2));

    $this->get('/demandas?page=0')->assertInertia(fn (Assert $p) => $p->where('meta.page', 1));
    $this->get('/demandas?page=abc')->assertInertia(fn (Assert $p) => $p->where('meta.page', 1));
});

test('lista vazia tem página 1 de 1 e contadores zerados', function () {
    $this->get('/demandas')->assertInertia(fn (Assert $p) => $p
        ->where('meta.total', 0)->where('meta.from', 0)->where('meta.to', 0)
        ->where('meta.lastPage', 1)->where('hasDemands', false));
});

test('busca ignora acentos e caixa', function () {
    Demand::factory()->open()->create(['title' => 'Dúvidas Cobrança']);
    Demand::factory()->open()->create(['title' => 'Outro assunto']);

    $this->get('/demandas?q=DUVIDAS cobranca')->assertInertia(fn (Assert $p) => $p
        ->where('meta.total', 1)->where('demands.0.title', 'Dúvidas Cobrança'));
});

test('busca encontra pelo nome do responsável e pelo solicitante', function () {
    $ana = Assignee::factory()->create(['name' => 'Ana Costa']);
    Demand::factory()->open()->create(['title' => 'X', 'assignee_id' => $ana->id]);
    Demand::factory()->open()->create(['title' => 'Y', 'requester' => 'Carlos']);
    Demand::factory()->open()->create(['title' => 'Z']);

    $this->get('/demandas?q=ana')->assertInertia(fn (Assert $p) => $p->where('meta.total', 1));
    $this->get('/demandas?q=carlos')->assertInertia(fn (Assert $p) => $p->where('meta.total', 1));
});

test('filtros de status, responsável, tipo e prioridade combinam entre si', function () {
    $ana = Assignee::factory()->create();
    $bia = Assignee::factory()->create();
    $alta = Priority::firstWhere('slug', 'alta');
    $tipo = DemandType::first();
    $andamento = Status::findBySlug('em-andamento');

    Demand::factory()->create(['title' => 'Alvo', 'assignee_id' => $ana->id, 'priority_id' => $alta->id, 'demand_type_id' => $tipo->id, 'status_id' => $andamento->id]);
    Demand::factory()->create(['title' => 'Outra pessoa', 'assignee_id' => $bia->id, 'priority_id' => $alta->id, 'demand_type_id' => $tipo->id, 'status_id' => $andamento->id]);
    Demand::factory()->create(['title' => 'Outro status', 'assignee_id' => $ana->id, 'priority_id' => $alta->id, 'demand_type_id' => $tipo->id]);

    $url = "/demandas?responsavel={$ana->id}&prioridade={$alta->id}&tipo={$tipo->id}&status={$andamento->id}";

    $this->get($url)->assertInertia(fn (Assert $p) => $p->where('meta.total', 1)->where('demands.0.title', 'Alvo'));
    $this->get("/demandas?responsavel={$ana->id}")->assertInertia(fn (Assert $p) => $p->where('meta.total', 2));
});

test('prioridade "none" filtra demandas sem prioridade', function () {
    Demand::factory()->open()->create(['title' => 'Sem']);
    Demand::factory()->open()->create(['title' => 'Com', 'priority_id' => Priority::first()->id]);

    $this->get('/demandas?prioridade=none')->assertInertia(fn (Assert $p) => $p
        ->where('meta.total', 1)->where('demands.0.title', 'Sem'));
});

test('filtros e busca combinam com a aba', function () {
    $ana = Assignee::factory()->create();
    Demand::factory()->open()->create(['title' => 'Aberta da Ana', 'assignee_id' => $ana->id]);
    Demand::factory()->completed()->create(['title' => 'Feita da Ana', 'assignee_id' => $ana->id]);

    $this->get("/demandas?tab=concluidas&responsavel={$ana->id}&q=feita")
        ->assertInertia(fn (Assert $p) => $p->where('meta.total', 1)->where('demands.0.title', 'Feita da Ana'));
});

test('contagem de resultados bate com o total filtrado', function () {
    Demand::factory()->count(3)->open()->create(['title' => 'Cobrança']);
    Demand::factory()->count(2)->open()->create(['title' => 'Outra']);

    $this->get('/demandas?q=cobranca')->assertInertia(fn (Assert $p) => $p
        ->where('meta.total', 3)->has('demands', 3));
});

test('demandas excluídas não aparecem na lista nem nas contagens', function () {
    Demand::factory()->open()->create(['title' => 'Viva']);
    Demand::factory()->open()->create(['title' => 'Morta'])->delete();

    $this->get('/demandas?tab=todas')->assertInertia(fn (Assert $p) => $p
        ->where('meta.total', 1)->where('tabs.todas', 1)->where('demands.0.title', 'Viva'));
});

test('retorna as opções de filtro e a última importação', function () {
    Assignee::factory()->create(['name' => 'Zé']);
    Assignee::factory()->create(['name' => 'Ana']);

    $this->get('/demandas')->assertInertia(fn (Assert $p) => $p
        ->has('options.statuses', 8)->has('options.priorities', 4)->has('options.types', 9)
        ->where('options.assignees.0.name', 'Ana')
        ->where('lastImport', null));
});

test('cada linha traz status com cores, prioridade e origem', function () {
    $d = Demand::factory()->imported()->create(['priority_id' => Priority::firstWhere('slug', 'urgente')->id]);

    $this->get('/demandas?tab=todas')->assertInertia(fn (Assert $p) => $p
        ->where('demands.0.id', $d->id)
        ->where('demands.0.status.name', 'Aberta')
        ->where('demands.0.status.color_dot', '#94A3B8')
        ->where('demands.0.priority.name', 'Urgente')
        ->where('demands.0.origin', $d->origin));
});

test('lista roda com número constante de queries', function () {
    Demand::factory()->count(10)->imported()->create(['assignee_id' => Assignee::factory()]);

    \Illuminate\Support\Facades\DB::enableQueryLog();
    $this->get('/demandas');
    $few = count(\Illuminate\Support\Facades\DB::getQueryLog());

    Demand::factory()->count(10)->imported()->create(['assignee_id' => Assignee::factory()]);
    \Illuminate\Support\Facades\DB::flushQueryLog();
    $this->get('/demandas');
    $many = count(\Illuminate\Support\Facades\DB::getQueryLog());

    expect($many)->toBe($few);
});
