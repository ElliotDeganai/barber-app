<script>
import AppLayout from '@/Layouts/AppLayout.vue'
import { Link, router } from '@inertiajs/vue3'
import { formatDateTimeShort } from '@/date'
import { statusLabel, statusClass } from '@/status'
import Icon from '@/Components/Icon.vue'

export default {
    layout: AppLayout,
    components: { Icon, Link },
    props: { appointments: { type: Object, required: true } },

    computed: {
        rows() {
            return this.appointments.data || []
        },
        upcoming() {
            return this.rows.filter((a) => ['pending', 'confirmed', 'counter_proposed', 'counter_accepted'].includes(a.status))
        },
        past() {
            return this.rows.filter((a) => !this.upcoming.includes(a))
        },
        isEmpty() {
            return this.rows.length === 0
        },
        canBook() {
            return this.$page.props.auth.permissions.book
        },
    },

    methods: {
        statusLabel,
        statusClass,
        when(iso) {
            return formatDateTimeShort(iso)
        },
        cancel(id) {
            if (confirm('Annuler ce rendez-vous ?')) {
                router.post(route('appointments.cancel', id), {}, { preserveScroll: true })
            }
        },
        accept(id) { router.post(route('proposals.accept', id), {}, { preserveScroll: true }) },
        refuse(id) { router.post(route('proposals.refuse', id), {}, { preserveScroll: true }) },
    },
}
</script>

<template>
    <h1 class="step-title">Mes rendez-vous</h1>
    <p class="step-sub">Historique et demandes en cours.</p>

    <section v-if="isEmpty" class="card admin-card empty-state">
        <Icon name="calendar-off" />
        <p class="empty-title">Aucun rendez-vous</p>
        <p class="empty-text" v-if="canBook">
            Vos demandes et votre historique apparaîtront ici une fois votre premier créneau réservé.
        </p>
        <p class="empty-text" v-else>
            Ce compte ne prend pas de rendez-vous. Les rendez-vous des clients se consultent depuis le back office.
        </p>
        <Link v-if="canBook" :href="route('booking.services')" class="btn-primary">Réserver un créneau</Link>
        <Link v-else :href="route('admin.appointments.index')" class="btn-primary">Ouvrir le back office</Link>
    </section>

    <h2 class="section-title" v-if="upcoming.length">À venir</h2>
    <div class="appointment-list">
        <article class="card admin-card" v-for="a in upcoming" :key="a.id">
            <div class="appointment-head">
                <div>
                    <p class="status-value">{{ when(a.starts_at) }}</p>
                    <p class="service-time">{{ a.service }} · {{ a.duration_min }} min · {{ a.total_due }} €</p>
                </div>
                <span class="pill pill--flush" :class="statusClass(a.status)">{{ statusLabel(a.status) }}</span>
            </div>

            <!-- §5 Contre-proposition : le client choisit ou refuse -->
            <div v-if="a.status === 'counter_proposed' && (a.proposals || []).length" class="proposals">
                <p class="field-label">Créneaux proposés par le barbier</p>
                <div class="proposal-actions">
                    <button v-for="p in a.proposals" :key="p.id" type="button" class="btn-ghost" @click="accept(p.id)">
                        {{ when(p.starts_at) }}
                    </button>
                </div>
                <button type="button" class="btn-danger" @click="refuse(a.id)">Aucun ne convient</button>
            </div>

            <div v-else-if="a.is_cancellable" class="proposal-actions">
                <button type="button" class="btn-danger" @click="cancel(a.id)">Annuler</button>
            </div>
        </article>
    </div>

    <h2 class="section-title" v-if="past.length">Historique</h2>
    <div class="appointment-list" v-if="past.length">
        <article class="card admin-card" v-for="a in past" :key="a.id">
            <div class="appointment-head">
                <div>
                    <p class="status-value">{{ when(a.starts_at) }}</p>
                    <p class="service-time">{{ a.service }} · {{ a.duration_min }} min · {{ a.total_due }} €</p>
                </div>
                <span class="pill pill--flush" :class="statusClass(a.status)">{{ statusLabel(a.status) }}</span>
            </div>
        </article>
    </div>

    <div class="pagination" v-if="appointments.links">
        <Link v-for="link in appointments.links" :key="link.label" :href="link.url || ''"
              :class="{ 'is-active': link.active, 'is-disabled': !link.url }" v-html="link.label" />
    </div>
</template>
