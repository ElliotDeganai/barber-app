<script>
import AdminLayout from '@/Layouts/AdminLayout.vue'
import { useForm } from '@inertiajs/vue3'
import Icon from '@/Components/Icon.vue'

/**
 * Contenu du site : un formulaire, un bouton.
 * Chaque champ porte son libellé et une phrase disant où il apparaît.
 */
export default {
    components: { Icon },
    layout: AdminLayout,

    props: {
        groups:     { type: Array, default: () => [] },
        legalPages: { type: Array, default: () => [] },
    },

    data() {
        return {
            form: useForm({ values: {}, images: {}, remove: {} }),
            previews: {},
        }
    },

    created() {
        this.groups.forEach((group) => {
            group.fields.forEach((field) => {
                if (field.type !== 'image') {
                    this.form.values[field.key] = field.value ?? ''
                }
            })
        })
    },

    computed: {
        hasChanges() {
            return this.form.isDirty || Object.keys(this.previews).length > 0
        },
    },

    methods: {
        // Vignette immédiate, avant même l'envoi
        pickImage(field, event) {
            const file = event.target.files[0]
            if (!file) return

            this.form.images[field.key] = file
            this.form.remove[field.key] = 0
            this.previews[field.key] = URL.createObjectURL(file)
        },

        removeImage(field) {
            if (!confirm('Supprimer cette image ?')) return

            this.form.remove[field.key] = 1
            this.form.images[field.key] = null
            delete this.previews[field.key]
        },

        imageSrc(field) {
            if (this.form.remove[field.key] === 1) return null

            return this.previews[field.key] || field.image_url
        },

        save() {
            this.form.post(route('admin.content.update'), {
                preserveScroll: true,
                forceFormData: true,   // requis dès qu'un fichier est joint
                onSuccess: () => { this.previews = {} },
            })
        },
    },
}
</script>

<template>
    <h1 class="admin-title">Contenu du site</h1>
    <p class="admin-sub">
        Modifiez ce que vous voulez, puis enregistrez en bas de page.
        Chaque champ indique où il apparaît sur le site.
    </p>

    <section class="card admin-card" v-for="group in groups" :key="group.key">
        <h2 class="card-title">{{ group.label }}</h2>
        <p class="cms-section-help" v-if="group.help">{{ group.help }}</p>

        <div class="cms-field" v-for="field in group.fields" :key="field.key">
            <label class="cms-label" :for="field.key">{{ field.label }}</label>
            <p class="cms-help" v-if="field.help">{{ field.help }}</p>

            <textarea
                v-if="field.type === 'textarea'"
                :id="field.key"
                rows="3"
                v-model="form.values[field.key]"
            />

            <div v-else-if="field.type === 'icon'" class="cms-icon-row">
                <span class="cms-icon-preview">
                    <Icon :name="form.values[field.key] || 'help'" />
                </span>
                <input :id="field.key" type="text" v-model="form.values[field.key]"
                       placeholder="calendar, award, scissors…">
                <a class="section-link" href="https://tabler.io/icons" target="_blank" rel="noopener">Catalogue</a>
            </div>

            <div v-else-if="field.type === 'image'" class="cms-image">
                <div class="cms-thumb" :class="{ 'is-empty': !imageSrc(field) }">
                    <img v-if="imageSrc(field)" :src="imageSrc(field)" :alt="field.label">
                    <span v-else class="cms-thumb-placeholder">
                        <Icon name="photo-off" /> Aucune image
                    </span>
                </div>
                <div class="cms-image-actions">
                    <label class="btn-ghost cms-file">
                        {{ imageSrc(field) ? 'Remplacer' : 'Choisir une image' }}
                        <input type="file" accept="image/*"
                               @change="pickImage(field, $event)">
                    </label>
                    <button v-if="imageSrc(field)" type="button" class="btn-danger" @click="removeImage(field)">
                        Supprimer
                    </button>
                </div>
            </div>

            <input
                v-else
                :id="field.key"
                :type="field.type === 'number' ? 'number' : 'text'"
                v-model="form.values[field.key]"
            >

            <p class="field-error" v-if="form.errors[`values.${field.key}`]">
                {{ form.errors[`values.${field.key}`] }}
            </p>
        </div>
    </section>

    <section class="card admin-card">
        <h2 class="card-title">Pages légales</h2>
        <p class="cms-section-help">
            Mentions légales, confidentialité, cookies et conditions d'annulation.
            Ces textes engagent le salon : faites-les relire avant la mise en ligne.
        </p>
        <ul class="exception-list">
            <li v-for="page in legalPages" :key="page.id">
                <div>
                    <p class="exception-label">{{ page.title }}</p>
                    <p class="exception-dates">/p/{{ page.slug }}</p>
                </div>
                <span class="cms-state" :class="{ 'is-empty': !page.is_published }">
                    {{ page.is_published ? 'En ligne' : 'Masquée' }}
                </span>
            </li>
        </ul>
    </section>

    <!-- Barre d'enregistrement : toujours visible, on ne cherche pas le bouton -->
    <div class="save-bar">
        <span class="cms-dirty" v-if="hasChanges">Modifications non enregistrées</span>
        <button type="button" class="btn-primary" :disabled="form.processing" @click="save">
            {{ form.processing ? 'Enregistrement…' : 'Enregistrer' }}
        </button>
    </div>
</template>
