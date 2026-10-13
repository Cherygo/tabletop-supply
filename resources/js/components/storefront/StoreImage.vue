<script setup>
import { ref, watch } from 'vue';

const props = defineProps({
    name: { type: String, required: true },
    alt: { type: String, default: '' },
    wide: { type: Boolean, default: false },
    sizes: { type: String, default: '(min-width: 900px) 25vw, 50vw' },
    loading: { type: String, default: 'lazy' },
    priority: { type: String, default: 'auto' },
});
const failed = ref(false);
watch(() => props.name, () => { failed.value = false; });
const root = '/images/storefront/';
</script>

<template>
    <span class="store-image" :class="{ 'store-image--failed': failed }">
        <img v-if="!failed"
            :src="root + name + (wide ? '-1536.webp' : '-960.webp')"
            :srcset="wide ? root + name + '-768.webp 768w, ' + root + name + '-1536.webp 1536w' : root + name + '-480.webp 480w, ' + root + name + '-960.webp 960w'"
            :sizes="sizes" :alt="alt" :width="wide ? 1536 : 960" :height="wide ? 576 : 960"
            :loading="loading" :fetchpriority="priority" decoding="async" @error="failed = true"
        />
        <span v-else class="image-fallback" role="img" :aria-label="alt || 'Product image unavailable'">Image unavailable</span>
    </span>
</template>
