<script setup>
import StoreHeader from './StoreHeader.vue';
import StoreFooter from './StoreFooter.vue';
import StoreToast from './StoreToast.vue';
import CartDrawer from './CartDrawer.vue';
import { usePage } from '@inertiajs/vue3';
const page = usePage();
</script>

<template>
    <a class="skip-link" href="#main-content">Skip to content</a>
    <StoreHeader />
    <main id="main-content" tabindex="-1"><p v-if="page.props.flash.status" class="store-status ink-mustard page-width" role="status">{{ page.props.flash.status }}</p><slot /></main>
    <StoreFooter />
    <StoreToast />
    <CartDrawer />
</template>
