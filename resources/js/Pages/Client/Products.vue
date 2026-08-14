<script>
import AppLayout from '@/Layouts/AppLayout.vue'

export default {
    layout: AppLayout,
    props: {
        content:  { type: Object, default: () => ({}) },
        products: { type: Array,  default: () => [] },
    },
    computed: {
        header() { return this.content.header || {} },
    },
    methods: {
        price(v) { return `${Number(v).toFixed(0)} €` },
    },
}
</script>

<template>
    <h1 class="step-title">{{ header.title || 'Produits' }}</h1>
    <p class="step-sub">
        {{ header.subtitle || 'La sélection testée en cabine, pour prolonger le résultat chez vous.' }}
    </p>

    <!-- §10 : vitrine seule, la mention reste visible en tête de page -->
    <p class="shop-notice">
        <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor"
             stroke-width="1.8" stroke-linecap="round" aria-hidden="true">
            <path d="M5 8h14l-1.2 11.2a1.5 1.5 0 01-1.5 1.3H7.7a1.5 1.5 0 01-1.5-1.3z" />
            <path d="M9 8V6a3 3 0 016 0v2" />
        </svg>
        Disponibles uniquement au salon
    </p>

    <div class="products" v-if="products.length">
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
                <h2>{{ p.name }}</h2>
                <p class="product-desc" v-if="p.description">{{ p.description }}</p>
                <div class="product-meta">
                    <span class="product-price">{{ price(p.price) }}</span>
                    <span class="product-tag">Au salon</span>
                </div>
            </div>
        </article>
    </div>

    <p v-else class="empty">Aucun produit publié pour l'instant.</p>
</template>
