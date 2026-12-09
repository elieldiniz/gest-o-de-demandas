/** Utilitários de formatação (pt-BR), espelhando as funções do protótipo. */

/** 1545 → "1.545" */
export const fmt = (n: number): string => n.toLocaleString('pt-BR');

/** Percentual com uma casa decimal: pct(1, 3) → "33,3%"; total 0 → "0%". */
export const pct = (n: number, total: number): string => (total ? ((n * 100) / total).toFixed(1).replace('.', ',') + '%' : '0%');

/** Largura CSS de barra proporcional: wpct(1, 4) → "25.00%"; total 0 → "0%". */
export const wpct = (n: number, total: number): string => (total ? ((n * 100) / total).toFixed(2) + '%' : '0%');

/** "2026-12-08" → "08/12/2026"; vazio → "". Aceita timestamp ISO (usa só a data). */
export const isoToBr = (value?: string | null): string => {
    if (!value) return '';
    const date = value.slice(0, 10);
    const parts = date.split('-');
    return parts.length === 3 ? `${parts[2]}/${parts[1]}/${parts[0]}` : value;
};

/** Iniciais: primeira letra das duas primeiras palavras. "Ana Costa" → "AC"; "Ana" → "A". */
export const initials = (name?: string | null): string => {
    const parts = String(name ?? '?')
        .trim()
        .split(/\s+/);
    return ((parts[0] || '?')[0] + (parts.length > 1 ? parts[1][0] : '')).toUpperCase();
};

/** Nome curto: duas primeiras palavras; vazio → "—". */
export const shortName = (name?: string | null): string =>
    String(name || '—')
        .trim()
        .split(/\s+/)
        .slice(0, 2)
        .join(' ');

/** plural(1, 'tipo', 'tipos') → "1 tipo"; plural(2, ...) → "2 tipos". */
export const plural = (n: number, one: string, many: string): string => `${fmt(n)} ${n === 1 ? one : many}`;
