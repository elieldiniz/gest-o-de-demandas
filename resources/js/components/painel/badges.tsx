import { Colored } from '@/types/painel';

interface BadgeProps {
    /** Item de lookup (status/prioridade) com cores vindas do servidor. */
    item: Pick<Colored, 'name' | 'color_bg' | 'color_fg' | 'color_dot'>;
    size?: 'md' | 'sm';
}

/** Pílula de status: fundo/texto/ponto coloridos (altura 24px; 22px no mobile). */
export function StatusBadge({ item, size = 'md' }: BadgeProps) {
    const small = size === 'sm';

    return (
        <span
            style={{
                display: 'inline-flex',
                alignItems: 'center',
                gap: 6,
                height: small ? 22 : 24,
                padding: small ? '0 8px' : '0 9px',
                borderRadius: 6,
                fontSize: small ? 11.5 : 12,
                fontWeight: 500,
                whiteSpace: 'nowrap',
                background: item.color_bg ?? '#F1F5F9',
                color: item.color_fg ?? '#475569',
            }}
        >
            <span style={{ width: 6, height: 6, borderRadius: 3, background: item.color_dot ?? '#94A3B8' }} />
            {item.name}
        </span>
    );
}

/** Prioridade ausente exibe indicação neutra ("—"). */
export function PriorityBadge({ item }: { item: BadgeProps['item'] | null }) {
    if (!item) {
        return <span style={{ color: '#94A3B8', fontSize: 12 }}>—</span>;
    }

    return (
        <span
            style={{
                display: 'inline-flex',
                alignItems: 'center',
                gap: 6,
                height: 24,
                padding: '0 9px',
                borderRadius: 6,
                fontSize: 12,
                fontWeight: 500,
                whiteSpace: 'nowrap',
                background: item.color_bg ?? '#F1F5F9',
                color: item.color_fg ?? '#475569',
            }}
        >
            <span style={{ width: 6, height: 6, borderRadius: 3, background: item.color_dot ?? '#94A3B8' }} />
            {item.name}
        </span>
    );
}
