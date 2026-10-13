<script setup>
import { computed, nextTick, ref } from 'vue';
import { Head } from '@inertiajs/vue3';
import StoreHeader from '../components/storefront/StoreHeader.vue';
import StoreFooter from '../components/storefront/StoreFooter.vue';
import StoreButton from '../components/storefront/StoreButton.vue';
import StoreIcon from '../components/storefront/StoreIcon.vue';
import StoreImage from '../components/storefront/StoreImage.vue';
import ProductCard from '../components/storefront/ProductCard.vue';
import { products, kit, formatPrice } from '../data/storefront';

const search = ref('');
const selectedProduct = ref(null);
const previewPanel = ref(null);
const productHeading = ref(null);
const kitOpen = ref(false);
const kitPanel = ref(null);
const kitButton = ref(null);
let previewOpener = null;

const visibleProducts = computed(() => {
    const query = search.value.trim().toLowerCase();
    return products.filter(product => (product.name + ' ' + product.category + ' ' + product.description).toLowerCase().includes(query));
});
const kitProducts = products.filter(product => kit.productIds.includes(product.id));

async function clearSearch() {
    search.value = '';
    await nextTick();
    productHeading.value?.focus({ preventScroll: true });
}

async function showPreview(product, opener) {
    if (selectedProduct.value?.id === product.id) {
        closePreview();
        return;
    }
    previewOpener = opener;
    selectedProduct.value = product;
    await nextTick();
    previewPanel.value?.focus({ preventScroll: true });
    previewPanel.value?.scrollIntoView({ block: 'nearest', behavior: 'auto' });
}

async function closePreview() {
    selectedProduct.value = null;
    await nextTick();
    if (previewOpener?.isConnected) previewOpener.focus();
    else productHeading.value?.focus();
    previewOpener = null;
}

async function toggleKit() {
    kitOpen.value = !kitOpen.value;
    await nextTick();
    if (kitOpen.value) {
        kitPanel.value?.focus({ preventScroll: true });
        kitPanel.value?.scrollIntoView({ block: 'nearest', behavior: 'auto' });
    } else {
        kitButton.value?.$el.focus();
    }
}
</script>

<template>
    <Head title="Tabletop Supply — Accessories for your next game night">
        <meta name="description" content="A demo shop for tabletop accessories. Explore dice, walnut trays, playmats, and a considered game-night kit. Fictional products; no real purchases." />
        <meta name="theme-color" content="#f7f7f3" />
    </Head>
    <a class="skip-link" href="#main-content">Skip to content</a>
    <StoreHeader v-model="search" />
    <main id="main-content" tabindex="-1">
        <section class="home-hero" aria-labelledby="hero-title">
            <StoreImage name="hero" wide sizes="100vw" loading="eager" priority="high" alt="Ivory dice in a walnut tray beside a slate-blue deck box on a sunlit stone table" />
            <div class="hero-inner page-width">
                <div class="hero-copy">
                    <h1 id="hero-title">Consider<br />your next move.</h1>
                    <p>Thoughtful accessories for<br class="desktop-break" /> deeper games and brighter nights.</p>
                    <StoreButton href="#accessories">Shop accessories <StoreIcon /></StoreButton>
                </div>
            </div>
        </section>

        <section id="accessories" class="accessories page-width" aria-labelledby="accessories-title">
            <div class="section-heading">
                <h2 id="accessories-title" ref="productHeading" tabindex="-1">Objects for your next session.</h2>
                <p v-if="!search.trim()">A few well-chosen essentials.</p>
                <p v-else role="status">{{ visibleProducts.length }} {{ visibleProducts.length === 1 ? 'accessory' : 'accessories' }} found</p>
            </div>
            <div v-if="visibleProducts.length" class="product-grid">
                <ProductCard v-for="product in visibleProducts" :key="product.id" :product="product" :selected="selectedProduct?.id === product.id" @preview="showPreview" />
            </div>
            <div v-else class="empty-products">
                <h3>No accessories found.</h3>
                <p>Try “dice”, “tray”, or “playmat”, or explore all four pieces.</p>
                <StoreButton variant="secondary" @click="clearSearch">Show all accessories <StoreIcon /></StoreButton>
            </div>

            <section v-if="selectedProduct" id="product-preview" ref="previewPanel" class="product-preview" tabindex="-1" aria-labelledby="preview-title" @keydown.esc="closePreview">
                <StoreImage :name="selectedProduct.id" :alt="selectedProduct.imageAlt" sizes="(min-width: 700px) 300px, 80vw" />
                <div class="preview-copy">
                    <h3 id="preview-title">{{ selectedProduct.name }}</h3>
                    <p class="preview-price">{{ formatPrice(selectedProduct.priceMinor) }} <span>· Fictional product</span></p>
                    <p>{{ selectedProduct.description }}</p>
                    <ul><li v-for="detail in selectedProduct.details" :key="detail">{{ detail }}</li></ul>
                    <p class="preview-notice">A preview of the collection. No purchases are available in this demo.</p>
                </div>
                <button type="button" class="icon-button preview-close" aria-label="Close product preview" @click="closePreview"><StoreIcon name="close" /></button>
            </section>
        </section>

        <section id="game-night" class="kit-banner" aria-labelledby="kit-title">
            <StoreImage name="kit" wide sizes="100vw" alt="Walnut tray, ivory dice, and a lunar playmat arranged together for game night" />
            <div class="kit-inner page-width">
                <div class="kit-copy">
                    <h2 id="kit-title">Your game night,<br />put together.</h2>
                    <p>A dice set, a tray, a playmat.<br />Three pieces. One considered table.</p>
                    <p class="kit-price">{{ formatPrice(kit.priceMinor) }} <span>for the three-piece demo kit</span></p>
                    <StoreButton ref="kitButton" :aria-expanded="kitOpen" aria-controls="kit-contents" @click="toggleKit">{{ kitOpen ? 'Close kit preview' : 'Explore the kit' }} <StoreIcon /></StoreButton>
                </div>
            </div>
        </section>
        <section v-if="kitOpen" id="kit-contents" ref="kitPanel" class="kit-contents page-width" tabindex="-1" aria-labelledby="kit-contents-title" @keydown.esc="toggleKit">
            <div class="section-heading"><h2 id="kit-contents-title">Inside the Game Night Kit.</h2><p>Each piece is also part of the collection.</p></div>
            <ul class="kit-list">
                <li v-for="product in kitProducts" :key="product.id">
                    <StoreImage :name="product.id" :alt="product.imageAlt" sizes="100px" />
                    <div><h3>{{ product.name }}</h3><p>{{ formatPrice(product.priceMinor) }}</p></div>
                    <button type="button" class="text-button" @click="showPreview(product, $event.currentTarget)">Preview <StoreIcon /></button>
                </li>
            </ul>
            <p class="kit-note">Illustrative kit total: {{ formatPrice(kit.priceMinor) }}. This preview has no purchasing or stock availability.</p>
        </section>
    </main>
    <StoreFooter />
</template>
