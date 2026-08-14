<script>
import AppLayout from '@/Layouts/AppLayout.vue'
import { router } from '@inertiajs/vue3'
import { dayLabel, toServerDateTime } from '@/date'

export default {
    layout: AppLayout,

    props: {
        service: { type: Object, required: true },
        slots:   { type: Object, required: true },  // { '2026-08-12': ['10:00', ...] }
        from:    { type: String, required: true },
        quote:   { type: Object, required: true },
    },

    data() {
        return {
            selectedDay: null,
            selectedSlot: null,
        }
    },

    created() {
        this.selectedDay = this.days[0] || null
    },

    computed: {
        days() {
            return Object.keys(this.slots)
        },
        daySlots() {
            return this.selectedDay ? this.slots[this.selectedDay] : []
        },
        total() {
            return this.quote.total_due
        },
    },

    methods: {
        dayTab(iso) {
            return dayLabel(iso)
        },
        select(slot) {
            this.selectedSlot = slot
        },
        next() {
            if (!this.selectedSlot) return

            router.get(route('booking.confirm', this.service.slug), {
                starts_at: toServerDateTime(this.selectedDay, this.selectedSlot),
            })
        },
    },
}
</script>

<template>
    <p class="step-eyebrow">ÉTAPE 2 · CRÉNEAU</p>
    <h1 class="step-title">{{ service.name }}</h1>
    <p class="step-sub">{{ service.duration_min }} min · seuls les créneaux ouverts par le barbier apparaissent.</p>

    <div class="card day-picker">
        <button
            v-for="day in days"
            :key="day"
            type="button"
            class="day"
            :class="{ 'is-selected': day === selectedDay }"
            @click="selectedDay = day; selectedSlot = null"
        >
            <span class="day-weekday">{{ dayTab(day).weekday }}</span>
            <span class="day-number">{{ dayTab(day).number }}</span>
        </button>
    </div>

    <div class="slot-grid">
        <button
            v-for="slot in daySlots"
            :key="slot"
            type="button"
            class="slot"
            :class="{ 'is-selected': slot === selectedSlot }"
            @click="select(slot)"
        >{{ slot }}</button>
    </div>

    <p v-if="!daySlots.length" class="empty">Aucun créneau ouvert ce jour-là.</p>

    <div class="card recap">
        <div class="recap-row"><span>{{ service.name }}</span><span>{{ quote.service_price }} €</span></div>
        <div class="recap-row recap-row--debt" v-if="quote.debt > 0">
            <span>Dette en cours</span><span>{{ quote.debt }} €</span>
        </div>
        <div class="recap-total"><span>À régler au salon</span><strong>{{ total }} €</strong></div>
    </div>

    <button type="button" class="cta cta--center" :disabled="!selectedSlot" @click="next">
        Continuer
    </button>
</template>
