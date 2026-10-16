<script setup>
import { formatPrice } from '../../utils/money';
defineProps({ slots: { type: Array, required: true }, modelValue: { type: Object, required: true }, prefix: { type: String, required: true }, disabled: Boolean, errors: { type: Object, default: () => ({}) } });
const emit = defineEmits(['update:modelValue']);
function select(slot, event, value) { emit('update:modelValue', { ...value, [slot.id]: Number(event.target.value) }); }
</script>
<template>
    <div class="kit-options">
        <div v-for="slot in slots" :key="slot.id" class="kit-option">
            <label :for="prefix + '-slot-' + slot.id">{{ slot.product_name }}<span v-if="slot.quantity > 1"> · {{ slot.quantity }} each</span></label>
            <select :id="prefix + '-slot-' + slot.id" :value="modelValue[slot.id] ?? ''" :disabled="disabled" required :aria-invalid="!!errors['selections.' + slot.id]" :aria-describedby="errors['selections.' + slot.id] ? prefix + '-error-' + slot.id : undefined" @change="select(slot, $event, modelValue)">
                <option value="" disabled>Choose an option</option>
                <option v-for="variant in slot.variants" :key="variant.id" :value="variant.id" :disabled="variant.stock_quantity < slot.quantity">{{ variant.name }} · {{ formatPrice(variant.price_minor * slot.quantity) }}{{ variant.stock_quantity < slot.quantity ? ' · Out of stock' : '' }}</option>
            </select>
            <p v-if="errors['selections.' + slot.id]" :id="prefix + '-error-' + slot.id" class="form-error" role="alert">{{ errors['selections.' + slot.id] }}</p>
            <p v-if="!slot.variants.some(variant => variant.stock_quantity >= slot.quantity)" class="form-error">No available option for {{ slot.product_name }}.</p>
        </div>
    </div>
</template>
