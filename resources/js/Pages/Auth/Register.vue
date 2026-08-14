<script>
import GuestLayout from '@/Layouts/GuestLayout.vue'
import { Head, useForm } from '@inertiajs/vue3'

export default {
    layout: GuestLayout,

    components: { Head },

    data() {
        return {
            form: useForm({
                name: '',
                email: '',
                password: '',
                password_confirmation: '',
            }),
        }
    },

    methods: {
        submit() {
            this.form.post(route('register'), {
                onFinish: () => this.form.reset('password', 'password_confirmation'),
            })
        },
    },
}
</script>

<template>
    <Head title="Créer un compte" />

    <h1 class="auth-title">Créer un compte</h1>
    <p class="auth-sub">Renseignez vos coordonnées pour réserver en ligne.</p>

    <form @submit.prevent="submit">
        <label class="field">
            <span class="field-label">Nom</span>
            <input type="text" v-model="form.name" required autofocus autocomplete="name"
                   :class="{ 'has-error': form.errors.name }">
        </label>
        <p v-if="form.errors.name" class="field-error">{{ form.errors.name }}</p>

        <label class="field">
            <span class="field-label">Adresse email</span>
            <input type="email" v-model="form.email" required autocomplete="username"
                   :class="{ 'has-error': form.errors.email }">
        </label>
        <p v-if="form.errors.email" class="field-error">{{ form.errors.email }}</p>

        <label class="field">
            <span class="field-label">Mot de passe</span>
            <input type="password" v-model="form.password" required autocomplete="new-password"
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
            {{ form.processing ? 'Création…' : 'Créer mon compte' }}
        </button>
    </form>

    <p class="auth-footnote">
        Déjà inscrit ? <a :href="route('client.login')">Se connecter</a>
    </p>
</template>
