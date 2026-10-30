<script setup>
import { computed, ref, watch } from 'vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import StoreLayout from '../components/storefront/StoreLayout.vue';
import StoreButton from '../components/storefront/StoreButton.vue';
import StoreIcon from '../components/storefront/StoreIcon.vue';
import ProductCard from '../components/storefront/ProductCard.vue';

const props = defineProps({
    products: { type: Object, required: true },
    filters: { type: Object, required: true },
    categories: { type: Array, required: true },
});
const page = usePage();
const form = useForm({ ...props.filters });
const resultsHeading = ref(null);
watch(() => props.filters, filters => { Object.assign(form, filters); form.defaults(filters); });
const hasFilters = computed(() => props.filters.q || props.filters.category || props.filters.min_price !== '' || props.filters.max_price !== '' || props.filters.sort !== 'featured');
const label = text => text.includes('Previous') ? 'Previous' : text.includes('Next') ? 'Next' : text;

function applyFilters() {
    form.get(page.props.storeRoutes.catalogue, {
        preserveState: true, preserveScroll: true,
        onSuccess: () => resultsHeading.value?.focus({ preventScroll: true }),
        onError: errors => document.getElementById('filter-' + Object.keys(errors)[0])?.focus(),
    });
}

function clearFilters() {
    Object.assign(form, { q: '', category: '', min_price: '', max_price: '', sort: 'featured' });
    applyFilters();
}
</script>

<template>
    <Head title="Accessories — Tabletop Supply"><meta name="description" content="Browse fictional tabletop accessories by category, price, and variant." /></Head>
    <StoreLayout>
        <div class="catalogue-page page-width">
            <div class="catalogue-heading"><h1>Accessories</h1><p ref="resultsHeading" tabindex="-1" role="status">{{ products.total }} {{ products.total === 1 ? 'product' : 'products' }}</p></div>
            <nav class="category-chits" aria-label="Categories">
                <Link :href="page.props.storeRoutes.catalogue" class="category-chit" :aria-current="!filters.category ? 'true' : undefined">All</Link>
                <Link v-for="category in categories" :key="category.slug" :href="page.props.storeRoutes.catalogue + '?category=' + category.slug" class="category-chit" :aria-current="filters.category === category.slug ? 'true' : undefined">{{ category.name }}</Link>
            </nav>
            <div class="catalogue-layout">
                <form class="catalogue-filters" @submit.prevent="applyFilters">
                    <div class="filter-field filter-search"><label for="filter-q">Search</label><input id="filter-q" v-model="form.q" type="search" maxlength="100" placeholder="Name or SKU" :aria-invalid="!!form.errors.q" :aria-describedby="form.errors.q ? 'error-q' : undefined" /><p v-if="form.errors.q" id="error-q" class="form-error">{{ form.errors.q }}</p></div>
                    <div class="filter-field filter-category"><label for="filter-category">Category</label><select id="filter-category" v-model="form.category" :aria-invalid="!!form.errors.category"><option value="">All accessories</option><option v-for="category in categories" :key="category.slug" :value="category.slug">{{ category.name }}</option></select><p v-if="form.errors.category" class="form-error">{{ form.errors.category }}</p></div>
                    <fieldset class="price-filter"><legend>Starting price (€)</legend><div class="price-inputs">
                        <div class="filter-field"><label for="filter-min_price">Min</label><input id="filter-min_price" v-model="form.min_price" type="number" min="0" max="10000" step="0.01" placeholder="0" :aria-invalid="!!form.errors.min_price" /></div>
                        <div class="filter-field"><label for="filter-max_price">Max</label><input id="filter-max_price" v-model="form.max_price" type="number" min="0" max="10000" step="0.01" placeholder="Any" :aria-invalid="!!form.errors.max_price" /></div>
                    </div><p v-if="form.errors.min_price || form.errors.max_price" class="form-error" role="alert">{{ form.errors.min_price || form.errors.max_price }}</p></fieldset>
                    <div class="filter-field filter-sort"><label for="filter-sort">Sort by</label><select id="filter-sort" v-model="form.sort"><option value="featured">Featured</option><option value="price-asc">Price: low to high</option><option value="price-desc">Price: high to low</option><option value="name">Name: A–Z</option><option value="newest">Newest</option></select><p v-if="form.errors.sort" class="form-error">{{ form.errors.sort }}</p></div>
                    <div class="filter-actions"><StoreButton type="submit" :disabled="form.processing">{{ form.processing ? 'Applying…' : 'Apply filters' }}</StoreButton><button v-if="hasFilters" class="text-button" type="button" :disabled="form.processing" @click="clearFilters">Clear filters</button></div>
                    <p v-if="form.errors.page" class="form-error" role="alert">{{ form.errors.page }}</p>
                </form>
                <div class="catalogue-results" :aria-busy="form.processing" :class="{ 'is-loading': form.processing }">
                    <div v-if="products.data.length" class="product-grid catalogue-grid"><ProductCard v-for="(product, index) in products.data" :key="product.id" :product="product" :eager="index < 4" /></div>
                    <div v-else class="empty-products"><h2>No pieces on this sheet.</h2><p>Try another search or clear your filters.</p><StoreButton variant="secondary" :disabled="form.processing" @click="clearFilters">Clear filters <StoreIcon /></StoreButton></div>
                    <nav v-if="products.last_page > 1" class="pagination" aria-label="Catalogue pages">
                        <template v-for="link in products.links" :key="link.label">
                            <Link v-if="link.url" :href="link.url" :aria-current="link.active ? 'page' : undefined" :class="{ 'is-current': link.active }" preserve-state>{{ label(link.label) }}</Link>
                            <span v-else aria-disabled="true">{{ label(link.label) }}</span>
                        </template>
                    </nav>
                </div>
            </div>
        </div>
    </StoreLayout>
</template>
