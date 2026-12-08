<script setup lang="ts">
import { usePublicContentText } from '@/composables/usePublicContentText';
import { router } from '@inertiajs/vue3';
import Head from '@/components/PublicHead.vue';
import { computed } from 'vue';
import PublicHeader from '@/components/PublicHeader.vue';
import StateFeedback from '@/components/StateFeedback.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import { publicThemeStyle } from '@/composables/publicTheme';

const props = defineProps<{
    school: { name: string; logo_url?: string | null; theme?: { primary?: string | null } };
    categories: Record<string, string>;
    selectedCategory: string;
    downloads: {
        id: number;
        category: string;
        category_label: string;
        title: string;
        description?: string | null;
        version: number;
        original_name: string;
        size_bytes: number;
        download_count: number;
        download_url: string;
    }[];
}>();

const themeStyle = computed(() => publicThemeStyle(props.school.theme));

const selectCategory = (category: string) => {
    router.get('/pusat-unduh', { category: category || undefined }, { preserveState: true, replace: true });
};

const formatSize = (bytes: number) => `${Math.max(1, Math.round(bytes / 1024))} KB`;
const publicText = usePublicContentText();
</script>

<template>
    <Head :title="`Pusat Unduh — ${school.name}`" />
    <main class="public-site public-portal-page" :style="themeStyle">
        <PublicHeader :school="school" />
        <section class="portal-container">
            <header class="portal-hero madrasah-profile-hero">
                <p class="eyebrow">{{ publicText("copy.vue_downloads_index", "text_001", "Pusat Unduh") }}</p>
                <h1>{{ publicText("copy.vue_downloads_index", "text_9001", "Dokumen & Formulir Resmi") }} {{ school.name }}</h1>
                <p>{{ publicText("copy.vue_downloads_index", "text_002", "Unduh versi terbit terbaru formulir, kalender akademik, tata tertib, brosur, dan SOP layanan.") }}</p>
            </header>

            <div class="portal-chips" role="group" :aria-label="publicText('copy.vue_downloads_index', 'aria_label_005', 'Kategori unduhan')">
                <button type="button" class="portal-chip" :class="{ 'is-active': !selectedCategory }" @click="selectCategory('')">{{ publicText("copy.vue_downloads_index", "text_003", "Semua") }}</button>
                <button
                    v-for="(label, key) in categories"
                    :key="key"
                    type="button"
                    class="portal-chip"
                    :class="{ 'is-active': selectedCategory === key }"
                    @click="selectCategory(key)"
                >
                    {{ label }}
                </button>
            </div>

            <div v-if="downloads.length" class="downloads-list">
                <article v-for="doc in downloads" :key="doc.id" class="download-row">
                    <div class="download-row__info">
                        <div class="download-row__meta">
                            <StatusBadge status="published" :label="doc.category_label" size="sm" />
                            <span>{{ publicText("copy.vue_downloads_index", "text_9002", "Versi") }} {{ doc.version }}</span>
                            <span>{{ formatSize(doc.size_bytes) }}</span>
                            <span>{{ doc.download_count }} {{ publicText("copy.vue_downloads_index", "text_9003", "unduhan") }}</span>
                        </div>
                        <h2>{{ doc.title }}</h2>
                        <p v-if="doc.description">{{ doc.description }}</p>
                    </div>
                    <a :href="doc.download_url" class="ui-button ui-button--primary ui-button--md">{{ publicText("copy.vue_downloads_index", "text_004", "Unduh Berkas") }}</a>
                </article>
            </div>

            <StateFeedback v-else state="empty" :title="publicText('copy.vue_downloads_index', 'title_006', 'Belum ada dokumen terbit')" :description="publicText('copy.vue_downloads_index', 'description_007', 'Dokumen resmi pada kategori ini belum tersedia.')" />
        </section>
    </main>
</template>

<style scoped>
.public-portal-page { min-height: 100vh; background: var(--public-paper); color: var(--public-ink); }
.portal-container { width: min(1180px, calc(100% - 2rem)); margin-inline: auto; padding: 2.5rem 0 4rem; display: grid; gap: 1.5rem; }
.portal-hero h1 { margin: .4rem 0 .65rem; font-size: clamp(2rem, 4vw, 3rem); }
.portal-hero p { margin: 0; color: var(--public-muted); }
.portal-chips { display: flex; flex-wrap: wrap; gap: .5rem; }
.portal-chip { min-height: 40px; padding: .4rem .85rem; border-radius: 999px; border: 1px solid var(--public-panel-border); background: var(--public-surface); color: var(--public-ink); font-weight: var(--weight-semibold); cursor: pointer; }
.portal-chip.is-active { background: var(--public-primary); border-color: var(--public-primary); color: var(--public-on-deep); }
.downloads-list { display: grid; gap: .85rem; }
.download-row { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 1rem; padding: 1.1rem 1.25rem; background: var(--public-surface); border: 1px solid var(--public-panel-border); border-radius: var(--public-radius-md); }
.download-row__meta { display: flex; flex-wrap: wrap; align-items: center; gap: .65rem; font-size: var(--type-xs); color: var(--public-muted); margin-bottom: .35rem; }
.download-row h2 { margin: 0; font-size: var(--type-md); }
.download-row p { margin: .25rem 0 0; color: var(--public-muted); font-size: var(--type-sm); }
</style>
