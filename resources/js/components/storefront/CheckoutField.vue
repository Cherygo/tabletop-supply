<script setup>
defineProps({ name: { type: String, required: true }, label: { type: String, required: true }, modelValue: { type: String, default: '' }, error: { type: String, default: '' }, type: { type: String, default: 'text' }, autocomplete: { type: String, default: 'off' }, required: { type: Boolean, default: false }, inputmode: { type: String, default: undefined }, maxlength: { type: Number, default: 255 } });
defineEmits(['update:modelValue']);
</script>
<template><div class="checkout-field"><label :for="name">{{ label }}</label><input :id="name" :name="name" :type="type" :value="modelValue" :autocomplete="autocomplete" :required="required" :inputmode="inputmode" :maxlength="maxlength" :aria-invalid="error ? 'true' : undefined" :aria-describedby="error ? name + '-error' : undefined" @input="$emit('update:modelValue', $event.target.value)" /><p v-if="error" :id="name + '-error'" class="form-error">{{ error }}</p></div></template>
