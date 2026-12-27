const pluralRules = new Intl.PluralRules('ru');

/** Whole rubles are shown without kopecks: "6 000 ₽", "123 456,78 ₽". */
export function formatRubles(rubles: number): string {
    return `${formatNumber(rubles, Number.isInteger(rubles) ? 0 : 2)}\u00A0₽`;
}

export function formatNumber(value: number, minimumFractionDigits = 0): string {
    return value.toLocaleString('ru-RU', { minimumFractionDigits, maximumFractionDigits: 2 });
}

/** Chooses the form of a noun for a whole number: 1 год, 2 года, 5 лет. */
export function pluralize(count: number, one: string, few: string, many: string): string {
    const form = { one, few }[pluralRules.select(count) as 'one' | 'few'] ?? many;

    return `${count} ${form}`;
}
