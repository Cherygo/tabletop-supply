<script setup>
import { nextTick, ref } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import StoreLayout from '../components/storefront/StoreLayout.vue';
import StoreButton from '../components/storefront/StoreButton.vue';
import StoreIcon from '../components/storefront/StoreIcon.vue';
import StoreImage from '../components/storefront/StoreImage.vue';
import ProductCard from '../components/storefront/ProductCard.vue';
import { formatPrice } from '../utils/money';

defineProps({ products: { type: Array, required: true }, kitProducts: { type: Array, required: true } });
const page = usePage();
const kitOpen = ref(false);
const kitPanel = ref(null);
const kitButton = ref(null);

async function toggleKit() {
    kitOpen.value = !kitOpen.value;
    await nextTick();
    if (kitOpen.value) {
        kitPanel.value?.focus({ preventScroll: true });
        kitPanel.value?.scrollIntoView({ block: 'nearest', behavior: 'auto' });
    } else kitButton.value?.$el.focus();
}
</script>

<template>
    <Head title="Tabletop Supply — Accessories for game night"><meta name="description" content="Explore tabletop dice, trays, playmats, card storage, and organizers. A fictional demo catalogue." /><meta name="theme-color" content="#f7f7f3" /></Head>
    <StoreLayout>
        <section class="home-hero" aria-labelledby="hero-title">
            <StoreImage name="hero" wide sizes="100vw" loading="eager" priority="high" alt="Ivory dice in a walnut tray beside a slate-blue deck box on a stone table" />
            <div class="hero-inner page-width"><div class="hero-copy"><h1 id="hero-title">Consider<br />your next move.</h1><StoreButton :href="page.props.storeRoutes.catalogue">Shop accessories <StoreIcon /></StoreButton></div></div>
        </section>
        <section id="accessories" class="accessories page-width" aria-labelledby="accessories-title">
            <div class="section-heading"><h2 id="accessories-title">Accessories</h2><Link class="text-button" :href="page.props.storeRoutes.catalogue">View all accessories <StoreIcon /></Link></div>
            <div class="product-grid"><ProductCard v-for="product in products" :key="product.id" :product="product" eager /></div>
        </section>
        <section id="game-night" class="kit-banner" aria-labelledby="kit-title">
            <StoreImage name="kit" wide sizes="100vw" alt="Walnut tray, ivory dice, and lunar playmat together on a tabletop" />
            <div class="kit-inner page-width"><div class="kit-copy"><h2 id="kit-title">Your game night,<br />put together.</h2><StoreButton ref="kitButton" :aria-expanded="kitOpen" aria-controls="kit-contents" @click="toggleKit">{{ kitOpen ? 'Close kit' : 'Explore the kit' }} <StoreIcon /></StoreButton></div></div>
        </section>
        <section v-if="kitOpen" id="kit-contents" ref="kitPanel" class="kit-contents page-width" tabindex="-1" aria-labelledby="kit-contents-title" @keydown.esc="toggleKit">
            <div class="section-heading"><h2 id="kit-contents-title">Game Night Kit</h2></div>
            <ul class="kit-list"><li v-for="product in kitProducts" :key="product.id">
                <StoreImage :image="product.image" :alt="product.name" sizes="100px" />
                <div><h3>{{ product.name }}</h3><p>{{ formatPrice(product.price_minor) }}</p></div>
                <Link :href="product.url" class="text-button">View product <StoreIcon /></Link>
            </li></ul>
        </section>
    </StoreLayout>
</template>
