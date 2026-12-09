interface Props {
    /** Largura CSS (ex.: "42%") ou valor numérico 0–100. */
    value: number | string;
    color?: string;
    height?: number;
    track?: string;
    label?: string;
}

/** Barra de progresso/proporção (trilho #F1F3F5, preenchimento colorido). */
export function ProgressBar({ value, color = '#4F46E5', height = 6, track = '#F1F3F5', label }: Props) {
    const width = typeof value === 'number' ? `${Math.min(Math.max(value, 0), 100)}%` : value;

    return (
        <div
            role={label ? 'progressbar' : undefined}
            aria-label={label}
            style={{ height, borderRadius: height / 2, background: track, overflow: 'hidden' }}
        >
            <div style={{ height, borderRadius: height / 2, width, background: color, transition: 'width .5s ease' }} />
        </div>
    );
}
