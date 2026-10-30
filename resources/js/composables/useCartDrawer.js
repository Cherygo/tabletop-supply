import { ref } from 'vue';
import { router } from '@inertiajs/vue3';

// One drawer per page; components open it after a successful addition or from the header.
const isOpen = ref(false);
const loading = ref(false);
const bump = ref(0);

function load() {
    loading.value = true;
    router.reload({ only: ['miniCart'], onFinish: () => { loading.value = false; } });
}

export function useCartDrawer() {
    return {
        isOpen,
        loading,
        bump,
        open() { isOpen.value = true; load(); },
        added() { bump.value++; isOpen.value = true; load(); },
        close() { isOpen.value = false; },
        reload: load,
    };
}
