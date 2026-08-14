<script>
import GuestLayout from '@/Layouts/GuestLayout.vue'
import { Head, useForm } from '@inertiajs/vue3'

/**
 * Accès administrateur (email + mot de passe).
 * Les clients passent par /connexion : réseaux sociaux ou lien magique.
 */
export default {
    layout: GuestLayout,

    components: { Head },

    props: {
        canResetPassword: { type: Boolean, default: false },
        status:           { type: String,  default: null },
    },

    data() {
        return {
            form: useForm({
                email: '',
                password: '',
                remember: false,
            }),
        }
    },

    methods: {
        submit() {
            this.form.post(route('login'), {
                onFinish: () => this.form.reset('password'),
            })
        },
    },
}
</script>

<template>
    <Head title="Connexion administrateur" />

    <h1 class="auth-title">Accès administrateur</h1>
    <p class="auth-sub">Espace réservé au barbier.</p>

    <p v-if="status" class="flash flash--ok auth-flash">{{ status }}</p>

    <form @submit.prevent="submit">
        <label class="field">
            <span class="field-label">Adresse email</span>
            <input
                type="email"
                v-model="form.email"
                required
                autofocus
                autocomplete="username"
                :class="{ 'has-error': form.errors.email }"
            >
        </label>
        <p v-if="form.errors.email" class="field-error">{{ form.errors.email }}</p>

        <label class="field">
            <span class="field-label">Mot de passe</span>
            <input
                type="password"
                v-model="form.password"
                required
                autocomplete="current-password"
                :class="{ 'has-error': form.errors.password }"
            >
        </label>
        <p v-if="form.errors.password" class="field-error">{{ form.errors.password }}</p>

        <div class="auth-row">
            <label class="checkbox">
                <input type="checkbox" v-model="form.remember">
                <span>Rester connecté</span>
            </label>

            <a v-if="canResetPassword" :href="route('password.request')" class="section-link">
                Mot de passe oublié ?
            </a>
        </div>

        <button type="submit" class="btn-primary btn--block" :disabled="form.processing">
            {{ form.processing ? 'Connexion…' : 'Se connecter' }}
        </button>
    </form>

    <p class="auth-footnote">
        Vous êtes client ? <a :href="route('client.login')">Connexion client</a>
    </p>
</template>
