<script>
import AdminLayout from '@/Layouts/AdminLayout.vue'
import { router, useForm } from '@inertiajs/vue3'

/**
 * Galerie du salon. Les photos publiées alimentent la page d'accueil et la
 * page Galerie publique. Téléversement multiple, avec aperçu avant envoi.
 */
export default {
    layout: AdminLayout,

    props: {
        items:    { type: Array, default: () => [] },
        services: { type: Array, default: () => [] },
    },

    data() {
        return {
            form: useForm({ images: [], service_id: '', alt: '' }),
            previews: [],
            editing: null,
            editForm: useForm({ alt: '', service_id: '', is_published: true }),
        }
    },

    computed: {
        publishedCount() {
            return this.items.filter((item) => item.is_published).length
        },
    },

    methods: {
        // Vignettes locales avant l'envoi : on voit ce qu'on s'apprête à publier
        pickFiles(event) {
            this.form.images = Array.from(event.target.files)
            this.previews = this.form.images.map((file) => ({
                name: file.name,
                url: URL.createObjectURL(file),
            }))
        },

        upload() {
            this.form.post(route('admin.gallery.store'), {
                preserveScroll: true,
                forceFormData: true,
                onSuccess: () => {
                    this.form.reset()
                    this.previews = []
                    if (this.$refs.fileInput) this.$refs.fileInput.value = ''
                },
            })
        },

        edit(item) {
            this.editing = item.id
            this.editForm.alt = item.alt || ''
            this.editForm.service_id = item.service_id || ''
            this.editForm.is_published = item.is_published
        },

        saveEdit(item) {
            this.editForm.post(route('admin.gallery.update', item.id), {
                preserveScroll: true,
                onSuccess: () => { this.editing = null },
            })
        },

        togglePublish(item) {
            router.post(route('admin.gallery.update', item.id), {
                alt: item.alt || '',
                service_id: item.service_id || '',
                is_published: !item.is_published,
            }, { preserveScroll: true })
        },

        remove(item) {
            if (confirm('Supprimer définitivement cette photo ?')) {
                router.delete(route('admin.gallery.destroy', item.id), { preserveScroll: true })
            }
        },

        serviceName(item) {
            return this.services.find((s) => s.id === item.service_id)?.name
        },
    },
}
</script>

<template>
    <h1 class="admin-title">Galerie</h1>
    <p class="admin-sub">
        Les photos publiées apparaissent sur la page d'accueil et sur la page Galerie du site.
        <template v-if="items.length">{{ publishedCount }} publiée(s) sur {{ items.length }}.</template>
    </p>

    <section class="card admin-card">
        <h2 class="card-title">Ajouter des photos</h2>

        <div class="cms-field">
            <label class="cms-label" for="gallery-files">Fichiers</label>
            <p class="cms-help">
                Sélection multiple possible. Les images trop grandes sont redimensionnées automatiquement.
            </p>
            <input id="gallery-files" ref="fileInput" type="file" multiple accept="image/*" @change="pickFiles">
        </div>

        <div class="upload-previews" v-if="previews.length">
            <figure v-for="preview in previews" :key="preview.name">
                <img :src="preview.url" :alt="preview.name">
            </figure>
        </div>

        <div class="cms-field">
            <label class="cms-label" for="gallery-service">Prestation associée</label>
            <p class="cms-help">Facultatif. Permet de filtrer la galerie publique par prestation.</p>
            <select id="gallery-service" v-model="form.service_id">
                <option value="">Aucune</option>
                <option v-for="s in services" :key="s.id" :value="s.id">{{ s.name }}</option>
            </select>
        </div>

        <div class="cms-field">
            <label class="cms-label" for="gallery-alt">Description</label>
            <p class="cms-help">Décrit la photo pour les personnes qui ne la voient pas. Ex : « Dégradé à la tondeuse ».</p>
            <input id="gallery-alt" type="text" v-model="form.alt">
        </div>

        <div class="cms-actions">
            <button type="button" class="btn-primary" :disabled="form.processing || !form.images.length" @click="upload">
                {{ form.processing ? 'Envoi…' : `Téléverser ${form.images.length || ''}` }}
            </button>
            <span class="cms-dirty" v-if="form.progress">{{ form.progress.percentage }} %</span>
        </div>
    </section>

    <section class="card admin-card" v-if="items.length">
        <h2 class="card-title">Photos publiées</h2>

        <div class="admin-gallery">
            <figure v-for="item in items" :key="item.id" :class="{ 'is-hidden': !item.is_published }">
                <img :src="item.url" :alt="item.alt || ''">

                <figcaption>
                    <span class="admin-gallery-tag" v-if="serviceName(item)">{{ serviceName(item) }}</span>
                    <span class="admin-gallery-alt">{{ item.alt || 'Sans description' }}</span>
                </figcaption>

                <div class="admin-gallery-tools">
                    <button type="button" class="btn-icon" :title="item.is_published ? 'Masquer' : 'Publier'"
                            @click="togglePublish(item)">
                        <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor"
                             stroke-width="1.8" aria-hidden="true">
                            <path v-if="item.is_published" d="M2 12s4-6 10-6 10 6 10 6-4 6-10 6-10-6-10-6z" />
                            <circle v-if="item.is_published" cx="12" cy="12" r="2.6" />
                            <path v-else d="M4 4l16 16M9.5 9.6A2.6 2.6 0 0012 14.6M6 6.6C3.6 8.3 2 12 2 12s4 6 10 6c1.6 0 3-.4 4.2-1M12 6c6 0 10 6 10 6s-.8 1.2-2.2 2.5" />
                        </svg>
                    </button>
                    <button type="button" class="btn-icon" title="Modifier" @click="edit(item)">
                        <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor"
                             stroke-width="1.8" stroke-linejoin="round" aria-hidden="true">
                            <path d="M4 20h4l10-10-4-4L4 16z" /><path d="M13.5 6.5l4 4" />
                        </svg>
                    </button>
                    <button type="button" class="btn-icon" title="Supprimer" @click="remove(item)">
                        <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor"
                             stroke-width="1.8" stroke-linecap="round" aria-hidden="true">
                            <path d="M4 7h16M9 7V5h6v2M6 7l1 13h10l1-13" />
                        </svg>
                    </button>
                </div>

                <div class="admin-gallery-edit" v-if="editing === item.id">
                    <input type="text" v-model="editForm.alt" placeholder="Description">
                    <select v-model="editForm.service_id">
                        <option value="">Aucune prestation</option>
                        <option v-for="s in services" :key="s.id" :value="s.id">{{ s.name }}</option>
                    </select>
                    <div class="cms-actions">
                        <button type="button" class="btn-primary" @click="saveEdit(item)">Enregistrer</button>
                        <button type="button" class="btn-ghost" @click="editing = null">Annuler</button>
                    </div>
                </div>
            </figure>
        </div>
    </section>

    <section class="card admin-card empty-state" v-else>
        <svg viewBox="0 0 40 40" width="30" height="30" fill="none" stroke="currentColor"
             stroke-width="2" stroke-linejoin="round" aria-hidden="true">
            <path d="M6 30l9-11 7 7 6-6 6 10z" /><rect x="4" y="8" width="32" height="24" rx="2" />
        </svg>
        <p class="empty-title">Aucune photo</p>
        <p class="empty-text">
            Ajoutez les réalisations du salon : elles apparaîtront sur la page d'accueil
            et sur la page Galerie du site public.
        </p>
    </section>
</template>
