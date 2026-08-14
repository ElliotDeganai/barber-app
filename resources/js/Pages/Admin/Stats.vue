<script>
import AdminLayout from '@/Layouts/AdminLayout.vue'
import { router } from '@inertiajs/vue3'

const GRANULARITIES = [
    { value: 'day',   label: 'Jour' },
    { value: 'week',  label: 'Semaine' },
    { value: 'month', label: 'Mois' },
    { value: 'year',  label: 'Année' },
]

export default {
    layout: AdminLayout,
    props: {
        filters:    { type: Object, default: () => ({}) },
        range:      { type: Object, default: () => ({}) },
        revenue:    { type: Object, default: () => ({}) },
        series:     { type: Array,  default: () => [] },
        comparison: { type: Object, default: () => ({}) },
        services:   { type: Array,  default: () => [] },
        debtors:    { type: Array,  default: () => [] },
        blocked:    { type: Number, default: 0 },
    },

    data() {
        return {
            granularities: GRANULARITIES,
            granularity: this.filters.granularity || 'month',
            serviceId: this.filters.service_id || '',
            backYears: this.filters.back_years || 1,
        }
    },

    computed: {
        max() {
            return Math.max(1, ...this.series.map((p) => p.total))
        },
        previous() {
            return this.comparison['n-1'] || null
        },
        variation() {
            if (!this.previous || !this.previous.total) return null
            return Math.round(((this.revenue.total - this.previous.total) / this.previous.total) * 100)
        },
    },

    methods: {
        reload() {
            router.get(route('admin.stats'), {
                granularity: this.granularity,
                service_id: this.serviceId || undefined,
                back_years: this.backYears,
            }, { preserveState: true })
        },
        barHeight(value) {
            return `${Math.round((value / this.max) * 100)}%`
        },
    },
}
</script>

<template>
    <h1 class="admin-title">Statistiques</h1>
    <p class="admin-sub">Du {{ range.from }} au {{ range.to }}.</p>

    <div class="filter-row">
        <button v-for="g in granularities" :key="g.value" type="button" class="chip"
                :class="{ 'is-active': granularity === g.value }"
                @click="granularity = g.value; reload()">{{ g.label }}</button>

        <select v-model="serviceId" @change="reload()">
            <option value="">Toutes prestations</option>
            <option v-for="s in services" :key="s.id" :value="s.id">{{ s.name }}</option>
        </select>

        <select v-model="backYears" @change="reload()">
            <option :value="1">Comparer à N-1</option>
            <option :value="2">Comparer à N-1 et N-2</option>
        </select>
    </div>

    <div class="kpi-grid">
        <div class="card admin-card">
            <p class="card-eyebrow">CA TOTAL</p>
            <p class="kpi-value">{{ revenue.total }} €</p>
            <p class="footer-text" v-if="variation !== null">
                <span :class="variation >= 0 ? 'text-accent' : 'text-danger'">
                    {{ variation >= 0 ? '+' : '' }}{{ variation }} %
                </span> vs N-1 ({{ previous.total }} €)
            </p>
        </div>
        <div class="card admin-card">
            <p class="card-eyebrow">SERVICES</p>
            <p class="kpi-value">{{ revenue.services }} €</p>
            <p class="footer-text">RDV réalisés sur la période</p>
        </div>
        <div class="card admin-card">
            <p class="card-eyebrow">PRODUITS</p>
            <p class="kpi-value">{{ revenue.products }} €</p>
            <p class="footer-text">Ventes saisies au salon</p>
        </div>
    </div>

    <section class="card admin-card">
        <h2 class="card-title">Évolution</h2>

        <div class="chart" v-if="series.length">
            <div class="chart-col" v-for="point in series" :key="point.bucket">
                <div class="chart-bars">
                    <div class="chart-bar chart-bar--services" :style="{ height: barHeight(point.services) }"
                         :title="`Services ${point.services} €`"></div>
                    <div class="chart-bar chart-bar--products" :style="{ height: barHeight(point.products) }"
                         :title="`Produits ${point.products} €`"></div>
                </div>
                <span class="chart-label">{{ point.bucket }}</span>
            </div>
        </div>
        <p v-else class="empty">Aucune donnée sur cette période.</p>

        <div class="legend">
            <span><i class="dot dot--services"></i>Services</span>
            <span><i class="dot dot--products"></i>Produits</span>
        </div>
    </section>

    <section class="card admin-card">
        <h2 class="card-title">Points de vigilance</h2>
        <p class="footer-text">{{ blocked }} client(s) bloqué(s).</p>
        <div class="service-list" v-if="debtors.length">
            <div v-for="d in debtors" :key="d.id">
                <span class="service-name">{{ d.name }}</span>
                <span class="service-price text-danger">{{ d.debt_amount }} €</span>
            </div>
        </div>
        <p v-else class="footer-text">Aucune dette en cours.</p>
    </section>
</template>
