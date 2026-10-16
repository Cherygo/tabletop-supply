<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class GameNightKitSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            $kit = Product::updateOrCreate(['slug' => 'game-night-kit'], [
                'category_id' => Category::firstOrCreate(['slug' => 'kits'], ['name' => 'Kits', 'sort_order' => 5])->id, 'name' => 'Game Night Kit',
                'description' => 'Ivory dice, a walnut rolling tray, and a lunar playmat for your next game night. Choose an option for each piece; the selected items are added together at their current individual prices.',
                'specifications' => ['Contents' => 'Aether Dice Set, Walnut Dice Tray, Lunar Playmat', 'Pricing' => 'Sum of selected items; no bundle discount'],
                'is_published' => true, 'is_featured' => false, 'sort_order' => 12,
            ]);
            foreach (['aether-dice-set' => 'Dice set', 'walnut-dice-tray' => 'Dice tray', 'lunar-playmat' => 'Playmat'] as $slug => $name) {
                $component = Product::where('slug', $slug)->firstOrFail();
                $slot = $kit->kitSlots()->updateOrCreate(['component_product_id' => $component->id], ['name' => $name, 'quantity' => 1, 'position' => $component->sort_order]);
                $slot->variants()->sync($component->variants->mapWithKeys(fn ($variant) => [$variant->id => ['component_product_id' => $component->id]])->all());
            }
        });
    }
}
