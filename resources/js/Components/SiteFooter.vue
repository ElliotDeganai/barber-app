<script>
import { Link } from '@inertiajs/vue3'

/**
 * Pied de page. Coordonnées, horaires et liens légaux viennent tous de la base :
 * le barbier les modifie depuis /admin/contenu, aucune valeur en dur ici.
 *
 * Mise en page volontairement en flexbox simple, sans grille imbriquée :
 * une colonne manquante (« Le salon » non renseigné) disparaît alors sans
 * décaler les autres.
 */
export default {
    components: { Link },

    props: {
        openingHours: { type: Array, default: () => [] },
    },

    computed: {
        settings() {
            return this.$page.props.settings || {}
        },
        year() {
            return new Date().getFullYear()
        },
        hasContact() {
            return Boolean(this.settings.salon_address || this.settings.salon_phone)
        },
        socials() {
            return [
                { key: 'instagram_url', label: 'Instagram' },
                { key: 'facebook_url',  label: 'Facebook' },
                { key: 'tiktok_url',    label: 'TikTok' },
            ].filter((social) => this.settings[social.key])
        },
        legalLinks() {
            return [
                { slug: 'mentions-legales', label: 'Mentions légales' },
                { slug: 'confidentialite',  label: 'Confidentialité' },
                { slug: 'cookies',          label: 'Cookies' },
                { slug: 'annulation',       label: "Conditions d'annulation" },
            ]
        },
    },
}
</script>

<template>
    <footer class="site-footer">
        <div class="footer-grid">
            <!-- Identité -->
            <div class="footer-brand">
                <p class="footer-wordmark">{{ settings.salon_name || 'MAISON C.' }}</p>
                <p class="footer-tagline" v-if="settings.footer_tagline">{{ settings.footer_tagline }}</p>

                <div class="footer-socials" v-if="socials.length">
                    <a
                        v-for="social in socials"
                        :key="social.key"
                        :href="settings[social.key]"
                        target="_blank"
                        rel="noopener"
                        :aria-label="social.label"
                    >
                        <svg v-if="social.label === 'Instagram'" viewBox="0 0 24 24" width="17" height="17"
                             fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <rect x="4" y="4" width="16" height="16" rx="4" />
                            <circle cx="12" cy="12" r="3.4" />
                            <circle cx="16.8" cy="7.2" r=".9" fill="currentColor" stroke="none" />
                        </svg>

                        <svg v-else-if="social.label === 'Facebook'" viewBox="0 0 24 24" width="17" height="17"
                             fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round" aria-hidden="true">
                            <path d="M14 9h3V6h-3a4 4 0 0 0-4 4v2H8v3h2v6h3v-6h3l1-3h-4v-2a1 1 0 0 1 1-1z" />
                        </svg>

                        <svg v-else viewBox="0 0 24 24" width="17" height="17"
                             fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round" aria-hidden="true">
                            <path d="M15 4c.6 2.2 2 3.5 4.2 3.8v3c-1.6.1-3-.4-4.2-1.3v5.9a5.4 5.4 0 1 1-4.6-5.3v3.1a2.4 2.4 0 1 0 1.6 2.2V4z" />
                        </svg>
                    </a>
                </div>
            </div>

            <!-- Horaires : une ligne par jour, jour à gauche, plage à droite -->
            <div class="footer-col footer-col--hours" v-if="openingHours.length">
                <p class="footer-heading">Horaires</p>
                <div class="footer-hour" v-for="day in openingHours" :key="day.label">
                    <span class="footer-hour-day">{{ day.label }}</span>
                    <span class="footer-hour-range" :class="{ 'is-closed': !day.range }">
                        {{ day.range || 'Fermé' }}
                    </span>
                </div>
            </div>

            <!-- Coordonnées : masquées tant que rien n'est renseigné -->
            <div class="footer-col" v-if="hasContact">
                <p class="footer-heading">Le salon</p>
                <address class="footer-address" v-if="settings.salon_address">{{ settings.salon_address }}</address>
                <a class="footer-link" v-if="settings.salon_phone" :href="`tel:${settings.salon_phone}`">
                    {{ settings.salon_phone }}
                </a>
            </div>

            <!-- Navigation et pages légales -->
            <div class="footer-col">
                <p class="footer-heading">Informations</p>
                <Link class="footer-link" :href="route('gallery')">Galerie</Link>
                <Link class="footer-link" :href="route('products')">Produits</Link>
                <Link
                    v-for="page in legalLinks"
                    :key="page.slug"
                    class="footer-link"
                    :href="route('page', page.slug)"
                >{{ page.label }}</Link>
            </div>
        </div>

        <div class="footer-bottom">
            <p>© {{ year }} {{ settings.salon_name || 'MAISON C.' }}</p>
            <p>Aucun paiement en ligne — le règlement s'effectue au salon.</p>
        </div>
    </footer>
</template>
