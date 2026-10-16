const fractional = new Intl.NumberFormat('en-IE', { style: 'currency', currency: 'EUR', minimumFractionDigits: 2, maximumFractionDigits: 2 });

export function formatPrice(minorUnits) {
    return fractional.format(minorUnits / 100);
}
