<script setup>
import { computed, nextTick, watch } from 'vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import StoreLayout from '../components/storefront/StoreLayout.vue';
import StoreButton from '../components/storefront/StoreButton.vue';
import StoreImage from '../components/storefront/StoreImage.vue';
import CheckoutField from '../components/storefront/CheckoutField.vue';
import { formatPrice } from '../utils/money';
const props = defineProps({ cart: { type: Object, required: true }, checkoutKey: { type: String, required: true }, shippingMinor: { type: Number, required: true }, deliveryCountry: { type: String, required: true }, deliveryCountryName: { type: String, required: true } });
const page = usePage();
const form = useForm({ checkout_key: props.checkoutKey, email: page.props.auth.user.email, full_name: page.props.auth.user.name, phone: '', address_line_1: '', address_line_2: '', city: '', postal_code: '', country: props.deliveryCountry, payment_outcome: 'approve', demo_acknowledged: false });
const total = computed(() => props.cart.subtotal_minor + props.shippingMinor);
watch(() => props.checkoutKey, key => { form.checkout_key = key; });
function example() {
    Object.assign(form, { email: 'alex@example.test', full_name: 'Alex Example', phone: '', address_line_1: '12 Demo Street', address_line_2: 'Apartment 3', city: 'Sofia', postal_code: '1000' });
    form.clearErrors();
}
function submit() {
    form.post(page.props.storeRoutes.placeOrder, { preserveScroll: true, onError: async () => { await nextTick(); document.querySelector('.checkout-page [aria-invalid="true"], .checkout-errors')?.focus(); } });
}
</script>
<template>
    <Head title="Demo checkout — Tabletop Supply" />
    <StoreLayout><section class="checkout-page page-width" aria-labelledby="checkout-title">
        <nav class="breadcrumbs" aria-label="Breadcrumb"><Link :href="page.props.storeRoutes.cart">Your cart</Link><span aria-hidden="true">/</span><span>Checkout</span></nav>
        <div class="checkout-heading"><h1 id="checkout-title">Checkout</h1><p>Demo checkout. No payment is taken and nothing is shipped. Use fictional details.</p></div>
        <form class="checkout-layout" @submit.prevent="submit">
            <div class="checkout-details">
                <div v-if="Object.keys(form.errors).length || cart.has_issues" class="checkout-errors" role="alert" tabindex="-1"><h2>Review your checkout</h2><p>{{ form.errors.cart || (cart.has_issues ? 'Some items are unavailable. Update your cart before placing an order.' : 'Check the highlighted fields and try again.') }}</p><Link v-if="form.errors.cart || cart.has_issues" :href="page.props.storeRoutes.cart" class="text-button">Return to cart</Link></div>
                <fieldset :disabled="form.processing"><legend>Contact</legend><button type="button" class="text-button example-details" @click="example">Use example details</button>
                    <CheckoutField v-model="form.email" name="email" label="Email" type="email" autocomplete="email" required :error="form.errors.email" />
                </fieldset>
                <fieldset :disabled="form.processing"><legend>Delivery address</legend>
                    <CheckoutField v-model="form.full_name" name="full_name" label="Full name" autocomplete="name" required :maxlength="120" :error="form.errors.full_name" />
                    <CheckoutField v-model="form.address_line_1" name="address_line_1" label="Street address" autocomplete="address-line1" required :maxlength="180" :error="form.errors.address_line_1" />
                    <CheckoutField v-model="form.address_line_2" name="address_line_2" label="Apartment, suite, etc. (optional)" autocomplete="address-line2" :maxlength="180" :error="form.errors.address_line_2" />
                    <div class="checkout-field-row"><CheckoutField v-model="form.city" name="city" label="City" autocomplete="address-level2" required :maxlength="100" :error="form.errors.city" /><CheckoutField v-model="form.postal_code" name="postal_code" label="Postal code" autocomplete="postal-code" inputmode="numeric" required :maxlength="4" :error="form.errors.postal_code" /></div>
                    <div class="checkout-field"><label for="country">Country</label><select id="country" v-model="form.country" name="country" autocomplete="country" :aria-invalid="form.errors.country ? 'true' : undefined" :aria-describedby="form.errors.country ? 'country-error' : undefined"><option :value="deliveryCountry">{{ deliveryCountryName }}</option></select><p v-if="form.errors.country" id="country-error" class="form-error">{{ form.errors.country }}</p></div>
                    <CheckoutField v-model="form.phone" name="phone" label="Phone (optional)" type="tel" autocomplete="tel" :maxlength="30" :error="form.errors.phone" />
                </fieldset>
                <fieldset :disabled="form.processing"><legend>Demo payment</legend><p class="checkout-hint">Choose a simulated result. No card details are needed.</p><div class="payment-choices"><label><input v-model="form.payment_outcome" type="radio" name="payment_outcome" value="approve" :aria-invalid="form.errors.payment_outcome ? 'true' : undefined" :aria-describedby="form.errors.payment_outcome ? 'payment-error' : undefined" />Approve demo payment</label><label><input v-model="form.payment_outcome" type="radio" name="payment_outcome" value="decline" />Decline demo payment</label></div><p v-if="form.errors.payment_outcome" id="payment-error" class="form-error">{{ form.errors.payment_outcome }}</p></fieldset>
            </div>
            <aside class="checkout-summary" aria-labelledby="checkout-summary-title"><h2 id="checkout-summary-title">Your order</h2><ul class="checkout-items"><li v-for="item in cart.items" :key="item.id"><StoreImage :image="item.image" :alt="item.name" sizes="64px" /><div><strong>{{ item.name }}</strong><span>{{ item.variant_name }} · Qty {{ item.quantity }}</span><p v-if="item.issue" class="form-error">{{ item.issue }}</p></div><span class="money">{{ formatPrice(item.total_minor) }}</span></li></ul>
                <dl class="order-totals"><div><dt>Subtotal</dt><dd>{{ formatPrice(cart.subtotal_minor) }}</dd></div><div><dt>Shipping · {{ deliveryCountryName }}</dt><dd>{{ formatPrice(shippingMinor) }}</dd></div><div class="order-grand-total"><dt>Total</dt><dd>{{ formatPrice(total) }}</dd></div></dl>
                <label class="demo-agreement"><input v-model="form.demo_acknowledged" type="checkbox" :disabled="form.processing" :aria-invalid="form.errors.demo_acknowledged ? 'true' : undefined" :aria-describedby="form.errors.demo_acknowledged ? 'demo-error' : undefined" />I understand this is a demo order.</label><p v-if="form.errors.demo_acknowledged" id="demo-error" class="form-error">{{ form.errors.demo_acknowledged }}</p>
                <StoreButton type="submit" :disabled="form.processing || cart.has_issues">{{ form.processing ? 'Placing order…' : 'Place demo order — ' + formatPrice(total) }}</StoreButton><Link :href="page.props.storeRoutes.cart" class="text-button">Edit cart</Link>
            </aside>
        </form>
    </section></StoreLayout>
</template>
