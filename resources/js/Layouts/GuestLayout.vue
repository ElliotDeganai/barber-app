<script>
/**
 * Layout des pages d'authentification (Breeze).
 * Volontairement dépouillé : pas de marque en double, pas de lien de retour —
 * l'écran ne fait qu'une chose, se connecter.
 */
export default {
    computed: {
        settings() {
            return this.$page.props.settings || {}
        },
        salonName() {
            return this.settings.salon_name || 'MAISON C.'
        },
    },
}
</script>

<template>
    <div class="auth-shell">
        <div class="fx" aria-hidden="true">
            <div class="cloud cloud-1"></div>
            <div class="cloud cloud-2"></div>
            <div class="cloud cloud-3"></div>
        </div>

        <main class="auth-panel">
            <p class="auth-wordmark">{{ salonName }}</p>
            <slot />
        </main>
    </div>
</template>
