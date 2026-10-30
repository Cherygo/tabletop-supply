<script setup>
import { computed } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import StoreLayout from '../components/storefront/StoreLayout.vue';
import StoreIcon from '../components/storefront/StoreIcon.vue';
import StoreImage from '../components/storefront/StoreImage.vue';
import ProductCard from '../components/storefront/ProductCard.vue';
import RollForPick from '../components/storefront/RollForPick.vue';
import { formatPrice } from '../utils/money';

const props = defineProps({
    products: { type: Array, required: true },
    moreProducts: { type: Array, default: () => [] },
    kit: { type: Object, default: null },
    kitUrl: { type: String, required: true },
});
const page = usePage();
const hero = computed(() => props.products[0] ?? null);
// Feature plates are marketing photographs of a product seated in its punched sheet.
const featurePlates = {
    'aether-dice-set': { src: '/images/storefront/aether-sheet-1536.webp', srcset: '/images/storefront/aether-sheet-768.webp 768w, /images/storefront/aether-sheet-1536.webp 1536w', alt: 'Seven ivory dice, each seated in its own punched pocket of a chipboard sheet', width: 1536, height: 1024 },
};
// Lay the sheet out like the comp: one wide piece, two narrow ones, and a punched hole under the Contents panel.
const sheet = computed(() => {
    const candidates = [...props.products.slice(1), ...props.moreProducts].filter(product => !product.kit_slots.length);
    const under = candidates.find(product => !product.in_stock) ?? candidates[3];
    const others = candidates.filter(product => product !== under);
    const wide = others.find(product => product.category_slug === 'playmats') ?? others[0];
    const narrow = others.filter(product => product !== wide).slice(0, 2);
    const used = [wide, ...narrow, under];
    return {
        row: [{ product: wide, class: 'sheet-piece--wide', size: 'wide' }, ...narrow.map(product => ({ product, class: 'sheet-piece', size: 'narrow' })), { product: under, class: 'sheet-piece--under', size: 'standard' }].filter(entry => entry.product),
        more: candidates.filter(product => !used.includes(product)).slice(0, 6),
    };
});
const kitDefaults = computed(() => props.kit?.kit_slots.map(slot => ({ slot, variant: slot.variants.find(variant => variant.stock_quantity >= slot.quantity) })) ?? []);
const kitTotal = computed(() => kitDefaults.value.every(entry => entry.variant) ? kitDefaults.value.reduce((sum, { slot, variant }) => sum + variant.price_minor * slot.quantity, 0) : null);
</script>

<template>
    <Head title="Tabletop Supply — Accessories for game night"><meta name="description" content="Dice, trays, playmats, card storage and tokens for game night. A fictional demo store." /><meta name="theme-color" content="#c6bdae" /></Head>
    <StoreLayout>
        <section class="sheet page-width" aria-labelledby="sheet-title">
            <div class="sheet-grid">
                <div class="sheet-intro">
                    <h1 id="sheet-title" class="sheet-headline">Pop out <span>game night.</span></h1>
                    <p class="sheet-lede">Dice, trays, playmats, card storage and tokens for the table.</p>
                    <RollForPick :products="[...products, ...moreProducts]" />
                </div>
                <ProductCard v-if="hero" class="sheet-hero" :product="hero" size="hero" eager sizes="(min-width: 1280px) 40vw, 100vw" :feature-image="featurePlates[hero.slug] ?? null" />
                <aside v-if="kit" class="sheet-contents" aria-labelledby="contents-title">
                    <div class="contents-panel">
                        <div>
                            <h2 id="contents-title">Contents</h2>
                            <h3>{{ kit.name }}</h3>
                        </div>
                        <ul class="contents-list">
                            <li v-for="{ slot, variant } in kitDefaults" :key="slot.id">
                                <StoreImage :image="slot.image" alt="" sizes="74px" />
                                <span><strong>{{ slot.quantity }} × {{ slot.product_name }}</strong><span>{{ variant ? variant.name : 'Currently unavailable' }}</span></span>
                            </li>
                        </ul>
                        <div>
                            <p class="contents-total"><span>Together</span><span v-if="kitTotal !== null" class="money">{{ formatPrice(kitTotal) }}</span><span v-else class="contents-note">Swap the unavailable piece on the kit page</span></p>
                            <Link :href="kitUrl" class="store-button store-button--mustard">Build the kit <StoreIcon /></Link>
                        </div>
                    </div>
                </aside>
                <ProductCard v-for="entry in sheet.row" :key="entry.product.id" :class="['sheet-row-piece', entry.class]" :product="entry.product" :size="entry.size" eager :sizes="entry.size === 'wide' ? '(min-width: 1280px) 34vw, 100vw' : '(min-width: 1280px) 22vw, (min-width: 760px) 50vw, 100vw'" />
            </div>
        </section>
        <section v-if="sheet.more.length" class="board-section page-width" aria-labelledby="more-title">
            <div class="section-heading"><h2 id="more-title">More from the sheet</h2><Link class="text-button" :href="page.props.storeRoutes.catalogue">View all accessories <StoreIcon /></Link></div>
            <div class="product-grid more-grid"><ProductCard v-for="product in sheet.more" :key="product.id" :product="product" sizes="(min-width: 1280px) 30vw, (min-width: 560px) 50vw, 100vw" /></div>
        </section>
    </StoreLayout>
</template>
