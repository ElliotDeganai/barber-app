<script>
import GuestLayout from '@/Layouts/GuestLayout.vue'
import { Head, useForm } from '@inertiajs/vue3'

export default {
    layout: GuestLayout,

    components: { Head },

    props: {
        status: { type: String, default: null },
    },

    data() {
        return {
            form: useForm({ email: '' }),
        }
    },

    methods: {
        submit() {
            this.form.post(route('password.email'))
        },
    },
}
</script>

<template>
    <Head title="Mot de passe oublié" />

    <h1 class="auth-title">Mot de passe oublié</h1>
    <p class="auth-sub">
        Saisissez votre adresse email : vous recevrez un lien pour définir
        un nouveau mot de passe.
    </p>

    <p v-if="status" class="flash flash--ok auth-flash">{{ status }}</p>

    <form @submit.prevent="submit">
        <label class="field">
            <span class="field-label">Adresse email</span>
            <input type="email" v-model="form.email" required autofocus autocomplete="username"
                   :class="{ 'has-error': form.errors.email }">
        </label>
        <p v-if="form.errors.email" class="field-error">{{ form.errors.email }}</p>

        <button type="submit" class="btn-primary btn--block" :disabled="form.processing">
            {{ form.processing ? 'Envoi…' : 'Recevoir le lien' }}
        </button>
    </form>

    <p class="auth-footnote">
        <a :href="route('login')">Retour à la connexion</a>
    </p>
</template>
