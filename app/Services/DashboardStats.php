<?php

namespace App\Services;

use App\Models\Assignee;
use App\Models\Demand;
use App\Models\Status;

/**
 * Indicadores do painel. Sempre sobre todas as demandas não excluídas
 * (independem de aba, busca e filtros) e calculados por agregação no banco.
 */
class DashboardStats
{
    public const TOP_ASSIGNEES = 5;

    public const TOP_TYPES = 4;

    /** @return array<string, mixed> */
    public function compute(): array
    {
        $statuses = Status::query()->ordered()->get()->keyBy('id');

        // Contagem por status em uma única consulta.
        $perStatus = Demand::query()
            ->selectRaw('status_id, count(*) as c')
            ->groupBy('status_id')
            ->pluck('c', 'status_id');

        $total = (int) $perStatus->sum();
        $count = fn (string $slug): int => (int) ($perStatus[$statuses->firstWhere('slug', $slug)?->id] ?? 0);
        $pending = (int) $statuses->filter->is_pending->sum(fn (Status $s) => $perStatus[$s->id] ?? 0);

        $byStatus = $statuses
            ->filter(fn (Status $s) => ($perStatus[$s->id] ?? 0) > 0)
            ->map(fn (Status $s) => [
                'id' => $s->id,
                'name' => $s->name,
                'color' => $s->color_dot,
                'count' => (int) $perStatus[$s->id],
            ])
            ->sortByDesc('count')
            ->values()
            ->all();

        $zeroStatuses = $statuses
            ->filter(fn (Status $s) => ($perStatus[$s->id] ?? 0) === 0)
            ->pluck('name')
            ->values()
            ->all();

        $typeRows = Demand::query()
            ->join('demand_types', 'demand_types.id', '=', 'demands.demand_type_id')
            ->selectRaw('demand_types.name as name, count(*) as c')
            ->groupBy('demand_types.id', 'demand_types.name')
            ->orderByDesc('c')
            ->orderBy('demand_types.name')
            ->get();

        $assignees = $this->assigneeBreakdown($statuses);

        return [
            'total' => $total,
            'kpis' => [
                'pending' => $pending,
                'inProgress' => $count('em-andamento'),
                'waiting' => $count('aguardando-terceiros'),
                'completed' => $count(Status::SLUG_COMPLETED),
            ],
            'typeCount' => $typeRows->count(),
            'assigneeCount' => count($assignees),
            'byStatus' => $byStatus,
            'zeroStatuses' => $total > 0 ? $zeroStatuses : [],
            'byAssignee' => array_slice($assignees, 0, self::TOP_ASSIGNEES),
            'byType' => $this->typeBreakdown($typeRows),
        ];
    }

    /** @return list<array<string, mixed>> */
    private function assigneeBreakdown($statuses): array
    {
        $names = Assignee::query()->pluck('name', 'id');

        $rows = Demand::query()
            ->selectRaw('assignee_id, status_id, count(*) as c')
            ->groupBy('assignee_id', 'status_id')
            ->get();

        $groups = [];
        foreach ($rows as $row) {
            $key = $row->assignee_id ?? 0;
            $status = $statuses[$row->status_id];
            $g = &$groups[$key];
            $g['name'] ??= $row->assignee_id ? ($names[$row->assignee_id] ?? '—') : '—';
            $g['count'] = ($g['count'] ?? 0) + $row->c;
            $g['open'] = ($g['open'] ?? 0) + ($status->is_open ? $row->c : 0);
            $g['segments'][] = ['name' => $status->name, 'color' => $status->color_dot, 'count' => (int) $row->c, 'order' => $status->sort_order];
            unset($g);
        }

        $list = array_map(function (array $g) {
            usort($g['segments'], fn ($a, $b) => [$b['count'], $a['order']] <=> [$a['count'], $b['order']]);
            $g['segments'] = array_map(fn ($s) => ['name' => $s['name'], 'color' => $s['color'], 'count' => $s['count']], $g['segments']);

            return $g;
        }, array_values($groups));

        usort($list, fn ($a, $b) => [$b['count'], $a['name']] <=> [$a['count'], $b['name']]);

        return $list;
    }

    /** Top 4 tipos + "Outros N tipos" somando o restante. */
    private function typeBreakdown($rows): array
    {
        $list = $rows->map(fn ($r) => ['name' => $r->name, 'count' => (int) $r->c])->all();
        $top = array_slice($list, 0, self::TOP_TYPES);

        if (count($list) > self::TOP_TYPES) {
            $rest = array_slice($list, self::TOP_TYPES);
            $top[] = [
                'name' => 'Outros '.count($rest).' tipos',
                'count' => array_sum(array_column($rest, 'count')),
            ];
        }

        return $top;
    }
}
