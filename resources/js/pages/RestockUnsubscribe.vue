<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import StoreLayout from '../components/storefront/StoreLayout.vue';
import StoreButton from '../components/storefront/StoreButton.vue';
defineProps({ active: Boolean, cancelUrl: { type: String, required: true }, productUrl: { type: String, required: true } });
const form = useForm({});
</script>
<template>
    <Head title="Restock notification — Tabletop Supply" />
    <StoreLayout><section class="account-page restock-unsubscribe page-width" aria-labelledby="restock-heading">
        <h1 id="restock-heading">Restock notification</h1>
        <p>{{ active ? 'Cancel the one-time availability email you requested for this option.' : 'You have no pending notification for this option.' }}</p>
        <div class="account-actions"><form v-if="active" @submit.prevent="form.post(cancelUrl)"><StoreButton type="submit" :disabled="form.processing">{{ form.processing ? 'Cancelling…' : 'Cancel notification' }}</StoreButton></form><Link :href="productUrl" class="store-button store-button--secondary">View product</Link></div>
    </section></StoreLayout>
</template>
