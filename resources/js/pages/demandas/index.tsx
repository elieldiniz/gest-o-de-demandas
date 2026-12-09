import { Button } from '@/components/painel/buttons';
import { Dashboard } from '@/components/painel/dashboard';
import { DeleteDemandModal, DemandFormModal, DemandViewModal } from '@/components/painel/demand-modals';
import { DemandTable } from '@/components/painel/demand-table';
import { DemandToolbar } from '@/components/painel/demand-toolbar';
import { EmptyState } from '@/components/painel/empty-state';
import { PlusIcon, UploadIcon } from '@/components/painel/icons';
import { ImportModal } from '@/components/painel/import-modal';
import { Pagination } from '@/components/painel/pagination';
import PainelLayout from '@/layouts/painel-layout';
import { DashboardStatsData, DemandFilters, DemandOptions, DemandRow, PaginationMeta, TabCounts } from '@/types/painel';
import { Head, router } from '@inertiajs/react';
import { useState } from 'react';

interface Props {
    demands: { data: DemandRow[] } | DemandRow[];
    meta: PaginationMeta;
    tabs: TabCounts;
    filters: DemandFilters;
    options: DemandOptions;
    stats: DashboardStatsData;
    hasDemands: boolean;
    lastImport: string | null;
}

const EMPTY: Partial<DemandFilters> = { q: '', status: null, responsavel: null, tipo: null, prioridade: null };

export default function DemandasIndex({ demands, meta, tabs, filters, options, stats, hasDemands, lastImport }: Props) {
    const rows = Array.isArray(demands) ? demands : demands.data;
    const [loading, setLoading] = useState(false);

    const visit = (next: Partial<DemandFilters> & { page?: number }) => {
        const merged = { ...filters, ...next };
        const params: Record<string, string | number> = {};
        if (merged.tab !== 'abertas') params.tab = merged.tab;
        if (merged.q) params.q = merged.q;
        if (merged.status) params.status = merged.status;
        if (merged.responsavel) params.responsavel = merged.responsavel;
        if (merged.tipo) params.tipo = merged.tipo;
        if (merged.prioridade) params.prioridade = merged.prioridade;
        if (next.page && next.page > 1) params.page = next.page;

        router.get('/demandas', params, {
            preserveState: true,
            preserveScroll: true,
            replace: true,
            onStart: () => setLoading(true),
            onFinish: () => setLoading(false),
        });
    };

    const change = (next: Partial<DemandFilters>) => visit({ ...next, page: 1 });
    const clear = () => visit({ ...EMPTY, page: 1 });

    // Ações por linha: modais de detalhe/edição/exclusão chegam na Fase 7.
    const [form, setForm] = useState<{ open: boolean; demand: DemandRow | null }>({ open: false, demand: null });
    const [viewing, setViewing] = useState<DemandRow | null>(null);
    const [deleting, setDeleting] = useState<DemandRow | null>(null);
    const openNew = () => setForm({ open: true, demand: null });
    const openEdit = (d: DemandRow) => {
        setViewing(null);
        setForm({ open: true, demand: d });
    };
    const [importing, setImporting] = useState(false);
    const openImport = () => setImporting(true);

    return (
        <PainelLayout syncLabel={lastImport ? `Última importação: ${lastImport}` : 'Nenhuma importação ainda'}>
            <Head title="Demandas" />
            <div style={{ display: 'flex', flexWrap: 'wrap', alignItems: 'flex-end', justifyContent: 'space-between', gap: 16 }}>
                <div>
                    <h1 style={{ margin: 0, fontSize: 26, lineHeight: 1.2, fontWeight: 600, letterSpacing: '-0.02em' }}>Demandas</h1>
                    <p style={{ margin: '6px 0 0', fontSize: 14, color: '#64748B', lineHeight: 1.5 }}>
                        Acompanhe o volume, o andamento e os responsáveis de todas as demandas da equipe.
                    </p>
                </div>
                <div style={{ display: 'flex', flexWrap: 'wrap', gap: 10 }}>
                    <Button variant="secondary" onClick={openImport}>
                        <UploadIcon size={16} />
                        Importar do Jira
                    </Button>
                    <Button onClick={openNew}>
                        <PlusIcon size={16} />
                        Nova demanda
                    </Button>
                </div>
            </div>

            {!hasDemands ? (
                <div style={{ marginTop: 24 }}>
                    <EmptyState
                        title="Nenhuma demanda cadastrada ainda"
                        description="Comece importando o arquivo exportado do Jira ou cadastre a primeira demanda manualmente."
                    >
                        <Button onClick={openImport}>Importar do Jira</Button>
                        <Button variant="secondary" onClick={openNew}>
                            Cadastrar manualmente
                        </Button>
                    </EmptyState>
                </div>
            ) : (
                <>
                    <div style={{ marginTop: 24 }}>
                        <Dashboard stats={stats} />
                    </div>

                    <section className="card" style={{ marginTop: 16 }} aria-label="Lista de demandas">
                        <DemandToolbar filters={filters} tabs={tabs} options={options} total={meta.total} onChange={change} onClear={clear} />
                        <div style={{ opacity: loading ? 0.6 : 1, transition: 'opacity .15s' }} aria-busy={loading}>
                            {rows.length === 0 ? (
                                hasDemands ? (
                                    <EmptyState
                                        compact
                                        title="Nenhuma demanda encontrada"
                                        description="Nada corresponde à busca e aos filtros atuais."
                                    >
                                        <Button variant="secondary" onClick={clear}>
                                            Limpar busca e filtros
                                        </Button>
                                    </EmptyState>
                                ) : (
                                    <EmptyState
                                        compact
                                        title="Nenhuma demanda cadastrada ainda"
                                        description="Cadastre a primeira demanda ou importe um arquivo CSV do Jira."
                                    />
                                )
                            ) : (
                                <DemandTable rows={rows} onView={setViewing} onEdit={openEdit} onDelete={setDeleting} />
                            )}
                        </div>
                        {rows.length > 0 && <Pagination meta={meta} onPage={(page) => visit({ page })} />}
                    </section>
                </>
            )}
            <ImportModal open={importing} statuses={options.statuses} onClose={() => setImporting(false)} />
            <DemandFormModal open={form.open} demand={form.demand} options={options} onClose={() => setForm((f) => ({ ...f, open: false }))} />
            <DemandViewModal demand={viewing} onClose={() => setViewing(null)} onEdit={openEdit} />
            <DeleteDemandModal demand={deleting} onClose={() => setDeleting(null)} />
        </PainelLayout>
    );
}
