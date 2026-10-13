<script setup>
import { nextTick, ref } from 'vue';
import StoreIcon from './StoreIcon.vue';

defineProps({ modelValue: { type: String, default: '' } });
const emit = defineEmits(['update:modelValue']);
const menuOpen = ref(false);
const searchOpen = ref(false);
const searchInput = ref(null);
const searchButton = ref(null);
const menuButton = ref(null);

async function toggleSearch() {
    searchOpen.value = !searchOpen.value;
    menuOpen.value = false;
    if (searchOpen.value) {
        await nextTick();
        searchInput.value?.focus();
    } else {
        emit('update:modelValue', '');
        await nextTick();
        searchButton.value?.focus();
    }
}

function closeMenu() {
    menuOpen.value = false;
    menuButton.value?.focus();
}

function toggleMenu() {
    menuOpen.value = !menuOpen.value;
    if (searchOpen.value) {
        searchOpen.value = false;
        emit('update:modelValue', '');
    }
}
</script>

<template>
    <header class="store-header" id="top" @keydown.esc.prevent="searchOpen ? toggleSearch() : closeMenu()">
        <p class="demo-notice">Demo store · Fictional products &amp; prices</p>
        <div class="header-inner page-width">
            <a class="wordmark" href="#top" aria-label="Tabletop Supply home">Tabletop Supply</a>
            <nav class="desktop-navigation" aria-label="Main navigation">
                <a href="#accessories">Accessories</a>
                <a href="#game-night">Game night kits</a>
            </nav>
            <div class="header-actions">
                <button ref="searchButton" type="button" class="icon-button" aria-label="Search preview accessories" :aria-expanded="searchOpen" aria-controls="homepage-search" @click="toggleSearch">
                    <StoreIcon :name="searchOpen ? 'close' : 'search'" />
                </button>
                <button ref="menuButton" type="button" class="icon-button menu-toggle" :aria-label="menuOpen ? 'Close navigation' : 'Open navigation'" :aria-expanded="menuOpen" aria-controls="mobile-navigation" @click="toggleMenu">
                    <StoreIcon :name="menuOpen ? 'close' : 'menu'" />
                </button>
            </div>
        </div>
        <nav v-if="menuOpen" id="mobile-navigation" class="mobile-navigation page-width" aria-label="Mobile navigation">
            <a href="#accessories" @click="menuOpen = false">Accessories <StoreIcon /></a>
            <a href="#game-night" @click="menuOpen = false">Game night kits <StoreIcon /></a>
            <a href="#about" @click="menuOpen = false">About the demo <StoreIcon /></a>
        </nav>
        <div v-if="searchOpen" id="homepage-search" class="search-panel page-width">
            <label for="accessory-search">Find an accessory</label>
            <div class="search-field">
                <StoreIcon name="search" />
                <input id="accessory-search" ref="searchInput" type="search" :value="modelValue" placeholder="Try dice, a tray, or a playmat" autocomplete="off" @input="emit('update:modelValue', $event.target.value)" />
            </div>
            <p>Search the four preview products below.</p>
        </div>
    </header>
</template>
