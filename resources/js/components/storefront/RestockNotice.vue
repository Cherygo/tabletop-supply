<script setup>
import { Link, useForm, usePage } from '@inertiajs/vue3';
import StoreButton from './StoreButton.vue';
const props = defineProps({ restock: { type: Object, required: true }, disabled: Boolean });
const page = usePage();
const form = useForm({});
function toggle() {
    form.clearErrors();
    const options = { preserveScroll: true, errorBag: 'restock' };
    if (props.restock.active) form.delete(props.restock.url, options);
    else form.post(props.restock.url, options);
}
</script>
<template>
    <section class="restock-notice" aria-label="Restock notification">
        <p>{{ restock.active ? 'You’ll receive one email at your account address when this option is available again.' : 'Get one email when this option is available again. No stock is reserved.' }}</p>
        <form v-if="page.props.auth.user" @submit.prevent="toggle"><StoreButton type="submit" variant="secondary" :disabled="disabled || form.processing">{{ form.processing ? 'Updating…' : restock.active ? 'Cancel notification' : 'Notify me when available' }}</StoreButton></form>
        <Link v-else :href="restock.url" class="store-button store-button--secondary">Sign in to get notified</Link>
        <p v-if="form.errors.restock" class="form-error" role="alert">{{ form.errors.restock }}</p>
        <span class="sr-only" role="status">{{ form.recentlySuccessful ? restock.active ? 'Notification requested.' : 'Notification cancelled.' : '' }}</span>
    </section>
</template>
