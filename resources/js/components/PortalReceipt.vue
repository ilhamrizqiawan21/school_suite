<script setup lang="ts">
import { onMounted, ref } from 'vue';
import { appUrl } from '@/lib/appUrl';

/** Tanda terima setelah pengajuan. PIN hanya ditampilkan sekali oleh server. */
withDefaults(defineProps<{ title: string; ticket?: string | null; pin?: string | null; again: string; againLabel: string; ticketLabel?: string; track?: string; trackLabel?: string }>(), {
    ticket: null, pin: null, ticketLabel: 'Nomor pengajuan', track: '/lacak', trackLabel: 'Lacak berkas',
});
const heading = ref<HTMLElement | null>(null);
onMounted(() => heading.value?.focus());
</script>

<template>
    <section class="pt-section" aria-labelledby="h-terkirim">
        <div class="pt-wrap">
            <h2 id="h-terkirim" ref="heading" tabindex="-1">{{ title }}</h2>
            <slot />
            <dl class="pt-stub">
                <div><dt>{{ ticketLabel }}</dt><dd>{{ ticket }}</dd></div>
                <div v-if="pin"><dt>PIN</dt><dd>{{ pin }}</dd></div>
            </dl>
            <p v-if="pin">Catat atau foto keduanya sekarang. PIN tidak ditampilkan lagi.</p>
            <p class="pt-actions">
                <slot name="actions" />
                <a class="pt-button" :href="appUrl(track)">{{ trackLabel }}</a>
                <a class="pt-button pt-button-secondary" :href="appUrl(again)">{{ againLabel }}</a>
            </p>
        </div>
    </section>
</template>
