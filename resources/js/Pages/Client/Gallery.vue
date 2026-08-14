<script>
import AppLayout from '@/Layouts/AppLayout.vue'
import { router } from '@inertiajs/vue3'

/**
 * Galerie publique.
 *
 * Même motif que la bande galerie de l'accueil : on mémorise la POSITION dans
 * la liste, ce qui permet de faire défiler d'une photo à l'autre sans refermer.
 */
export default {
    layout: AppLayout,

    props: {
        content:  { type: Object, default: () => ({}) },
        items:    { type: Array,  default: () => [] },
        services: { type: Array,  default: () => [] },
        filter:   { type: Number, default: null },
    },

    data() {
        return {
            lightboxIndex: null,   // null = fermé
            touchStartX: null,
        }
    },

    computed: {
        header() {
            return this.content.header || {}
        },
        currentPhoto() {
            return this.lightboxIndex !== null ? this.items[this.lightboxIndex] : null
        },
    },

    mounted() {
        this._keyHandler = (e) => {
            if (this.lightboxIndex === null) return

            if (e.key === 'Escape') this.closeLightbox()
            if (e.key === 'ArrowLeft') this.prevPhoto()
            if (e.key === 'ArrowRight') this.nextPhoto()
        }

        document.addEventListener('keydown', this._keyHandler)
    },

    beforeUnmount() {
        document.removeEventListener('keydown', this._keyHandler)
        document.body.style.overflow = ''
    },

    methods: {
        openLightbox(index) {
            this.lightboxIndex = index
            // Sans ce verrou, la page défile derrière la visionneuse
            document.body.style.overflow = 'hidden'
        },

        closeLightbox() {
            this.lightboxIndex = null
            document.body.style.overflow = ''
        },

        /** Défilement circulaire : après la dernière photo, retour à la première. */
        prevPhoto() {
            this.lightboxIndex = (this.lightboxIndex - 1 + this.items.length) % this.items.length
        },

        nextPhoto() {
            this.lightboxIndex = (this.lightboxIndex + 1) % this.items.length
        },

        onTouchStart(event) {
            this.touchStartX = event.changedTouches[0].clientX
        },

        onTouchEnd(event) {
            if (this.touchStartX === null) return

            // 50 px : en dessous, c'est un appui et non un glissement
            const delta = event.changedTouches[0].clientX - this.touchStartX

            if (delta < -50) this.nextPhoto()
            if (delta > 50) this.prevPhoto()

            this.touchStartX = null
        },

        setFilter(id) {
            router.get(route('gallery'), id ? { service_id: id } : {}, { preserveScroll: true })
        },
    },
}
</script>

<template>
    <h1 class="step-title">{{ header.title || 'Réalisations' }}</h1>
    <p class="step-sub">{{ header.subtitle || 'Un aperçu du travail du salon.' }}</p>

    <div class="filter-row" v-if="services.length">
        <button type="button" class="chip" :class="{ 'is-active': !filter }" @click="setFilter(null)">Tout</button>
        <button
            v-for="s in services"
            :key="s.id"
            type="button"
            class="chip"
            :class="{ 'is-active': filter === s.id }"
            @click="setFilter(s.id)"
        >{{ s.name }}</button>
    </div>

    <div class="gallery">
        <figure v-for="(item, i) in items" :key="item.id" class="reveal" @click="openLightbox(i)">
            <img :src="item.url" :alt="item.alt || 'Réalisation du salon'" loading="lazy" decoding="async">

            <span class="gallery-zoom" aria-hidden="true">
                <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor"
                     stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="11" cy="11" r="7" /><path d="M20 20l-3.5-3.5M11 8v6M8 11h6" />
                </svg>
            </span>

            <figcaption v-if="item.alt">{{ item.alt }}</figcaption>
        </figure>
    </div>

    <p v-if="!items.length" class="empty">Aucune photo publiée pour l'instant.</p>

    <!-- Plein écran : défilement aux flèches, au clavier ou au glissement -->
    <div
        v-if="currentPhoto"
        class="lightbox"
        role="dialog"
        aria-modal="true"
        aria-label="Photo en plein écran"
        @click="closeLightbox"
        @touchstart="onTouchStart"
        @touchend="onTouchEnd"
    >
        <button type="button" class="lightbox-close" aria-label="Fermer" @click.stop="closeLightbox">
            <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor"
                 stroke-width="2" stroke-linecap="round" aria-hidden="true">
                <path d="M6 6l12 12M18 6L6 18" />
            </svg>
        </button>

        <button v-if="items.length > 1" type="button" class="lightbox-nav lightbox-nav--prev"
                aria-label="Photo précédente" @click.stop="prevPhoto">
            <svg viewBox="0 0 24 24" width="26" height="26" fill="none" stroke="currentColor"
                 stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M15 5l-7 7 7 7" />
            </svg>
        </button>

        <figure class="lightbox-figure" @click.stop>
            <img :src="currentPhoto.url" :alt="currentPhoto.alt || 'Réalisation du salon'">
            <figcaption v-if="currentPhoto.alt">{{ currentPhoto.alt }}</figcaption>
        </figure>

        <button v-if="items.length > 1" type="button" class="lightbox-nav lightbox-nav--next"
                aria-label="Photo suivante" @click.stop="nextPhoto">
            <svg viewBox="0 0 24 24" width="26" height="26" fill="none" stroke="currentColor"
                 stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M9 5l7 7-7 7" />
            </svg>
        </button>

        <p class="lightbox-counter" v-if="items.length > 1">{{ lightboxIndex + 1 }} / {{ items.length }}</p>
    </div>
</template>
