<script>
import GuestLayout from '@/Layouts/GuestLayout.vue'
import { Head, useForm } from '@inertiajs/vue3'

export default {
    layout: GuestLayout,

    components: { Head },

    props: {
        email: { type: String, required: true },
        token: { type: String, required: true },
    },

    data() {
        return {
            form: useForm({
                token: this.token,
                email: this.email,
                password: '',
                password_confirmation: '',
            }),
        }
    },

    methods: {
        submit() {
            this.form.post(route('password.store'), {
                onFinish: () => this.form.reset('password', 'password_confirmation'),
            })
        },
    },
}
</script>

<template>
    <Head title="Nouveau mot de passe" />

    <h1 class="auth-title">Nouveau mot de passe</h1>
    <p class="auth-sub">Choisissez un mot de passe pour {{ form.email }}.</p>

    <form @submit.prevent="submit">
        <label class="field">
            <span class="field-label">Adresse email</span>
            <input type="email" v-model="form.email" required autocomplete="username"
                   :class="{ 'has-error': form.errors.email }">
        </label>
        <p v-if="form.errors.email" class="field-error">{{ form.errors.email }}</p>

        <label class="field">
            <span class="field-label">Nouveau mot de passe</span>
            <input type="password" v-model="form.password" required autofocus autocomplete="new-password"
                   :class="{ 'has-error': form.errors.password }">
        </label>
        <p v-if="form.errors.password" class="field-error">{{ form.errors.password }}</p>

        <label class="field">
            <span class="field-label">Confirmation</span>
            <input type="password" v-model="form.password_confirmation" required autocomplete="new-password"
                   :class="{ 'has-error': form.errors.password_confirmation }">
        </label>
        <p v-if="form.errors.password_confirmation" class="field-error">{{ form.errors.password_confirmation }}</p>

        <button type="submit" class="btn-primary btn--block" :disabled="form.processing">
            {{ form.processing ? 'Enregistrement…' : 'Enregistrer' }}
        </button>
    </form>
</template>
