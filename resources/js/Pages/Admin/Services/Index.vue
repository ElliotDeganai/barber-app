<script>
import AdminLayout from '@/Layouts/AdminLayout.vue'
import { Link, router } from '@inertiajs/vue3'
import Icon from '@/Components/Icon.vue'

export default {
    layout: AdminLayout,
    components: { Icon, Link },
    props: { services: { type: Array, default: () => [] } },

    methods: {
        remove(id) {
            if (confirm('Supprimer cette prestation ?')) {
                router.delete(route('admin.services.destroy', id), { preserveScroll: true })
            }
        },
    },
}
</script>

<template>
    <div class="section-head">
        <h1 class="admin-title">Prestations</h1>
        <Link :href="route('admin.services.create')" class="btn-primary">Nouvelle prestation</Link>
    </div>
    <p class="admin-sub">La durée pilote le calcul des créneaux disponibles.</p>

    <div class="card admin-card" v-for="s in services" :key="s.id">
        <div class="appointment-head">
            <div>
                <p class="status-value">{{ s.name }}</p>
                <p class="service-time">
                    {{ s.duration_min }} min · {{ s.base_price }} €
                    <span v-if="!s.is_active"> · inactive</span>
                </p>
            </div>
            <div class="request-actions">
                <Link :href="route('admin.services.edit', s.id)" class="btn-ghost">Modifier</Link>
                <button type="button" class="btn-icon" @click="remove(s.id)" aria-label="Supprimer">
                    <Icon name="trash" />
                </button>
            </div>
        </div>

        <div class="thumb-row" v-if="s.photos && s.photos.length">
            <img v-for="photo in s.photos" :key="photo.id" :src="photo.url" :alt="photo.alt || s.name">
        </div>
    </div>

    <p v-if="!services.length" class="empty">Aucune prestation. Créez-en une pour ouvrir la réservation.</p>
</template>
