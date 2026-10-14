<script setup>
import { computed, ref, watch } from 'vue';

const props = defineProps({
    name: { type: String, default: null },
    image: { type: Object, default: null },
    alt: { type: String, default: '' },
    wide: { type: Boolean, default: false },
    sizes: { type: String, default: '(min-width: 1024px) 25vw, 50vw' },
    loading: { type: String, default: 'lazy' },
    priority: { type: String, default: 'auto' },
});
const failed = ref(false);
watch(() => [props.name, props.image?.src], () => { failed.value = false; });
const root = '/images/storefront/';
const source = computed(() => props.image ?? (props.name ? {
    src: root + props.name + (props.wide ? '-1536.webp' : '-960.webp'),
    srcset: props.wide ? root + props.name + '-768.webp 768w, ' + root + props.name + '-1536.webp 1536w' : root + props.name + '-480.webp 480w, ' + root + props.name + '-960.webp 960w',
    alt: props.alt, width: props.wide ? 1536 : 960, height: props.wide ? 576 : 960,
} : null));
</script>

<template>
    <span class="store-image" :class="{ 'store-image--failed': failed || !source }">
        <img v-if="!failed && source" :src="source.src" :srcset="source.srcset" :sizes="sizes" :alt="source.alt || alt" :width="source.width" :height="source.height" :loading="loading" :fetchpriority="priority" decoding="async" @error="failed = true" />
        <span v-else class="image-fallback" role="img" :aria-label="alt || 'Product image unavailable'">Image unavailable</span>
    </span>
</template>
