<script>
import AdminLayout from '@/Layouts/AdminLayout.vue'
import { Link, router } from '@inertiajs/vue3'
import Icon from '@/Components/Icon.vue'

export default {
    layout: AdminLayout,
    components: { Icon, Link },
    props: { products: { type: Array, default: () => [] } },

    methods: {
        remove(id) {
            if (confirm('Supprimer ce produit ?')) {
                router.delete(route('admin.products.destroy', id), { preserveScroll: true })
            }
        },
    },
}
</script>

<template>
    <div class="section-head">
        <h1 class="admin-title">Produits</h1>
        <Link :href="route('admin.products.create')" class="btn-primary">Nouveau produit</Link>
    </div>
    <p class="admin-sub">Vitrine seule — la vente se saisit dans l'écran Ventes.</p>

    <div class="products">
        <article class="product" v-for="p in products" :key="p.id">
            <div class="product-photo">
                <img v-if="p.photo" :src="p.photo" :alt="p.name">
            </div>
            <div class="product-body">
                <p class="product-name">{{ p.name }}</p>
                <p class="product-price">{{ p.price }} € · {{ p.sales_count }} vente(s)</p>
                <p class="product-price" v-if="!p.is_published">Non publié</p>
                <div class="request-actions">
                    <Link :href="route('admin.products.edit', p.id)" class="btn-ghost btn--compact">Modifier</Link>
                    <button type="button" class="btn-icon" @click="remove(p.id)" aria-label="Supprimer">
                        <Icon name="trash" />
                    </button>
                </div>
            </div>
        </article>
    </div>

    <p v-if="!products.length" class="empty">Aucun produit.</p>
</template>
