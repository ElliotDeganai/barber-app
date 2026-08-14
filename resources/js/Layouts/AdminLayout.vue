<script>
import { Link } from '@inertiajs/vue3'
import UserMenu from '@/Components/UserMenu.vue'

export default {
    components: { Link, UserMenu },

    computed: {
        auth() {
            return this.$page.props.auth
        },
        flash() {
            return this.$page.props.flash || {}
        },
        links() {
            return [
                { label: 'Tableau de bord', route: 'admin.dashboard' },
                { label: 'Rendez-vous',     route: 'admin.appointments.index' },
                { label: 'Disponibilités',  route: 'admin.availability.index' },
                { label: 'Prestations',     route: 'admin.services.index' },
                { label: 'Galerie',         route: 'admin.gallery.index' },
                { label: 'Clients',         route: 'admin.clients.index' },
                { label: 'Produits',        route: 'admin.products.index' },
                { label: 'Ventes',          route: 'admin.sales.index' },
                { label: 'Statistiques',    route: 'admin.stats' },
                { label: 'Contenu',         route: 'admin.content.index' },
                { label: 'Avis',            route: 'admin.testimonials.index' },
            ]
        },
    },

    methods: {
        isActive(name) {
            return route().current(name)
        },
    },
}
</script>

<template>
    <div class="app">
        <div class="fx" aria-hidden="true">
            <div class="cloud cloud-1"></div>
            <div class="cloud cloud-2"></div>
            <div class="cloud cloud-3"></div>
        </div>

        <header class="topbar">
            <div class="topbar-inner">
                <Link :href="route('admin.dashboard')" class="wordmark">BACK OFFICE</Link>

                <UserMenu :extra-links="[{ label: 'Voir le site', route: 'home', icon: 'ti-external-link' }]" />
            </div>
        </header>

        <nav class="admin-nav">
            <div class="admin-nav-inner">
                <Link
                    v-for="link in links"
                    :key="link.route"
                    :href="route(link.route)"
                    :class="{ 'is-active': isActive(link.route) }"
                >{{ link.label }}</Link>
            </div>
        </nav>

        <p v-if="flash.success" class="flash flash--ok">{{ flash.success }}</p>
        <p v-if="flash.error" class="flash flash--ko">{{ flash.error }}</p>

        <main class="page">
            <slot />
        </main>
    </div>
</template>
