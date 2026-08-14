<script>
import AdminLayout from '@/Layouts/AdminLayout.vue'
import { Link, router, useForm } from '@inertiajs/vue3'
import { formatDateTimeShort } from '@/date'
import { statusLabel, statusClass } from '@/status'

const STATUSES = [
    { value: '',                 label: 'Tous' },
    { value: 'pending',          label: 'En attente' },
    { value: 'confirmed',        label: 'Confirmés' },
    { value: 'counter_proposed', label: 'Contre-proposés' },
    { value: 'completed',        label: 'Réalisés' },
    { value: 'cancelled',        label: 'Annulés' },
]

export default {
    layout: AdminLayout,
    components: { Link },
    props: {
        appointments: { type: Object, required: true },
        calendar:     { type: Object, required: true },
        filters:      { type: Object, default: () => ({}) },
    },

    data() {
        return {
            statuses: STATUSES,
            status: this.filters.status || '',
            weekdays: ['LUN', 'MAR', 'MER', 'JEU', 'VEN', 'SAM', 'DIM'],
            counterFor: null,
            counterForm: useForm({ slots: ['', '', ''], note: '' }),
        }
    },

    computed: {
        // Cases vides avant le 1er du mois, pour aligner sur le bon jour de semaine
        leading() {
            return Array.from({ length: this.calendar.offset })
        },
        selectedDay() {
            return this.filters.date || null
        },
    },

    methods: {
        // Traduction des statuts, centralisée dans @/status
        statusLabel,
        statusClass,
        // Classe d'état d'une case : pilote la couleur de la jauge et du libellé
        dayClass(day) {
            return {
                'is-closed':   day.kind === 'closed',
                'is-vacation': day.kind === 'vacation',
                'is-special':  day.kind === 'special',
                'is-full':     day.is_full,
                'is-today':    day.is_today,
                'is-past':     day.is_past,
                'is-selected': this.selectedDay === day.date,
            }
        },
        dayLabel(day) {
            if (day.kind === 'vacation') return 'Congés'
            if (day.kind === 'closed') return 'Fermé'
            if (day.is_full) return 'Complet'

            const hours = Math.floor(day.remaining / 60)
            const mins = day.remaining % 60

            return hours ? `${hours} h ${mins ? mins : ''} libre`.trim() : `${mins} min libre`
        },
        goToMonth(month) {
            router.get(route('admin.appointments.index'), { month, status: this.status || undefined },
                { preserveState: false })
        },
        selectDay(day) {
            if (day.kind === 'closed' || day.kind === 'vacation') return

            router.get(route('admin.appointments.index'), {
                month: this.calendar.month,
                date: this.selectedDay === day.date ? undefined : day.date,
                status: this.status || undefined,
            }, { preserveState: false })
        },
        when(iso) {
            return formatDateTimeShort(iso)
        },
        filter(value) {
            this.status = value
            router.get(route('admin.appointments.index'), value ? { status: value } : {}, { preserveState: true })
        },
        confirm(id)  { router.post(route('admin.appointments.confirm', id), {}, { preserveScroll: true }) },
        refuse(id)   { router.post(route('admin.appointments.refuse', id), {}, { preserveScroll: true }) },
        complete(id) { router.post(route('admin.appointments.complete', id), {}, { preserveScroll: true }) },

        openCounter(id) {
            this.counterFor = id
            this.counterForm.reset()
        },
        sendCounter() {
            // On n'envoie que les créneaux réellement remplis (1 à 3)
            const slots = this.counterForm.slots.filter(Boolean)
            this.counterForm
                .transform((data) => ({ ...data, slots }))
                .post(route('admin.appointments.counter', this.counterFor), {
                    preserveScroll: true,
                    onSuccess: () => { this.counterFor = null },
                })
        },
    },
}
</script>

