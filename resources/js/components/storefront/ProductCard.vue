<script setup>
import StoreIcon from './StoreIcon.vue';
import StoreImage from './StoreImage.vue';
import { formatPrice } from '../../data/storefront';

defineProps({
    product: { type: Object, required: true },
    selected: { type: Boolean, default: false },
});
const emit = defineEmits(['preview']);
</script>

<template>
    <article class="product-card">
        <button type="button" class="product-link" :aria-label="'Preview ' + product.name + ', ' + formatPrice(product.priceMinor)" :aria-expanded="selected" aria-controls="product-preview" @click="emit('preview', product, $event.currentTarget)">
            <StoreImage :name="product.id" :alt="product.imageAlt" loading="eager" />
            <span class="product-meta">
                <span><span class="product-name">{{ product.name }}</span><span class="product-price">{{ formatPrice(product.priceMinor) }}</span></span>
                <span class="product-arrow"><StoreIcon /></span>
            </span>
        </button>
    </article>
</template>
