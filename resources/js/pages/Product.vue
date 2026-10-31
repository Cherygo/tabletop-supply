<script setup>
import { computed, ref, watch } from 'vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import StoreLayout from '../components/storefront/StoreLayout.vue';
import StoreImage from '../components/storefront/StoreImage.vue';
import StoreIcon from '../components/storefront/StoreIcon.vue';
import ProductCard from '../components/storefront/ProductCard.vue';
import StoreButton from '../components/storefront/StoreButton.vue';
import RestockNotice from '../components/storefront/RestockNotice.vue';
import { formatPrice } from '../utils/money';
import { useCartDrawer } from '../composables/useCartDrawer';

const props = defineProps({
    product: { type: Object, required: true },
    selectedVariantId: { type: Number, required: true },
    relatedProducts: { type: Array, required: true },
    restock: { type: Object, required: true },
});
const page = usePage();
const drawer = useCartDrawer();
const selection = useForm({ variant: props.selectedVariantId });
const quantity = ref(1);
const restockProcessing = ref(false);
const addition = useForm({ variant_id: props.selectedVariantId, quantity: 1 });
const imageIndex = ref(0);
const currentImage = computed(() => props.product.images[imageIndex.value] ?? null);
const selectedVariant = computed(() => props.product.variants.find(variant => variant.id === props.selectedVariantId));
const availability = computed(() => selectedVariant.value.stock_quantity > 0);
watch(() => props.selectedVariantId, id => { selection.variant = id; quantity.value = 1; addition.clearErrors(); });
watch(() => props.product.id, () => { imageIndex.value = 0; });

function chooseVariant() {
    quantity.value = 1;
    selection.get(props.product.url, { preserveScroll: true, preserveState: true, replace: true });
}

function addToCart() {
    setQuantity(quantity.value);
    addition.variant_id = props.selectedVariantId;
    addition.quantity = quantity.value;
    addition.post(page.props.storeRoutes.addToCart, { preserveScroll: true, onSuccess: () => { quantity.value = 1; drawer.added(); } });
}

function setQuantity(value) {
    quantity.value = Math.max(1, Math.min(Math.min(99, selectedVariant.value.stock_quantity), Number.isFinite(Number(value)) ? Math.trunc(Number(value)) : 1));
}
</script>

<template>
    <Head :title="product.name + ' — Tabletop Supply'"><meta name="description" :content="product.description" /></Head>
    <StoreLayout>
        <div class="product-page page-width">
            <nav class="breadcrumbs" aria-label="Breadcrumb"><Link :href="page.props.storeRoutes.catalogue">Accessories</Link><span aria-hidden="true">/</span><Link :href="page.props.storeRoutes.catalogue + '?category=' + product.category_slug">{{ product.category }}</Link><span aria-hidden="true">/</span><span aria-current="page">{{ product.name }}</span></nav>
            <div class="product-detail-layout">
                <section class="product-gallery" :aria-label="product.name + ' images'">
                    <StoreImage :image="currentImage" :alt="product.name" sizes="(min-width: 1024px) 50vw, 100vw" loading="eager" priority="high" :style="{ viewTransitionName: imageIndex === 0 ? 'product-' + product.id : undefined }" />
                    <div v-if="product.images.length > 1" class="gallery-thumbnails">
                        <button v-for="(image, index) in product.images" :key="image.src" type="button" :aria-label="'View image ' + (index + 1) + ' of ' + product.images.length" :aria-pressed="imageIndex === index" @click="imageIndex = index"><StoreImage :image="image" alt="" sizes="80px" /></button>
                    </div>
                </section>
                <section class="product-information" aria-labelledby="product-title">
                    <h1 id="product-title">{{ product.name }}</h1>
                    <p class="detail-price" aria-live="polite">{{ formatPrice(selectedVariant.price_minor) }}</p>
                    <p class="product-description">{{ product.description }}</p>
                    <form class="variant-form" @submit.prevent="chooseVariant">
                        <fieldset :disabled="selection.processing || addition.processing || restockProcessing"><legend>Choose a variant</legend>
                            <div class="variant-options"><label v-for="variant in product.variants" :key="variant.id" class="variant-option" :class="{ 'is-selected': selection.variant === variant.id, 'is-unavailable': variant.stock_quantity === 0 }">
                                <input v-model="selection.variant" type="radio" name="variant" :value="variant.id" @change="chooseVariant" />
                                <span>{{ variant.name }}<span v-if="variant.stock_quantity === 0" class="sr-only"> · Out of stock</span></span>
                                <span>{{ formatPrice(variant.price_minor) }}</span>
                            </label></div>
                        </fieldset>
                    </form>
                    <p :class="{ 'availability--unavailable': !availability }" class="availability" role="status">{{ selection.processing ? 'Updating selection…' : availability ? 'In stock · ' + selectedVariant.stock_quantity + ' available' : 'Out of stock' }}</p>
                    <div v-if="availability" class="quantity-field"><label for="product-quantity">Quantity</label><div class="quantity-control">
                        <button type="button" aria-label="Decrease quantity" :disabled="quantity <= 1 || selection.processing || addition.processing" @click="setQuantity(quantity - 1)"><StoreIcon name="minus" /></button>
                        <input id="product-quantity" v-model.number="quantity" type="number" min="1" :max="Math.min(99, selectedVariant.stock_quantity)" :disabled="selection.processing || addition.processing" @change="setQuantity(quantity)" />
                        <button type="button" aria-label="Increase quantity" :disabled="quantity >= Math.min(99, selectedVariant.stock_quantity) || selection.processing || addition.processing" @click="setQuantity(quantity + 1)"><StoreIcon name="plus" /></button>
                    </div></div>
                    <form v-if="availability" class="add-to-cart" @submit.prevent="addToCart"><StoreButton type="submit" :disabled="!availability || addition.processing || selection.processing"><StoreIcon name="cart" />{{ addition.processing ? 'Adding…' : 'Add to cart' }}</StoreButton></form>
                    <p v-if="addition.errors.quantity || addition.errors.variant_id" class="form-error" role="alert">{{ addition.errors.quantity || addition.errors.variant_id }}</p>
                    <RestockNotice v-if="!availability" :key="selectedVariantId" :restock="restock" :disabled="selection.processing" @processing="restockProcessing = $event" />
                    <p class="product-sku">SKU {{ selectedVariant.sku }}</p>
                    <section class="product-specifications" aria-labelledby="specifications-title"><h2 id="specifications-title">Specifications</h2><dl><div v-for="(value, label) in product.specifications" :key="label"><dt>{{ label }}</dt><dd>{{ value }}</dd></div></dl><dl class="selected-options"><div v-for="(value, label) in selectedVariant.options" :key="label"><dt>{{ label }}</dt><dd>{{ value }}</dd></div></dl></section>
                </section>
            </div>
            <section v-if="relatedProducts.length" class="related-products" aria-labelledby="related-title"><div class="section-heading"><h2 id="related-title">More {{ product.category.toLowerCase() }} from the sheet</h2></div><div class="product-grid"><ProductCard v-for="related in relatedProducts" :key="related.id" :product="related" /></div></section>
        </div>
    </StoreLayout>
</template>
