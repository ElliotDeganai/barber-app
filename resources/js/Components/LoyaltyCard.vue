<script>
/**
 * Carte de fidélité — « scanner de puissance ».
 *
 * Le compteur de visites devient une lecture de puissance façon scouter :
 * jauge segmentée, chiffre en typo technique, palier annoncé comme un niveau.
 * La couleur du palier (Bronze → Diamant) habille le liseré et la jauge.
 */
export default {
    props: {
        tier: { type: Object, required: true },
    },

    computed: {
        // Jauge segmentée : 20 barres remplies au prorata de la progression
        segments() {
            const filled = Math.round((this.tier.progress / 100) * 20)

            return Array.from({ length: 20 }, (_, i) => i < filled)
        },
        nextLabel() {
            if (!this.tier.next_label) return 'Puissance maximale atteinte'

            return `${this.tier.remaining} visite${this.tier.remaining > 1 ? 's' : ''} avant ${this.tier.next_label}`
        },
        accent() {
            return this.tier.color
        },
    },
}
</script>

<template>
    <section class="scanner" :style="{ '--tier': accent }">
        <div class="scanner-rule"></div>

        <div class="scanner-head">
            <span class="scanner-label">
                <svg viewBox="0 0 24 24" width="13" height="13" aria-hidden="true">
                    <path d="M12 2 L4 13 h6 l-2 9 8-11 h-6 z" fill="currentColor" />
                </svg>
                Niveau de puissance
            </span>
            <span class="scanner-tier">{{ tier.label }}</span>
        </div>

        <p class="scanner-count">
            <strong>{{ tier.visits }}</strong>
            <span>visite{{ tier.visits > 1 ? 's' : '' }}</span>
        </p>

        <div class="scanner-gauge" role="img" :aria-label="`Progression : ${tier.progress}%`">
            <span v-for="(on, i) in segments" :key="i" :class="{ 'is-on': on }"></span>
        </div>

        <p class="scanner-next">{{ nextLabel }}</p>
    </section>
</template>
