import { formatRubles, pluralize } from '@/lib/format';
import assert from 'node:assert/strict';
import { test } from 'node:test';

test('rubles have spaces between thousands and kopecks only when there are any', () => {
    assert.equal(formatRubles(123456.78).replace(/\s/g, ' '), '123 456,78 ₽');
    assert.equal(formatRubles(6000).replace(/\s/g, ' '), '6 000 ₽');
    assert.equal(formatRubles(0.5).replace(/\s/g, ' '), '0,50 ₽');
});

test('a noun takes the form of its number', () => {
    const years = (count: number) => pluralize(count, 'год', 'года', 'лет');

    assert.deepEqual([1, 21, 2, 34, 5, 11, 12, 40, 111].map(years), [
        '1 год',
        '21 год',
        '2 года',
        '34 года',
        '5 лет',
        '11 лет',
        '12 лет',
        '40 лет',
        '111 лет',
    ]);
});
