// Temporary display fixtures for stage 1. Replace with Laravel catalogue props in stage 2.
export const products = [
    {
        id: 'aether-dice',
        name: 'Aether Dice Set',
        priceMinor: 2400,
        category: 'Dice',
        imageAlt: 'Ivory polyhedral dice with gold numerals on a pale stone surface',
        description: 'A quiet ivory palette, gold numerals, and a full set of seven polyhedral dice for the next chapter of your campaign.',
        details: ['Seven-piece polyhedral set', 'Ivory finish with gold numerals', 'For tabletop roleplaying games'],
    },
    {
        id: 'walnut-tray',
        name: 'Walnut Dice Tray',
        priceMinor: 3800,
        category: 'Trays',
        imageAlt: 'Square walnut dice tray with a charcoal felt lining',
        description: 'A warm walnut frame and a soft charcoal landing place. A small piece that makes the table feel a little more considered.',
        details: ['Walnut frame', 'Charcoal felt lining', 'Square tabletop tray'],
    },
    {
        id: 'lunar-playmat',
        name: 'Lunar Playmat',
        priceMinor: 3200,
        category: 'Playmats',
        imageAlt: 'Slate-blue playmat with a moon and mountain illustration, partially rolled',
        description: 'A lunar landscape in muted slate tones. Unroll it, make room for your cards, and settle in for the evening.',
        details: ['Moon and mountain artwork', 'Slate-blue palette', 'Rolls away between sessions'],
    },
    {
        id: 'slate-deck-box',
        name: 'Slate Deck Box',
        priceMinor: 1800,
        category: 'Card storage',
        imageAlt: 'Slate-blue textured deck box with a crescent detail',
        description: 'A simple home for a favourite deck. Slate-blue texture and a small crescent detail keep the shape understated.',
        details: ['Textured slate-blue finish', 'Crescent detail', 'For card-game accessories'],
    },
];

const priceFormatter = new Intl.NumberFormat('en-IE', {
    style: 'currency', currency: 'EUR', maximumFractionDigits: 0,
});

export function formatPrice(minorUnits) {
    return priceFormatter.format(minorUnits / 100);
}

export const kit = { name: 'The Game Night Kit', priceMinor: 9400, productIds: ['aether-dice', 'walnut-tray', 'lunar-playmat'] };
