<?php

use App\Models\Assignee;
use App\Models\Demand;
use App\Models\DemandType;
use App\Models\Priority;
use App\Models\Status;
use App\Models\User;

beforeEach(function () {
    $this->seed();
    $this->user = User::factory()->create();
    $this->actingAs($this->user);
});

function payload(array $over = []): array
{
    return array_merge([
        'title' => 'Corrigir relatório',
        'description' => null,
        'demand_type_id' => DemandType::firstOrCreate(['slug' => 'bug'], ['name' => 'Bug'])->id,
        'status_id' => Status::findBySlug('aberta')->id,
        'priority_id' => null,
        'assignee' => 'Ana Lima',
        'requester' => null,
        'due_date' => null,
    ], $over);
}

it('create_demand_with_required_fields', function () {
    $this->post('/demandas', payload())->assertRedirect('/demandas')->assertSessionHas('toast');

    $d = Demand::first();
    expect($d->title)->toBe('Corrigir relatório')->and($d->assignee->name)->toBe('Ana Lima');
});

it('title_is_required_and_trimmed', function () {
    $this->post('/demandas', payload(['title' => '']))->assertSessionHasErrors(['title' => 'Informe um título para a demanda.']);
    $this->post('/demandas', payload(['title' => '  Ajuste  ']));
    expect(Demand::first()->title)->toBe('Ajuste');
});

it('whitespace_only_title_is_invalid', function () {
    $this->post('/demandas', payload(['title' => '   ']))->assertSessionHasErrors('title');
    expect(Demand::count())->toBe(0);
});

it('assignee_is_required', function () {
    $this->post('/demandas', payload(['assignee' => '  ']))->assertSessionHasErrors(['assignee' => 'Informe o responsável.']);
});

it('invalid_due_date_is_rejected', function () {
    $this->post('/demandas', payload(['due_date' => '31/02/2026']))->assertSessionHasErrors('due_date');
    $this->post('/demandas', payload(['due_date' => '2026-12-31']))->assertSessionDoesntHaveErrors();
    expect(Demand::first()->due_date->toDateString())->toBe('2026-12-31');
});

it('unknown_type_status_priority_rejected', function () {
    $this->post('/demandas', payload(['demand_type_id' => 9999, 'status_id' => 9999, 'priority_id' => 9999]))
        ->assertSessionHasErrors(['demand_type_id', 'status_id', 'priority_id']);
});

it('created_by_and_created_at_are_set', function () {
    $this->post('/demandas', payload(['priority_id' => Priority::first()->id]));
    $d = Demand::first();
    expect($d->created_by)->toBe($this->user->id)->and($d->created_at->isToday())->toBeTrue();
});

it('reuses_existing_assignee_case_insensitively', function () {
    Assignee::factory()->create(['name' => 'Ana Lima']);
    $this->post('/demandas', payload(['assignee' => 'ana lima']));
    expect(Assignee::count())->toBe(1);
});

it('update_changes_fields_and_dashboard', function () {
    $d = Demand::factory()->create();
    $this->put("/demandas/{$d->id}", payload(['title' => 'Novo']))->assertSessionHas('toast');
    expect($d->fresh()->title)->toBe('Novo');
});

it('update_preserves_created_at_and_origin', function () {
    $d = Demand::factory()->imported()->create(['created_at' => '2026-01-10', 'jira_status' => 'To Do', 'source_line' => 7]);
    $batch = $d->import_batch_id;
    $this->put("/demandas/{$d->id}", payload());
    $d->refresh();
    expect($d->created_at->toDateString())->toBe('2026-01-10')
        ->and($d->jira_status)->toBe('To Do')
        ->and($d->source_line)->toBe(7)
        ->and($d->import_batch_id)->toBe($batch);
});

it('moving_to_concluida_appears_in_concluidas_tab', function () {
    $d = Demand::factory()->open()->create();
    $this->put("/demandas/{$d->id}", payload(['status_id' => Status::findBySlug('concluida')->id]));
    $this->get('/demandas?tab=concluidas')->assertInertia(fn ($p) => $p->where('meta.total', 1));
});

it('update_deleted_demand_returns_404', function () {
    $d = Demand::factory()->create();
    $d->delete();
    $this->put("/demandas/{$d->id}", payload())->assertNotFound();
});

it('delete_is_soft_and_hidden_everywhere', function () {
    $d = Demand::factory()->create();
    $this->delete("/demandas/{$d->id}")->assertSessionHas('toast');
    expect(Demand::count())->toBe(0)->and(Demand::withTrashed()->count())->toBe(1);
    $this->get('/demandas')->assertInertia(fn ($p) => $p->where('meta.total', 0)->where('stats.total', 0));
});

it('show_returns_all_fields_including_origin', function () {
    $d = Demand::factory()->imported()->create(['requester' => 'Bia']);
    $this->getJson("/demandas/{$d->id}")->assertOk()
        ->assertJsonPath('data.requester', 'Bia')
        ->assertJsonPath('data.origin', fn ($v) => $v !== null)
        ->assertJsonStructure(['data' => ['title', 'type', 'assignee', 'due_date', 'created_at', 'jira_status', 'description']]);
});

it('redirect_tab_after_create_depends_on_status', function () {
    $this->post('/demandas', payload(['status_id' => Status::findBySlug('concluida')->id]))->assertRedirect('/demandas?tab=concluidas');
    $this->post('/demandas', payload(['status_id' => Status::findBySlug('cancelada')->id, 'title' => 'x']))->assertRedirect('/demandas?tab=todas');
    $this->post('/demandas', payload(['title' => 'y']))->assertRedirect('/demandas');
});

it('crud_requires_authentication', function () {
    auth()->logout();
    $this->post('/demandas', payload())->assertRedirect('/login');
});
