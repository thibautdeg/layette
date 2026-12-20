export function formatEuro(cents: number): string {
    return new Intl.NumberFormat('nl-BE', {
        style: 'currency',
        currency: 'EUR',
    }).format(cents / 100);
}

export function formatEuroShort(cents: number): string {
    return new Intl.NumberFormat('nl-BE', {
        style: 'currency',
        currency: 'EUR',
        minimumFractionDigits: cents % 100 === 0 ? 0 : 2,
    }).format(cents / 100);
}

export function centsToEuroInput(cents: number): string {
    return (cents / 100).toFixed(2);
}

export function centsToLocalEuroInput(cents: number): string {
    const euros = cents / 100;

    return Number.isInteger(euros)
        ? String(euros)
        : euros.toFixed(2).replace('.', ',');
}

export function euroInputToCents(value: string | number): number {
    if (typeof value === 'number') {
        return Number.isFinite(value) ? Math.round(value * 100) : 0;
    }

    const compact = value.replace(/[\s€]/g, '');
    const normalized = compact.includes(',')
        ? compact.replace(/\./g, '').replace(',', '.')
        : compact;
    const amount = Number(normalized);

    return Number.isFinite(amount) ? Math.round(amount * 100) : 0;
}
