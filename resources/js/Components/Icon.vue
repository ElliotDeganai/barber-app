<script>
/**
 * Icônes SVG inline.
 *
 * Remplace la police d'icônes : aucun appel à un CDN, donc rien à charger avant
 * l'affichage et aucune requête vers un tiers. Les noms reprennent ceux de
 * Tabler, ce qui laisse valables les valeurs déjà saisies dans le back office.
 *
 * Pour ajouter une icône : une entrée dans PATHS, et c'est tout.
 */

// Chaque entrée est le contenu d'un <svg viewBox="0 0 24 24">, tracé au trait.
const PATHS = {
    // --- Parcours de réservation ---
    scissors:       '<circle cx="6" cy="6" r="3"/><circle cx="6" cy="18" r="3"/><path d="M8.6 7.6 20 18M8.6 16.4 20 6"/>',
    send:           '<path d="M21 3 10.5 13.5M21 3l-7 18-3.5-7.5L3 10z"/>',
    'circle-check': '<circle cx="12" cy="12" r="9"/><path d="M8 12.5l2.5 2.5L16 9.5"/>',
    check:          '<path d="M5 12.5l4.5 4.5L19 7.5"/>',

    // --- Navigation ---
    home:            '<path d="M4 10.5 12 4l8 6.5V20a1 1 0 0 1-1 1h-4v-6H9v6H5a1 1 0 0 1-1-1z"/>',
    'calendar-plus': '<rect x="3.5" y="5.5" width="17" height="15" rx="2"/><path d="M8 3v4M16 3v4M3.5 10h17M12 13.5v5M9.5 16h5"/>',
    calendar:        '<rect x="3.5" y="5.5" width="17" height="15" rx="2"/><path d="M8 3v4M16 3v4M3.5 10h17"/>',
    'calendar-off':  '<path d="M3.5 8.5V18a2 2 0 0 0 2 2H18M6 5.5h12a2 2 0 0 1 2 2v9M8 3v4M16 3v4M4 4l16 16"/>',
    photo:           '<rect x="3" y="5" width="18" height="14" rx="2"/><circle cx="8.5" cy="10" r="1.5"/><path d="M4 17l5-5 4 4 3-3 4 4"/>',
    'photo-off':     '<path d="M4 4l16 16M21 15V7a2 2 0 0 0-2-2H8M3.6 6.6A2 2 0 0 0 3 8v9a2 2 0 0 0 2 2h11M4 17l5-5 3 3"/>',
    user:            '<circle cx="12" cy="8" r="4"/><path d="M4.5 20a7.5 7.5 0 0 1 15 0"/>',
    settings:        '<circle cx="12" cy="12" r="3"/><path d="M12 2.5l1.6 2.6 3-.6.5 3 2.7 1.5-1.6 2.6 1.6 2.6-2.7 1.5-.5 3-3-.6L12 21.5l-1.6-2.6-3 .6-.5-3L4.2 15l1.6-2.6L4.2 9.8l2.7-1.5.5-3 3 .6z"/>',
    logout:          '<path d="M14 8V5.5a1.5 1.5 0 0 0-1.5-1.5h-6A1.5 1.5 0 0 0 5 5.5v13A1.5 1.5 0 0 0 6.5 20h6a1.5 1.5 0 0 0 1.5-1.5V16M10 12h10M17 9l3 3-3 3"/>',
    'external-link': '<path d="M13 4h7v7M20 4l-9 9M18 14v5a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1h5"/>',
    'chevron-right': '<path d="M9 5l7 7-7 7"/>',

    // --- Actions du back office ---
    pencil: '<path d="M4 20h4L18.5 9.5l-4-4L4 16z"/><path d="M13.5 6.5l4 4"/>',
    trash:  '<path d="M4 7h16M9 7V5h6v2M6 7l1 13h10l1-13"/>',
    plus:   '<path d="M12 5v14M5 12h14"/>',

    // --- Divers ---
    award:          '<circle cx="12" cy="9" r="5.5"/><path d="M8.5 13.5L7 21l5-2.5L17 21l-1.5-7.5"/>',
    'shopping-bag': '<path d="M5 8h14l-1.2 11.2a1.5 1.5 0 0 1-1.5 1.3H7.7a1.5 1.5 0 0 1-1.5-1.3z"/><path d="M9 8V6a3 3 0 0 1 6 0v2"/>',
    clock:          '<circle cx="12" cy="12" r="9"/><path d="M12 7v5.5l3.5 2"/>',
    'alert-circle': '<circle cx="12" cy="12" r="9"/><path d="M12 7.5v5M12 16h.01"/>',
    bell:           '<path d="M6 9a6 6 0 1 1 12 0c0 4 1.5 5.5 1.5 5.5h-15S6 13 6 9z"/><path d="M10 18.5a2 2 0 0 0 4 0"/>',
    'brand-instagram': '<rect x="4" y="4" width="16" height="16" rx="4"/><circle cx="12" cy="12" r="3.4"/><circle cx="16.8" cy="7.2" r=".9" fill="currentColor" stroke="none"/>',
    'brand-facebook':  '<path d="M14 9h3V6h-3a4 4 0 0 0-4 4v2H8v3h2v6h3v-6h3l1-3h-4v-2a1 1 0 0 1 1-1z"/>',
    'brand-tiktok':    '<path d="M15 4c.6 2.2 2 3.5 4.2 3.8v3c-1.6.1-3-.4-4.2-1.3v5.9a5.4 5.4 0 1 1-4.6-5.3v3.1a2.4 2.4 0 1 0 1.6 2.2V4z"/>',

    // Repli quand un nom saisi dans le back office n'existe pas ici
    help: '<circle cx="12" cy="12" r="9"/><path d="M9.5 9.5a2.5 2.5 0 1 1 3.2 2.4c-.7.2-1.2.9-1.2 1.6v.5M12 17h.01"/>',
}

export default {
    props: {
        // Nom sans le préfixe : « scissors », « calendar »...
        name: { type: String, required: true },
        size: { type: [Number, String], default: 20 },
    },

    computed: {
        paths() {
            // Tolère un nom préfixé « ti-xxx » venant d'anciennes saisies
            const key = String(this.name).replace(/^ti-/, '')

            return PATHS[key] || PATHS.help
        },
    },
}
</script>

<template>
    <svg
        :width="size"
        :height="size"
        viewBox="0 0 24 24"
        fill="none"
        stroke="currentColor"
        stroke-width="1.8"
        stroke-linecap="round"
        stroke-linejoin="round"
        aria-hidden="true"
        v-html="paths"
    />
</template>
