<script setup>
import { computed, ref, watch } from 'vue';
import { Link, useForm, usePage } from '@inertiajs/vue3';
import StoreImage from './StoreImage.vue';
import StoreIcon from './StoreIcon.vue';
import KitOptions from './KitOptions.vue';
import RestockNotice from './RestockNotice.vue';
import { useCartDrawer } from '../../composables/useCartDrawer';
import { formatPrice } from '../../utils/money';
const props = defineProps({
    product: { type: Object, required: true },
    eager: { type: Boolean, default: false },
    size: { type: String, default: 'standard' },
    sizes: { type: String, default: '(min-width: 1024px) 25vw, (min-width: 560px) 50vw, 100vw' },
    featureImage: { type: Object, default: null },
});
const page = usePage();
const drawer = useCartDrawer();
const selectedId = ref(props.product.variants[0]?.id ?? '');
const selections = ref({});
const restockProcessing = ref(false);
const addition = useForm({ variant_id: null, quantity: 1, selections: {} });
const isKit = computed(() => props.product.kit_slots.length > 0);
const selected = computed(() => props.product.variants.find(variant => variant.id === selectedId.value));
const kitVariants = computed(() => props.product.kit_slots.map(slot => slot.variants.find(variant => variant.id === selections.value[slot.id])));
const canAdd = computed(() => isKit.value ? props.product.kit_slots.every((slot, index) => kitVariants.value[index]?.stock_quantity >= slot.quantity) : selected.value?.stock_quantity > 0);
const unavailable = computed(() => !isKit.value && (selected.value ? selected.value.stock_quantity === 0 : !props.product.in_stock));
const soldOut = computed(() => !props.product.in_stock || unavailable.value);
const restock = computed(() => selected.value ? { url: selected.value.restock_url, active: page.props.restockVariantIds.includes(selected.value.id) } : null);
const price = computed(() => isKit.value && kitVariants.value.every(Boolean) ? kitVariants.value.reduce((sum, variant, index) => sum + variant.price_minor * props.product.kit_slots[index].quantity, 0) : selected.value?.price_minor ?? props.product.price_minor);
const meta = computed(() => isKit.value ? props.product.kit_slots.length + ' pieces, chosen together' : props.product.category + (props.product.variants.length > 1 ? ' · ' + props.product.variants.length + ' options' : ''));
const stockLabel = computed(() => isKit.value ? '' : soldOut.value ? 'Out of stock' : selected.value ? selected.value.stock_quantity + ' in stock' : '');
const transitionName = computed(() => isKit.value ? undefined : 'product-' + props.product.id);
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
    addition.post(isKit.value ? props.product.kit_cart_url : page.props.storeRoutes.addToCart, { preserveScroll: true, errorBag: 'product' + props.product.id, onSuccess: () => drawer.added() });
}
</script>
<template>
    <article class="piece product-card" :class="{ 'is-unavailable': soldOut, 'is-kit': isKit, ['piece--' + size]: true }">
        <header class="piece-tab ink-mustard">
            <h3 class="piece-name"><Link :href="productUrl" view-transition :aria-label="'View ' + product.name + ', ' + formatPrice(price) + (soldOut ? ', out of stock' : '')">{{ product.name }}</Link></h3>
            <p class="piece-meta">{{ meta }}</p>
            <p class="piece-price money" aria-hidden="true">{{ formatPrice(price) }}</p>
            <div v-if="!isKit" class="piece-actions">
                <span class="piece-stock" :class="{ 'is-out': soldOut }">{{ stockLabel }}</span>
                <RestockNotice v-if="unavailable && restock" :key="selected.id" :restock="restock" compact :label="product.name" :disabled="addition.processing" @processing="restockProcessing = $event" />
                <button v-else-if="unavailable" type="button" class="card-notify-button" disabled title="Choose an option to request a notification">Notify</button>
                <button v-else type="button" class="store-button store-button--primary card-cart-button" :disabled="!canAdd || addition.processing" :aria-label="addition.processing ? 'Adding ' + product.name : 'Add ' + product.name + ' to cart'" @click="add"><StoreIcon name="cart" /><span class="btn-label">{{ addition.processing ? 'Adding…' : 'Add to cart' }}</span></button>
            </div>
            <div v-else class="piece-kit">
                <KitOptions v-model="selections" :slots="product.kit_slots" :prefix="'card-' + product.id" :disabled="addition.processing" :errors="addition.errors" />
                <div class="piece-actions"><span class="piece-stock">Checked again at checkout</span><button type="button" class="store-button store-button--primary card-cart-button" :disabled="!canAdd || addition.processing" :aria-label="addition.processing ? 'Adding ' + product.name : 'Add ' + product.name + ' to cart'" @click="add"><StoreIcon name="cart" />{{ addition.processing ? 'Adding…' : 'Add kit' }}</button></div>
            </div>
        </header>
        <div class="piece-socket">
            <Link :href="productUrl" view-transition class="piece-body" tabindex="-1" aria-hidden="true">
                <StoreImage v-if="isKit" name="kit" wide alt="" :loading="eager ? 'eager' : 'lazy'" />
                <StoreImage v-else :image="featureImage ?? product.image" :alt="product.name" :sizes="sizes" :loading="eager ? 'eager' : 'lazy'" :style="{ viewTransitionName: transitionName }" />
            </Link>
            <fieldset v-if="!isKit && product.variants.length > 1" class="piece-options" :disabled="addition.processing || restockProcessing">
                <legend class="sr-only">Options for {{ product.name }}</legend>
                <label v-for="variant in product.variants" :key="variant.id" class="piece-option" :class="{ 'is-unavailable': variant.stock_quantity === 0, 'is-selected': selectedId === variant.id }">
                    <input v-model="selectedId" class="sr-only" type="radio" :name="'card-variant-' + product.id" :value="variant.id" />
                    <span>{{ variant.name }}<span v-if="variant.stock_quantity === 0" class="piece-option-stock"> · Out of stock</span></span>
                    <span class="money">{{ formatPrice(variant.price_minor) }}</span>
                </label>
            </fieldset>
        </div>
        <div v-if="Object.keys(addition.errors).length" class="piece-feedback"><p v-for="(error, field) in addition.errors" :key="field" class="form-error" role="alert">{{ error }}</p></div>
        <span class="sr-only" role="status">{{ addition.processing ? 'Adding to cart…' : addition.recentlySuccessful ? 'Added to your box.' : '' }}</span>
    </article>
</template>
