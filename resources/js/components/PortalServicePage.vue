<script setup lang="ts">
import Head from '@/components/PublicHead.vue';
import PortalPlaceHead from '@/components/PortalPlaceHead.vue';

/** Kerangka halaman layanan Vue tema portal. Isi `after` tetap tampil walau layanan ditutup. */
defineProps<{ title: string; tabs: Record<string, { href: string; current: boolean }>; closed?: string | null }>();
</script>

<template>
    <Head :title="title" />
    <main class="pt">
        <PortalPlaceHead :title="title" :tabs="tabs" map-view="655 350 360 240" />
        <div v-if="closed" class="pt-section"><div class="pt-wrap"><p class="pt-lead">Layanan ini sedang ditutup.</p><p>{{ closed }}</p></div></div>
        <slot v-else />
        <slot name="after" />
    </main>
</template>
