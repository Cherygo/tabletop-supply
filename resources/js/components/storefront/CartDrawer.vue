<script setup>
import { computed, nextTick, ref, watch } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import StoreIcon from './StoreIcon.vue';
import StoreImage from './StoreImage.vue';
import { useCartDrawer } from '../../composables/useCartDrawer';
import { formatPrice } from '../../utils/money';

const page = usePage();
const drawer = useCartDrawer();
const dialog = ref(null);
const closeButton = ref(null);
const removing = ref(null);
const cart = computed(() => page.props.miniCart ?? null);
const routes = computed(() => page.props.storeRoutes);
const pieces = computed(() => cart.value?.quantity ?? page.props.cartQuantity);

watch(drawer.isOpen, async open => {
    if (!dialog.value) return;
    if (open && !dialog.value.open) {
        dialog.value.showModal();
        await nextTick();
        closeButton.value?.focus();
    } else if (!open && dialog.value.open) dialog.value.close();
});
watch(() => page.url, () => drawer.close());

function remove(line) {
    removing.value = line.id;
    router.delete(line.remove_url, { preserveScroll: true, onSuccess: () => drawer.reload(), onFinish: () => { removing.value = null; } });
}

function closeOnBackdrop(event) {
    if (event.target === dialog.value) drawer.close();
}
</script>

<template>
    <dialog ref="dialog" class="cart-drawer" aria-labelledby="cart-drawer-title" @close="drawer.close()" @click="closeOnBackdrop">
        <div class="drawer-head">
            <div>
                <h2 id="cart-drawer-title">Your box</h2>
                <p class="tabular">{{ pieces }} {{ pieces === 1 ? 'piece' : 'pieces' }}</p>
            </div>
            <button ref="closeButton" type="button" class="icon-button" aria-label="Close your box" @click="drawer.close()"><StoreIcon name="close" /></button>
        </div>
        <div class="drawer-well" :aria-busy="drawer.loading.value">
            <p v-if="!cart && drawer.loading.value" class="drawer-loading" role="status">Opening your box…</p>
            <div v-else-if="!cart?.items.length" class="drawer-empty">
                <strong>Nothing punched out yet.</strong>
                <span>Pick a piece from the sheet to start your box.</span>
            </div>
            <ul v-else class="drawer-lines">
                <li v-for="line in cart.items" :key="line.id" class="drawer-line">
                    <StoreImage :image="line.image" :alt="line.name" sizes="64px" />
                    <div>
                        <h3><Link v-if="line.product_url" :href="line.product_url">{{ line.name }}</Link><span v-else>{{ line.name }}</span></h3>
                        <p>{{ line.variant_name }} · {{ line.quantity }} × {{ formatPrice(line.price_minor) }}</p>
                        <p v-if="line.issue" class="form-error">{{ line.issue }}</p>
                        <button type="button" class="text-button" :disabled="removing === line.id" :aria-label="'Remove ' + line.name + ', ' + line.variant_name" @click="remove(line)">{{ removing === line.id ? 'Removing…' : 'Remove' }}</button>
                    </div>
                    <span class="money">{{ formatPrice(line.total_minor) }}</span>
                </li>
            </ul>
        </div>
        <div v-if="cart?.items.length" class="drawer-foot">
            <p class="drawer-subtotal"><span>Subtotal</span><span class="money">{{ formatPrice(cart.subtotal_minor) }}</span></p>
            <p class="summary-note">Shipping, stock and any coupon are confirmed at the demo checkout.</p>
            <p v-if="cart.has_issues" class="form-error" role="alert">Resolve the marked pieces in your cart before checkout.</p>
            <div class="drawer-actions">
                <Link :href="routes.cart" class="store-button store-button--secondary">View cart</Link>
                <Link v-if="page.props.auth.user && !cart.has_issues" :href="routes.checkout" class="store-button store-button--primary">Checkout</Link>
                <Link v-else-if="!page.props.auth.user" :href="routes.login" class="store-button store-button--primary">Sign in to check out</Link>
                <button v-else type="button" class="store-button store-button--primary" disabled>Checkout unavailable</button>
            </div>
        </div>
    </dialog>
</template>
