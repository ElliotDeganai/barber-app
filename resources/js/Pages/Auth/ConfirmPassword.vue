<script>
import GuestLayout from '@/Layouts/GuestLayout.vue'
import { Head, useForm } from '@inertiajs/vue3'

/** Re-saisie du mot de passe avant une action sensible du back office. */
export default {
    layout: GuestLayout,

    components: { Head },

    data() {
        return {
            form: useForm({ password: '' }),
        }
    },

    methods: {
        submit() {
            this.form.post(route('password.confirm'), {
                onFinish: () => this.form.reset(),
            })
        },
    },
}
</script>

<template>
    <Head title="Confirmation" />

    <h1 class="auth-title">Confirmez votre identité</h1>
    <p class="auth-sub">Cette zone est protégée : saisissez à nouveau votre mot de passe.</p>

    <form @submit.prevent="submit">
        <label class="field">
            <span class="field-label">Mot de passe</span>
            <input type="password" v-model="form.password" required autofocus autocomplete="current-password"
                   :class="{ 'has-error': form.errors.password }">
        </label>
        <p v-if="form.errors.password" class="field-error">{{ form.errors.password }}</p>

        <button type="submit" class="btn-primary btn--block" :disabled="form.processing">
            {{ form.processing ? 'Vérification…' : 'Confirmer' }}
        </button>
    </form>
</template>
