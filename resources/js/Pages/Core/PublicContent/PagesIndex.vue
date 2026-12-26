<script setup lang="ts">
import { vTableCards } from '@/lib/tableCards';
import MetricSummaryCard from '@/components/MetricSummaryCard.vue';
import AppButton from '@/components/AppButton.vue';
import StateFeedback from '@/components/StateFeedback.vue';
import { formatDateTime } from '@/lib/format';
import StatusBadge from '@/components/StatusBadge.vue';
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
    return formatDateTime(iso, { fallback: '—' });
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

            <section class="ss-summary-grid" aria-label="Ringkasan status halaman">
                <MetricSummaryCard label="Halaman terbit" :value="totalPublishedPages" :note="`dari ${pages.length} halaman`" tone="green" icon="M14 3H7a2 2 0 00-2 2v14a2 2 0 002 2h10a2 2 0 002-2V8l-5-5zM14 3v5h5M9 13h6M9 17h6" />
                <MetricSummaryCard label="Ada draft" :value="totalDraftPages" :note="`${draftStatus.draft_changes_count} perubahan belum terbit`" tone="amber" icon="M12 20h9M16.5 3.5a2.1 2.1 0 013 3L7 19l-4 1 1-4L16.5 3.5z" />
                <MetricSummaryCard label="Section tersembunyi" :value="totalHiddenSections" note="tidak tampil di website" tone="slate" icon="M17.9 17.9A10.1 10.1 0 0112 20c-7 0-11-8-11-8a18.5 18.5 0 015.1-5.9M9.9 4.2A9.1 9.1 0 0112 4c7 0 11 8 11 8a18.5 18.5 0 01-2.2 3.2M1 1l22 22" />
                <MetricSummaryCard label="Revisi aktif" :value="draftStatus.active_revision ? `#${draftStatus.active_revision.revision_no}` : '—'" :note="draftStatus.active_revision ? formatDate(draftStatus.active_revision.published_at) : 'Belum terbit'" tone="blue" icon="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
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
                    <table v-table-cards class="app-table admin-table">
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
                                <td class="card-title text-left">
                                    <strong>{{ item.label }}</strong>
                                    <div class="text-xs text-[var(--ink-soft)]">{{ item.has_seo ? 'Konten + SEO' : item.source_summary }}</div>
                                </td>
                                <td class="text-left font-mono text-xs">{{ item.url }}</td>
                                <td class="text-center">
                                    <span>{{ item.section_count }}</span>
                                    <span v-if="item.hidden_count > 0" class="text-xs text-[var(--ink-soft)]"> ({{ item.hidden_count }} tersembunyi)</span>
                                </td>
                                <td class="is-status">
                                    <StatusBadge :status="item.changed_count > 0 ? 'draft' : 'published'" :label="item.changed_count > 0 ? 'Ada draft' : 'Terbit'" />
                                </td>
                                <td class="text-center text-xs text-[var(--ink-soft)]">{{ formatDate(item.updated_at) }}</td>
                                <td class="is-actions">
                                    <div class="row-actions-group">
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

                <StateFeedback
                    v-else
                    state="filtered-empty"
                    title="Tidak ada halaman yang cocok"
                    description="Ubah kata kunci pencarian atau pilih filter lain untuk melihat halaman."
                    action-label="Reset filter"
                        @action="search = ''; filterMode = 'all'"
                />
            </section>
        </main>
    </AppLayout>
</template>

<style scoped>
.public-pages-view { display: grid; gap: 16px; min-width: 0; }
.public-pages-view > * { min-width: 0; }
.public-pages-view .panel { padding: 18px 20px; min-width: 0; }
.table-scroll { width: 100%; max-width: 100%; overflow-x: auto; -webkit-overflow-scrolling: touch; }
.page-head h1 { margin: 0; font-size: 1.5rem; font-weight: 600; }
.page-head p { margin: 4px 0 0; color: var(--ink-soft); font-size: .875rem; }
.public-pages-view :deep(.admin-table) {
    width: 100%;
    border-collapse: collapse;
}
.public-pages-view :deep(.admin-table th),
.public-pages-view :deep(.admin-table td) {
    padding: 12px 14px;
    border-bottom: 1px solid var(--line);
    vertical-align: middle;
}
.public-pages-view :deep(.admin-table thead th) {
    background: color-mix(in srgb, var(--primary) 8%, var(--surface));
    text-transform: none;
    letter-spacing: 0;
    font-weight: 600;
}
.toolbar { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 10px; margin-bottom: 14px; }
.toolbar input[type="search"] {
    min-width: 0;
    width: min(280px, 100%);
    padding: 8px 12px;
    border: 1px solid var(--line);
    border-radius: 6px;
    background: var(--surface);
}
@media (max-width: 640px) {
    .toolbar input[type="search"] { width: 100%; }
}
.filter-pills { display: flex; flex-wrap: wrap; gap: 6px; }
.pill-btn {
    min-height: 32px;
    padding: 4px 12px;
    border: 1px solid var(--line);
    border-radius: 999px;
    background: var(--surface);
    color: var(--ink);
    font-size: .875rem;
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
    font-size: .75rem;
    font-weight: 500;
}
.status-pill.is-published { background: #dcfce7; color: #166534; }
.status-pill.is-draft { background: #fef3c7; color: #92400e; }
</style>
