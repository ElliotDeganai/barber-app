<script>
import { Link } from '@inertiajs/vue3'
import UserMenu from '@/Components/UserMenu.vue'
import SiteFooter from '@/Components/SiteFooter.vue'
import Icon from '@/Components/Icon.vue'

export default {
    components: { Icon, Link, UserMenu, SiteFooter },

    props: {
        title: { type: String, default: null },
        // true : la page occupe toute la largeur et gère elle-même ses marges
        // (accueil). false : contenu centré dans une colonne de 1100 px.
        wide:  { type: Boolean, default: false },
    },

    data() {
        return {
            // La barre devient opaque dès le premier défilement
            scrolled: false,
        }
    },

    mounted() {
        this.onScroll()
        // passive: true — on ne bloque jamais le défilement, le navigateur peut
        // donc continuer à peindre pendant que le gestionnaire s'exécute.
        window.addEventListener('scroll', this.onScroll, { passive: true })
    },

    beforeUnmount() {
        window.removeEventListener('scroll', this.onScroll)
    },

    methods: {
        onScroll() {
            this.scrolled = window.scrollY > 24
        },
    },

    computed: {
        /**
         * Liste unique alimentant les deux barres. Chaque entrée dit où elle
         * s'affiche : sans ça, la barre du haut et celle du bas finissent
         * toujours par diverger au fil des modifications.
         */
        navLinks() {
            const p = this.$page.props.auth.permissions

            return [
                { key: 'home',     label: 'Accueil',     href: route('home'),                   icon: 'home',          top: false, bottom: true },
                // Ancre vers la section de l'accueil : il n'y a pas de page
                // publique dédiée aux prestations, le tunnel exige un compte.
                { key: 'services', label: 'Prestations', href: route('home') + '#prestations',  icon: 'scissors',      top: true,  bottom: true },
                { key: 'gallery',  label: 'Galerie',     href: route('gallery'),                icon: 'photo',         top: true,  bottom: true },
                { key: 'products', label: 'Produits',    href: route('products'),               icon: 'shopping-bag',  top: true,  bottom: true },
                { key: 'booking',  label: 'Réserver',    href: route('booking.services'),       icon: 'calendar-plus', top: true,  bottom: true, when: p.book },
                { key: 'admin',    label: 'Admin',       href: route('admin.dashboard'),        icon: 'settings',      top: true,  bottom: true, when: p.manage_content },
                // Pas d'entrée « Connexion » en bas : le bouton de la barre du
                // haut suffit. « Compte » n'apparaît qu'une fois connecté.
                { key: 'account',  label: 'Compte',      href: route('account.appointments'),   icon: 'user',          top: false, bottom: true, when: Boolean(this.user) },
            ].filter((link) => link.when !== false)
        },
        topLinks() {
            return this.navLinks.filter((link) => link.top)
        },
        bottomLinks() {
            return this.navLinks.filter((link) => link.bottom)
        },

        auth() {
            return this.$page.props.auth
        },
        user() {
            return this.$page.props.auth.user
        },
        settings() {
            return this.$page.props.settings || {}
        },
        flash() {
            return this.$page.props.flash || {}
        },
        initials() {
            return this.user ? this.user.name.slice(0, 2).toUpperCase() : ''
        },
    },
}
</script>

<template>
    <div class="app">
        <!-- Ambiance de fond : nuages verts, figés si prefers-reduced-motion -->
        <div class="fx" aria-hidden="true">
            <div class="cloud cloud-1"></div>
            <div class="cloud cloud-2"></div>
            <div class="cloud cloud-3"></div>
        </div>

        <header class="topbar" :class="{ 'is-scrolled': scrolled || !wide }">
            <div class="topbar-inner">
                <Link :href="route('home')" class="wordmark">{{ settings.salon_name || 'MAISON C.' }}</Link>

                <nav class="navlinks">
                    <Link v-for="link in topLinks" :key="link.key" :href="link.href">{{ link.label }}</Link>
                </nav>

                <!-- Connecté : menu du compte (dont la déconnexion). Invité : bouton de connexion. -->
                <UserMenu
                    v-if="user"
                    :extra-links="[{ label: 'Mes rendez-vous', route: 'account.appointments', icon: 'ti-calendar' }]"
                />
                <Link v-else :href="route('client.login')" class="btn-primary btn--compact">
                    Se connecter
                </Link>
            </div>
        </header>

        <p v-if="flash.success" class="flash flash--ok">{{ flash.success }}</p>
        <p v-if="flash.error" class="flash flash--ko">{{ flash.error }}</p>

        <main class="page" :class="{ 'page--wide': wide }">
            <slot />
        </main>

        <SiteFooter :opening-hours="$page.props.openingHours || []" />

        <nav class="tabbar">
            <Link v-for="link in bottomLinks" :key="link.key" :href="link.href">
                <Icon :name="link.icon" />
                <span>{{ link.label }}</span>
            </Link>
        </nav>
    </div>
</template>
