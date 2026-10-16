<script setup>
import { Head, Link, usePage } from '@inertiajs/vue3';
import StoreLayout from '../../components/storefront/StoreLayout.vue';
import StoreButton from '../../components/storefront/StoreButton.vue';
import { formatPrice } from '../../utils/money';
defineProps({ orders: { type: Object, required: true } });
const page = usePage();
const date = value => new Intl.DateTimeFormat('en-GB', { day: 'numeric', month: 'short', year: 'numeric' }).format(new Date(value));
</script>
<template><Head title="Order history — Tabletop Supply" /><StoreLayout><section class="orders-page page-width"><nav class="breadcrumbs" aria-label="Breadcrumb"><Link :href="page.props.storeRoutes.account">Your account</Link><span aria-hidden="true">/</span><span>Orders</span></nav><h1>Order history</h1><p class="checkout-hint">Your simulated purchases.</p><ul v-if="orders.data.length" class="order-history"><li v-for="order in orders.data" :key="order.number"><div><Link :href="order.url" class="order-number">{{ order.number }}</Link><time :datetime="order.created_at">{{ date(order.created_at) }}</time></div><span class="order-status">{{ order.status }}</span><strong class="money">{{ formatPrice(order.total_minor) }}</strong><Link :href="order.url" class="text-button">View order</Link></li></ul><div v-else class="cart-empty"><h2>No orders yet.</h2><p>Place a demo order to see it here.</p><StoreButton :href="page.props.storeRoutes.catalogue">Browse accessories</StoreButton></div><nav v-if="orders.last_page > 1" class="pagination" aria-label="Order pages"><template v-for="(link, index) in orders.links" :key="index"><Link v-if="link.url" :href="link.url" :class="{ 'is-current': link.active }" :aria-current="link.active ? 'page' : undefined">{{ index === 0 ? 'Previous' : index === orders.links.length - 1 ? 'Next' : link.label }}</Link><span v-else>{{ index === 0 ? 'Previous' : index === orders.links.length - 1 ? 'Next' : link.label }}</span></template></nav></section></StoreLayout></template>
