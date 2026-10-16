<script setup>
import { computed } from 'vue';
import { Link, useForm, usePage } from '@inertiajs/vue3';
import StoreIcon from './StoreIcon.vue';
const props = defineProps({ variantId: { type: Number, default: null }, name: { type: String, required: true }, compact: { type: Boolean, default: false }, removeLabel: { type: String, default: 'Saved for next session' } });
const page = usePage();
const form = useForm({ variant_id: props.variantId });
const saved = computed(() => page.props.wishlistVariantIds.includes(props.variantId));
const label = computed(() => !props.variantId ? 'Choose an option to save ' + props.name : saved.value ? 'Remove ' + props.name + ' from Next session' : 'Save ' + props.name + ' for next session');
function toggle() {
    if (!props.variantId || form.processing) return;
    form.variant_id = props.variantId;
    if (saved.value) form.delete(page.props.storeRoutes.wishlist + '/' + props.variantId, { preserveScroll: true });
    else form.post(page.props.storeRoutes.wishlist, { preserveScroll: true, errorBag: 'wishlist' + props.variantId });
}
</script>
<template>
    <span class="wishlist-control">
        <Link v-if="!page.props.auth.user" :href="page.props.storeRoutes.wishlist" class="wishlist-button" :class="{ 'wishlist-button--compact': compact }" :aria-label="'Sign in to save ' + name" title="Sign in to save"><StoreIcon name="heart" /><span v-if="!compact">Sign in to save</span></Link>
        <button v-else type="button" class="wishlist-button" :class="{ 'wishlist-button--compact': compact, 'is-saved': saved }" :disabled="!variantId || form.processing" :aria-pressed="saved" :aria-label="label" :title="label" @click="toggle"><StoreIcon name="heart" /><span v-if="!compact">{{ form.processing ? 'Saving…' : saved ? removeLabel : 'Save for next session' }}</span></button>
        <span class="sr-only" role="status">{{ form.recentlySuccessful ? saved ? 'Saved for next session.' : 'Removed from Next session.' : '' }}</span>
        <span v-if="form.errors.variant_id" class="form-error" role="alert">{{ form.errors.variant_id }}</span>
    </span>
</template>
