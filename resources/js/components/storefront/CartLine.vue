<script setup>
import { nextTick, watch } from 'vue';
import { Link, useForm } from '@inertiajs/vue3';
import StoreImage from './StoreImage.vue';
import { formatPrice } from '../../utils/money';
const props = defineProps({ item: { type: Object, required: true } });
const form = useForm({ quantity: props.item.quantity });
const removal = useForm({});
watch(() => props.item.quantity, value => { form.quantity = value; });
function update() {
    if (form.processing || removal.processing || form.quantity === props.item.quantity) return;
    const input = document.getElementById('quantity-' + props.item.id);
    if (!input?.reportValidity()) return;
    form.patch(props.item.update_url, {
        preserveScroll: true, errorBag: 'line' + props.item.id,
        onFinish: async () => { if (form.errors.quantity) { await nextTick(); document.getElementById('quantity-' + props.item.id)?.focus(); } },
    });
}
function remove() { removal.delete(props.item.remove_url, { preserveScroll: true }); }
</script>
<template>
    <li class="cart-line">
        <Link v-if="item.product_url" class="cart-image-link" :href="item.product_url" :aria-label="'View ' + item.name"><StoreImage :image="item.image" :alt="item.name" sizes="120px" /></Link><StoreImage v-else class="cart-image-link" :image="item.image" :alt="item.name" sizes="120px" />
        <div class="cart-line-info"><h2><Link v-if="item.product_url" :href="item.product_url" class="inline-link">{{ item.name }}</Link><span v-else>{{ item.name }}</span></h2><p class="cart-variant">{{ item.variant_name }}</p><p class="cart-unit-price">{{ formatPrice(item.price_minor) }} each</p><p v-if="item.issue" class="form-error">{{ item.issue }}</p>
            <form v-if="item.max_quantity > 0" class="cart-quantity-form" @submit.prevent="update"><label :for="'quantity-' + item.id">Quantity</label><input :id="'quantity-' + item.id" v-model.number="form.quantity" type="number" name="quantity" min="1" :max="item.max_quantity" required @change="update" :disabled="form.processing || removal.processing" :aria-invalid="!!form.errors.quantity" :aria-describedby="form.errors.quantity ? 'quantity-error-' + item.id : undefined" /><span class="cart-quantity-status" role="status">{{ form.processing ? 'Updating…' : form.recentlySuccessful ? 'Quantity updated.' : '' }}</span></form>
            <p v-else class="cart-unavailable-quantity">Quantity: {{ item.quantity }}</p>
            <p v-if="form.errors.quantity" :id="'quantity-error-' + item.id" class="form-error" role="alert">{{ form.errors.quantity }}</p>
            <button type="button" class="text-button cart-remove" :aria-label="'Remove ' + item.name + ', ' + item.variant_name" :disabled="removal.processing || form.processing" @click="remove">{{ removal.processing ? 'Removing…' : 'Remove' }}</button>
        </div><p class="cart-line-total">{{ formatPrice(item.total_minor) }}</p>
    </li>
</template>
