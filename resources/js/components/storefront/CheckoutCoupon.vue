<script setup>
import { watch } from 'vue';
import { useForm, usePage } from '@inertiajs/vue3';
const props = defineProps({ code: { type: String, default: null }, coupon: { type: Object, default: null }, issue: { type: String, default: null }, disabled: { type: Boolean, default: false } });
const page = usePage();
const form = useForm({ code: props.code ?? '' });
watch(() => props.code, value => { form.code = value ?? ''; });
function apply() { form.post(page.props.storeRoutes.applyCoupon, { preserveScroll: true, errorBag: 'coupon' }); }
function remove() { form.clearErrors(); form.delete(page.props.storeRoutes.removeCoupon, { preserveScroll: true }); }
</script>
<template>
    <div class="checkout-coupon" role="group" aria-labelledby="coupon-label"><label id="coupon-label" for="coupon-code">Coupon code</label><div class="coupon-input-row"><input id="coupon-code" v-model="form.code" type="text" name="code" maxlength="32" autocomplete="off" autocapitalize="characters" spellcheck="false" :disabled="disabled || form.processing" :aria-invalid="!!(form.errors.code || issue)" :aria-describedby="form.errors.code || issue ? 'coupon-error' : 'coupon-hint'" @keydown.enter.prevent="apply" /><button type="button" class="store-button store-button--secondary" :disabled="disabled || form.processing || !form.code.trim()" @click="apply">{{ form.processing ? 'Updating…' : 'Apply' }}</button></div>
        <p v-if="form.errors.code || issue" id="coupon-error" class="form-error" role="alert">{{ form.errors.code || issue }}</p>
        <p v-if="coupon" class="coupon-applied" role="status">{{ coupon.code }} applied · {{ coupon.percentage }}% off products.</p>
        <button v-if="code" type="button" class="text-button" :disabled="disabled || form.processing" @click="remove">Remove coupon</button><p id="coupon-hint" class="summary-note">One coupon per order. Shipping is excluded.</p>
    </div>
</template>
