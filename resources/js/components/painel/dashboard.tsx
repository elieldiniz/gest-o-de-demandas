import { fmt, initials, pct, plural, wpct } from '@/lib/format';
import { DashboardStatsData } from '@/types/painel';

const card = { padding: '20px 22px' } as const;
const track = { background: '#F1F3F5' } as const;

function Heading({ title, aside }: { title: string; aside: string }) {
    return (
        <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'baseline', marginBottom: 18 }}>
            <h2 style={{ margin: 0, fontSize: 14, fontWeight: 600 }}>{title}</h2>
            <span className="num" style={{ fontSize: 12, color: '#64748B' }}>
                {aside}
            </span>
        </div>
    );
}

/** Cinco KPIs + blocos "Por status", "Por responsável" e "Por tipo". */
export function Dashboard({ stats }: { stats: DashboardStatsData }) {
    const { total, kpis } = stats;
    const cards = [
        {
            label: 'Total de demandas',
            value: total,
            bar: total ? '100%' : '0%',
            bg: '#EEF2FF',
            fg: '#6366F1',
            foot: `${plural(stats.typeCount, 'tipo', 'tipos')} · ${plural(stats.assigneeCount, 'responsável', 'responsáveis')}`,
        },
        {
            label: 'Pendentes',
            value: kpis.pending,
            bar: wpct(kpis.pending, total),
            bg: '#F1F5F9',
            fg: '#94A3B8',
            foot: 'Aberta, Em triagem ou A fazer',
        },
        {
            label: 'Em andamento',
            value: kpis.inProgress,
            bar: wpct(kpis.inProgress, total),
            bg: '#EFF6FF',
            fg: '#3B82F6',
            foot: `${pct(kpis.inProgress, total)} do total`,
        },
        {
            label: 'Aguardando terceiros',
            value: kpis.waiting,
            bar: wpct(kpis.waiting, total),
            bg: '#FFFBEB',
            fg: '#E0A526',
            foot: `${pct(kpis.waiting, total)} do total`,
        },
        {
            label: 'Concluídas',
            value: kpis.completed,
            bar: wpct(kpis.completed, total),
            bg: '#ECFDF3',
            fg: '#22A06B',
            foot: `${pct(kpis.completed, total)} do total`,
        },
    ];
    const maxType = stats.byType.length ? Math.max(...stats.byType.map((t) => t.count)) : 1;

    return (
        <>
            <section aria-label="Indicadores" style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fit, minmax(150px, 1fr))', gap: 16 }}>
                {cards.map((k) => (
                    <div key={k.label} className="card" style={{ padding: '18px 20px 16px', display: 'flex', flexDirection: 'column', gap: 14 }}>
                        <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', gap: 8 }}>
                            <span style={{ fontSize: 13, fontWeight: 500, color: '#475569' }}>{k.label}</span>
                            <span
                                style={{
                                    width: 30,
                                    height: 30,
                                    borderRadius: 8,
                                    flex: 'none',
                                    background: k.bg,
                                    display: 'flex',
                                    alignItems: 'center',
                                    justifyContent: 'center',
                                }}
                            >
                                <span style={{ width: 8, height: 8, borderRadius: 4, background: k.fg }} />
                            </span>
                        </div>
                        <div className="num" style={{ fontSize: 30, lineHeight: 1, fontWeight: 600, letterSpacing: '-0.02em' }}>
                            {fmt(k.value)}
                        </div>
                        <div>
                            <div style={{ height: 4, borderRadius: 2, ...track }}>
                                <div style={{ height: 4, borderRadius: 2, width: k.bar, background: k.fg, transition: 'width .5s ease' }} />
                            </div>
                            <div className="num" style={{ fontSize: 12, color: '#64748B', marginTop: 8 }}>
                                {k.foot}
                            </div>
                        </div>
                    </div>
                ))}
            </section>

            <section
                aria-label="Gráficos"
                style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fit, minmax(300px, 1fr))', gap: 16, marginTop: 16 }}
            >
                <div className="card" style={card}>
                    <Heading title="Por status" aside={`${fmt(total)} ${total === 1 ? 'demanda' : 'demandas'}`} />
                    <div style={{ display: 'flex', flexDirection: 'column', gap: 14 }}>
                        {stats.byStatus.map((s) => (
                            <div key={s.id}>
                                <div style={{ display: 'flex', justifyContent: 'space-between', fontSize: 13, marginBottom: 6 }}>
                                    <span style={{ display: 'flex', alignItems: 'center', gap: 8, color: '#334155' }}>
                                        <span style={{ width: 8, height: 8, borderRadius: 2, background: s.color ?? '#94A3B8' }} />
                                        {s.name}
                                    </span>
                                    <span className="num" style={{ fontWeight: 600 }}>
                                        {fmt(s.count)} <span style={{ color: '#94A3B8', fontWeight: 400 }}>{pct(s.count, total)}</span>
                                    </span>
                                </div>
                                <div style={{ height: 6, borderRadius: 3, ...track }}>
                                    <div
                                        style={{
                                            height: 6,
                                            borderRadius: 3,
                                            minWidth: 6,
                                            width: wpct(s.count, total),
                                            background: s.color ?? '#94A3B8',
                                            transition: 'width .5s ease',
                                        }}
                                    />
                                </div>
                            </div>
                        ))}
                    </div>
                    {stats.zeroStatuses.length > 0 && (
                        <p
                            style={{
                                margin: '16px 0 0',
                                paddingTop: 14,
                                borderTop: '1px dashed #E2E8F0',
                                fontSize: 12,
                                color: '#94A3B8',
                                lineHeight: 1.5,
                            }}
                        >
                            Sem registros: {stats.zeroStatuses.join(', ')}
                        </p>
                    )}
                </div>

                <div className="card" style={card}>
                    <Heading title="Por responsável" aside={plural(stats.assigneeCount, 'pessoa', 'pessoas')} />
                    <div style={{ display: 'flex', flexDirection: 'column', gap: 18 }}>
                        {stats.byAssignee.map((p) => (
                            <div key={p.name}>
                                <div style={{ display: 'flex', alignItems: 'center', gap: 12, marginBottom: 10 }}>
                                    <span
                                        style={{
                                            width: 34,
                                            height: 34,
                                            flex: 'none',
                                            borderRadius: 17,
                                            background: '#EEF2FF',
                                            color: '#4338CA',
                                            fontSize: 12.5,
                                            fontWeight: 600,
                                            display: 'flex',
                                            alignItems: 'center',
                                            justifyContent: 'center',
                                        }}
                                    >
                                        {initials(p.name)}
                                    </span>
                                    <div style={{ flex: 1, minWidth: 0 }}>
                                        <div
                                            style={{
                                                fontSize: 13.5,
                                                fontWeight: 500,
                                                whiteSpace: 'nowrap',
                                                overflow: 'hidden',
                                                textOverflow: 'ellipsis',
                                            }}
                                        >
                                            {p.name}
                                        </div>
                                        <div className="num" style={{ fontSize: 12, color: '#64748B', marginTop: 2 }}>
                                            {fmt(p.count)} no total · {fmt(p.open)} em aberto
                                        </div>
                                    </div>
                                </div>
                                <div style={{ display: 'flex', height: 8, borderRadius: 4, overflow: 'hidden', gap: 2, ...track }}>
                                    {p.segments.map((g) => (
                                        <div
                                            key={g.name}
                                            title={`${g.name}: ${fmt(g.count)}`}
                                            style={{ minWidth: 6, width: wpct(g.count, p.count), background: g.color ?? '#94A3B8' }}
                                        />
                                    ))}
                                </div>
                            </div>
                        ))}
                    </div>
                </div>

                <div className="card" style={card}>
                    <Heading title="Por tipo" aside={plural(stats.typeCount, 'tipo', 'tipos')} />
                    <div style={{ display: 'flex', flexDirection: 'column', gap: 11 }}>
                        {stats.byType.map((t) => (
                            <div
                                key={t.name}
                                style={{ display: 'grid', gridTemplateColumns: '128px 1fr 44px', gap: 12, alignItems: 'center', fontSize: 13 }}
                            >
                                <span style={{ color: '#334155', whiteSpace: 'nowrap', overflow: 'hidden', textOverflow: 'ellipsis' }}>{t.name}</span>
                                <div style={{ height: 6, borderRadius: 3, ...track }}>
                                    <div
                                        style={{
                                            height: 6,
                                            borderRadius: 3,
                                            width: wpct(t.count, maxType),
                                            background: '#818CF8',
                                            transition: 'width .5s ease',
                                        }}
                                    />
                                </div>
                                <span className="num" style={{ textAlign: 'right', fontWeight: 600 }}>
                                    {fmt(t.count)}
                                </span>
                            </div>
                        ))}
                    </div>
                </div>
            </section>
        </>
    );
}
