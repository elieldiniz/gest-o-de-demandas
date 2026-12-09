<?php

use App\Models\Assignee;
use App\Models\Demand;
use App\Models\DemandType;
use App\Models\ImportBatch;
use App\Models\Status;
use App\Models\User;
use App\Services\DashboardStats;

beforeEach(function () {
    $this->seed();
});

function statusId(string $slug): int
{
    return Status::findBySlug($slug)->id;
}

function mkDemand(string $slug, array $attrs = []): Demand
{
    return Demand::factory()->create(['status_id' => statusId($slug)] + $attrs);
}

function dashStats(): array
{
    return app(DashboardStats::class)->compute();
}

it('kpis_count_all_non_deleted_demands', function () {
    mkDemand('aberta');
    mkDemand('concluida');
    mkDemand('cancelada')->delete();

    expect(dashStats()['total'])->toBe(2);
});

it('pending_counts_aberta_triagem_a_fazer', function () {
    mkDemand('aberta');
    mkDemand('em-triagem');
    mkDemand('a-fazer');
    mkDemand('em-andamento');

    $s = dashStats();
    expect($s['kpis']['pending'])->toBe(3)
        ->and($s['kpis']['inProgress'])->toBe(1)
        ->and($s['kpis']['waiting'])->toBe(0)
        ->and($s['kpis']['completed'])->toBe(0);
});

it('percentages_are_zero_when_empty', function () {
    $s = dashStats();
    expect($s['total'])->toBe(0)
        ->and($s['kpis'])->each->toBe(0)
        ->and($s['byStatus'])->toBe([])
        ->and($s['zeroStatuses'])->toBe([]);
});

it('kpis_ignore_list_filters', function () {
    mkDemand('aberta');
    mkDemand('concluida');
    $this->actingAs(User::factory()->create());

    $this->get('/demandas?tab=concluidas&q=zzz')
        ->assertInertia(fn ($p) => $p->where('stats.total', 2));
});

it('footer_pluralizes_types_and_assignees', function () {
    $t = DemandType::factory()->create();
    mkDemand('aberta', ['demand_type_id' => $t->id, 'assignee_id' => Assignee::factory()->create()->id]);

    $s = dashStats();
    expect($s['typeCount'])->toBe(1)->and($s['assigneeCount'])->toBe(1);
});

it('status_breakdown_orders_by_count_and_lists_zero_statuses', function () {
    mkDemand('aberta');
    mkDemand('concluida');
    mkDemand('concluida');

    $s = dashStats();
    expect(array_column($s['byStatus'], 'name'))->toBe(['Concluída', 'Aberta'])
        ->and($s['zeroStatuses'])->toContain('Em andamento')
        ->and($s['zeroStatuses'])->not->toContain('Aberta');
});

it('assignee_breakdown_groups_null_as_dash', function () {
    $ana = Assignee::factory()->create(['name' => 'Ana Lima']);
    mkDemand('aberta', ['assignee_id' => $ana->id]);
    mkDemand('concluida', ['assignee_id' => $ana->id]);
    mkDemand('aberta');

    $rows = dashStats()['byAssignee'];
    expect($rows[0]['name'])->toBe('Ana Lima')
        ->and($rows[0]['count'])->toBe(2)
        ->and($rows[0]['open'])->toBe(1)
        ->and($rows[1]['name'])->toBe('—');
});

it('type_breakdown_sums_to_total', function () {
    foreach (range(1, 6) as $i) {
        $t = DemandType::factory()->create();
        Demand::factory()->count($i)->create(['demand_type_id' => $t->id]);
    }

    $s = dashStats();
    expect(array_sum(array_column($s['byType'], 'count')))->toBe($s['total'])
        ->and($s['byType'])->toHaveCount(5)
        ->and(end($s['byType'])['name'])->toBe('Outros 2 tipos');
});

it('stats_exclude_soft_deleted', function () {
    $d = mkDemand('aberta');
    $d->delete();

    expect(dashStats()['total'])->toBe(0);
});

it('props_include_stats_and_last_import', function () {
    ImportBatch::factory()->create(['file_name' => 'jira.csv']);
    $this->actingAs(User::factory()->create());

    $this->get('/demandas')->assertInertia(fn ($p) => $p->has('stats.byType')->where('lastImport', 'jira.csv'));
});

it('stats_update_after_status_change', function () {
    $d = mkDemand('aberta');
    expect(dashStats()['kpis']['completed'])->toBe(0);

    $d->update(['status_id' => statusId('concluida')]);
    expect(dashStats()['kpis']['completed'])->toBe(1);
});
