<script>
import AdminLayout from '@/Layouts/AdminLayout.vue'
import ReviewAvatar from '@/Components/ReviewAvatar.vue'
import { router, useForm } from '@inertiajs/vue3'
import Icon from '@/Components/Icon.vue'

/**
 * Avis clients affichés sur la page d'accueil.
 * Saisie manuelle : le barbier choisit ce qu'il met en avant.
 */
export default {
    layout: AdminLayout,
    components: { Icon, ReviewAvatar },

    props: {
        testimonials: { type: Array, default: () => [] },
    },

    data() {
        return {
            editing: null,
            form: useForm({
                author: '', role: '', quote: '',
                rating: 5, avatar_seed: 1, is_published: true,
            }),
        }
    },

    methods: {
        edit(testimonial) {
            this.editing = testimonial.id
            this.form.author = testimonial.author
            this.form.role = testimonial.role || ''
            this.form.quote = testimonial.quote
            this.form.rating = testimonial.rating
            this.form.avatar_seed = testimonial.avatar_seed
            this.form.is_published = testimonial.is_published
        },

        cancel() {
            this.editing = null
            this.form.reset()
        },

        save() {
            const url = this.editing
                ? route('admin.testimonials.update', this.editing)
                : route('admin.testimonials.store')

            this.form.post(url, {
                preserveScroll: true,
                onSuccess: () => this.cancel(),
            })
        },

        destroy(testimonial) {
            if (confirm(`Supprimer l'avis de ${testimonial.author} ?`)) {
                router.delete(route('admin.testimonials.destroy', testimonial.id), { preserveScroll: true })
            }
        },
    },
}
</script>

<template>
    <h1 class="admin-title">Avis clients</h1>
    <p class="admin-sub">Ces avis s'affichent sur la page d'accueil. Vous choisissez lesquels publier.</p>

    <section class="card admin-card">
        <h2 class="card-title">{{ editing ? 'Modifier l\'avis' : 'Ajouter un avis' }}</h2>

        <div class="cms-field">
            <label class="cms-label" for="author">Nom affiché</label>
            <p class="cms-help">Prénom et initiale suffisent. Ex : « Karim B. ».</p>
            <input id="author" type="text" v-model="form.author">
        </div>

        <div class="cms-field">
            <label class="cms-label" for="role">Précision</label>
            <p class="cms-help">Facultatif. Ex : « Client depuis 3 ans ».</p>
            <input id="role" type="text" v-model="form.role">
        </div>

        <div class="cms-field">
            <label class="cms-label" for="quote">Avis</label>
            <p class="cms-help">Deux ou trois lignes maximum : au-delà, personne ne lit.</p>
            <textarea id="quote" rows="3" v-model="form.quote" />
        </div>

        <div class="cms-field">
            <label class="cms-label" for="rating">Note</label>
            <select id="rating" v-model.number="form.rating">
                <option v-for="n in 5" :key="n" :value="n">{{ n }} étoile{{ n > 1 ? 's' : '' }}</option>
            </select>
        </div>

        <div class="cms-field">
            <label class="cms-label">Avatar</label>
            <p class="cms-help">Six illustrations au choix, dessinées pour le site. Aucune photo à fournir.</p>
            <div class="avatar-picker">
                <button
                    v-for="n in 6"
                    :key="n"
                    type="button"
                    class="avatar-option"
                    :class="{ 'is-selected': form.avatar_seed === n }"
                    @click="form.avatar_seed = n"
                >
                    <ReviewAvatar :seed="n" />
                </button>
            </div>
        </div>

        <div class="cms-field">
            <label class="cms-label">
                <input type="checkbox" v-model="form.is_published"> Publié sur le site
            </label>
        </div>

        <div class="cms-actions">
            <button type="button" class="btn-primary" :disabled="form.processing || !form.author || !form.quote" @click="save">
                {{ editing ? 'Enregistrer' : 'Ajouter' }}
            </button>
            <button v-if="editing" type="button" class="btn-ghost" @click="cancel">Annuler</button>
        </div>
    </section>

    <section class="card admin-card" v-if="testimonials.length">
        <h2 class="card-title">Avis enregistrés</h2>

        <ul class="exception-list">
            <li v-for="t in testimonials" :key="t.id">
                <div class="review-row">
                    <ReviewAvatar :seed="t.avatar_seed" />
                    <div>
                        <p class="exception-label">{{ t.author }} · {{ t.rating }}/5</p>
                        <p class="exception-dates">{{ t.quote }}</p>
                    </div>
                </div>
                <div class="cms-field-tools">
                    <span class="cms-state" :class="{ 'is-empty': !t.is_published }">
                        {{ t.is_published ? 'Publié' : 'Masqué' }}
                    </span>
                    <button type="button" class="btn-icon" title="Modifier" @click="edit(t)">
                        <Icon name="pencil" />
                    </button>
                    <button type="button" class="btn-icon" title="Supprimer" @click="destroy(t)">
                        <Icon name="trash" />
                    </button>
                </div>
            </li>
        </ul>
    </section>
</template>