<template>
    <h1 class="admin-title">Rendez-vous</h1>
    <p class="admin-sub">Confirmez, refusez ou proposez un autre créneau.</p>

    <!-- Calendrier du mois : taux d'occupation par jour, clic pour filtrer la liste -->
    <section class="card admin-card calendar">
        <div class="calendar-head">
            <div>
                <p class="card-title">{{ calendar.label }}</p>
                <p class="footer-text">
                    {{ calendar.totals.appointments }} rendez-vous ·
                    {{ calendar.totals.full_days }} jour(s) complet(s)
                    <span v-if="calendar.totals.pending"> · {{ calendar.totals.pending }} en attente</span>
                </p>
            </div>
            <div class="calendar-nav">
                <button type="button" class="btn-ghost btn--compact" @click="goToMonth(calendar.prev)" aria-label="Mois précédent">‹</button>
                <button type="button" class="btn-ghost btn--compact" @click="goToMonth(calendar.next)" aria-label="Mois suivant">›</button>
            </div>
        </div>

        <div class="calendar-grid">
            <span v-for="label in weekdays" :key="label" class="calendar-weekday">{{ label }}</span>

            <span v-for="(_, i) in leading" :key="`lead-${i}`"></span>

            <button
                v-for="day in calendar.days"
                :key="day.date"
                type="button"
                class="calendar-day"
                :class="dayClass(day)"
                :disabled="day.kind === 'closed' || day.kind === 'vacation'"
                @click="selectDay(day)"
            >
                <span class="calendar-number">{{ day.day }}</span>

                <span class="calendar-bar" v-if="day.open_min > 0">
                    <span :style="{ width: `${day.rate}%` }"></span>
                </span>

                <span class="calendar-note">{{ dayLabel(day) }}</span>
                <span class="calendar-badge" v-if="day.pending">{{ day.pending }}</span>
            </button>
        </div>

        <div class="legend calendar-legend">
            <span><i class="dot dot--services"></i>Créneaux libres</span>
            <span><i class="dot dot--full"></i>Complet</span>
            <span><i class="dot dot--vacation"></i>Congés</span>
            <span><i class="dot dot--pending"></i>Demande en attente</span>
        </div>
    </section>

    <p class="admin-sub" v-if="selectedDay">
        Liste filtrée sur le {{ selectedDay }} —
        <a href="#" class="section-link" @click.prevent="selectDay({ date: selectedDay, kind: 'open' })">tout afficher</a>
    </p>

    <div class="filter-row">
        <button v-for="s in statuses" :key="s.value" type="button" class="chip"
                :class="{ 'is-active': status === s.value }" @click="filter(s.value)">{{ s.label }}</button>
    </div>

    <div class="card admin-card" v-for="a in appointments.data" :key="a.id">
        <div class="appointment-head">
            <div>
                <p class="status-value">{{ when(a.starts_at) }}</p>
                <p class="service-time">
                    {{ a.user.name }} · {{ a.service.name }} · {{ a.duration_min }} min · {{ a.total_due }} €
                </p>
                <p class="service-time text-danger" v-if="a.user.debt_amount > 0">
                    Dette en cours : {{ a.user.debt_amount }} €
                </p>
            </div>
            <span class="pill pill--flush" :class="statusClass(a.status)">{{ statusLabel(a.status) }}</span>
        </div>

        <p class="footer-text" v-if="a.client_comment">« {{ a.client_comment }} »</p>

        <div class="request-actions">
            <button v-if="a.status === 'pending'" type="button" class="btn-primary" @click="confirm(a.id)">Confirmer</button>
            <button v-if="a.status === 'pending'" type="button" class="btn-ghost" @click="openCounter(a.id)">Proposer un autre créneau</button>
            <button v-if="a.status === 'pending'" type="button" class="btn-danger" @click="refuse(a.id)">Refuser</button>
            <button v-if="['confirmed', 'counter_accepted'].includes(a.status)" type="button" class="btn-primary" @click="complete(a.id)">
                Marquer réalisé
            </button>
        </div>

        <!-- §5 — de 1 à 3 créneaux alternatifs -->
        <div class="counter-form" v-if="counterFor === a.id">
            <p class="field-label">Proposez jusqu'à trois créneaux</p>
            <input v-for="(slot, i) in counterForm.slots" :key="i" type="datetime-local" v-model="counterForm.slots[i]">
            <input type="text" v-model="counterForm.note" placeholder="Message (optionnel)">
            <div class="request-actions">
                <button type="button" class="btn-primary" :disabled="counterForm.processing" @click="sendCounter">Envoyer</button>
                <button type="button" class="btn-ghost" @click="counterFor = null">Annuler</button>
            </div>
        </div>
    </div>

    <p v-if="!appointments.data.length" class="empty">Aucun rendez-vous pour ce filtre.</p>

    <div class="pagination" v-if="appointments.links">
        <Link v-for="link in appointments.links" :key="link.label" :href="link.url || ''"
              :class="{ 'is-active': link.active, 'is-disabled': !link.url }" v-html="link.label" />
    </div>
</template>
