<script>
import AdminLayout from '@/Layouts/AdminLayout.vue'
import { Link, router } from '@inertiajs/vue3'
import { formatDateTimeShort, formatTime } from '@/date'
import { statusLabel, statusClass } from '@/status'

export default {
    layout: AdminLayout,
    components: { Link },
    props: {
        pendingCount: { type: Number, default: 0 },
        today:        { type: Array,  default: () => [] },
        pending:      { type: Array,  default: () => [] },
        revenueMonth: { type: Object, default: () => ({}) },
        counters:     { type: Object, default: () => ({}) },
    },
    methods: {
        // Traduction des statuts, centralisée dans @/status
        statusLabel,
        statusClass,
        hour(iso) {
            return formatTime(iso)
        },
        when(iso) {
            return formatDateTimeShort(iso)
        },
        confirm(id) { router.post(route('admin.appointments.confirm', id), {}, { preserveScroll: true }) },
        refuse(id)  { router.post(route('admin.appointments.refuse', id), {}, { preserveScroll: true }) },
    },
}
</script>

<template>
    <h1 class="admin-title">Tableau de bord</h1>
    <p class="admin-sub">
        {{ pendingCount }} demande{{ pendingCount > 1 ? 's' : '' }} en attente de votre réponse.
    </p>

    <div class="kpi-grid">
        <div class="card admin-card">
            <p class="card-eyebrow">CA DU MOIS</p>
            <p class="kpi-value">{{ revenueMonth.total }} €</p>
            <p class="footer-text">Services {{ revenueMonth.services }} € · Produits {{ revenueMonth.products }} €</p>
        </div>
        <div class="card admin-card">
            <p class="card-eyebrow">CLIENTS</p>
            <p class="kpi-value">{{ counters.clients }}</p>
            <p class="footer-text">{{ counters.debtors }} en dette · {{ counters.blocked }} bloqué(s)</p>
        </div>
        <div class="card admin-card">
            <p class="card-eyebrow">AUJOURD'HUI</p>
            <p class="kpi-value">{{ today.length }}</p>
            <p class="footer-text">rendez-vous au planning</p>
        </div>
    </div>

    <section class="card admin-card">
        <h2 class="card-title">Journée en cours</h2>
        <div class="service-list" v-if="today.length">
            <div v-for="a in today" :key="a.id">
                <div>
                    <p class="service-name">{{ hour(a.starts_at) }} — {{ a.user.name }}</p>
                    <p class="service-time">{{ a.service.name }} · {{ a.duration_min }} min</p>
                </div>
                <span class="pill pill--flush" :class="statusClass(a.status)">{{ statusLabel(a.status) }}</span>
            </div>
        </div>
        <p v-else class="empty">Aucun rendez-vous aujourd'hui.</p>
    </section>

    <section class="card admin-card">
        <div class="section-head">
            <h2 class="card-title">Demandes en attente</h2>
            <Link :href="route('admin.appointments.index', { status: 'pending' })" class="section-link">Tout voir</Link>
        </div>

        <div class="request" v-for="a in pending" :key="a.id">
            <div>
                <p class="service-name">{{ when(a.starts_at) }} — {{ a.user.name }}</p>
                <p class="service-time">
                    {{ a.service.name }}
                    <span v-if="a.user.debt_amount > 0" class="text-danger"> · dette {{ a.user.debt_amount }} €</span>
                </p>
            </div>
            <div class="request-actions">
                <button type="button" class="btn-primary" @click="confirm(a.id)">Confirmer</button>
                <button type="button" class="btn-danger" @click="refuse(a.id)">Refuser</button>
            </div>
        </div>

        <p v-if="!pending.length" class="empty">Aucune demande en attente.</p>
    </section>
</template>
