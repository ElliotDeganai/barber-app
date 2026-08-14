<script>
import AppLayout from '@/Layouts/AppLayout.vue'
import { useForm } from '@inertiajs/vue3'

/**
 * §1 — connexion client.
 * Deux voies : réseaux sociaux (Socialite) ou lien magique par email pour les
 * clients créés hors ligne par le barbier. L'accès admin passe par /login,
 * volontairement séparé et discret.
 */
export default {
    layout: AppLayout,

    data() {
        return {
            providers: [
                { key: 'instagram', label: 'Instagram' },
                { key: 'facebook',  label: 'Facebook' },
                { key: 'tiktok',    label: 'TikTok' },
            ],
            form: useForm({ email: '' }),
            sent: false,
        }
    },

    computed: {
        settings() {
            return this.$page.props.settings || {}
        },
    },

    methods: {
        sendMagicLink() {
            this.form.post(route('magic.send'), {
                preserveScroll: true,
                onSuccess: () => {
                    this.sent = true
                    this.form.reset()
                },
            })
        },
    },
}
</script>

<template>
    <section class="auth">
        <div class="auth-card">
            <p class="eyebrow">{{ settings.salon_name || 'MAISON C.' }}</p>
            <h1 class="auth-title">Connexion</h1>
            <p class="auth-lede">Connectez-vous pour réserver et suivre vos rendez-vous.</p>

            <!-- Réseaux sociaux -->
            <div class="provider-list">
                <a
                    v-for="provider in providers"
                    :key="provider.key"
                    :href="route('social.redirect', provider.key)"
                    class="provider"
                >
                    <span class="provider-icon">
                        <svg v-if="provider.key === 'instagram'" viewBox="0 0 24 24" width="19" height="19"
                             fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <rect x="4" y="4" width="16" height="16" rx="4" />
                            <circle cx="12" cy="12" r="3.4" />
                            <circle cx="16.8" cy="7.2" r=".9" fill="currentColor" stroke="none" />
                        </svg>
                        <svg v-else-if="provider.key === 'facebook'" viewBox="0 0 24 24" width="19" height="19"
                             fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round" aria-hidden="true">
                            <path d="M14 9h3V6h-3a4 4 0 0 0-4 4v2H8v3h2v6h3v-6h3l1-3h-4v-2a1 1 0 0 1 1-1z" />
                        </svg>
                        <svg v-else viewBox="0 0 24 24" width="19" height="19"
                             fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round" aria-hidden="true">
                            <path d="M15 4c.6 2.2 2 3.5 4.2 3.8v3c-1.6.1-3-.4-4.2-1.3v5.9a5.4 5.4 0 1 1-4.6-5.3v3.1a2.4 2.4 0 1 0 1.6 2.2V4z" />
                        </svg>
                    </span>
                    <span class="provider-label">Continuer avec {{ provider.label }}</span>
                    <svg class="provider-arrow" viewBox="0 0 24 24" width="16" height="16" fill="none"
                         stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
                        <path d="M9 5l7 7-7 7" />
                    </svg>
                </a>
            </div>

            <div class="auth-divider"><span>ou</span></div>

            <!-- Lien magique -->
            <div v-if="sent" class="auth-sent">
                <svg viewBox="0 0 24 24" width="26" height="26" fill="none" stroke="currentColor"
                     stroke-width="1.8" stroke-linejoin="round" aria-hidden="true">
                    <rect x="3" y="5" width="18" height="14" rx="2" /><path d="M3 7l9 6 9-6" />
                </svg>
                <p class="auth-sent-title">Vérifiez votre boîte mail</p>
                <p class="auth-sent-text">
                    Si un compte existe, un lien de connexion vient d'être envoyé.
                    Il est valable 30 minutes.
                </p>
                <button type="button" class="btn-ghost btn--block" @click="sent = false">
                    Saisir une autre adresse
                </button>
            </div>

            <div v-else>
                <p class="auth-help">
                    Si le salon a créé votre fiche, saisissez votre email : vous recevrez
                    un lien de connexion valable 30 minutes.
                </p>

                <label class="auth-field">
                    <span class="auth-label">Adresse email</span>
                    <input
                        type="email"
                        v-model="form.email"
                        autocomplete="email"
                        placeholder="vous@exemple.com"
                        @keyup.enter="sendMagicLink"
                    >
                </label>
                <p class="field-error" v-if="form.errors.email">{{ form.errors.email }}</p>

                <button
                    type="button"
                    class="btn-primary btn--block"
                    :disabled="form.processing || !form.email"
                    @click="sendMagicLink"
                >{{ form.processing ? 'Envoi…' : 'Recevoir mon lien' }}</button>
            </div>
        </div>

        <p class="auth-admin">
            Vous êtes le barbier ? <a :href="route('login')">Accès administrateur</a>
        </p>
    </section>
</template>
