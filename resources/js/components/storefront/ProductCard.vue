<script setup>
import { Link } from '@inertiajs/vue3';
import StoreIcon from './StoreIcon.vue';
import StoreImage from './StoreImage.vue';
import { formatPrice } from '../../utils/money';

defineProps({
    product: { type: Object, required: true },
    eager: { type: Boolean, default: false },
});
</script>

<template>
    <article class="product-card">
        <Link :href="product.url" class="product-link" :aria-label="'View ' + product.name + ', ' + (product.variant_count > 1 ? 'from ' : '') + formatPrice(product.price_minor) + (product.in_stock ? '' : ', out of stock')">
            <StoreImage :image="product.image" :alt="product.name" :loading="eager ? 'eager' : 'lazy'" />
            <span class="product-meta">
                <span><span class="product-name">{{ product.name }}</span><span class="product-price"><span v-if="product.variant_count > 1">From </span>{{ formatPrice(product.price_minor) }}</span></span>
                <span class="product-arrow"><StoreIcon /></span>
            </span>
            <span v-if="!product.in_stock" class="product-availability">Out of stock</span>
        </Link>
    </article>
</template>
