<script setup>
import { computed, ref } from 'vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import StoreLayout from '../components/storefront/StoreLayout.vue';
import StoreImage from '../components/storefront/StoreImage.vue';
import StoreButton from '../components/storefront/StoreButton.vue';
import StoreIcon from '../components/storefront/StoreIcon.vue';
import KitOptions from '../components/storefront/KitOptions.vue';
import { useCartDrawer } from '../composables/useCartDrawer';
import { formatPrice } from '../utils/money';
const props = defineProps({ product: { type: Object, required: true }, slots: { type: Array, required: true }, selectedSlots: { type: Object, required: true }, addUrl: { type: String, required: true } });
const page = usePage();
const drawer = useCartDrawer();
const selections = ref(Object.fromEntries(props.slots.map(slot => [slot.id, Number(props.selectedSlots[slot.id] ?? slot.variants.find(variant => variant.stock_quantity >= slot.quantity)?.id ?? '') || ''])));
const form = useForm({ selections: {} });
const chosen = computed(() => props.slots.map(slot => slot.variants.find(variant => variant.id === selections.value[slot.id])));
const seated = computed(() => props.slots.map((slot, index) => chosen.value[index]?.stock_quantity >= slot.quantity));
const available = computed(() => seated.value.every(Boolean));
const total = computed(() => props.slots.reduce((sum, slot, index) => sum + (chosen.value[index]?.price_minor ?? 0) * slot.quantity, 0));
function add() {
    form.selections = selections.value;
    form.post(props.addUrl, { preserveScroll: true, onSuccess: () => drawer.added() });
}
</script>
<template>
    <Head :title="product.name + ' — Tabletop Supply'"><meta name="description" :content="product.description" /></Head>
    <StoreLayout><div class="product-page page-width">
        <nav class="breadcrumbs" aria-label="Breadcrumb"><Link :href="page.props.storeRoutes.catalogue">Catalog</Link><span aria-hidden="true">/</span><span>{{ product.name }}</span></nav>
        <div class="kit-builder">
            <section class="kit-table" aria-label="Your kit, laid out">
                <div v-for="(slot, index) in slots" :key="slot.id" class="kit-slot" :class="seated[index] ? 'is-seated' : 'is-empty'">
                    <Link :key="selections[slot.id]" :href="slot.product_url + (selections[slot.id] ? '?variant=' + selections[slot.id] : '')" class="kit-slot-piece" :aria-label="'View ' + slot.product_name">
                        <StoreImage :image="slot.image" alt="" :sizes="index === 0 ? '(min-width: 1024px) 55vw, 100vw' : '(min-width: 1024px) 27vw, 100vw'" loading="eager" />
                    </Link>
                    <p class="kit-slot-label ink-mustard">
                        <strong>{{ slot.quantity }} × {{ slot.product_name }}</strong>
                        <span v-if="seated[index]">{{ chosen[index].name }} · <span class="money">{{ formatPrice(chosen[index].price_minor * slot.quantity) }}</span></span>
                        <span v-else>Choose an available option</span>
                    </p>
                </div>
            </section>
            <section class="kit-manifest" aria-labelledby="kit-product-title">
                <h1 id="kit-product-title">{{ product.name }}</h1>
                <p class="product-description">{{ product.description }}</p>
                <form class="kit-purchase" @submit.prevent="add">
                    <KitOptions v-model="selections" :slots="slots" prefix="kit" :disabled="form.processing" :errors="form.errors" />
                    <p class="kit-total" aria-live="polite"><span>Together</span><span class="money">{{ available ? formatPrice(total) : '—' }}</span></p>
                    <p class="checkout-hint">Individual prices added together. Stock is checked again at checkout.</p>
                    <p v-if="!available" class="form-error" role="status">Choose an available option for every piece before adding the kit.</p>
                    <p v-if="form.errors.selections || form.errors.quantity || form.errors.variant_id" class="form-error" role="alert">{{ form.errors.selections || form.errors.quantity || form.errors.variant_id }}</p>
                    <StoreButton type="submit" :disabled="!available || form.processing"><StoreIcon name="cart" />{{ form.processing ? 'Adding kit…' : 'Add kit to cart' }}</StoreButton>
                    <p class="kit-component-links"><Link v-for="slot in slots" :key="slot.id" class="text-button" :href="slot.product_url">{{ slot.product_name }} <StoreIcon /></Link></p>
                </form>
            </section>
        </div>
    </div></StoreLayout>
</template>
