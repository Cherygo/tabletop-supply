<script setup>
import { Head, Link, usePage } from '@inertiajs/vue3';
import StoreLayout from '../components/storefront/StoreLayout.vue';
import CartLine from '../components/storefront/CartLine.vue';
import StoreButton from '../components/storefront/StoreButton.vue';
import { formatPrice } from '../utils/money';
defineProps({ cart: { type: Object, required: true } });
const page = usePage();
</script>
<template>
    <Head title="Your cart — Tabletop Supply" />
    <StoreLayout>
        <section class="cart-page page-width" aria-labelledby="cart-title"><div class="cart-heading"><h1 id="cart-title">Your cart</h1><p role="status">{{ cart.quantity }} {{ cart.quantity === 1 ? 'item' : 'items' }}</p></div>
            <div v-if="cart.items.length" class="cart-layout"><ul class="cart-lines"><CartLine v-for="item in cart.items" :key="item.id" :item="item" /></ul>
                <aside class="cart-summary" aria-labelledby="summary-title"><h2 id="summary-title">Summary</h2><div class="subtotal-row"><span>Subtotal</span><strong>{{ formatPrice(cart.subtotal_minor) }}</strong></div><p v-if="cart.has_issues" class="form-error">Review unavailable items or quantities before continuing.</p><p class="summary-note">Demo checkout is not available yet. Items in your cart do not reserve stock.</p><p v-if="!page.props.auth.user" class="summary-note">Sign in to save this cart to your account.</p><Link v-if="!page.props.auth.user" :href="page.props.storeRoutes.login" class="store-button store-button--primary">Sign in</Link><Link :href="page.props.storeRoutes.catalogue" class="text-button">Continue shopping</Link></aside>
            </div>
            <div v-else class="cart-empty"><h2>Your cart is empty.</h2><p>Add an accessory to get started.</p><StoreButton :href="page.props.storeRoutes.catalogue">Browse accessories</StoreButton></div>
        </section>
    </StoreLayout>
</template>
