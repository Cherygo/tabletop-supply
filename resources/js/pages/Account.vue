<script setup>
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import StoreLayout from '../components/storefront/StoreLayout.vue';
import StoreButton from '../components/storefront/StoreButton.vue';
const page = usePage();
const logout = useForm({});
</script>
<template>
    <Head title="Your account — Tabletop Supply" />
    <StoreLayout><section class="account-page page-width" aria-labelledby="account-title"><h1 id="account-title">Your account</h1><dl class="account-details"><div><dt>Name</dt><dd>{{ page.props.auth.user.name }}</dd></div><div><dt>Email</dt><dd>{{ page.props.auth.user.email }}</dd></div></dl><div class="account-actions"><Link :href="page.props.storeRoutes.cart" class="store-button store-button--primary">View your cart</Link><Link :href="page.props.storeRoutes.orders" class="store-button store-button--secondary">Order history</Link><Link :href="page.props.storeRoutes.wishlist" class="store-button store-button--secondary">Next session</Link><form @submit.prevent="logout.post(page.props.storeRoutes.logout)"><StoreButton type="submit" variant="secondary" :disabled="logout.processing">{{ logout.processing ? 'Signing out…' : 'Sign out' }}</StoreButton></form></div></section></StoreLayout>
</template>
