<script setup>
import { ref } from 'vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import StoreLayout from '../../components/storefront/StoreLayout.vue';
import StoreButton from '../../components/storefront/StoreButton.vue';
import { formatPrice } from '../../utils/money';
defineProps({ order: { type: Object, required: true } });
const page = usePage();
const cancellation = useForm({});
const cancelDialog = ref(null);
const cancelButton = ref(null);
function closeCancellation() {
    if (!cancellation.processing) cancelDialog.value?.close();
}
function cancel() {
    cancellation.post(page.props.order.cancel_url, { preserveScroll: true, onSuccess: () => cancelDialog.value?.close() });
}
const date = value => new Intl.DateTimeFormat('en-GB', { day: 'numeric', month: 'long', year: 'numeric' }).format(new Date(value));
</script>
<template><Head :title="'Order ' + order.number + ' — Tabletop Supply'" /><StoreLayout><section class="orders-page page-width"><nav class="breadcrumbs" aria-label="Breadcrumb"><Link :href="page.props.storeRoutes.orders">Order history</Link><span aria-hidden="true">/</span><span>{{ order.number }}</span></nav><div class="order-heading"><h1>{{ order.status === 'cancelled' ? 'Order cancelled' : 'Your demo order' }}</h1><p>{{ order.number }} · {{ date(order.created_at) }}</p><span class="order-status">{{ order.status }}</span></div><p class="checkout-hint">{{ order.status === 'cancelled' ? 'Stock has been restored. Your order record is kept.' : 'No payment was taken and nothing will be shipped.' }}</p>
<div class="receipt-layout"><div><ul class="receipt-items"><li v-for="item in order.items" :key="item.id"><img v-if="item.image_url" :src="item.image_url" :alt="item.name" width="88" height="88" /><div><h2>{{ item.name }}</h2><p>{{ item.variant_name }} · Qty {{ item.quantity }}</p><p>{{ item.sku }}</p><p>{{ formatPrice(item.price_minor) }} each</p></div><strong class="money">{{ formatPrice(item.total_minor) }}</strong></li></ul><section class="receipt-delivery"><h2>Delivery details</h2><address>{{ order.address.full_name }}<br />{{ order.address.address_line_1 }}<br /><template v-if="order.address.address_line_2">{{ order.address.address_line_2 }}<br /></template>{{ order.address.postal_code }} {{ order.address.city }}<br />{{ order.address.country === 'BG' ? 'Bulgaria' : order.address.country }}</address><p>{{ order.contact_email }}</p><p v-if="order.address.phone">{{ order.address.phone }}</p></section></div>
<aside class="checkout-summary"><h2>Order summary</h2><dl class="order-totals"><div><dt>Subtotal</dt><dd>{{ formatPrice(order.subtotal_minor) }}</dd></div><div v-if="order.coupon_code" class="discount-row"><dt>{{ order.coupon_code }} · {{ order.coupon_percentage }}% discount</dt><dd>−{{ formatPrice(order.discount_minor) }}</dd></div><div><dt>Shipping</dt><dd>{{ formatPrice(order.shipping_minor) }}</dd></div><div class="order-grand-total"><dt>Total</dt><dd>{{ formatPrice(order.total_minor) }}</dd></div></dl><div v-if="order.can_cancel" class="cancel-order"><button ref="cancelButton" class="text-button" type="button" @click="cancellation.clearErrors(); cancelDialog.showModal()">Cancel demo order</button>
<dialog ref="cancelDialog" class="confirmation-dialog" aria-labelledby="cancel-title" aria-describedby="cancel-description" @cancel.prevent="closeCancellation" @close="cancelButton?.focus()"><form @submit.prevent="cancel"><h2 id="cancel-title">Cancel this order?</h2><p id="cancel-description">Order {{ order.number }} will be cancelled and its stock restored. This cannot be undone.</p><p v-if="cancellation.errors.order" class="form-error" role="alert">{{ cancellation.errors.order }}</p><div class="confirmation-actions"><button autofocus type="button" class="store-button store-button--secondary" :disabled="cancellation.processing" @click="closeCancellation">Keep order</button><StoreButton type="submit" :disabled="cancellation.processing">{{ cancellation.processing ? 'Cancelling…' : 'Confirm cancellation' }}</StoreButton></div></form></dialog></div><Link :href="page.props.storeRoutes.catalogue" class="text-button">Continue shopping</Link></aside></div>
</section></StoreLayout></template>
