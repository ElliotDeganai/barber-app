<script>
import AppLayout from '@/Layouts/AppLayout.vue'
import { useForm } from '@inertiajs/vue3'
import { formatDateTimeLong } from '@/date'

export default {
    layout: AppLayout,

    props: {
        service:  { type: Object, required: true },
        startsAt: { type: String, required: true },
        quote:    { type: Object, required: true },
        terms:    { type: Object, required: true },
    },

    data() {
        return {
            showTermsModal: false,
            form: useForm({
                starts_at: this.startsAt,
                comment: '',
                terms_accepted: false,
            }),
        }
    },

    computed: {
        readableDate() {
            return formatDateTimeLong(this.startsAt)
        },
    },

    methods: {
        // §4 — pop-up OBLIGATOIRE avant l'envoi de la demande
        openTerms() {
            this.showTermsModal = true
        },
        submit() {
            this.form.terms_accepted = true
            this.form.post(route('booking.store', this.service.slug), {
                onFinish: () => { this.showTermsModal = false },
            })
        },
    },
}
</script>

<template>
    <p class="step-eyebrow">ÉTAPE 3 · CONFIRMATION</p>
    <h1 class="step-title">{{ service.name }}</h1>
    <p class="step-sub">{{ readableDate }} · {{ service.duration_min }} min</p>

    <div class="card recap">
        <div class="recap-row"><span>Prestation</span><span>{{ quote.service_price }} €</span></div>
        <div class="recap-row recap-row--debt" v-if="quote.debt > 0">
            <span>Dette en cours</span><span>{{ quote.debt }} €</span>
        </div>
        <div class="recap-total"><span>À régler au salon</span><strong>{{ quote.total_due }} €</strong></div>
    </div>

    <label class="field">
        <span class="field-label">Commentaire (optionnel)</span>
        <textarea v-model="form.comment" rows="3" maxlength="1000" />
    </label>

    <button type="button" class="cta cta--center" @click="openTerms">Valider mon RDV</button>

    <!-- Pop-up conditions : validation sous X h, annulation jusqu'à Y h avant -->
    <div v-if="showTermsModal" class="modal" role="dialog" aria-modal="true" aria-labelledby="terms-title">
        <div class="modal-panel">
            <h2 id="terms-title" class="modal-title">Avant de valider</h2>
            <p class="modal-text">
                Votre demande sera en attente, réponse sous {{ terms.response_hours }} h.
            </p>
            <p class="modal-text">
                Annulation possible jusqu'à {{ terms.cancellation_hours }} h avant le rendez-vous.
            </p>

            <div class="modal-actions">
                <button type="button" class="btn-ghost" @click="showTermsModal = false">Retour</button>
                <button type="button" class="btn-primary btn--pill" :disabled="form.processing" @click="submit">
                    Continuer
                </button>
            </div>
        </div>
    </div>
</template>
