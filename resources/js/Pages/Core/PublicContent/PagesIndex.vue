<script setup lang="ts">
import AppButton from '@/components/AppButton.vue';
import DraftStatusBar from '@/components/public-content/DraftStatusBar.vue';
import type { DraftStatus, PublicPageSummary } from '@/components/public-content/types';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import AppLayout from '../../../layouts/AppLayout.vue';

const props = defineProps<{
    pages: PublicPageSummary[];
    draftStatus: DraftStatus;
}>();

const page = usePage<{ flash?: { message?: string } }>();
const search = ref('');
const filterMode = ref<'all' | 'draft' | 'hidden'>('all');

const totalPublishedPages = computed(() => props.pages.filter((p) => p.changed_count === 0).length);
const totalDraftPages = computed(() => props.pages.filter((p) => p.changed_count > 0).length);
const totalHiddenSections = computed(() => props.pages.reduce((acc, p) => acc + p.hidden_count, 0));

const filteredPages = computed(() => {
    const q = search.value.trim().toLowerCase();
    return props.pages.filter((p) => {
        if (filterMode.value === 'draft' && p.changed_count === 0) return false;
        if (filterMode.value === 'hidden' && p.hidden_count === 0) return false;
        if (!q) return true;
        return p.label.toLowerCase().includes(q) || p.url.toLowerCase().includes(q) || p.slug.toLowerCase().includes(q);
    });
});

const formatDate = (iso: string | null) => {
    if (!iso) return '—';
    return new Date(iso).toLocaleString('id-ID', { dateStyle: 'medium', timeStyle: 'short' });
};
</script>

<template>
    <Head title="Halaman & Section" />
    <AppLayout title="Halaman & Section">
        <main class="view public-pages-view">
            <header class="page-head">
                <div>
                    <h1>Halaman &amp; section</h1>
                    <p>Pilih halaman untuk mengatur section, urutan, dan isinya.</p>
                </div>
            </header>

            <DraftStatusBar :draft-status="draftStatus" />

            <div v-if="page.props.flash?.message" class="notice success" role="status">{{ page.props.flash.message }}</div>

            <section class="summary-grid" aria-label="Ringkasan status halaman">
                <article class="summary-card">
                    <span class="summary-label">Halaman terbit</span>
                    <strong class="summary-value">{{ totalPublishedPages }}</strong>
                    <span class="summary-sub">dari {{ pages.length }} halaman</span>
                </article>
                <article class="summary-card is-draft">
                    <span class="summary-label">Ada draft</span>
                    <strong class="summary-value">{{ totalDraftPages }}</strong>
                    <span class="summary-sub">{{ draftStatus.draft_changes_count }} perubahan belum terbit</span>
                </article>
                <article class="summary-card">
                    <span class="summary-label">Section tersembunyi</span>
                    <strong class="summary-value">{{ totalHiddenSections }}</strong>
                    <span class="summary-sub">tidak tampil di website</span>
                </article>
                <article class="summary-card">
                    <span class="summary-label">Revisi aktif</span>
                    <strong class="summary-value">{{ draftStatus.active_revision ? `#${draftStatus.active_revision.revision_no}` : '—' }}</strong>
                    <span class="summary-sub">{{ draftStatus.active_revision ? formatDate(draftStatus.active_revision.published_at) : 'Belum terbit' }}</span>
                </article>
            </section>

            <section class="panel">
                <div class="toolbar">
                    <input v-model="search" type="search" placeholder="Cari halaman..." aria-label="Cari halaman" />
                    <div class="filter-pills" role="group" aria-label="Filter status halaman">
                        <button type="button" class="pill-btn" :class="{ 'is-active': filterMode === 'all' }" @click="filterMode = 'all'">
                            Semua {{ pages.length }}
                        </button>
                        <button type="button" class="pill-btn" :class="{ 'is-active': filterMode === 'draft' }" @click="filterMode = 'draft'">
                            Ada draft {{ totalDraftPages }}
                        </button>
                        <button type="button" class="pill-btn" :class="{ 'is-active': filterMode === 'hidden' }" @click="filterMode = 'hidden'">
                            Section tersembunyi {{ totalHiddenSections }}
                        </button>
                    </div>
                </div>

                <div v-if="filteredPages.length" class="table-scroll">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th class="text-center">Halaman</th>
                                <th class="text-center">Alamat</th>
                                <th class="text-center">Section</th>
                                <th class="text-center">Status</th>
                                <th class="text-center">Diubah</th>
                                <th class="text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="item in filteredPages" :key="item.slug">
                                <td class="text-left">
                                    <strong>{{ item.label }}</strong>
                                    <div class="text-xs text-[var(--ink-soft)]">{{ item.has_seo ? 'Konten + SEO' : item.source_summary }}</div>
                                </td>
                                <td class="text-left font-mono text-xs">{{ item.url }}</td>
                                <td class="text-center">
                                    <span>{{ item.section_count }}</span>
                                    <span v-if="item.hidden_count > 0" class="text-xs text-[var(--ink-soft)]"> ({{ item.hidden_count }} tersembunyi)</span>
                                </td>
                                <td class="text-center">
                                    <span class="status-pill" :class="item.changed_count > 0 ? 'is-draft' : 'is-published'">
                                        {{ item.changed_count > 0 ? 'Ada draft' : 'Terbit' }}
                                    </span>
                                </td>
                                <td class="text-center text-xs text-[var(--ink-soft)]">{{ formatDate(item.updated_at) }}</td>
                                <td class="text-center">
                                    <div class="inline-flex items-center justify-center gap-1">
                                        <AppButton
                                            as="a"
                                            :href="`/situs-publik/halaman/${item.slug}`"
                                            variant="secondary"
                                            size="sm"
                                            icon="edit"
                                            icon-only
                                            :title="`Ubah ${item.label}`"
                                            :aria-label="`Ubah ${item.label}`"
                                        >
                                            <Link :href="`/situs-publik/halaman/${item.slug}`" class="sr-only">Ubah {{ item.label }}</Link>
                                        </AppButton>
                                        <AppButton
                                            as="a"
                                            :href="`${item.url}?preview_draft=1`"
                                            target="_blank"
                                            rel="noreferrer"
                                            variant="secondary"
                                            size="sm"
                                            icon="view"
                                            icon-only
                                            :title="`Pratinjau ${item.label}`"
                                            :aria-label="`Pratinjau ${item.label}`"
                                        />
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div v-else class="empty-state">
                    <h2>Tidak ada halaman yang cocok</h2>
                    <p>Ubah kata kunci pencarian atau pilih filter lain untuk melihat halaman.</p>
                </div>
            </section>
        </main>
    </AppLayout>
