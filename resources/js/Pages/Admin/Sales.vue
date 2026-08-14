<script>
import AdminLayout from '@/Layouts/AdminLayout.vue'
import { Link, router, useForm } from '@inertiajs/vue3'
import { formatDate, todayInSalonTz } from '@/date'
import Icon from '@/Components/Icon.vue'

export default {
    layout: AdminLayout,
    components: { Icon, Link },
    props: {
        sales:    { type: Object, required: true },
        products: { type: Array,  default: () => [] },
        clients:  { type: Array,  default: () => [] },
        filters:  { type: Object, default: () => ({}) },
    },

    data() {
        return {
            form: useForm({
                product_id: '',
                user_id: '',
                quantity: 1,
                unit_price_ttc: '',
                sold_at: todayInSalonTz(),
            }),
        }
    },

    methods: {
        formatDate,
        save() {
            this.form.post(route('admin.sales.store'), {
                preserveScroll: true,
                onSuccess: () => this.form.reset('product_id', 'user_id', 'unit_price_ttc'),
            })
        },
        remove(id) {
            if (confirm('Supprimer cette vente ?')) {
                router.delete(route('admin.sales.destroy', id), { preserveScroll: true })
            }
        },
        // Pré-remplit le prix courant quand on choisit un produit
        onProduct() {
            const product = this.products.find((p) => p.id === Number(this.form.product_id))
            this.form.unit_price_ttc = product ? product.price : ''
        },
    },
}
</script>

<template>
    <h1 class="admin-title">Ventes au salon</h1>
    <p class="admin-sub">Saisie manuelle — aucune vente n'est encaissée en ligne.</p>

    <section class="card admin-card">
        <h2 class="card-title">Nouvelle vente</h2>
        <div class="exception-form">
            <select v-model="form.product_id" @change="onProduct">
                <option value="">Produit</option>
                <option v-for="p in products" :key="p.id" :value="p.id">{{ p.name }}</option>
            </select>
            <input type="number" min="1" max="99" v-model="form.quantity" placeholder="Qté">
            <input type="number" step="0.05" min="0" v-model="form.unit_price_ttc" placeholder="Prix TTC">
            <select v-model="form.user_id">
                <option value="">Client (optionnel)</option>
                <option v-for="c in clients" :key="c.id" :value="c.id">{{ c.name }}</option>
            </select>
            <input type="date" v-model="form.sold_at">
            <button type="button" class="btn-primary" :disabled="form.processing || !form.product_id" @click="save">
                Enregistrer
            </button>
        </div>
    </section>

    <div class="service-list" v-if="sales.data.length">
        <div v-for="s in sales.data" :key="s.id">
            <div>
                <p class="service-name">{{ s.product.name }} × {{ s.quantity }}</p>
                <p class="service-time">
                    {{ formatDate(s.sold_at) }}<span v-if="s.user"> · {{ s.user.name }}</span>
                    · HT {{ s.total_ht }} €
                </p>
            </div>
            <div class="request-actions">
                <span class="service-price">{{ s.total_ttc }} €</span>
                <button type="button" class="btn-icon" @click="remove(s.id)" aria-label="Supprimer">
                    <Icon name="trash" />
                </button>
            </div>
        </div>
    </div>

    <p v-else class="empty">Aucune vente enregistrée.</p>

    <div class="pagination" v-if="sales.links">
        <Link v-for="link in sales.links" :key="link.label" :href="link.url || ''"
              :class="{ 'is-active': link.active, 'is-disabled': !link.url }" v-html="link.label" />
    </div>
</template>
