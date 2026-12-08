<script setup lang="ts">
import { usePublicContentText } from '@/composables/usePublicContentText';
import { Link } from '@inertiajs/vue3';
import PublicSectionLayout from '@/components/PublicSectionLayout.vue';

interface School {
    name: string;
    logo_url?: string | null;
    address?: string | null;
    phone?: string | null;
    email?: string | null;
    website?: string | null;
}

defineProps<{
    school: School;
    serviceHours?: string;
    mapUrl?: string | null;
}>();
const publicText = usePublicContentText();
</script>

<template>
    <PublicSectionLayout
        :school="school"
        :title="publicText('copy.vue_school_contact', 'title_011', 'Hubungi sekolah')"
        :eyebrow="publicText('copy.vue_school_contact', 'eyebrow_012', 'Kontak resmi')"
        :description="`Temukan alamat dan kanal komunikasi resmi ${school.name}.`"
        active="contact"
    >
        <section class="section-content" :aria-label="publicText('copy.vue_school_contact', 'aria_label_013', 'Kontak sekolah')">
            <div class="contact-grid">
                <article class="contact-card contact-card-main">
                    <span class="card-label">{{ publicText("copy.vue_school_contact", "text_001", "Alamat sekolah") }}</span>
                    <p>{{ school.address || 'Alamat sekolah belum diatur.' }}</p>
                    <Link href="/profil-sekolah" class="card-link">{{ publicText("copy.vue_school_contact", "text_002", "Lihat profil sekolah →") }}</Link>
                </article>
                <article class="contact-card">
                    <span class="card-label">{{ publicText("copy.vue_school_contact", "text_003", "Telepon") }}</span>
                    <a v-if="school.phone" :href="`tel:${school.phone}`">{{ school.phone }}</a>
                    <p v-else>{{ publicText("copy.vue_school_contact", "text_004", "Nomor telepon belum diatur.") }}</p>
                </article>
                <article class="contact-card">
                    <span class="card-label">{{ publicText("copy.vue_school_contact", "text_005", "Email") }}</span>
                    <a v-if="school.email" :href="`mailto:${school.email}`">{{ school.email }}</a>
                    <p v-else>{{ publicText("copy.vue_school_contact", "text_006", "Alamat email belum diatur.") }}</p>
                </article>
                <article v-if="school.website" class="contact-card">
                    <span class="card-label">{{ publicText("copy.vue_school_contact", "text_007", "Website") }}</span>
                    <a :href="school.website" target="_blank" rel="noreferrer">{{ school.website }}</a>
                </article>
                <article v-if="serviceHours" class="contact-card">
                    <span class="card-label">{{ publicText("copy.vue_school_contact", "text_008", "Jam Layanan") }}</span>
                    <p>{{ serviceHours }}</p>
                </article>
                <article v-if="mapUrl" class="contact-card">
                    <span class="card-label">{{ publicText("copy.vue_school_contact", "text_009", "Peta Lokasi") }}</span>
                    <a :href="mapUrl" target="_blank" rel="noreferrer">{{ publicText("copy.vue_school_contact", "text_010", "Buka peta sekolah →") }}</a>
                </article>
            </div>
        </section>
    </PublicSectionLayout>
</template>

<style scoped>
.section-content { padding-bottom: 1rem; }.contact-grid { display: grid; grid-template-columns: 1.4fr 1fr 1fr; gap: 1rem; }.contact-card { display: grid; align-content: start; gap: .7rem; min-height: 150px; padding: 1.35rem; background: var(--public-surface); border: 1px solid var(--public-line); border-radius: var(--public-radius-md); }.contact-card-main { grid-row: span 2; color: var(--public-on-deep); background: var(--public-deep); border-color: var(--public-deep); }.card-label { color: var(--public-link); font-size: var(--type-meta); font-weight: var(--weight-bold); letter-spacing: .01em; }.contact-card-main .card-label { color: var(--public-accent); }.contact-card p, .contact-card a { margin: 0; color: var(--public-muted); font-size: var(--type-md); line-height: 1.7; overflow-wrap: anywhere; }.contact-card-main p { color: var(--public-on-deep-muted); font-family: var(--font-ui); font-size: var(--type-2xl); line-height: 1.25; }.contact-card a { color: var(--public-ink); font-weight: var(--weight-bold); text-decoration: none; }.contact-card-main .card-link { align-self: end; margin-top: auto; color: var(--public-accent); font-size: var(--type-sm); font-weight: var(--weight-bold); }.card-link { text-decoration: none; }
@media (max-width: 800px) { .contact-grid { grid-template-columns: 1fr 1fr; }.contact-card-main { grid-row: auto; grid-column: 1 / -1; } }
@media (max-width: 560px) { .contact-grid { grid-template-columns: 1fr; }.contact-card-main { grid-column: auto; } }
</style>