</template>

<style scoped>
.public-pages-view { display: grid; gap: 16px; }
.public-pages-view .panel { padding: 18px 20px; }
.page-head h1 { margin: 0; font-size: 1.5rem; font-weight: 600; }
.page-head p { margin: 4px 0 0; color: var(--ink-soft); font-size: 0.875rem; }
.summary-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(190px, 1fr)); gap: 12px; }
.summary-card {
    display: grid;
    gap: 4px;
    padding: 14px 16px;
    border: 1px solid var(--line);
    border-top: 3px solid var(--primary);
    border-radius: 10px;
    background: var(--surface);
}
.summary-card.is-draft { border-top-color: #eab308; }
.summary-label { font-size: 0.8125rem; color: var(--ink-soft); }
.summary-value { font-size: 1.5rem; font-weight: 600; color: var(--ink); }
.summary-sub { font-size: 0.75rem; color: var(--ink-soft); }
.toolbar { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 10px; margin-bottom: 14px; }
.toolbar input[type="search"] {
    min-width: 240px;
    padding: 8px 12px;
    border: 1px solid var(--line);
    border-radius: 8px;
    background: var(--surface);
}
.filter-pills { display: flex; flex-wrap: wrap; gap: 6px; }
.pill-btn {
    min-height: 32px;
    padding: 4px 12px;
    border: 1px solid var(--line);
    border-radius: 999px;
    background: var(--surface);
    color: var(--ink);
    font-size: 0.8125rem;
    font-weight: 500;
    cursor: pointer;
}
.pill-btn.is-active {
    border-color: var(--primary);
    background: var(--primary-soft);
    color: var(--primary-strong);
}
.status-pill {
    display: inline-block;
    padding: 2px 10px;
    border-radius: 999px;
    font-size: 0.75rem;
    font-weight: 500;
}
.status-pill.is-published { background: #dcfce7; color: #166534; }
.status-pill.is-draft { background: #fef3c7; color: #92400e; }
</style>
