import { describe, expect, it } from 'vitest';
import { parseBrazilianMoney } from '../lib/money.js';

describe('parseBrazilianMoney', () => {
    it('converts Brazilian currency text to integer cents', () => {
        expect(parseBrazilianMoney('R$ 1.234,56')).toEqual({ cents: 123456, error: null });
        expect(parseBrazilianMoney('0,01')).toEqual({ cents: 1, error: null });
    });

    it.each([
        ['', 'Informe um valor.'],
        ['1,239', 'Use no máximo duas casas decimais.'],
        ['-1,00', 'Informe um valor positivo.'],
        ['1.23,45', 'Use um valor no formato brasileiro.'],
    ])('rejects %j with a useful message', (value, message) => {
        expect(parseBrazilianMoney(value)).toEqual({ cents: null, error: message });
    });
});
