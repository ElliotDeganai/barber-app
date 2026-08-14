<script>
import AppLayout from '@/Layouts/AppLayout.vue'
import LoyaltyCard from '@/Components/LoyaltyCard.vue'
import ReviewAvatar from '@/Components/ReviewAvatar.vue'
import { Link } from '@inertiajs/vue3'
import { formatDateTimeShort } from '@/date'
import Icon from '@/Components/Icon.vue'

/**
 * Page d'accueil publique — charte « Broly ».
 *
 * Sept sections, toutes alimentées par la base :
 * bandeau, comment ça marche, prestations, fidélité, avis, galerie, appel final.
 * Chaque texte vient de site_settings et se modifie depuis /admin/contenu.
 */
export default {
    // Inertia passe la fonction de rendu en premier argument : (h, page).
    // Pleine largeur : le bandeau et les bandes vont d'un bord à l'autre,
    // chaque section centrant elle-même son contenu.
    layout: (h, page) => h(AppLayout, { wide: true }, () => page),
    components: { Icon, LoyaltyCard, ReviewAvatar, Link },

    props: {
        content:         { type: Object, default: () => ({}) },
        services:        { type: Array,  default: () => [] },
        gallery:         { type: Array,  default: () => [] },
        products:        { type: Array,  default: () => [] },
        testimonials:    { type: Array,  default: () => [] },
        tiers:           { type: Array,  default: () => [] },
        loyalty:         { type: Object, default: null },
        nextAppointment: { type: Object, default: null },
        nextSlot:        { type: Object, default: null },
        debt:            { type: Object, default: null },
    },

    data() {
        return {
            // Défilement horizontal des prestations : les flèches n'apparaissent
            // que si le contenu dépasse réellement la largeur disponible.
            canScrollServices: false,
            canScrollLeft: false,
            canScrollRight: false,
            // Sous 768 px : trois prestations empilées plutôt qu'un rail, un
            // défilement horizontal étant peu lisible sur un petit écran.
            lightboxIndex: null,   // null = fermé
            isCompact: false,
            compactQuery: null,
        }
    },

    mounted() {
        this._keyHandler = (e) => {
            if (this.lightboxIndex === null) return

            if (e.key === 'Escape') this.closeLightbox()
            if (e.key === 'ArrowLeft') this.prevPhoto()
            if (e.key === 'ArrowRight') this.nextPhoto()
        }
        document.addEventListener('keydown', this._keyHandler)

        this.compactQuery = window.matchMedia('(max-width: 767px)')
        this.isCompact = this.compactQuery.matches
        this.compactQuery.addEventListener('change', this.onBreakpointChange)

        // Les largeurs ne sont mesurables qu'après le rendu du rail
        this.$nextTick(this.updateServiceScroll)
        window.addEventListener('resize', this.updateServiceScroll)
    },

    beforeUnmount() {
        document.removeEventListener('keydown', this._keyHandler)
        document.body.style.overflow = ''
        this.compactQuery?.removeEventListener('change', this.onBreakpointChange)
        window.removeEventListener('resize', this.updateServiceScroll)
    },

    computed: {
        user() {
            return this.$page.props.auth.user
        },
        settings() {
            return this.$page.props.settings || {}
        },
        canBook() {
            return this.$page.props.auth.permissions.book
        },
        isAdmin() {
            return this.$page.props.auth.permissions.manage_content
        },
        isBlocked() {
            return Boolean(this.user?.is_blocked)
        },
        /**
         * Destination du bouton de réservation.
         *
         * Un admin n'a pas la permission de réserver : l'envoyer vers la page
         * de connexion le renverrait aussitôt à l'accueil, donnant l'impression
         * que le bouton ne fonctionne pas. On l'envoie au back office.
         * Un client bloqué n'a pas de bouton du tout, mais un message.
         */
        bookingRoute() {
            if (!this.user) return route('client.login')
            if (this.isAdmin) return route('admin.appointments.index')

            return route('booking.services')
        },
        bookingLabel() {
            return this.isAdmin ? 'Voir les rendez-vous' : this.text('hero', 'cta', 'Prendre rendez-vous')
        },
        heroImage() {
            return this.content.hero?.image || null
        },
        focus() {
            return this.content.hero?.image_focus || 'center'
        },
        steps() {
            const s = this.content.steps || {}

            return [1, 2, 3].map((n) => ({
                n,
                icon:  s[`${n}_icon`] || 'point',
                title: s[`${n}_title`] || '',
                text:  s[`${n}_text`] || '',
            })).filter((step) => step.title)
        },
        hasDebt() {
            return this.debt && this.debt.amount > 0
        },
        // Sur mobile on limite à trois cartes : le reste passe par « Tout voir »
        visibleServices() {
            return this.isCompact ? this.services.slice(0, 3) : this.services
        },
        hasMoreServices() {
            return this.isCompact && this.services.length > 3
        },
        currentPhoto() {
            return this.lightboxIndex !== null ? this.gallery[this.lightboxIndex] : null
        },
        cheapest() {
            if (!this.services.length) return null

            return this.services.reduce((min, s) => (Number(s.base_price) < Number(min.base_price) ? s : min))
        },
    },

    methods: {
        openLightbox(index) {
            this.lightboxIndex = index
            document.body.style.overflow = 'hidden'
        },

        closeLightbox() {
            this.lightboxIndex = null
            document.body.style.overflow = ''
        },

        /** Défilement circulaire dans la bande de photos. */
        prevPhoto() {
            this.lightboxIndex = (this.lightboxIndex - 1 + this.gallery.length) % this.gallery.length
        },

        nextPhoto() {
            this.lightboxIndex = (this.lightboxIndex + 1) % this.gallery.length
        },

        onBreakpointChange(event) {
            this.isCompact = event.matches
            // Le rail n'existe plus en mode compact : on remet les flèches à zéro
            this.$nextTick(this.updateServiceScroll)
        },

        /** Recalcule l'état des flèches après un défilement ou un redimensionnement. */
        updateServiceScroll() {
            const rail = this.$refs.serviceSlider
            if (!rail) return

            // 2 px de marge : les navigateurs arrondissent les positions de défilement
            const maxScroll = rail.scrollWidth - rail.clientWidth

            this.canScrollServices = ! this.isCompact && maxScroll > 2
            this.canScrollLeft = rail.scrollLeft > 2
            this.canScrollRight = rail.scrollLeft < maxScroll - 2
        },

        /** Fait défiler d'une carte, quelle que soit sa largeur réelle. */
        scrollServices(direction) {
            const rail = this.$refs.serviceSlider
            if (!rail) return

            const card = rail.querySelector('.service-card')
            const step = card ? card.offsetWidth + 14 : rail.clientWidth * 0.8

            rail.scrollBy({ left: direction * step, behavior: 'smooth' })
        },

        // Les valeurs arrivent en chaînes simples depuis SiteSetting::tree()
        text(section, key, fallback = '') {
            return this.content[section]?.[key] || fallback
        },
        price(value) {
            return `${Number(value).toFixed(0)} €`
        },
        formatSlot(iso) {
            return formatDateTimeShort(iso)
        },
    },
}
</script>

