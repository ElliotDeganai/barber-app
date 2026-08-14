<script>
import AdminLayout from '@/Layouts/AdminLayout.vue'
import { Link, router, useForm } from '@inertiajs/vue3'

export default {
    layout: AdminLayout,
    components: { Link },
    props: { service: { type: Object, default: null } },

    data() {
        return {
            form: useForm({
                name: this.service?.name || '',
                description: this.service?.description || '',
                base_price: this.service?.base_price || 35,
                duration_min: this.service?.duration_min || 30,
                is_active: this.service ? this.service.is_active : true,
                position: this.service?.position || 0,
                photos: [],
            }),
            // Vignettes des fichiers choisis, avant même l'envoi au serveur
            previews: [],
        }
    },

    beforeUnmount() {
        // Les URL d'objet occupent de la mémoire tant qu'on ne les libère pas
        this.previews.forEach((preview) => URL.revokeObjectURL(preview.url))
    },

    computed: {
        isEdit() { return !!this.service },
        existingPhotos() { return this.service?.photos || [] },
    },

    methods: {
        pickPhotos(event) {
            this.previews.forEach((preview) => URL.revokeObjectURL(preview.url))

            this.form.photos = Array.from(event.target.files)
            this.previews = this.form.photos.map((file) => ({
                name: file.name,
                url: URL.createObjectURL(file),
            }))
        },

        clearPhotos() {
            this.previews.forEach((preview) => URL.revokeObjectURL(preview.url))
            this.previews = []
            this.form.photos = []

            if (this.$refs.photoInput) this.$refs.photoInput.value = ''
        },

        removeExisting(photo) {
            if (confirm('Supprimer cette photo ?')) {
                router.delete(route('admin.services.photos.destroy', photo.id), { preserveScroll: true })
            }
        },

        submit() {
            const options = { forceFormData: true }

            this.isEdit
                // Laravel n'accepte pas PUT en multipart : on passe par POST + _method
                ? this.form.transform((d) => ({ ...d, _method: 'put' }))
                      .post(route('admin.services.update', this.service.id), options)
                : this.form.post(route('admin.services.store'), options)
        },
    },
}
</script>

<template>
    <h1 class="admin-title">{{ isEdit ? 'Modifier la prestation' : 'Nouvelle prestation' }}</h1>
    <p class="admin-sub">La durée est obligatoire : elle évite les chevauchements de rendez-vous.</p>

    <section class="card admin-card">
        <label class="field">
            <span class="field-label">Nom</span>
            <input type="text" v-model="form.name" :class="{ 'has-error': form.errors.name }">
        </label>
        <p v-if="form.errors.name" class="field-error">{{ form.errors.name }}</p>

        <label class="field">
            <span class="field-label">Description</span>
            <textarea rows="3" v-model="form.description"></textarea>
        </label>

        <div class="field-pair">
            <label class="field">
                <span class="field-label">Prix indicatif (€)</span>
                <input type="number" step="0.5" min="0" v-model="form.base_price">
            </label>
            <label class="field">
                <span class="field-label">Durée (minutes)</span>
                <input type="number" step="5" min="5" max="480" v-model="form.duration_min"
                       :class="{ 'has-error': form.errors.duration_min }">
            </label>
        </div>
        <p v-if="form.errors.duration_min" class="field-error">{{ form.errors.duration_min }}</p>

        <div class="field-pair">
            <label class="field">
                <span class="field-label">Ordre d'affichage</span>
                <input type="number" min="0" v-model="form.position">
            </label>
            <label class="checkbox">
                <input type="checkbox" v-model="form.is_active">
                <span>Prestation active</span>
            </label>
        </div>

        <div class="field">
            <span class="field-label">Photos d'exemple</span>
            <p class="cms-help">
                Montrées au client au moment de choisir sa prestation.
                Les images trop grandes sont redimensionnées automatiquement.
            </p>

            <!-- Photos déjà enregistrées -->
            <div class="photo-grid" v-if="existingPhotos.length">
                <figure v-for="photo in existingPhotos" :key="photo.id">
                    <img :src="photo.url" :alt="photo.alt || ''">
                    <button type="button" class="photo-remove" title="Supprimer" @click="removeExisting(photo)">
                        <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor"
                             stroke-width="2" stroke-linecap="round" aria-hidden="true">
                            <path d="M6 6l12 12M18 6L6 18" />
                        </svg>
                    </button>
                </figure>
            </div>

            <input ref="photoInput" type="file" multiple accept="image/*" @change="pickPhotos">

            <!-- Aperçu de la sélection en cours -->
            <template v-if="previews.length">
                <p class="cms-help photo-pending">
                    {{ previews.length }} photo(s) sélectionnée(s) — elles seront ajoutées à l'enregistrement.
                </p>
                <div class="photo-grid">
                    <figure v-for="preview in previews" :key="preview.name" class="is-new">
                        <img :src="preview.url" :alt="preview.name">
                    </figure>
                </div>
                <button type="button" class="btn-ghost btn--compact" @click="clearPhotos">Annuler la sélection</button>
            </template>
        </div>

        <div class="request-actions">
            <button type="button" class="btn-primary" :disabled="form.processing" @click="submit">
                {{ isEdit ? 'Enregistrer' : 'Créer' }}
            </button>
            <Link :href="route('admin.services.index')" class="btn-ghost">Retour</Link>
        </div>
    </section>
</template>
