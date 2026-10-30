<script setup>
import { computed, nextTick, ref, watch } from 'vue';
import { Link, useForm, usePage } from '@inertiajs/vue3';
import StoreIcon from './StoreIcon.vue';
import StoreButton from './StoreButton.vue';
import { useCartDrawer } from '../../composables/useCartDrawer';

const page = usePage();
const drawer = useCartDrawer();
const routes = computed(() => page.props.storeRoutes);
const menuOpen = ref(false);
const menuButton = ref(null);
const bumped = ref(false);
const search = useForm({ q: page.props.filters?.q ?? '' });
watch(() => page.url, () => { search.q = page.props.filters?.q ?? ''; menuOpen.value = false; });
watch(drawer.bump, () => { bumped.value = false; requestAnimationFrame(() => { bumped.value = true; }); });

async function closeMenu() {
    if (!menuOpen.value) return;
    menuOpen.value = false;
    await nextTick();
    menuButton.value?.focus();
}

function openCart(event) {
    if (event.metaKey || event.ctrlKey || event.shiftKey || event.button !== 0) return;
    event.preventDefault();
    menuOpen.value = false;
    drawer.open();
}

// On the catalogue, a new search keeps the current category, price and sort filters.
function submitSearch(input) {
    search.q = search.q.trim();
    const filters = page.component === 'Catalogue' ? Object.fromEntries(Object.entries(page.props.filters ?? {}).filter(([, value]) => value !== '' && value !== null)) : {};
    search.transform(data => ({ ...filters, q: data.q })).get(routes.value.catalogue, { onError: () => input?.focus() });
}
</script>

<template>
    <header class="store-header" id="top" @keydown.esc="closeMenu">
        <p class="demo-notice ink-mustard">Demo store · Fictional products &amp; prices</p>
        <div class="header-inner page-width">
            <Link class="wordmark" :href="routes.home" aria-label="Tabletop Supply home">Tabletop Supply</Link>
            <nav class="desktop-navigation" aria-label="Main navigation">
                <Link :href="routes.catalogue" :aria-current="page.component === 'Catalogue' ? 'page' : undefined">Catalog</Link>
            </nav>
            <form class="header-search" role="search" @submit.prevent="submitSearch($refs.desktopSearch)">
                <label for="accessory-search" class="sr-only">Search accessories</label>
                <div class="search-field"><StoreIcon name="search" /><input id="accessory-search" ref="desktopSearch" v-model="search.q" type="search" placeholder="Search dice, trays, playmats…" maxlength="100" :aria-invalid="!!search.errors.q" :aria-describedby="search.errors.q ? 'header-search-error' : undefined" /></div>
                <p v-if="search.errors.q" id="header-search-error" class="form-error" role="alert">{{ search.errors.q }}</p>
            </form>
            <div class="header-actions">
                <Link v-if="page.props.auth.user" class="header-link header-link--desktop" :href="routes.orders">Orders</Link>
                <Link class="header-link header-link--desktop" :href="page.props.auth.user ? routes.account : routes.login">{{ page.props.auth.user ? 'Account' : 'Sign in' }}</Link>
                <a class="header-cart" :href="routes.cart" :aria-label="'Cart, ' + page.props.cartQuantity + ' items'" aria-haspopup="dialog" @click="openCart"><StoreIcon name="box" /><span class="cart-label">Your box</span><span class="cart-count" :class="{ 'is-bumped': bumped }" @animationend="bumped = false">{{ page.props.cartQuantity }}</span></a>
                <button ref="menuButton" type="button" class="icon-button menu-toggle" :aria-label="menuOpen ? 'Close navigation' : 'Open navigation'" :aria-expanded="menuOpen" aria-controls="mobile-navigation" @click="menuOpen = !menuOpen"><StoreIcon :name="menuOpen ? 'close' : 'menu'" /></button>
            </div>
        </div>
        <div v-if="menuOpen" id="mobile-navigation" class="page-width">
            <nav class="mobile-navigation" aria-label="Mobile navigation">
                <Link :href="routes.catalogue">Catalog <StoreIcon /></Link>
                <Link v-if="page.props.auth.user" :href="routes.orders">Order history <StoreIcon /></Link>
                <Link :href="page.props.auth.user ? routes.account : routes.login">{{ page.props.auth.user ? 'Account' : 'Sign in' }} <StoreIcon /></Link>
            </nav>
        </div>
    </header>
    <!-- Outside the sticky header so the search row scrolls away on small screens while the cart stays pinned. -->
    <form class="mobile-search page-width" role="search" @submit.prevent="submitSearch($refs.mobileSearch)">
        <label for="mobile-accessory-search" class="sr-only">Search accessories</label>
        <div class="header-search-row">
            <div class="search-field"><StoreIcon name="search" /><input id="mobile-accessory-search" ref="mobileSearch" v-model="search.q" type="search" placeholder="Search dice, trays, playmats…" maxlength="100" :aria-invalid="!!search.errors.q" :aria-describedby="search.errors.q ? 'mobile-search-error' : undefined" /></div>
            <StoreButton type="submit" :disabled="search.processing">{{ search.processing ? 'Searching…' : 'Search' }}</StoreButton>
        </div>
        <p v-if="search.errors.q" id="mobile-search-error" class="form-error" role="alert">{{ search.errors.q }}</p>
    </form>
</template>
