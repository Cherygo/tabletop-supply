<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CatalogueSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            $categories = [];
            foreach (['dice' => 'Dice', 'trays' => 'Trays', 'playmats' => 'Playmats', 'card-storage' => 'Card storage', 'tokens-organizers' => 'Tokens & organizers', 'kits' => 'Kits'] as $slug => $name) {
                $categories[$slug] = Category::updateOrCreate(['slug' => $slug], ['name' => $name, 'sort_order' => count($categories)]);
            }

            foreach ($this->products() as $position => $entry) {
                $product = Product::updateOrCreate(['slug' => $entry['slug']], [
                    'category_id' => $categories[$entry['category']]->id,
                    'name' => $entry['name'],
                    'description' => $entry['description'],
                    'specifications' => $entry['specifications'],
                    'is_published' => true,
                    'is_featured' => $entry['featured'] ?? false,
                    'sort_order' => $position,
                ]);

                foreach ($entry['variants'] as $variantPosition => [$name, $price, $stock, $options]) {
                    $product->variants()->updateOrCreate(['sku' => 'TT-'.strtoupper($entry['slug']).'-'.($variantPosition + 1)], [
                        'name' => $name, 'price_minor' => $price, 'stock_quantity' => $stock,
                        'options' => $options, 'is_active' => true, 'position' => $variantPosition,
                    ]);
                }

                $assets = [$entry['asset']];
                if (isset($entry['detailAsset'])) {
                    $assets[] = $entry['detailAsset'];
                }
                foreach ($assets as $imagePosition => $asset) {
                    $product->images()->updateOrCreate(['position' => $imagePosition], [
                        'path' => 'storefront/'.$asset.'-960.webp',
                        'small_path' => 'storefront/'.$asset.'-480.webp',
                        'alt' => $entry['alt'].($imagePosition > 0 ? ', detail view' : ''),
                    ]);
                }
            }
            $this->call(GameNightKitSeeder::class);
        });
    }

    private function products(): array
    {
        return [
            [
                'slug' => 'aether-dice-set',
                'name' => 'Aether Dice Set',
                'category' => 'dice',
                'asset' => 'aether-dice',
                'alt' => 'Seven ivory polyhedral dice with gold numerals',
                'description' => 'A seven-piece polyhedral set in ivory resin with gold numerals, including a percentile die.',
                'specifications' => [
                    'Material' => 'Resin',
                    'Finish' => 'Ivory with gold numerals',
                    'Set' => 'd4, d6, d8, d10, d12, d20 and percentile die',
                ],
                'featured' => true,
                'variants' => [
                    [
                        'Seven-piece set',
                        2400,
                        18,
                        [
                            'Set' => '7 dice',
                        ],
                    ],
                    [
                        'Double set',
                        4200,
                        7,
                        [
                            'Set' => '14 dice',
                        ],
                    ],
                ],
                'detailAsset' => 'aether-dice-detail',
            ],
            [
                'slug' => 'ember-dice-set',
                'name' => 'Ember Dice Set',
                'category' => 'dice',
                'asset' => 'ember-dice',
                'alt' => 'Amber resin polyhedral dice with dark numerals',
                'description' => 'Amber resin dice with a copper-toned marbled finish and contrasting dark numerals.',
                'specifications' => [
                    'Material' => 'Resin',
                    'Finish' => 'Amber and copper tones',
                    'Set' => 'Seven polyhedral dice',
                ],
                'variants' => [
                    [
                        'Seven-piece set',
                        2800,
                        12,
                        [
                            'Set' => '7 dice',
                        ],
                    ],
                    [
                        'Double set',
                        4800,
                        4,
                        [
                            'Set' => '14 dice',
                        ],
                    ],
                ],
            ],
            [
                'slug' => 'obsidian-dice-set',
                'name' => 'Obsidian Dice Set',
                'category' => 'dice',
                'asset' => 'obsidian-dice',
                'alt' => 'Charcoal-black polyhedral dice with gold numerals',
                'description' => 'A seven-piece charcoal-black resin set with gold numerals and a stone-like finish.',
                'specifications' => [
                    'Material' => 'Resin',
                    'Finish' => 'Charcoal black',
                    'Numerals' => 'Gold',
                ],
                'variants' => [
                    [
                        'Seven-piece set',
                        3400,
                        0,
                        [
                            'Set' => '7 dice',
                        ],
                    ],
                ],
            ],
            [
                'slug' => 'walnut-dice-tray',
                'name' => 'Walnut Dice Tray',
                'category' => 'trays',
                'asset' => 'walnut-tray',
                'alt' => 'Square walnut dice tray with charcoal felt lining',
                'description' => 'A square walnut frame with a charcoal felt-lined rolling surface. Choose a compact or larger tabletop size.',
                'specifications' => [
                    'Frame' => 'Walnut',
                    'Lining' => 'Charcoal felt',
                    'Shape' => 'Square',
                ],
                'featured' => true,
                'variants' => [
                    [
                        'Small · 18 cm',
                        3800,
                        8,
                        [
                            'Size' => '18 × 18 cm',
                        ],
                    ],
                    [
                        'Large · 24 cm',
                        4800,
                        0,
                        [
                            'Size' => '24 × 24 cm',
                        ],
                    ],
                ],
                'detailAsset' => 'walnut-tray-detail',
            ],
            [
                'slug' => 'fold-flat-dice-tray',
                'name' => 'Fold-flat Dice Tray',
                'category' => 'trays',
                'asset' => 'fold-flat-tray',
                'alt' => 'Charcoal suede dice tray with brass snap corners',
                'description' => 'A charcoal suede tray with snap corners that fold down for storage between sessions.',
                'specifications' => [
                    'Material' => 'Synthetic suede',
                    'Corners' => 'Brass-tone snaps',
                    'Storage' => 'Folds flat',
                ],
                'variants' => [
                    [
                        'Standard · 16 cm',
                        2200,
                        11,
                        [
                            'Size' => '16 × 16 cm',
                        ],
                    ],
                    [
                        'Large · 22 cm',
                        2800,
                        6,
                        [
                            'Size' => '22 × 22 cm',
                        ],
                    ],
                ],
            ],
            [
                'slug' => 'lunar-playmat',
                'name' => 'Lunar Playmat',
                'category' => 'playmats',
                'asset' => 'lunar-playmat',
                'alt' => 'Slate-blue lunar playmat with moon, mountains and lake artwork',
                'description' => 'A slate-blue moon and mountain landscape printed on a fabric play surface with a rubber backing.',
                'specifications' => [
                    'Surface' => 'Printed fabric',
                    'Backing' => 'Rubber',
                    'Artwork' => 'Moon, mountains and lake',
                ],
                'featured' => true,
                'variants' => [
                    [
                        'Standard · 60 × 35 cm',
                        3200,
                        14,
                        [
                            'Size' => '60 × 35 cm',
                        ],
                    ],
                    [
                        'Wide · 80 × 40 cm',
                        4200,
                        5,
                        [
                            'Size' => '80 × 40 cm',
                        ],
                    ],
                ],
            ],
            [
                'slug' => 'atlas-playmat',
                'name' => 'Atlas Playmat',
                'category' => 'playmats',
                'asset' => 'atlas-playmat',
                'alt' => 'Navy playmat with fine gold constellation lines, partially rolled',
                'description' => 'A navy playmat with a restrained gold constellation pattern, available in two table sizes.',
                'specifications' => [
                    'Surface' => 'Printed fabric',
                    'Backing' => 'Rubber',
                    'Artwork' => 'Gold constellations',
                ],
                'variants' => [
                    [
                        'Standard · 60 × 35 cm',
                        3600,
                        7,
                        [
                            'Size' => '60 × 35 cm',
                        ],
                    ],
                    [
                        'Wide · 80 × 40 cm',
                        4600,
                        0,
                        [
                            'Size' => '80 × 40 cm',
                        ],
                    ],
                ],
            ],
            [
                'slug' => 'slate-deck-box',
                'name' => 'Slate Deck Box',
                'category' => 'card-storage',
                'asset' => 'slate-deck-box',
                'alt' => 'Slate-blue textured deck box with crescent detail',
                'description' => 'A slate-blue textured deck box with a crescent detail and a fold-over lid. Choose the capacity for your deck.',
                'specifications' => [
                    'Material' => 'Synthetic leather',
                    'Finish' => 'Slate blue',
                    'Detail' => 'Crescent on front flap',
                ],
                'featured' => true,
                'variants' => [
                    [
                        '80-card capacity',
                        1800,
                        16,
                        [
                            'Capacity' => '80 standard cards',
                        ],
                    ],
                    [
                        '100-card capacity',
                        2200,
                        9,
                        [
                            'Capacity' => '100 standard cards',
                        ],
                    ],
                ],
            ],
            [
                'slug' => 'clear-card-sleeves',
                'name' => 'Clear Card Sleeves',
                'category' => 'card-storage',
                'asset' => 'clear-sleeves',
                'alt' => 'Fanned transparent card sleeves on a pale stone table',
                'description' => 'Clear sleeves for standard-size cards, in packs of 50 or 100. Check the sleeve dimensions against your cards.',
                'specifications' => [
                    'Material' => 'Clear polypropylene',
                    'Sleeve size' => '66 × 91 mm',
                    'Card size' => 'Up to 63 × 88 mm',
                ],
                'variants' => [
                    [
                        'Pack of 50',
                        950,
                        20,
                        [
                            'Pack' => '50 sleeves',
                        ],
                    ],
                    [
                        'Pack of 100',
                        1600,
                        12,
                        [
                            'Pack' => '100 sleeves',
                        ],
                    ],
                ],
            ],
            [
                'slug' => 'walnut-token-box',
                'name' => 'Walnut Token Box',
                'category' => 'tokens-organizers',
                'asset' => 'walnut-token-box',
                'alt' => 'Open walnut storage box with divided compartments and a lid',
                'description' => 'A lidded walnut box with divided compartments for counters, markers, and small tabletop pieces.',
                'specifications' => [
                    'Material' => 'Walnut',
                    'Lid' => 'Lift-off',
                    'Use' => 'Tokens and small accessories',
                ],
                'variants' => [
                    [
                        'Six-compartment box',
                        2600,
                        7,
                        [
                            'Compartments' => '6',
                        ],
                    ],
                    [
                        'Eight-compartment box',
                        3400,
                        3,
                        [
                            'Compartments' => '8',
                        ],
                    ],
                ],
            ],
            [
                'slug' => 'brass-counter-tokens',
                'name' => 'Brass Counter Tokens',
                'category' => 'tokens-organizers',
                'asset' => 'brass-tokens',
                'alt' => 'Solid brass tabletop counters with simple engraved marks',
                'description' => 'Small brass counters with simple engraved marks for tracking resources and game states.',
                'specifications' => [
                    'Material' => 'Brass',
                    'Diameter' => '20 mm',
                    'Markings' => 'Circles and lines',
                ],
                'variants' => [
                    [
                        'Set of 12',
                        1600,
                        18,
                        [
                            'Set' => '12 counters',
                        ],
                    ],
                    [
                        'Set of 24',
                        2600,
                        10,
                        [
                            'Set' => '24 counters',
                        ],
                    ],
                ],
            ],
            [
                'slug' => 'session-organizer',
                'name' => 'Session Organizer',
                'category' => 'tokens-organizers',
                'asset' => 'session-organizer',
                'alt' => 'Walnut organizer holding dice, cards and tokens in divided compartments',
                'description' => 'A divided walnut organizer that brings cards, dice, and counters together at the table.',
                'specifications' => [
                    'Material' => 'Walnut',
                    'Compartments' => 'Three sections',
                    'Use' => 'Cards, dice and tokens',
                ],
                'variants' => [
                    [
                        'Standard · 24 cm',
                        4600,
                        4,
                        [
                            'Width' => '24 cm',
                        ],
                    ],
                    [
                        'Large · 32 cm',
                        6200,
                        0,
                        [
                            'Width' => '32 cm',
                        ],
                    ],
                ],
            ],
        ];
    }
}
