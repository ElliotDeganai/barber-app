<script>
import AdminLayout from '@/Layouts/AdminLayout.vue'
import { Link, router, useForm } from '@inertiajs/vue3'

export default {
    layout: AdminLayout,
    components: { Link },
    props: {
        clients: { type: Object, required: true },
        filters: { type: Object, default: () => ({}) },
    },

    data() {
        return {
            search: this.filters.search || '',
            debtFor: null,
            createForm: useForm({ name: '', email: '', phone: '' }),
            debtForm: useForm({ debt_amount: 0, debt_note: '' }),
        }
    },

    methods: {
        applySearch() {
            router.get(route('admin.clients.index'), { search: this.search }, { preserveState: true })
        },
        toggleFlag(flag) {
            const params = { ...this.filters }
            params[flag] = this.filters[flag] ? undefined : 1
            router.get(route('admin.clients.index'), params, { preserveState: true })
        },
        createClient() {
            this.createForm.post(route('admin.clients.store'), {
                preserveScroll: true,
                onSuccess: () => this.createForm.reset(),
            })
        },
        openDebt(client) {
            this.debtFor = client.id
            this.debtForm.debt_amount = client.debt_amount
            this.debtForm.debt_note = client.debt_note || ''
        },
        saveDebt() {
            this.debtForm.post(route('admin.clients.debt', this.debtFor), {
                preserveScroll: true,
                onSuccess: () => { this.debtFor = null },
            })
        },
        toggleBlock(id) {
            router.post(route('admin.clients.block', id), {}, { preserveScroll: true })
        },
    },
}
</script>

<template>
    <h1 class="admin-title">Clients</h1>
    <p class="admin-sub">Fidélité, dettes et blocages.</p>

    <section class="card admin-card">
        <h2 class="card-title">Créer un client</h2>
        <p class="footer-text">
            Pour un client qui ne passe pas par les réseaux sociaux : il recevra un lien de connexion.
        </p>
        <div class="exception-form">
            <input type="text" v-model="createForm.name" placeholder="Nom">
            <input type="email" v-model="createForm.email" placeholder="Email">
            <input type="text" v-model="createForm.phone" placeholder="Téléphone">
            <button type="button" class="btn-primary" :disabled="createForm.processing" @click="createClient">Créer</button>
        </div>
    </section>

    <div class="filter-row">
        <input type="text" v-model="search" placeholder="Rechercher un client" @keyup.enter="applySearch">
        <button type="button" class="chip" :class="{ 'is-active': filters.debt }" @click="toggleFlag('debt')">En dette</button>
        <button type="button" class="chip" :class="{ 'is-active': filters.blocked }" @click="toggleFlag('blocked')">Bloqués</button>
    </div>

    <div class="card admin-card" v-for="c in clients.data" :key="c.id">
        <div class="appointment-head">
            <div>
                <p class="status-value">{{ c.name }}</p>
                <p class="service-time">{{ c.email || c.phone }} · {{ c.visits }} visite(s)</p>
            </div>
            <span class="pill pill--flush" :style="{ color: c.tier.color }">{{ c.tier.label }}</span>
        </div>

        <p class="service-time text-danger" v-if="c.debt_amount > 0">
            Dette : {{ c.debt_amount }} €<span v-if="c.debt_note"> — {{ c.debt_note }}</span>
        </p>

        <div class="request-actions">
            <button type="button" class="btn-ghost" @click="openDebt(c)">Modifier la dette</button>
            <button type="button" :class="c.is_blocked ? 'btn-primary' : 'btn-danger'" @click="toggleBlock(c.id)">
                {{ c.is_blocked ? 'Débloquer' : 'Bloquer' }}
            </button>
        </div>

        <div class="counter-form" v-if="debtFor === c.id">
            <input type="number" step="0.5" min="0" v-model="debtForm.debt_amount">
            <input type="text" v-model="debtForm.debt_note" placeholder="Motif">
            <div class="request-actions">
                <button type="button" class="btn-primary" @click="saveDebt">Enregistrer</button>
                <button type="button" class="btn-ghost" @click="debtFor = null">Annuler</button>
            </div>
        </div>
    </div>

    <p v-if="!clients.data.length" class="empty">Aucun client pour ce filtre.</p>

    <div class="pagination" v-if="clients.links">
        <Link v-for="link in clients.links" :key="link.label" :href="link.url || ''"
              :class="{ 'is-active': link.active, 'is-disabled': !link.url }" v-html="link.label" />
    </div>
</template>
