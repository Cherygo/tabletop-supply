<script setup>
import { computed, watch } from 'vue';
import { Link, useForm, usePage } from '@inertiajs/vue3';
import StoreButton from './StoreButton.vue';
const props = defineProps({ restock: { type: Object, required: true }, disabled: Boolean, compact: Boolean, label: { type: String, default: '' } });
const emit = defineEmits(['processing']);
const page = usePage();
const form = useForm({});
const actionLabel = computed(() => props.restock.active ? 'Cancel notification' : 'Notify when available');
const buttonText = computed(() => {
    if (form.processing) return 'Updating…';
    if (!props.compact) return actionLabel.value;
    return props.restock.active ? 'Cancel alert' : 'Notify';
});
const accessibleLabel = computed(() => props.compact ? (props.restock.active ? 'Cancel notification for ' : 'Notify when available: ') + props.label : undefined);
watch(() => form.processing, processing => emit('processing', processing));
function toggle() {
    form.clearErrors();
    const options = { preserveScroll: true, errorBag: 'restock' };
    if (props.restock.active) form.delete(props.restock.url, options);
    else form.post(props.restock.url, options);
}
</script>
<template>
    <div class="restock-notice" :class="{ 'restock-notice--compact': compact }">
        <form v-if="page.props.auth.user" @submit.prevent="toggle"><StoreButton type="submit" :variant="compact ? 'secondary' : 'primary'" :disabled="disabled || form.processing" :aria-label="accessibleLabel" :title="compact ? actionLabel : undefined">{{ buttonText }}</StoreButton></form>
        <Link v-else :href="restock.url" class="store-button" :class="compact ? 'store-button--secondary' : 'store-button--primary'" :aria-label="compact ? 'Notify when available: ' + label : undefined" :title="compact ? 'Sign in to get notified' : undefined">{{ compact ? 'Notify' : 'Notify when available' }}</Link>
        <p v-if="form.errors.restock" class="form-error" role="alert">{{ form.errors.restock }}</p>
    </div>
</template>
