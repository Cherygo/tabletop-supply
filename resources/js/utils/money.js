const whole = new Intl.NumberFormat('en-IE', { style: 'currency', currency: 'EUR', minimumFractionDigits: 0, maximumFractionDigits: 0 });
const fractional = new Intl.NumberFormat('en-IE', { style: 'currency', currency: 'EUR', minimumFractionDigits: 2, maximumFractionDigits: 2 });

export function formatPrice(minorUnits) {
    return (minorUnits % 100 === 0 ? whole : fractional).format(minorUnits / 100);
}
