import { describe, expect, it } from 'vitest';
import { fmt, initials, isoToBr, pct, plural, shortName, wpct } from './format';

describe('format', () => {
    it('fmt usa separador de milhar pt-BR', () => {
        expect(fmt(1545)).toBe('1.545');
        expect(fmt(0)).toBe('0');
    });

    it('pct tem uma casa decimal e trata total zero', () => {
        expect(pct(1, 3)).toBe('33,3%');
        expect(pct(5, 0)).toBe('0%');
        expect(pct(1, 1)).toBe('100,0%');
    });

    it('wpct devolve largura CSS e trata total zero', () => {
        expect(wpct(1, 4)).toBe('25.00%');
        expect(wpct(3, 0)).toBe('0%');
    });

    it('isoToBr converte datas ISO', () => {
        expect(isoToBr('2026-12-08')).toBe('08/12/2026');
        expect(isoToBr('2026-12-08T03:00:00.000000Z')).toBe('08/12/2026');
        expect(isoToBr(null)).toBe('');
        expect(isoToBr('')).toBe('');
    });

    it('initials usa as duas primeiras palavras', () => {
        expect(initials('Ana Costa')).toBe('AC');
        expect(initials('ana')).toBe('A');
        expect(initials('  maria   de souza ')).toBe('MD');
        expect(initials(null)).toBe('?');
    });

    it('shortName mantém duas palavras e usa traço quando vazio', () => {
        expect(shortName('Ana Maria Costa')).toBe('Ana Maria');
        expect(shortName('')).toBe('—');
        expect(shortName(undefined)).toBe('—');
    });

    it('plural concorda com a quantidade', () => {
        expect(plural(1, 'tipo', 'tipos')).toBe('1 tipo');
        expect(plural(2, 'tipo', 'tipos')).toBe('2 tipos');
        expect(plural(0, 'responsável', 'responsáveis')).toBe('0 responsáveis');
    });
});
