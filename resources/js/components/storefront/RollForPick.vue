<script setup>
import { computed, onBeforeUnmount, ref } from 'vue';
import { Link } from '@inertiajs/vue3';
import StoreIcon from './StoreIcon.vue';
import { formatPrice } from '../../utils/money';

const props = defineProps({ products: { type: Array, required: true } });
const pool = computed(() => props.products.filter(product => product.in_stock && !product.kit_slots.length));
const face = ref(20);
const rolling = ref(false);
const pick = ref(null);
let timer = null;

function settle(value) {
    face.value = value;
    rolling.value = false;
    pick.value = pool.value[(value - 1) % pool.value.length] ?? null;
}

function roll() {
    if (rolling.value || !pool.value.length) return;
    const result = 1 + Math.floor(Math.random() * 20);
    pick.value = null;
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return settle(result);
    rolling.value = true;
    const started = performance.now();
    timer = setInterval(() => {
        if (performance.now() - started > 860) { clearInterval(timer); settle(result); return; }
        face.value = 1 + Math.floor(Math.random() * 20);
    }, 70);
}
onBeforeUnmount(() => clearInterval(timer));
</script>

<template>
    <div v-if="pool.length" class="roll">
        <button type="button" class="roll-token" :class="{ 'is-rolling': rolling }" :aria-label="rolling ? 'Rolling the d20' : 'Roll a d20 for a pick'" :disabled="rolling" @click="roll">
            <StoreIcon name="d20" />
            <span class="roll-number" aria-hidden="true">{{ face }}</span>
        </button>
        <div class="roll-copy">
            <strong>Can’t decide?</strong>
            <p>Roll the d20 and we’ll pull a piece from the sheet.</p>
            <p class="roll-result" role="status">
                <template v-if="pick">You rolled {{ face }}: <Link :href="pick.url" view-transition>{{ pick.name }}</Link> <span class="money">{{ formatPrice(pick.variants[0]?.price_minor ?? pick.price_minor) }}</span></template>
            </p>
        </div>
    </div>
</template>
