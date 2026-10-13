<script setup>
defineProps({
    href: { type: String, default: null },
    variant: { type: String, default: 'primary' },
    type: { type: String, default: 'button' },
});
</script>

<template>
    <component :is="href ? 'a' : 'button'" :href="href" :type="href ? undefined : type" class="store-button" :class="'store-button--' + variant">
        <slot />
    </component>
</template>
