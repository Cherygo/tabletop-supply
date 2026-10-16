<script setup>
import { computed, ref, watch } from 'vue';
import { Link, useForm, usePage } from '@inertiajs/vue3';
import StoreImage from './StoreImage.vue';
import StoreIcon from './StoreIcon.vue';
import KitOptions from './KitOptions.vue';
import WishlistButton from './WishlistButton.vue';
import { formatPrice } from '../../utils/money';
const props = defineProps({ product: { type: Object, required: true }, eager: { type: Boolean, default: false } });
const page = usePage();
const selectedId = ref(props.product.variants.length === 1 ? props.product.variants[0].id : '');
const selections = ref({});
const addition = useForm({ variant_id: null, quantity: 1, selections: {} });
const isKit = computed(() => props.product.kit_slots.length > 0);
const selected = computed(() => props.product.variants.find(variant => variant.id === selectedId.value));
const kitVariants = computed(() => props.product.kit_slots.map(slot => slot.variants.find(variant => variant.id === selections.value[slot.id])));
const canAdd = computed(() => isKit.value ? props.product.kit_slots.every((slot, index) => kitVariants.value[index]?.stock_quantity >= slot.quantity) : selected.value?.stock_quantity > 0);
const price = computed(() => isKit.value && kitVariants.value.every(Boolean) ? kitVariants.value.reduce((sum, variant, index) => sum + variant.price_minor * props.product.kit_slots[index].quantity, 0) : selected.value?.price_minor ?? props.product.price_minor);
const productUrl = computed(() => {
    const params = new URLSearchParams();
    if (isKit.value) Object.entries(selections.value).forEach(([slot, variant]) => params.set('slots[' + slot + ']', variant));
    else if (selected.value) params.set('variant', selected.value.id);
    return props.product.url + (params.size ? '?' + params.toString() : '');
});
watch([selectedId, selections], () => addition.clearErrors());
function add() {
    if (!canAdd.value) return;
    addition.variant_id = selected.value?.id ?? null;
    addition.selections = selections.value;
    addition.post(isKit.value ? props.product.kit_cart_url : page.props.storeRoutes.addToCart, { preserveScroll: true, errorBag: 'product' + props.product.id });
}
</script>
<template>
    <article class="product-card" :class="{ 'is-unavailable': !product.in_stock, 'is-kit': isKit }">
        <Link :href="productUrl" class="product-link" :aria-label="'View ' + product.name + ', ' + formatPrice(price) + (product.in_stock ? '' : ', out of stock')">
            <StoreImage v-if="isKit" name="kit" wide alt="Walnut tray, ivory dice, and lunar playmat together on a tabletop" :loading="eager ? 'eager' : 'lazy'" /><StoreImage v-else :image="product.image" :alt="product.name" :loading="eager ? 'eager' : 'lazy'" />
            <span class="product-meta"><span class="product-name">{{ product.name }}</span><span class="product-price">{{ formatPrice(price) }}</span></span>
        </Link>
        <p v-if="!product.in_stock && (isKit || product.variants.length > 1)" class="product-availability">Out of stock</p>
        <form class="product-card-purchase" @submit.prevent="add">
            <KitOptions v-if="isKit" v-model="selections" :slots="product.kit_slots" :prefix="'card-' + product.id" :disabled="addition.processing" :errors="addition.errors" />
            <div class="product-card-actions">
                <template v-if="!isKit && product.variants.length > 1"><label class="sr-only" :for="'card-variant-' + product.id">Options for {{ product.name }}</label><select :id="'card-variant-' + product.id" v-model="selectedId" class="card-variant-select" required :disabled="addition.processing"><option disabled value="">Choose an option</option><option v-for="variant in product.variants" :key="variant.id" :value="variant.id" :disabled="variant.stock_quantity === 0">{{ variant.name }} · {{ formatPrice(variant.price_minor) }}{{ variant.stock_quantity === 0 ? ' · Out of stock' : '' }}</option></select></template>
                <span v-else class="product-card-hint">{{ !product.in_stock ? 'Out of stock' : isKit ? 'Add selected kit' : 'Add to cart' }}</span>
                <WishlistButton v-if="!isKit" :variant-id="selected?.id ?? null" :name="product.name" compact />
                <button type="submit" class="card-cart-button" :disabled="!canAdd || addition.processing" :aria-label="!product.in_stock ? product.name + ' is out of stock' : addition.processing ? 'Adding ' + product.name : 'Add ' + product.name + ' to cart'"><StoreIcon name="cart" /></button>
            </div>
            <p v-for="(error, field) in addition.errors" :key="field" class="form-error" role="alert">{{ error }}</p>
            <span class="sr-only" role="status">{{ addition.processing ? 'Adding to cart…' : addition.recentlySuccessful ? 'Added to your cart.' : '' }}</span>
        </form>
    </article>
</template>
