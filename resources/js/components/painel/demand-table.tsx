import { isoToBr, shortName } from '@/lib/format';
import { DemandRow } from '@/types/painel';
import { Avatar } from './avatar';
import { PriorityBadge, StatusBadge } from './badges';
import { IconButton } from './buttons';
import { EyeIcon, PencilIcon, TrashIcon } from './icons';

interface Props {
    rows: DemandRow[];
    loading?: boolean;
    onView: (row: DemandRow) => void;
    onEdit: (row: DemandRow) => void;
    onDelete: (row: DemandRow) => void;
}

const SKELETON_WIDTHS = ['78%', '62%', '88%', '54%', '70%', '66%'];

/** Esqueleto de carregamento da lista (6 linhas, como no protótipo). */
export function DemandListSkeleton() {
    return (
        <div style={{ borderTop: '1px solid #EEF0F3', padding: '18px 20px', display: 'flex', flexDirection: 'column', gap: 16 }} aria-busy="true">
            {SKELETON_WIDTHS.map((w) => (
                <div key={w} style={{ display: 'grid', gridTemplateColumns: '4fr 1fr 1fr 1fr 1fr', gap: 18 }}>
                    <div className="sk" style={{ height: 12, width: w }} />
                    <div className="sk" style={{ height: 12 }} />
                    <div className="sk" style={{ height: 12 }} />
                    <div className="sk" style={{ height: 12 }} />
                    <div className="sk" style={{ height: 12 }} />
                </div>
            ))}
        </div>
    );
}

function dueStyle(row: DemandRow) {
    if (!row.due_date) return { color: '#CBD5E1' };
    if (row.is_overdue) return { color: '#C9353B', fontWeight: 600 };
    return { color: '#475569' };
}

/** Tabela (desktop) e lista compacta (mobile) de demandas. */
export function DemandTable({ rows, onView, onEdit, onDelete }: Props) {
    return (
        <>
            <div className="tbl" style={{ overflowX: 'auto', borderTop: '1px solid #EEF0F3' }}>
                <table>
                    <thead>
                        <tr>
                            <th style={{ width: '40%' }}>Título</th>
                            <th>Tipo</th>
                            <th>Responsável</th>
                            <th>Prioridade</th>
                            <th>Status</th>
                            <th style={{ textAlign: 'right' }}>Cadastro</th>
                            <th style={{ textAlign: 'right' }}>Prazo</th>
                            <th style={{ width: 110 }}>
                                <span style={{ position: 'absolute', left: -9999 }}>Ações</span>
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        {rows.map((r) => (
                            <tr key={r.id}>
                                <td>
                                    <button className="tl" type="button" onClick={() => onView(r)}>
                                        {r.title}
                                    </button>
                                </td>
                                <td style={{ whiteSpace: 'nowrap', color: '#475569' }}>{r.type ?? '—'}</td>
                                <td style={{ whiteSpace: 'nowrap' }}>
                                    <span style={{ display: 'inline-flex', alignItems: 'center', gap: 8, color: '#334155' }}>
                                        <Avatar name={r.assignee} size={24} />
                                        {shortName(r.assignee)}
                                    </span>
                                </td>
                                <td>
                                    {r.priority ? (
                                        <PriorityBadge item={r.priority} />
                                    ) : (
                                        <span style={{ color: '#94A3B8', fontSize: 12.5, whiteSpace: 'nowrap' }}>Não definida</span>
                                    )}
                                </td>
                                <td>
                                    <StatusBadge item={r.status} />
                                </td>
                                <td className="num" style={{ whiteSpace: 'nowrap', color: '#475569', textAlign: 'right' }}>
                                    {isoToBr(r.created_at)}
                                </td>
                                <td className="num" style={{ whiteSpace: 'nowrap', textAlign: 'right', ...dueStyle(r) }}>
                                    {r.due_date ? isoToBr(r.due_date) : '—'}
                                </td>
                                <td>
                                    <div className="acts" style={{ display: 'flex', gap: 2, justifyContent: 'flex-end' }}>
                                        <IconButton label="Visualizar" onClick={() => onView(r)}>
                                            <EyeIcon />
                                        </IconButton>
                                        <IconButton label="Editar" onClick={() => onEdit(r)}>
                                            <PencilIcon />
                                        </IconButton>
                                        <IconButton label="Excluir" onClick={() => onDelete(r)}>
                                            <TrashIcon />
                                        </IconButton>
                                    </div>
                                </td>
                            </tr>
                        ))}
                    </tbody>
                </table>
            </div>

            <div className="mlist" style={{ flexDirection: 'column', gap: 10, padding: '0 12px 12px' }}>
                {rows.map((r) => (
                    <div key={r.id} style={{ border: '1px solid #EEF0F3', borderRadius: 12, padding: 14, display: 'flex', flexDirection: 'column', gap: 10 }}>
                        <button className="tl" type="button" onClick={() => onView(r)} style={{ fontSize: 14 }}>
                            {r.title}
                        </button>
                        <div style={{ display: 'flex', flexWrap: 'wrap', gap: 6 }}>
                            <StatusBadge item={r.status} size="sm" />
                            <span style={{ height: 22, padding: '0 8px', borderRadius: 6, background: '#F1F5F9', color: '#475569', fontSize: 11.5, display: 'inline-flex', alignItems: 'center' }}>
                                {r.type ?? '—'}
                            </span>
                        </div>
                        <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', fontSize: 12, color: '#64748B', paddingTop: 8, borderTop: '1px solid #F1F3F5' }}>
                            <span>
                                {shortName(r.assignee)} · {isoToBr(r.created_at)}
                            </span>
                            <span style={{ display: 'flex' }}>
                                <IconButton label="Editar" onClick={() => onEdit(r)}>
                                    <PencilIcon />
                                </IconButton>
                                <IconButton label="Excluir" onClick={() => onDelete(r)}>
                                    <TrashIcon />
                                </IconButton>
                            </span>
                        </div>
                    </div>
                ))}
            </div>
        </>
    );
}
