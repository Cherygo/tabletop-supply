<script setup>
import { formatPrice } from '../../utils/money';
defineProps({ slots: { type: Array, required: true }, modelValue: { type: Object, required: true }, prefix: { type: String, required: true }, disabled: Boolean, errors: { type: Object, default: () => ({}) } });
const emit = defineEmits(['update:modelValue']);
function select(slot, variant, value) { emit('update:modelValue', { ...value, [slot.id]: variant.id }); }
</script>
<template>
    <div class="kit-options">
        <fieldset v-for="slot in slots" :key="slot.id" class="kit-option" :disabled="disabled" :aria-invalid="!!errors['selections.' + slot.id]" :aria-describedby="errors['selections.' + slot.id] ? prefix + '-error-' + slot.id : undefined">
            <legend>{{ slot.product_name }}<span v-if="slot.quantity > 1"> · {{ slot.quantity }} each</span></legend>
            <div class="kit-tabs">
                <label v-for="variant in slot.variants" :key="variant.id" class="kit-tab" :class="{ 'is-selected': modelValue[slot.id] === variant.id, 'is-unavailable': variant.stock_quantity < slot.quantity }">
                    <input class="sr-only" type="radio" :name="prefix + '-slot-' + slot.id" :value="variant.id" :checked="modelValue[slot.id] === variant.id" :disabled="variant.stock_quantity < slot.quantity" @change="select(slot, variant, modelValue)" />
                    <span>{{ variant.name }}<span v-if="variant.stock_quantity < slot.quantity"> · Out of stock</span></span>
                    <span class="money">{{ formatPrice(variant.price_minor * slot.quantity) }}</span>
                </label>
            </div>
            <p v-if="errors['selections.' + slot.id]" :id="prefix + '-error-' + slot.id" class="form-error" role="alert">{{ errors['selections.' + slot.id] }}</p>
            <p v-if="!slot.variants.some(variant => variant.stock_quantity >= slot.quantity)" class="form-error">No available option for {{ slot.product_name }}.</p>
        </fieldset>
    </div>
</template>
