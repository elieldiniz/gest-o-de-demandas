import { fmt } from '@/lib/format';
import { DemandFilters, DemandOptions, TabCounts } from '@/types/painel';
import { useEffect, useRef, useState } from 'react';
import { FilterSelect } from './form';
import { SearchIcon } from './icons';

const TABS: { id: DemandFilters['tab']; label: string }[] = [
    { id: 'abertas', label: 'Em aberto' },
    { id: 'concluidas', label: 'Concluídas' },
    { id: 'todas', label: 'Todas' },
];

interface Props {
    filters: DemandFilters;
    tabs: TabCounts;
    options: DemandOptions;
    total: number;
    onChange: (next: Partial<DemandFilters>) => void;
    onClear: () => void;
}

/** Abas, busca e filtros da lista (com "Limpar filtros" e o rótulo de resultados). */
export function DemandToolbar({ filters, tabs, options, total, onChange, onClear }: Props) {
    const [q, setQ] = useState(filters.q);
    const first = useRef(true);

    // Mantém o campo em sincronia quando os filtros são limpos de fora.
    useEffect(() => {
        setQ(filters.q);
    }, [filters.q]);

    // Busca com debounce de 300ms.
    useEffect(() => {
        if (first.current) {
            first.current = false;
            return;
        }
        if (q === filters.q) return;
        const t = setTimeout(() => onChange({ q }), 300);
        return () => clearTimeout(t);
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [q]);

    const anyFilter = !!(filters.q || filters.status || filters.responsavel || filters.tipo || filters.prioridade);
    const resultLabel = `${fmt(total)} ${total === 1 ? 'demanda' : 'demandas'}`;
    const toId = (v: string) => (v === '' ? null : Number(v));

    return (
        <>
            <div style={{ padding: '16px 20px', display: 'flex', flexWrap: 'wrap', alignItems: 'center', gap: 12 }}>
                <div role="tablist" aria-label="Visão" style={{ display: 'flex', padding: 3, background: '#F1F3F5', borderRadius: 10, overflowX: 'auto' }}>
                    {TABS.map((t) => {
                        const sel = filters.tab === t.id;

                        return (
                            <button
                                key={t.id}
                                role="tab"
                                type="button"
                                aria-selected={sel}
                                onClick={() => onChange({ tab: t.id })}
                                style={{
                                    height: 30,
                                    padding: '0 12px',
                                    border: 0,
                                    borderRadius: 8,
                                    fontSize: 13,
                                    whiteSpace: 'nowrap',
                                    background: sel ? '#fff' : 'transparent',
                                    boxShadow: sel ? '0 1px 2px rgba(15,23,42,0.08)' : 'none',
                                    fontWeight: sel ? 600 : 500,
                                    color: sel ? '#0F172A' : '#475569',
                                }}
                            >
                                {t.label}{' '}
                                <span className="num" style={{ opacity: 0.7, fontWeight: 500 }}>
                                    {fmt(tabs[t.id])}
                                </span>
                            </button>
                        );
                    })}
                </div>
                <span style={{ flex: 1 }} />
                <label
                    className="srch"
                    style={{ display: 'flex', alignItems: 'center', gap: 8, height: 36, padding: '0 12px', border: '1px solid #E2E8F0', borderRadius: 10, background: '#fff', flex: '0 1 300px', minWidth: 200, color: '#94A3B8' }}
                >
                    <SearchIcon size={16} />
                    <input
                        type="search"
                        value={q}
                        onChange={(e) => setQ(e.target.value)}
                        placeholder="Buscar por título ou código"
                        aria-label="Buscar demandas"
                        style={{ border: 0, outline: 0, font: 'inherit', fontSize: 13, width: '100%', background: 'transparent', color: '#0F172A' }}
                    />
                </label>
            </div>
            <div style={{ padding: '0 20px 14px', display: 'flex', flexWrap: 'wrap', alignItems: 'center', gap: 8 }}>
                <FilterSelect
                    label="Filtrar por status"
                    placeholder="Status: todos"
                    value={filters.status?.toString() ?? ''}
                    active={!!filters.status}
                    options={options.statuses.map((s) => ({ value: s.id, label: s.name }))}
                    onValueChange={(v) => onChange({ status: toId(v) })}
                />
                <FilterSelect
                    label="Filtrar por responsável"
                    placeholder="Responsável: todos"
                    value={filters.responsavel?.toString() ?? ''}
                    active={!!filters.responsavel}
                    options={options.assignees.map((a) => ({ value: a.id, label: a.name }))}
                    onValueChange={(v) => onChange({ responsavel: toId(v) })}
                />
                <FilterSelect
                    label="Filtrar por tipo"
                    placeholder="Tipo: todos"
                    value={filters.tipo?.toString() ?? ''}
                    active={!!filters.tipo}
                    options={options.types.map((t) => ({ value: t.id, label: t.name }))}
                    onValueChange={(v) => onChange({ tipo: toId(v) })}
                />
                <FilterSelect
                    label="Filtrar por prioridade"
                    placeholder="Prioridade: todas"
                    value={filters.prioridade?.toString() ?? ''}
                    active={!!filters.prioridade}
                    options={[...options.priorities.map((p) => ({ value: p.id, label: p.name })), { value: 'none', label: 'Não definida' }]}
                    onValueChange={(v) => onChange({ prioridade: v === '' ? null : v === 'none' ? 'none' : Number(v) })}
                />
                {anyFilter && (
                    <button
                        type="button"
                        onClick={onClear}
                        style={{ height: 32, padding: '0 8px', border: 0, background: 'transparent', fontSize: 12.5, color: '#4F46E5', fontWeight: 500 }}
                    >
                        Limpar filtros
                    </button>
                )}
                <span className="num" style={{ marginLeft: 'auto', fontSize: 12.5, color: '#64748B' }}>
                    {resultLabel}
                </span>
            </div>
        </>
    );
}
