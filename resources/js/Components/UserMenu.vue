<script>
import { Link, router } from '@inertiajs/vue3'

/**
 * Menu du compte : pastille d'initiales qui déplie les actions,
 * dont la déconnexion. Utilisé par AppLayout et AdminLayout, pour que
 * la déconnexion soit atteignable depuis n'importe quelle page.
 */
export default {
    components: { Link },

    props: {
        // Entrées propres au contexte, ex. [{ label: 'Voir le site', route: 'home' }]
        extraLinks: { type: Array, default: () => [] },
    },

    data() {
        return { open: false }
    },

    computed: {
        user() {
            return this.$page.props.auth.user
        },
        initials() {
            return this.user ? this.user.name.slice(0, 2).toUpperCase() : ''
        },
        isAdmin() {
            return this.$page.props.auth.permissions.manage_content
        },
    },

    mounted() {
        document.addEventListener('click', this.onDocumentClick)
        document.addEventListener('keydown', this.onEscape)
    },

    beforeUnmount() {
        document.removeEventListener('click', this.onDocumentClick)
        document.removeEventListener('keydown', this.onEscape)
    },

    methods: {
        onDocumentClick(event) {
            if (this.open && this.$el && !this.$el.contains(event.target)) {
                this.open = false
            }
        },
        onEscape(event) {
            if (event.key === 'Escape') this.open = false
        },
        logout() {
            this.open = false
            // Breeze expose la déconnexion en POST : un GET renverrait un 405
            router.post(route('logout'))
        },
    },
}
</script>

<template>
    <div class="usermenu" v-if="user">
        <button
            type="button"
            class="avatar"
            :aria-expanded="open"
            aria-haspopup="true"
            :title="user.name"
            @click="open = !open"
        >{{ initials }}</button>

        <div class="usermenu-panel" v-if="open" role="menu">
            <p class="usermenu-head">
                <span class="usermenu-name">{{ user.name }}</span>
                <span class="usermenu-mail" v-if="user.email">{{ user.email }}</span>
            </p>

            <Link
                v-for="link in extraLinks"
                :key="link.route"
                :href="route(link.route)"
                class="usermenu-item"
                role="menuitem"
                @click="open = false"
            >
                <i class="ti" :class="link.icon || 'ti-chevron-right'" aria-hidden="true" />
                {{ link.label }}
            </Link>

            <Link
                v-if="isAdmin && !extraLinks.some((l) => l.route === 'admin.dashboard')"
                :href="route('admin.dashboard')"
                class="usermenu-item"
                role="menuitem"
                @click="open = false"
            >
                <i class="ti ti-settings" aria-hidden="true" /> Back office
            </Link>

            <button type="button" class="usermenu-item usermenu-item--danger" role="menuitem" @click="logout">
                <i class="ti ti-logout" aria-hidden="true" /> Se déconnecter
            </button>
        </div>
    </div>
</template>
