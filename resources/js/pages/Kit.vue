<script setup>
import { computed, ref } from 'vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import StoreLayout from '../components/storefront/StoreLayout.vue';
import StoreImage from '../components/storefront/StoreImage.vue';
import StoreButton from '../components/storefront/StoreButton.vue';
import StoreIcon from '../components/storefront/StoreIcon.vue';
import KitOptions from '../components/storefront/KitOptions.vue';
import { formatPrice } from '../utils/money';
const props = defineProps({ product: { type: Object, required: true }, slots: { type: Array, required: true }, selectedSlots: { type: Object, required: true }, addUrl: { type: String, required: true } });
const page = usePage();
const selections = ref(Object.fromEntries(props.slots.map(slot => [slot.id, Number(props.selectedSlots[slot.id] ?? slot.variants.find(variant => variant.stock_quantity >= slot.quantity)?.id ?? '') || ''])));
const form = useForm({ selections: {} });
const chosen = computed(() => props.slots.map(slot => slot.variants.find(variant => variant.id === selections.value[slot.id])));
const available = computed(() => props.slots.every((slot, index) => chosen.value[index]?.stock_quantity >= slot.quantity));
const total = computed(() => props.slots.reduce((sum, slot, index) => sum + (chosen.value[index]?.price_minor ?? 0) * slot.quantity, 0));
function add() {
    form.selections = selections.value;
    form.post(props.addUrl, { preserveScroll: true });
}
</script>
<template>
    <Head :title="product.name + ' — Tabletop Supply'" />
    <StoreLayout><div class="product-page page-width">
        <nav class="breadcrumbs" aria-label="Breadcrumb"><Link :href="page.props.storeRoutes.catalogue">Catalog</Link><span aria-hidden="true">/</span><span>{{ product.name }}</span></nav>
        <div class="product-detail-layout kit-detail-layout"><section class="product-gallery" aria-label="Game Night Kit contents"><StoreImage name="kit" wide sizes="(min-width: 1024px) 50vw, 100vw" loading="eager" alt="Walnut tray, ivory dice, and lunar playmat together on a tabletop" />
            <ul class="kit-component-list"><li v-for="slot in slots" :key="slot.id"><StoreImage :image="slot.image" :alt="slot.product_name" sizes="88px" /><div><h2>{{ slot.product_name }}</h2><p>{{ slot.quantity }} included</p><Link class="text-button" :href="slot.product_url + (selections[slot.id] ? '?variant=' + selections[slot.id] : '')">View item</Link></div></li></ul>
        </section><section class="product-information" aria-labelledby="kit-product-title"><h1 id="kit-product-title">{{ product.name }}</h1><p class="detail-price" aria-live="polite">{{ available ? formatPrice(total) : 'Choose available options' }}</p><p class="product-description">{{ product.description }}</p>
            <form class="kit-purchase" @submit.prevent="add"><KitOptions v-model="selections" :slots="slots" prefix="kit" :disabled="form.processing" :errors="form.errors" /><p class="checkout-hint">Individual prices, added together. Stock is checked again at checkout.</p><p v-if="!available" class="form-error" role="status">Choose an available option for every item before adding the kit.</p><p v-if="form.errors.selections || form.errors.quantity || form.errors.variant_id" class="form-error" role="alert">{{ form.errors.selections || form.errors.quantity || form.errors.variant_id }}</p><StoreButton type="submit" :disabled="!available || form.processing"><StoreIcon name="cart" />{{ form.processing ? 'Adding kit…' : 'Add kit to cart' }}</StoreButton></form>
        </section></div>
    </div></StoreLayout>
</template>
