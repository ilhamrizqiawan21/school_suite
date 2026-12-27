<script setup lang="ts">
import Head from '@/components/PublicHead.vue';
import PortalPlaceHead from '@/components/PortalPlaceHead.vue';

/** Kerangka halaman layanan Vue tema portal. Isi `after` tetap tampil walau layanan ditutup. */
withDefaults(defineProps<{ title: string; tabs: Record<string, { href: string; current: boolean }>; closed?: string | null; mapView?: string }>(), { closed: null, mapView: '655 350 360 240' });
</script>

<template>
    <Head :title="title" />
    <main class="pt">
        <PortalPlaceHead :title="title" :tabs="tabs" :map-view="mapView" />
        <div v-if="closed" class="pt-section"><div class="pt-wrap"><p class="pt-lead">Layanan ini sedang ditutup.</p><p>{{ closed }}</p></div></div>
        <slot v-else />
        <slot name="after" />
    </main>
</template>
