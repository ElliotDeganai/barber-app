<script>
import AppLayout from '@/Layouts/AppLayout.vue'

/** Pages légales : mentions, confidentialité, cookies, annulation. */
export default {
    layout: AppLayout,
    props: { page: { type: Object, required: true } },

    computed: {
        // Rendu minimal du markdown stocké : titres de niveau 2 et paragraphes.
        blocks() {
            return (this.page.body || '').split(/\n{2,}/).map((chunk) => ({
                heading: chunk.startsWith('## '),
                text: chunk.replace(/^## /, ''),
            }))
        },
    },
}
</script>

<template>
    <h1 class="step-title">{{ page.title }}</h1>

    <div class="prose">
        <template v-for="(block, i) in blocks" :key="i">
            <h2 v-if="block.heading" class="card-title">{{ block.text }}</h2>
            <p v-else class="footer-text">{{ block.text }}</p>
        </template>
    </div>
</template>
