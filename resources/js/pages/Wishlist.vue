<script setup>
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import StoreLayout from '../components/storefront/StoreLayout.vue';
import StoreImage from '../components/storefront/StoreImage.vue';
import StoreIcon from '../components/storefront/StoreIcon.vue';
import WishlistButton from '../components/storefront/WishlistButton.vue';
import { formatPrice } from '../utils/money';
defineProps({ items: { type: Object, required: true } });
const page = usePage();
const addition = useForm({ variant_id: null, quantity: 1 });
function add(item) {
    addition.variant_id = item.variant_id;
    addition.post(page.props.storeRoutes.addToCart, { preserveScroll: true });
}
</script>
<template>
    <Head title="Next session — Tabletop Supply" />
    <StoreLayout><section class="wishlist-page page-width" aria-labelledby="wishlist-title"><nav class="breadcrumbs" aria-label="Breadcrumb"><Link :href="page.props.storeRoutes.account">Your account</Link><span aria-hidden="true">/</span><span>Next session</span></nav>
        <div class="cart-heading"><h1 id="wishlist-title">Next session</h1><p>{{ items.total }} saved {{ items.total === 1 ? 'option' : 'options' }}</p></div>
        <p class="wishlist-intro">Keep your favourite options here. Prices and availability update as the catalog changes; saved items do not reserve stock.</p>
        <p v-if="addition.errors.quantity || addition.errors.variant_id" class="form-error" role="alert">{{ addition.errors.quantity || addition.errors.variant_id }}</p>
        <ul v-if="items.data.length" class="wishlist-lines"><li v-for="item in items.data" :key="item.id" class="wishlist-line">
            <Link v-if="item.product_url" :href="item.product_url" class="wishlist-image"><StoreImage :image="item.image" :alt="item.name" sizes="112px" /></Link><StoreImage v-else :image="item.image" :alt="item.name" sizes="112px" />
            <div class="wishlist-info"><h2><Link v-if="item.product_url" :href="item.product_url">{{ item.name }}</Link><template v-else>{{ item.name }}</template></h2><p>{{ item.variant_name }}</p><p :class="{ 'form-error': !item.in_stock }">{{ item.availability }}</p><strong class="money">{{ formatPrice(item.price_minor) }}</strong></div>
            <div class="wishlist-actions"><button type="button" class="store-button store-button--primary" :disabled="!item.in_stock || addition.processing" @click="add(item)"><StoreIcon name="cart" />{{ addition.processing && addition.variant_id === item.variant_id ? 'Adding…' : 'Add to cart' }}</button><WishlistButton :variant-id="item.variant_id" :name="item.name" remove-label="Remove" /></div>
        </li></ul>
        <div v-else class="cart-empty"><h2>Something for your next session.</h2><p>Choose an option on a product and use the heart to save it here.</p><Link :href="page.props.storeRoutes.catalogue" class="store-button store-button--primary">Browse the catalog</Link></div>
        <nav v-if="items.last_page > 1" class="pagination" aria-label="Saved options pages"><template v-for="link in items.links" :key="link.label"><Link v-if="link.url" :href="link.url" :class="{ 'is-current': link.active }" :aria-current="link.active ? 'page' : undefined"><span v-html="link.label" /></Link><span v-else aria-disabled="true" v-html="link.label" /></template></nav>
        <Link v-if="items.data.length" :href="page.props.storeRoutes.catalogue" class="text-button">Continue browsing</Link>
    </section></StoreLayout>
</template>
