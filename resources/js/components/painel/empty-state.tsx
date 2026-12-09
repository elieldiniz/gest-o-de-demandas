import { ReactNode } from 'react';
import { TableIcon } from './icons';

interface Props {
    title: string;
    description: string;
    children?: ReactNode;
    /** Versão compacta (sem cartão), usada dentro da tabela. */
    compact?: boolean;
}

/** Estado vazio: ícone, título, descrição e ações (como "Nenhuma demanda cadastrada ainda"). */
export function EmptyState({ title, description, children, compact = false }: Props) {
    return (
        <div
            className={compact ? undefined : 'card'}
            style={{ padding: compact ? '48px 24px' : '56px 24px', display: 'flex', flexDirection: 'column', alignItems: 'center', textAlign: 'center' }}
        >
            <span style={{ width: 56, height: 56, borderRadius: 16, background: '#EEF2FF', display: 'flex', alignItems: 'center', justifyContent: 'center', color: '#4F46E5' }}>
                <TableIcon size={26} />
            </span>
            <h2 style={{ margin: '18px 0 0', fontSize: 18, fontWeight: 600 }}>{title}</h2>
            <p style={{ margin: '8px 0 0', fontSize: 14, color: '#64748B', maxWidth: 440, lineHeight: 1.55 }}>{description}</p>
            {children && <div style={{ display: 'flex', flexWrap: 'wrap', gap: 10, marginTop: 22, justifyContent: 'center' }}>{children}</div>}
        </div>
    );
}
