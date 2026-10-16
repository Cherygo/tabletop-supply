<script setup>
import { computed, nextTick, ref, watch } from 'vue';
import { Link, useForm, usePage } from '@inertiajs/vue3';
import StoreIcon from './StoreIcon.vue';
import StoreButton from './StoreButton.vue';

const page = usePage();
const routes = computed(() => page.props.storeRoutes);
const menuOpen = ref(false);
const searchOpen = ref(false);
const searchInput = ref(null);
const searchButton = ref(null);
const menuButton = ref(null);
const search = useForm({ q: page.props.filters?.q ?? '' });
watch(() => page.url, () => { search.q = page.props.filters?.q ?? ''; menuOpen.value = false; searchOpen.value = false; });

async function toggleSearch() {
    searchOpen.value = !searchOpen.value;
    menuOpen.value = false;
    await nextTick();
    if (searchOpen.value) searchInput.value?.focus();
    else searchButton.value?.focus();
}

async function closeMenu() {
    menuOpen.value = false;
    await nextTick();
    menuButton.value?.focus();
}

function submitSearch() {
    search.q = search.q.trim();
    search.get(routes.value.catalogue, {
        onSuccess: () => { searchOpen.value = false; },
        onError: () => { searchInput.value?.focus(); },
    });
}
</script>

<template>
    <header class="store-header" id="top" @keydown.esc.prevent="searchOpen ? toggleSearch() : closeMenu()">
        <p class="demo-notice">Demo store · Fictional products &amp; prices</p>
        <div class="header-inner page-width">
            <Link class="wordmark" :href="routes.home" aria-label="Tabletop Supply home">Tabletop Supply</Link>
            <nav class="desktop-navigation" aria-label="Main navigation">
                <Link :href="routes.catalogue">Catalog</Link>
            </nav>
            <div class="header-actions">
                <Link class="header-cart" :href="routes.cart" :aria-label="'Cart, ' + page.props.cartQuantity + ' items'"><StoreIcon name="cart" /><span class="cart-count">{{ page.props.cartQuantity }}</span></Link>
                <Link v-if="page.props.auth.user" class="header-orders" :href="routes.orders">Orders</Link>
                <Link class="header-account" :href="page.props.auth.user ? routes.account : routes.login">{{ page.props.auth.user ? 'Account' : 'Sign in' }}</Link>
                <button v-if="page.component === 'Welcome' || page.component === 'Product'" ref="searchButton" type="button" class="icon-button" aria-label="Search accessories" :aria-expanded="searchOpen" aria-controls="store-search" @click="toggleSearch"><StoreIcon :name="searchOpen ? 'close' : 'search'" /></button>
                <button ref="menuButton" type="button" class="icon-button menu-toggle" :aria-label="menuOpen ? 'Close navigation' : 'Open navigation'" :aria-expanded="menuOpen" aria-controls="mobile-navigation" @click="menuOpen = !menuOpen; searchOpen = false"><StoreIcon :name="menuOpen ? 'close' : 'menu'" /></button>
            </div>
        </div>
        <nav v-if="menuOpen" id="mobile-navigation" class="mobile-navigation page-width" aria-label="Mobile navigation">
            <Link v-if="page.props.auth.user" :href="routes.wishlist" @click="menuOpen = false">Next session <StoreIcon name="heart" /></Link>
            <Link v-if="page.props.auth.user" :href="routes.orders" @click="menuOpen = false">Order history <StoreIcon /></Link>
            <Link :href="page.props.auth.user ? routes.account : routes.login" @click="menuOpen = false">{{ page.props.auth.user ? 'Account' : 'Sign in' }}</Link>
            <Link :href="routes.catalogue" @click="menuOpen = false">Catalog <StoreIcon /></Link>
        </nav>
        <form v-if="searchOpen" id="store-search" class="search-panel page-width" @submit.prevent="submitSearch">
            <label for="accessory-search">Search accessories</label>
            <div class="header-search-row">
                <div class="search-field"><StoreIcon name="search" /><input id="accessory-search" ref="searchInput" v-model="search.q" type="search" placeholder="Search accessories" maxlength="100" :aria-invalid="!!search.errors.q" :aria-describedby="search.errors.q ? 'header-search-error' : undefined" /></div>
                <StoreButton type="submit" :disabled="search.processing">{{ search.processing ? 'Searching…' : 'Search' }}</StoreButton>
            </div>
            <p v-if="search.errors.q" id="header-search-error" class="form-error" role="alert">{{ search.errors.q }}</p>
        </form>
    </header>
</template>
