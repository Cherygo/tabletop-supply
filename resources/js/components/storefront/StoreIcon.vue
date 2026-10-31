<script setup>
defineProps({ name: { type: String, default: 'arrow' } });
</script>

<template>
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" class="store-icon">
        <template v-if="name === 'plus'"><path d="M4 12h16M12 4v16" /></template>
        <template v-else-if="name === 'cart'"><path d="M2 3h3l3 12h11l3-9H6" /><circle cx="9" cy="20" r="1" /><circle cx="18" cy="20" r="1" /></template>
        <template v-else-if="name === 'minus'"><path d="M4 12h16" /></template>
        <template v-else-if="name === 'search'"><circle cx="10.5" cy="10.5" r="6.5" /><path d="m16 16 4 4" /></template>
        <template v-else-if="name === 'menu'"><path d="M4 7h16M4 12h16M4 17h16" /></template>
        <template v-else-if="name === 'close'"><path d="m6 6 12 12M6 18 18 6" /></template>
        <template v-else-if="name === 'd20'"><path d="M12 2.5 20.5 7.4v9.2L12 21.5l-8.5-4.9V7.4z" /><path d="M12 7.2 16.6 15H7.4z" /><path d="M12 2.5v4.7M20.5 7.4 16.6 15M3.5 7.4 7.4 15M7.4 15 3.5 16.6M16.6 15l3.9 1.6M7.4 15 12 21.5 16.6 15" /></template>
        <template v-else-if="name === 'box'"><path d="M3.5 7.5 12 3l8.5 4.5v9L12 21l-8.5-4.5z" /><path d="M3.5 7.5 12 12l8.5-4.5M12 12v9" /></template>
        <template v-else-if="name === 'up'"><path d="M12 20V4m-6 6 6-6 6 6" /></template>
        <template v-else><path d="M4 12h16m-6-6 6 6-6 6" /></template>
    </svg>
</template>
