import { initials } from '@/lib/format';

interface AvatarProps {
    name?: string | null;
    /** Diâmetro em px (padrão 24, como na tabela; 32 no cabeçalho; 34 no gráfico). */
    size?: number;
    className?: string;
}

/** Círculo com as iniciais do nome, nas cores do design (#EEF2FF / #4338CA). */
export function Avatar({ name, size = 24, className }: AvatarProps) {
    const font = size >= 34 ? 12.5 : size >= 32 ? 12 : 10.5;

    return (
        <span
            className={className}
            style={{
                width: size,
                height: size,
                borderRadius: size / 2,
                background: '#EEF2FF',
                color: '#4338CA',
                fontSize: font,
                fontWeight: 600,
                display: 'inline-flex',
                alignItems: 'center',
                justifyContent: 'center',
                flex: 'none',
            }}
        >
            {initials(name)}
        </span>
    );
}
