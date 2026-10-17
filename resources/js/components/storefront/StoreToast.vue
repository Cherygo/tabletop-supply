<script setup>
import { ref, watch } from 'vue';
import { usePage } from '@inertiajs/vue3';
import StoreIcon from './StoreIcon.vue';
const page = usePage();
const message = ref('');
watch(() => page.props.flash.toast, toast => { message.value = toast?.message ?? ''; }, { immediate: true });
</script>

<template>
    <div class="store-toast-region" role="status" aria-live="polite" aria-atomic="true">
        <div v-if="message" class="store-toast">
            <p>{{ message }}</p>
            <button type="button" aria-label="Dismiss notification" @click="message = ''"><StoreIcon name="close" /></button>
        </div>
    </div>
</template>
