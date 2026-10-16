<script setup>
import { Link, useForm, usePage } from '@inertiajs/vue3';
import StoreImage from './StoreImage.vue';
import StoreIcon from './StoreIcon.vue';
import { formatPrice } from '../../utils/money';
const props = defineProps({ product: { type: Object, required: true }, eager: { type: Boolean, default: false } });
const page = usePage();
const addition = useForm({ variant_id: props.product.cart_variant_id, quantity: 1 });
function add() {
    addition.variant_id = props.product.cart_variant_id;
    addition.post(page.props.storeRoutes.addToCart, { preserveScroll: true });
}
</script>
<template>
    <article class="product-card" :class="{ 'is-unavailable': !product.in_stock }">
        <Link :href="product.url" class="product-link" :aria-label="'View ' + product.name + ', ' + formatPrice(product.price_minor) + (product.in_stock ? '' : ', out of stock')">
            <StoreImage :image="product.image" :alt="product.name" :loading="eager ? 'eager' : 'lazy'" />
            <span class="product-meta"><span class="product-name">{{ product.name }}</span><span class="product-price">{{ formatPrice(product.price_minor) }}</span></span>
        </Link>
        <div class="product-card-actions">
            <span v-if="!product.in_stock" class="product-availability">Out of stock</span>
            <span v-else class="product-card-hint">{{ product.variant_count > 1 ? 'Choose options' : 'Add to cart' }}</span>
            <button v-if="!product.in_stock" type="button" class="card-cart-button" disabled :aria-label="product.name + ' is out of stock'"><StoreIcon name="cart" /></button>
            <Link v-else-if="product.variant_count > 1" :href="product.url" class="card-cart-button" :aria-label="'Choose options for ' + product.name"><StoreIcon name="cart" /></Link>
            <button v-else type="button" class="card-cart-button" :disabled="addition.processing" :aria-label="addition.processing ? 'Adding ' + product.name : 'Add ' + product.name + ' to cart'" @click="add"><StoreIcon name="cart" /></button>
        </div>
        <p v-if="addition.errors.quantity || addition.errors.variant_id" class="form-error" role="alert">{{ addition.errors.quantity || addition.errors.variant_id }}</p>
    </article>
</template>
