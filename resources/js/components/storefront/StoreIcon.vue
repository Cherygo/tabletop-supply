<script setup>
defineProps({ name: { type: String, default: 'arrow' } });
</script>

<template>
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" class="store-icon">
        <template v-if="name === 'plus'"><path d="M4 12h16M12 4v16" /></template>
        <template v-else-if="name === 'cart'"><path d="M2 3h3l3 12h11l3-9H6" /><circle cx="9" cy="20" r="1" /><circle cx="18" cy="20" r="1" /></template>
        <template v-else-if="name === 'heart'"><path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1.1-1.1a5.5 5.5 0 0 0-7.8 7.8L12 21l8.8-8.6a5.5 5.5 0 0 0 0-7.8Z" /></template>
        <template v-else-if="name === 'minus'"><path d="M4 12h16" /></template>
        <template v-else-if="name === 'search'"><circle cx="10.5" cy="10.5" r="6.5" /><path d="m16 16 4 4" /></template>
        <template v-else-if="name === 'menu'"><path d="M4 7h16M4 12h16M4 17h16" /></template>
        <template v-else-if="name === 'close'"><path d="m6 6 12 12M6 18 18 6" /></template>
        <template v-else-if="name === 'up'"><path d="M12 20V4m-6 6 6-6 6 6" /></template>
        <template v-else><path d="M4 12h16m-6-6 6 6-6 6" /></template>
    </svg>
</template>
