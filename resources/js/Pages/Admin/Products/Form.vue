<script>
import AdminLayout from '@/Layouts/AdminLayout.vue'
import { Link, useForm } from '@inertiajs/vue3'

export default {
    layout: AdminLayout,
    components: { Link },
    props: { product: { type: Object, default: null } },

    data() {
        return {
            form: useForm({
                name: this.product?.name || '',
                description: this.product?.description || '',
                price: this.product?.price || 0,
                vat_rate: this.product?.vat_rate || 20,
                is_published: this.product ? this.product.is_published : true,
                position: this.product?.position || 0,
                photo: null,
            }),
        }
    },

    computed: {
        isEdit() { return !!this.product },
        priceHt() {
            const ttc = Number(this.form.price) || 0
            return (ttc / (1 + Number(this.form.vat_rate) / 100)).toFixed(2)
        },
    },

    methods: {
        submit() {
            const options = { forceFormData: true }

            this.isEdit
                ? this.form.transform((d) => ({ ...d, _method: 'put' }))
                      .post(route('admin.products.update', this.product.id), options)
                : this.form.post(route('admin.products.store'), options)
        },
    },
}
</script>

<template>
    <h1 class="admin-title">{{ isEdit ? 'Modifier le produit' : 'Nouveau produit' }}</h1>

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
                <span class="field-label">Prix TTC (€)</span>
                <input type="number" step="0.05" min="0" v-model="form.price">
            </label>
            <label class="field">
                <span class="field-label">TVA (%)</span>
                <input type="number" step="0.1" min="0" max="100" v-model="form.vat_rate">
            </label>
        </div>
        <p class="footer-text">Soit {{ priceHt }} € HT.</p>

        <label class="field">
            <span class="field-label">Photo</span>
            <input type="file" accept="image/*" @change="form.photo = $event.target.files[0]">
        </label>

        <label class="checkbox">
            <input type="checkbox" v-model="form.is_published">
            <span>Visible sur le site</span>
        </label>

        <div class="request-actions">
            <button type="button" class="btn-primary" :disabled="form.processing" @click="submit">
                {{ isEdit ? 'Enregistrer' : 'Créer' }}
            </button>
            <Link :href="route('admin.products.index')" class="btn-ghost">Retour</Link>
        </div>
    </section>
</template>
