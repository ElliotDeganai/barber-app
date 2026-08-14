<script>
/**
 * Avatar d'avis client — illustration SVG originale, style manga.
 * Six variantes de coiffure et d'aura, choisies par `seed` depuis le back office.
 * Aucune image externe : rien à téléverser pour publier un avis.
 */
export default {
    props: {
        seed: { type: Number, default: 1 },
    },

    computed: {
        variant() {
            return ((this.seed - 1) % 6) + 1
        },
        // Crête de cheveux : chaque variante a son découpage
        hair() {
            return {
                1: 'M14,26 L18,6 L24,24 L30,2 L36,24 L42,7 L46,27 Z',
                2: 'M13,28 L20,10 L26,26 L30,8 L34,26 L40,10 L47,28 Z',
                3: 'M15,25 L19,4 L25,22 L30,10 L35,22 L41,4 L45,25 Z',
                4: 'M14,27 L22,12 L27,25 L30,6 L33,25 L38,12 L46,27 Z',
                5: 'M16,26 L20,8 L27,24 L30,4 L33,24 L40,8 L44,26 Z',
                6: 'M13,26 L21,6 L25,23 L30,12 L35,23 L39,6 L47,26 Z',
            }[this.variant]
        },
    },
}
</script>

<template>
    <svg viewBox="0 0 60 60" width="44" height="44" class="avatar-svg" role="img" aria-hidden="true">
        <defs>
            <radialGradient :id="`aura-${variant}`" cx="50%" cy="50%">
                <stop offset="55%" stop-color="rgba(57,255,106,.30)" />
                <stop offset="100%" stop-color="rgba(57,255,106,0)" />
            </radialGradient>
        </defs>

        <circle cx="30" cy="30" r="29" :fill="`url(#aura-${variant})`" />
        <circle cx="30" cy="30" r="24" fill="#0A120C" stroke="#39FF6A" stroke-width="1.2" opacity=".85" />

        <!-- visage -->
        <circle cx="30" cy="32" r="13" fill="#0A120C" stroke="#39FF6A" stroke-width="1.4" />
        <!-- coiffure -->
        <path :d="hair" fill="#0A120C" stroke="#39FF6A" stroke-width="1.4" stroke-linejoin="round" />
        <!-- regard -->
        <path d="M24,32 l4,1.5" stroke="#39FF6A" stroke-width="1.8" stroke-linecap="round" />
        <path d="M36,32 l-4,1.5" stroke="#39FF6A" stroke-width="1.8" stroke-linecap="round" />
    </svg>
</template>