<template>
    <!-- ══════════════════════ BANDEAU ══════════════════════ -->
    <section class="hero" :class="{ 'hero--has-media': heroImage }">
        <!-- Photo en fond. Trois couches de dégradé par-dessus : la lisibilité
             du texte ne doit dépendre ni du cadrage ni de l'exposition. -->
        <div class="hero-media" v-if="heroImage" :style="{ '--focus': focus }" aria-hidden="true">
            <img :src="heroImage" alt="">
        </div>

        <!-- Deux colonnes sur grand écran : l'accroche à gauche, le texte
             d'introduction et l'action à droite, alignés sur la base du titre.
             Sur mobile, tout revient en pile dans l'ordre de lecture. -->
        <div class="hero-inner">
            <div class="hero-lead">
                <p class="eyebrow">{{ text('hero', 'eyebrow', 'SUR RENDEZ-VOUS') }}</p>
                <h1>{{ text('hero', 'title', "La coupe ne s'improvise pas.") }}</h1>
            </div>

            <div class="hero-aside">
                <p class="lede">{{ text('hero', 'subtitle') }}</p>

                <p v-if="isBlocked" class="hero-blocked">
                    La réservation en ligne n'est plus disponible sur ce compte.
                    Contactez le salon.
                </p>
                <Link v-else :href="bookingRoute" class="btn-primary btn--pill btn--lg">
                    {{ bookingLabel }}
                    <Icon name="chevron-right" :size="18" />
                </Link>

                <ul class="hero-facts">
                    <li><Icon name="clock" :size="16" /> Réponse sous {{ settings.response_hours || 24 }} h</li>
                    <li><Icon name="shopping-bag" :size="16" /> Règlement au salon</li>
                </ul>
            </div>
        </div>

        <!-- Indication de défilement : le bandeau occupant tout l'écran, rien
             ne signalerait sinon qu'il y a une suite. -->
        <span class="hero-scroll" aria-hidden="true">
            <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor"
                 stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M12 5v14M6 13l6 6 6-6" />
            </svg>
        </span>
    </section>

    <!-- Bandeaux d'état pour un client connecté -->
    <section class="status-strip" v-if="loyalty || nextAppointment || hasDebt">
        <LoyaltyCard v-if="loyalty" :tier="loyalty" />

        <div class="card status-card" v-if="nextAppointment">
            <p class="card-eyebrow">Prochain rendez-vous</p>
            <p class="slot-time">{{ formatSlot(nextAppointment.starts_at) }}</p>
            <p class="slot-meta">{{ nextAppointment.service.name }} · {{ nextAppointment.duration_min }} min</p>
        </div>
        <div class="card status-card status-card--debt" v-if="hasDebt">
            <p class="card-eyebrow">Dette en cours</p>
            <p class="slot-time">{{ price(debt.amount) }}</p>
            <p class="slot-meta">À régler au salon lors du prochain passage</p>
        </div>
    </section>

    <!-- ══════════════════════ COMMENT ÇA MARCHE ══════════════════════ -->
    <section v-if="steps.length" class="band band--steps reveal">
        <div class="band-inner">
            <h2 class="section-title">{{ text('steps', 'title', 'Comment ça marche') }}</h2>
            <p class="section-lede">{{ text('steps', 'subtitle') }}</p>

            <div class="steps-layout">
                <div class="steps">
                    <article v-for="(step, i) in steps" :key="step.n" class="step reveal">
                        <span class="step-number">Étape {{ String(step.n).padStart(2, '0') }}</span>

                        <span class="step-icon">
                            <Icon :name="step.icon" />
                        </span>

                        <h3>{{ step.title }}</h3>
                        <p>{{ step.text }}</p>
                    </article>
                </div>

                <!-- Prochain créneau réellement libre : concrétise les trois
                     étapes en montrant qu'un rendez-vous est disponible. -->
                <aside class="booking-card" v-if="nextSlot && !isBlocked">
                    <p class="card-eyebrow">Prochaine dispo</p>
                    <p class="slot-time">{{ formatSlot(nextSlot.starts_at) }}</p>
                    <p class="slot-meta">{{ nextSlot.service_name }} · {{ nextSlot.duration_min }} min</p>
                    <div class="price-row" v-if="cheapest">
                        <span>À partir de</span><strong>{{ price(cheapest.base_price) }}</strong>
                    </div>
                    <Link :href="bookingRoute" class="btn-primary btn--block">{{ bookingLabel }}</Link>
                    <p class="card-note">
                        Réponse sous {{ settings.response_hours || 24 }} h · règlement au salon
                    </p>
                </aside>
            </div>
        </div>
    </section>

    <!-- ══════════════════════ PRESTATIONS ══════════════════════ -->
    <section id="prestations" class="band reveal">
        <div class="band-inner">
            <div class="section-head-row">
                <div>
                    <h2 class="section-title">{{ text('services', 'title', 'Prestations') }}</h2>
                    <p class="section-lede">{{ text('services', 'subtitle') }}</p>
                </div>

                <!-- Flèches masquées tant que tout tient dans la largeur -->
                <div class="slider-nav" v-if="canScrollServices">
                    <button type="button" :disabled="!canScrollLeft" aria-label="Prestations précédentes"
                            @click="scrollServices(-1)">
                        <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor"
                             stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M15 5l-7 7 7 7" />
                        </svg>
                    </button>
                    <button type="button" :disabled="!canScrollRight" aria-label="Prestations suivantes"
                            @click="scrollServices(1)">
                        <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor"
                             stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M9 5l7 7-7 7" />
                        </svg>
                    </button>
                </div>
            </div>

            <!-- Toutes les prestations sur une ligne ; défilement horizontal
                 si elles dépassent la largeur disponible. -->
            <div
                class="service-slider"
                :class="{ 'service-slider--stacked': isCompact }"
                ref="serviceSlider"
                @scroll="updateServiceScroll"
            >
                <article v-for="(s, i) in visibleServices" :key="s.id" class="card service-card reveal">
                    <!-- Photo de la prestation. Sans photo, un cadre de même
                         format évite que la carte soit plus courte que ses voisines. -->
                    <div class="service-photo">
                        <img v-if="s.photo" :src="s.photo.url" :alt="s.photo.alt || s.name" loading="lazy" decoding="async">
                        <svg v-else viewBox="0 0 40 40" width="30" height="30" fill="none" stroke="currentColor"
                             stroke-width="2" stroke-linejoin="round" aria-hidden="true">
                            <path d="M6 30l9-11 7 7 6-6 6 10z" />
                            <rect x="4" y="8" width="32" height="24" rx="2" />
                        </svg>
                        <span class="service-badge">{{ s.duration_min }} min</span>
                    </div>

                    <div class="service-body">
                        <h3>{{ s.name }}</h3>
                        <p class="service-desc" v-if="s.description">{{ s.description }}</p>
                        <div class="service-meta">
                            <span class="service-from">À partir de</span>
                            <span class="service-price">{{ price(s.base_price) }}</span>
                        </div>
                        <Link :href="bookingRoute" class="btn-ghost btn--block">Réserver</Link>
                    </div>
                </article>
            </div>

            <!-- Accès au reste des prestations, uniquement quand la liste est tronquée -->
            <Link v-if="hasMoreServices" :href="bookingRoute" class="btn-ghost section-action--full">
                Voir toutes les prestations ({{ services.length }})
            </Link>
        </div>
    </section>

    <!-- ══════════════════════ FIDÉLITÉ ══════════════════════ -->
    <section class="band band--loyalty reveal">
        <div class="band-inner">
            <h2 class="section-title">{{ text('loyalty', 'title', 'Montez en puissance') }}</h2>
            <p class="section-lede">{{ text('loyalty', 'subtitle') }}</p>

            <ol class="tier-ladder">
                <li v-for="(tier, i) in tiers" :key="tier.key" :style="{ '--tier': tier.color }" class="reveal">
                    <span class="tier-bar"></span>
                    <span class="tier-name">{{ tier.label }}</span>
                    <span class="tier-range">{{ tier.min }}–{{ tier.max }} visites</span>
                </li>
            </ol>
        </div>
    </section>

    <!-- ══════════════════════ GALERIE ══════════════════════ -->
    <section class="band band--gallery reveal">
        <div class="band-inner">
            <div class="section-head-row">
                <div>
                    <h2 class="section-title">{{ text('gallery', 'title', 'Réalisations') }}</h2>
                    <p class="section-lede">{{ text('gallery', 'subtitle') }}</p>
                </div>
                <Link v-if="gallery.length" :href="route('gallery')" class="btn-ghost">Tout voir</Link>
            </div>

            <div class="gallery-strip" v-if="gallery.length">
                <figure v-for="(item, i) in gallery" :key="item.id" class="reveal" @click="openLightbox(i)">
                    <img :src="item.url" :alt="item.alt || 'Réalisation du salon'" loading="lazy" decoding="async">
                    <span class="gallery-zoom" aria-hidden="true">
                        <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor"
                             stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="11" cy="11" r="7" /><path d="M20 20l-3.5-3.5M11 8v6M8 11h6" />
                        </svg>
                    </span>
                </figure>
            </div>

            <!-- Aucune photo : on garde la section visible plutôt que de la faire
                 disparaître, sinon l'absence passe pour un bug. -->
            <div class="gallery-strip gallery-strip--empty" v-else>
                <figure v-for="n in 6" :key="n" aria-hidden="true">
                    <svg viewBox="0 0 40 40" width="24" height="24">
                        <path d="M6 30 L15 19 L22 26 L28 20 L34 30 Z M4 8 h32 v24 h-32 z"
                              fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round" />
                    </svg>
                </figure>
            </div>
            <p class="gallery-empty-note" v-if="!gallery.length && $page.props.auth.permissions.manage_content">
                Aucune photo publiée. Ajoutez-en depuis le back office pour remplir cette section.
            </p>
        </div>
    </section>

    <!-- ══════════════════════ PRODUITS ══════════════════════ -->
    <section v-if="products.length" class="band reveal">
        <div class="band-inner">
            <div class="section-head-row">
                <div>
                    <h2 class="section-title">{{ text('products', 'title', 'Produits') }}</h2>
                    <p class="section-lede">{{ text('products', 'subtitle') }}</p>
                </div>
                <Link :href="route('products')" class="btn-ghost">Tout voir</Link>
            </div>

            <!-- §10 : vitrine seule. La mention est répétée sur chaque carte
                 pour qu'elle reste visible même en faisant défiler. -->
            <p class="shop-notice">
                <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor"
                     stroke-width="1.8" stroke-linecap="round" aria-hidden="true">
                    <path d="M5 8h14l-1.2 11.2a1.5 1.5 0 01-1.5 1.3H7.7a1.5 1.5 0 01-1.5-1.3z" />
                    <path d="M9 8V6a3 3 0 016 0v2" />
                </svg>
                {{ text('products', 'notice', 'Disponibles uniquement au salon') }}
            </p>

            <div class="product-grid">
                <article v-for="(p, i) in products" :key="p.id" class="card product-card reveal">
                    <div class="product-photo">
                        <img v-if="p.photo" :src="p.photo" :alt="p.name" loading="lazy" decoding="async">
                        <svg v-else viewBox="0 0 40 40" width="26" height="26" fill="none" stroke="currentColor"
                             stroke-width="2" stroke-linejoin="round" aria-hidden="true">
                            <path d="M6 30l9-11 7 7 6-6 6 10z" />
                            <rect x="4" y="8" width="32" height="24" rx="2" />
                        </svg>
                    </div>
                    <div class="product-body">
                        <h3>{{ p.name }}</h3>
                        <p class="product-desc" v-if="p.description">{{ p.description }}</p>
                        <div class="product-meta">
                            <span class="product-price">{{ price(p.price) }}</span>
                            <span class="product-tag">Au salon</span>
                        </div>
                    </div>
                </article>
            </div>
        </div>
    </section>

    <!-- ══════════════════════ APPEL FINAL ══════════════════════ -->
    <section class="cta-band reveal">
        <div class="band-inner cta-band-inner">
            <div>
                <h2>{{ text('cta', 'title', 'Prêt à passer au niveau supérieur ?') }}</h2>
                <p>{{ text('cta', 'subtitle') }}</p>
            </div>
            <Link v-if="!isBlocked" :href="bookingRoute" class="btn-dark btn--pill">
                {{ isAdmin ? 'Voir les rendez-vous' : text('cta', 'button', 'Réserver maintenant') }}
            </Link>
        </div>
    </section>

    <!-- ══════════════════════ AVIS ══════════════════════ -->
    <section v-if="testimonials.length" class="band band--reviews reveal">
        <div class="band-inner">
            <h2 class="section-title">{{ text('reviews', 'title', 'Ils sont passés au salon') }}</h2>
            <p class="section-lede">{{ text('reviews', 'subtitle') }}</p>

            <div class="review-grid">
                <article v-for="(t, i) in testimonials" :key="t.id" class="card review reveal">
                    <div class="review-stars" :aria-label="`${t.rating} sur 5`">
                        <svg v-for="n in t.rating" :key="n" viewBox="0 0 24 24" width="14" height="14" aria-hidden="true">
                            <path d="M12 2 l3 6.5 7 .9 -5 4.9 1.2 7 -6.2-3.3 -6.2 3.3 1.2-7 -5-4.9 7-.9 z" fill="currentColor" />
                        </svg>
                    </div>
                    <blockquote>{{ t.quote }}</blockquote>
                    <footer class="review-author">
                        <ReviewAvatar :seed="t.avatar_seed" />
                        <div>
                            <p class="review-name">{{ t.author }}</p>
                            <p class="review-role" v-if="t.role">{{ t.role }}</p>
                        </div>
                    </footer>
                </article>
            </div>
        </div>
    </section>

    <!-- Plein écran : défilement aux flèches ou au clavier -->
    <div v-if="currentPhoto" class="lightbox" role="dialog" aria-modal="true"
         aria-label="Photo en plein écran" @click="closeLightbox">
        <button type="button" class="lightbox-close" aria-label="Fermer" @click.stop="closeLightbox">
            <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor"
                 stroke-width="2" stroke-linecap="round" aria-hidden="true">
                <path d="M6 6l12 12M18 6L6 18" />
            </svg>
        </button>

        <button v-if="gallery.length > 1" type="button" class="lightbox-nav lightbox-nav--prev"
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

        <button v-if="gallery.length > 1" type="button" class="lightbox-nav lightbox-nav--next"
                aria-label="Photo suivante" @click.stop="nextPhoto">
            <svg viewBox="0 0 24 24" width="26" height="26" fill="none" stroke="currentColor"
                 stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M9 5l7 7-7 7" />
            </svg>
        </button>

        <p class="lightbox-counter" v-if="gallery.length > 1">{{ lightboxIndex + 1 }} / {{ gallery.length }}</p>
    </div>

</template>
