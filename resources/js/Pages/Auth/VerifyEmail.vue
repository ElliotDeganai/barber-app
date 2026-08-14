<script>
import GuestLayout from '@/Layouts/GuestLayout.vue'
import { Head, Link, useForm } from '@inertiajs/vue3'

export default {
    layout: GuestLayout,

    components: { Head, Link },

    props: {
        status: { type: String, default: null },
    },

    data() {
        return {
            form: useForm({}),
        }
    },

    computed: {
        linkSent() {
            return this.status === 'verification-link-sent'
        },
    },

    methods: {
        submit() {
            this.form.post(route('verification.send'))
        },
    },
}
</script>

<template>
    <Head title="Vérification de l'email" />

    <h1 class="auth-title">Vérifiez votre email</h1>
    <p class="auth-sub">
        Un lien de vérification vient de vous être envoyé. Si vous ne l'avez pas
        reçu, nous pouvons vous en renvoyer un.
    </p>

    <p v-if="linkSent" class="flash flash--ok auth-flash">
        Un nouveau lien de vérification a été envoyé.
    </p>

    <form @submit.prevent="submit">
        <button type="submit" class="btn-primary btn--block" :disabled="form.processing">
            {{ form.processing ? 'Envoi…' : 'Renvoyer le lien' }}
        </button>
    </form>

    <p class="auth-footnote">
        <Link :href="route('logout')" method="post" as="button" class="link-button">Se déconnecter</Link>
    </p>
</template>
