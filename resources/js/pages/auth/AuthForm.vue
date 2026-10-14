<script setup>
import { computed, ref } from 'vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import StoreLayout from '../../components/storefront/StoreLayout.vue';
import StoreButton from '../../components/storefront/StoreButton.vue';
const props = defineProps({ mode: { type: String, required: true }, token: { type: String, default: '' }, email: { type: String, default: '' } });
const page = usePage();
const formElement = ref(null);
const titles = { login: 'Sign in', register: 'Create an account', forgot: 'Reset your password', reset: 'Choose a new password' };
const title = computed(() => titles[props.mode]);
const form = useForm({ name: '', email: props.email, password: '', password_confirmation: '', remember: false, token: props.token });
const hasPassword = computed(() => props.mode !== 'forgot');
const newPassword = computed(() => props.mode === 'register' || props.mode === 'reset');
function submit() {
    const endpoint = { login: page.props.storeRoutes.login, register: page.props.storeRoutes.register, forgot: page.props.storeRoutes.forgotPassword, reset: page.props.storeRoutes.resetPassword }[props.mode];
    form.post(endpoint, { onError: errors => { form.reset('password', 'password_confirmation'); formElement.value?.querySelector('[name="' + Object.keys(errors)[0] + '"]')?.focus(); }, onSuccess: () => form.reset('password', 'password_confirmation') });
}
</script>
<template>
    <Head :title="title + ' — Tabletop Supply'" />
    <StoreLayout>
        <section class="auth-page page-width" aria-labelledby="auth-title">
            <div class="auth-content"><h1 id="auth-title">{{ title }}</h1>
                <p v-if="mode === 'forgot'" class="auth-intro">Enter your email to request a password reset link.</p>
                <form ref="formElement" class="account-form" @submit.prevent="submit">
                    <div v-if="mode === 'register'" class="filter-field"><label for="name">Name</label><input id="name" v-model="form.name" name="name" autocomplete="name" maxlength="100" required :aria-invalid="!!form.errors.name" :aria-describedby="form.errors.name ? 'error-name' : undefined" /><p v-if="form.errors.name" id="error-name" class="form-error">{{ form.errors.name }}</p></div>
                    <div class="filter-field"><label for="email">Email</label><input id="email" v-model="form.email" name="email" type="email" autocomplete="username" maxlength="255" required :aria-invalid="!!form.errors.email" :aria-describedby="form.errors.email ? 'error-email' : undefined" /><p v-if="form.errors.email" id="error-email" class="form-error" role="alert">{{ form.errors.email }}</p></div>
                    <div v-if="hasPassword" class="filter-field"><label for="password">Password</label><input id="password" v-model="form.password" name="password" type="password" :autocomplete="newPassword ? 'new-password' : 'current-password'" maxlength="255" :minlength="newPassword ? 12 : undefined" required :aria-invalid="!!form.errors.password" :aria-describedby="form.errors.password ? 'error-password' : newPassword ? 'password-hint' : undefined" /><p v-if="newPassword" id="password-hint" class="field-hint">At least 12 characters, including a letter and a number.</p><p v-if="form.errors.password" id="error-password" class="form-error">{{ form.errors.password }}</p></div>
                    <div v-if="newPassword" class="filter-field"><label for="password_confirmation">Confirm password</label><input id="password_confirmation" v-model="form.password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" maxlength="255" required /></div>
                    <div v-if="mode === 'login'" class="login-options"><label class="checkbox-label"><input v-model="form.remember" type="checkbox" name="remember" /> Remember me</label><Link :href="page.props.storeRoutes.forgotPassword" class="inline-link">Forgot password?</Link></div>
                    <p v-if="form.errors.token" class="form-error" role="alert">{{ form.errors.token }}</p>
                    <StoreButton type="submit" :disabled="form.processing">{{ form.processing ? 'Please wait…' : mode === 'forgot' ? 'Send reset link' : mode === 'reset' ? 'Save password' : title }}</StoreButton>
                </form>
                <p v-if="mode === 'login'" class="auth-alternate">New here? <Link :href="page.props.storeRoutes.register" class="inline-link">Create an account</Link></p>
                <p v-else-if="mode === 'register'" class="auth-alternate">Already have an account? <Link :href="page.props.storeRoutes.login" class="inline-link">Sign in</Link></p>
                <p v-else class="auth-alternate"><Link :href="page.props.storeRoutes.login" class="inline-link">Back to sign in</Link><span v-if="mode === 'reset'"> · <Link :href="page.props.storeRoutes.forgotPassword" class="inline-link">Request a new link</Link></span></p>
            </div>
        </section>
    </StoreLayout>
</template>
