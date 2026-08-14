<script>
import { Link } from '@inertiajs/vue3'
import UserMenu from '@/Components/UserMenu.vue'
import SiteFooter from '@/Components/SiteFooter.vue'

export default {
    components: { Link, UserMenu, SiteFooter },

    props: {
        title: { type: String, default: null },
        // true : la page occupe toute la largeur et gère elle-même ses marges
        // (accueil). false : contenu centré dans une colonne de 1100 px.
        wide:  { type: Boolean, default: false },
    },

    computed: {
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

        <header class="topbar">
            <div class="topbar-inner">
                <Link :href="route('home')" class="wordmark">{{ settings.salon_name || 'MAISON C.' }}</Link>

                <nav class="navlinks">
                    <Link :href="route('booking.services')" v-if="auth.permissions.book">Réserver</Link>
                    <Link :href="route('gallery')">Galerie</Link>
                    <Link :href="route('products')">Produits</Link>
                    <Link :href="route('admin.dashboard')" v-if="auth.permissions.manage_content">Admin</Link>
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
            <Link :href="route('home')"><i class="ti ti-home" /><span>Accueil</span></Link>
            <Link :href="route('booking.services')" v-if="auth.permissions.book">
                <i class="ti ti-calendar-plus" /><span>Réserver</span>
            </Link>
            <Link :href="route('gallery')"><i class="ti ti-photo" /><span>Galerie</span></Link>
            <Link :href="user ? route('account.appointments') : route('client.login')">
                <i class="ti ti-user" /><span>{{ user ? 'Compte' : 'Connexion' }}</span>
            </Link>
        </nav>
    </div>
</template>
