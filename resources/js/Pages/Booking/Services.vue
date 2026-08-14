<script>
import AppLayout from '@/Layouts/AppLayout.vue'
import { Link } from '@inertiajs/vue3'

export default {
    layout: AppLayout,
    components: { Link },
    props: { services: { type: Array, default: () => [] } },
    methods: {
        price(v) { return `${Number(v).toFixed(0)} €` },
    },
}
</script>

<template>
    <p class="step-eyebrow">ÉTAPE 1 · PRESTATION</p>
    <h1 class="step-title">Choisissez votre prestation</h1>
    <p class="step-sub">La durée détermine les créneaux qui vous seront proposés.</p>

    <div class="services">
        <Link v-for="s in services" :key="s.id" :href="route('booking.slots', s.slug)" class="service">
            <div class="service-photo">
                <img v-if="s.photos && s.photos.length" :src="s.photos[0].url" :alt="s.photos[0].alt || s.name" loading="lazy" decoding="async">
            </div>
            <div class="service-body">
                <div>
                    <p class="service-name">{{ s.name }}</p>
                    <p class="service-time">{{ s.duration_min }} min</p>
                </div>
                <span class="service-price">{{ price(s.base_price) }}</span>
            </div>
        </Link>
    </div>

    <p v-if="!services.length" class="empty">Aucune prestation disponible pour le moment.</p>
</template>
