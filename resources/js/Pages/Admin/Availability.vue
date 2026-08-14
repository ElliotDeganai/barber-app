<script>
import AdminLayout from '@/Layouts/AdminLayout.vue'
import { useForm } from '@inertiajs/vue3'
import { formatDate } from '@/date'
import Icon from '@/Components/Icon.vue'

const WEEKDAYS = ['Dimanche', 'Lundi', 'Mardi', 'Mercredi', 'Jeudi', 'Vendredi', 'Samedi']

export default {
    components: { Icon },
    layout: AdminLayout,

    props: {
        weekly:     { type: Array, default: () => [] },
        breaks:     { type: Array, default: () => [] },
        exceptions: { type: Array, default: () => [] },
    },

    data() {
        return {
            labels: WEEKDAYS,

            weeklyForm: useForm({
                weekly: WEEKDAYS.map((_, i) => {
                    const found = this.weekly.find((w) => w.weekday === i)
                    return {
                        weekday: i,
                        start_time: found ? found.start_time.slice(0, 5) : '10:00',
                        end_time: found ? found.end_time.slice(0, 5) : '19:00',
                        is_open: !!found?.is_open,
                    }
                }),
            }),

            exceptionForm: useForm({
                type: 'closed',
                start_date: '',
                end_date: '',
                start_time: '',
                end_time: '',
                label: '',
            }),
        }
    },

    methods: {
        formatDate,
        saveWeekly() {
            this.weeklyForm.post(route('admin.availability.weekly'), { preserveScroll: true })
        },
        addException() {
            this.exceptionForm.post(route('admin.availability.exceptions.store'), {
                preserveScroll: true,
                onSuccess: () => this.exceptionForm.reset(),
            })
        },
        removeException(id) {
            this.$inertia.delete(route('admin.availability.exceptions.destroy', id), { preserveScroll: true })
        },
    },
}
</script>

<template>
    <h1 class="admin-title">Disponibilités</h1>
    <p class="admin-sub">Le calendrier client ne propose que ce que vous ouvrez ici.</p>

    <section class="card admin-card">
        <h2 class="card-title">Horaires hebdomadaires</h2>

        <div class="weekly-row" v-for="(row, i) in weeklyForm.weekly" :key="i">
            <label class="weekly-day">
                <input type="checkbox" v-model="row.is_open">
                <span>{{ labels[i] }}</span>
            </label>
            <input type="time" v-model="row.start_time" :disabled="!row.is_open">
            <span class="dash">–</span>
            <input type="time" v-model="row.end_time" :disabled="!row.is_open">
        </div>

        <button type="button" class="btn-primary" :disabled="weeklyForm.processing" @click="saveWeekly">
            Enregistrer les horaires
        </button>
    </section>

    <section class="card admin-card">
        <h2 class="card-title">Exceptions</h2>

        <ul class="exception-list">
            <li v-for="e in exceptions" :key="e.id" :class="e.type === 'closed' ? 'is-closed' : 'is-open'">
                <div>
                    <p class="exception-label">{{ e.label || (e.type === 'closed' ? 'Fermeture' : 'Ouverture spéciale') }}</p>
                    <p class="exception-dates">
                        {{ formatDate(e.start_date) }} → {{ formatDate(e.end_date) }}
                        <template v-if="e.start_time"> · {{ e.start_time.slice(0,5) }}–{{ e.end_time.slice(0,5) }}</template>
                    </p>
                </div>
                <button type="button" class="btn-icon" @click="removeException(e.id)" aria-label="Supprimer">
                    <Icon name="trash" />
                </button>
            </li>
        </ul>

        <div class="exception-form">
            <select v-model="exceptionForm.type">
                <option value="closed">Fermeture (congés)</option>
                <option value="open">Ouverture spéciale</option>
            </select>
            <input type="date" v-model="exceptionForm.start_date">
            <input type="date" v-model="exceptionForm.end_date">
            <template v-if="exceptionForm.type === 'open'">
                <input type="time" v-model="exceptionForm.start_time">
                <input type="time" v-model="exceptionForm.end_time">
            </template>
            <input type="text" v-model="exceptionForm.label" placeholder="Libellé">
            <button type="button" class="btn-primary" @click="addException">Ajouter</button>
        </div>
    </section>
</template>
