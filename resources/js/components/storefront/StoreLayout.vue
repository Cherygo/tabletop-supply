<script setup>
import StoreHeader from './StoreHeader.vue';
import StoreFooter from './StoreFooter.vue';
</script>

<template>
    <a class="skip-link" href="#main-content">Skip to content</a>
    <StoreHeader />
    <main id="main-content" tabindex="-1"><slot /></main>
    <StoreFooter />
</template>
