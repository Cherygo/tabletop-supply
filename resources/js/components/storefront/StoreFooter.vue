<script setup>
import { computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import StoreIcon from './StoreIcon.vue';

const page = usePage();
const routes = computed(() => page.props.storeRoutes);
</script>

<template>
    <footer class="store-footer">
        <div class="footer-main page-width">
            <Link class="wordmark" :href="routes.home">Tabletop Supply</Link>
            <nav aria-label="Footer navigation">
                <Link :href="routes.catalogue">Accessories</Link>
                <a :href="routes.home + '#game-night'">Game night kits</a>
                <a href="#top">Back to top <StoreIcon name="up" /></a>
            </nav>
        </div>
    </footer>
</template>
