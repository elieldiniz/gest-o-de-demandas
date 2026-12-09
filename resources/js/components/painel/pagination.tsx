import { fmt } from '@/lib/format';
import { PaginationMeta } from '@/types/painel';

interface Props {
    meta: PaginationMeta;
    onPage: (page: number) => void;
}

/** Rodapé da tabela: intervalo exibido, "página X de Y" e Anterior/Próxima. */
export function Pagination({ meta, onPage }: Props) {
    const { page, lastPage, total, from, to } = meta;
    const label = total === 0 ? '0 demandas' : `${fmt(from)}–${fmt(to)} de ${fmt(total)} demandas`;

    return (
        <div
            style={{
                padding: '12px 20px',
                borderTop: '1px solid #EEF0F3',
                display: 'flex',
                flexWrap: 'wrap',
                alignItems: 'center',
                justifyContent: 'space-between',
                gap: 12,
                fontSize: 12.5,
                color: '#64748B',
            }}
        >
            <span className="num">{label}</span>
            <div style={{ display: 'flex', gap: 6, alignItems: 'center' }}>
                <button className="btn2" type="button" disabled={page <= 1} onClick={() => onPage(page - 1)} style={{ height: 32, padding: '0 12px', fontSize: 12.5 }}>
                    Anterior
                </button>
                <span className="num" style={{ padding: '0 6px' }}>
                    página {fmt(page)} de {fmt(Math.max(lastPage, 1))}
                </span>
                <button
                    className="btn2"
                    type="button"
                    disabled={page >= lastPage}
                    onClick={() => onPage(page + 1)}
                    style={{ height: 32, padding: '0 12px', fontSize: 12.5 }}
                >
                    Próxima
                </button>
            </div>
        </div>
    );
}
