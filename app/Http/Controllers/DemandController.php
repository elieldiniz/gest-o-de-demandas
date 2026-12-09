<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreDemandRequest;
use App\Http\Requests\UpdateDemandRequest;
use App\Http\Resources\DemandResource;
use App\Models\Assignee;
use App\Models\Demand;
use App\Models\DemandType;
use App\Models\ImportBatch;
use App\Models\Priority;
use App\Models\Status;
use App\Services\DashboardStats;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DemandController extends Controller
{
    /** Valor do filtro de prioridade para demandas sem prioridade ("Não definida"). */
    public const PRIORITY_NONE = 'none';

    /** Detalhe completo da demanda (JSON, usado pelo modal). */
    public function show(Demand $demand): JsonResponse
    {
        $demand->load(['type', 'status', 'priority', 'assignee', 'importBatch']);

        return response()->json(['data' => DemandResource::make($demand)->resolve()]);
    }

    public function store(StoreDemandRequest $request): RedirectResponse
    {
        $demand = Demand::create($request->demandAttributes() + ['created_by' => $request->user()->id]);
        $demand->load('status');

        // Após criar: página 1, sem busca/filtros, na aba onde a demanda aparece.
        $tab = match ($demand->status->slug) {
            Status::SLUG_COMPLETED => Demand::TAB_COMPLETED,
            'cancelada' => Demand::TAB_ALL,
            default => Demand::TAB_OPEN,
        };

        return redirect()->route('demandas.index', $tab === Demand::TAB_OPEN ? [] : ['tab' => $tab])
            ->with('toast', ['title' => 'Demanda cadastrada', 'message' => $demand->title]);
    }

    public function update(UpdateDemandRequest $request, Demand $demand): RedirectResponse
    {
        $demand->update($request->demandAttributes());

        return back()->with('toast', ['title' => 'Demanda atualizada', 'message' => $demand->title]);
    }

    public function destroy(Demand $demand): RedirectResponse
    {
        $demand->delete();

        return back()->with('toast', ['title' => 'Demanda excluída', 'message' => $demand->title]);
    }

    public function index(Request $request, DashboardStats $stats): Response
    {
        $perPage = (int) config('demandas.per_page', 10);

        $tab = in_array($request->query('tab'), Demand::TABS, true) ? $request->query('tab') : Demand::TAB_OPEN;
        $filters = [
            'q' => trim((string) $request->query('q', '')),
            'status' => $this->intOrNull($request->query('status')),
            'responsavel' => $this->intOrNull($request->query('responsavel')),
            'tipo' => $this->intOrNull($request->query('tipo')),
            'prioridade' => $request->query('prioridade') === self::PRIORITY_NONE
                ? self::PRIORITY_NONE
                : $this->intOrNull($request->query('prioridade')),
        ];

        // Base filtrada (busca + filtros); as abas só dividem este conjunto.
        $base = fn (): Builder => $this->filtered($filters);

        $tabs = [
            Demand::TAB_OPEN => $base()->tab(Demand::TAB_OPEN)->count(),
            Demand::TAB_COMPLETED => $base()->tab(Demand::TAB_COMPLETED)->count(),
            Demand::TAB_ALL => $base()->tab(Demand::TAB_ALL)->count(),
        ];

        $total = $tabs[$tab];
        $lastPage = max(1, (int) ceil($total / $perPage));
        $page = min(max((int) $request->query('page', 1), 1), $lastPage);

        $rows = $base()
            ->tab($tab)
            ->with(['type', 'status', 'priority', 'assignee', 'importBatch'])
            ->newestFirst()
            ->forPage($page, $perPage)
            ->get();

        return Inertia::render('demandas/index', [
            'demands' => DemandResource::collection($rows)->resolve(),
            'meta' => [
                'page' => $page,
                'lastPage' => $lastPage,
                'total' => $total,
                'from' => $total === 0 ? 0 : (($page - 1) * $perPage) + 1,
                'to' => $total === 0 ? 0 : (($page - 1) * $perPage) + $rows->count(),
                'perPage' => $perPage,
            ],
            'tabs' => $tabs,
            'filters' => ['tab' => $tab] + $filters,
            'options' => [
                'statuses' => Status::query()->active()->ordered()->get()
                    ->map(fn (Status $s) => $s->only(['id', 'name', 'slug', 'is_open', 'color_bg', 'color_fg', 'color_dot'])),
                'priorities' => Priority::query()->active()->ordered()->get()
                    ->map(fn (Priority $p) => $p->only(['id', 'name', 'slug', 'color_bg', 'color_fg', 'color_dot'])),
                'assignees' => Assignee::query()->orderBy('name')->get(['id', 'name']),
                'types' => DemandType::query()->active()->ordered()->get(['id', 'name']),
            ],
            'stats' => $stats->compute(),
            'hasDemands' => Demand::query()->exists(),
            'lastImport' => ImportBatch::latestOne()?->file_name,
        ]);
    }

    /**
     * Aplica busca e filtros (sem a aba) sobre as demandas não excluídas.
     *
     * @param  array{q: string, status: ?int, responsavel: ?int, tipo: ?int, prioridade: int|string|null}  $filters
     */
    private function filtered(array $filters): Builder
    {
        $query = Demand::query()
            ->search($filters['q'])
            ->ofStatus($filters['status'])
            ->ofAssignee($filters['responsavel'])
            ->ofType($filters['tipo']);

        if ($filters['prioridade'] === self::PRIORITY_NONE) {
            $query->whereNull('demands.priority_id');
        } else {
            $query->ofPriority($filters['prioridade']);
        }

        return $query;
    }

    private function intOrNull(mixed $value): ?int
    {
        return is_numeric($value) && (int) $value > 0 ? (int) $value : null;
    }
}
