<script setup lang="ts">
import RowActionButton from '@/components/RowActionButton.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import AppButton from '@/components/AppButton.vue';
import ConfirmDialog from '@/components/ConfirmDialog.vue';
import DraftStatusBar from '@/components/public-content/DraftStatusBar.vue';
import SectionEditorDialog from '@/components/public-content/SectionEditorDialog.vue';
import SectionItemDialog from '@/components/public-content/SectionItemDialog.vue';
import type {
    DraftStatus,
    PublicSectionItemRecord,
    PublicSectionRecord,
    PublicSectionTypeOption,
    SeoSectionData,
} from '@/components/public-content/types';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import AppLayout from '../../../layouts/AppLayout.vue';

const props = defineProps<{
    pageMeta: { slug: string; label: string; url: string; has_seo: boolean; description: string };
    sections: PublicSectionRecord[];
    seoSection: SeoSectionData | null;
    typeCatalog: PublicSectionTypeOption[];
    schoolName: string;
    draftStatus: DraftStatus;
}>();

const page = usePage<{ flash?: { message?: string } }>();
const activeTab = ref<'sections' | 'seo'>('sections');
const sectionDialogOpen = ref(false);
const editingSection = ref<PublicSectionRecord | null>(null);
const pendingDeleteSection = ref<PublicSectionRecord | null>(null);
const itemDialogOpen = ref(false);
const itemParentSection = ref<PublicSectionRecord | null>(null);
const editingItem = ref<PublicSectionItemRecord | null>(null);
const pendingDeleteItem = ref<{ section: PublicSectionRecord; item: PublicSectionItemRecord } | null>(null);
const expandedItemsSectionId = ref<number | null>(null);
const draggedSectionIndex = ref<number | null>(null);

const seoForm = useForm({
    title: props.seoSection?.title ?? '',
    subtitle: props.seoSection?.subtitle ?? '',
    media_alt: props.seoSection?.media_alt ?? '',
    media: null as File | null,
    remove_media: false,
});

watch(() => props.seoSection, (next) => {
    seoForm.title = next?.title ?? '';
    seoForm.subtitle = next?.subtitle ?? '';
    seoForm.media_alt = next?.media_alt ?? '';
    seoForm.media = null;
    seoForm.remove_media = false;
});

const visibleCount = computed(() => props.sections.filter((s) => s.visible).length);
const hiddenCount = computed(() => props.sections.filter((s) => !s.visible).length);
const dirtyCount = computed(() => props.sections.filter((s) => s.is_dirty).length);

const allowsItemsFor = (type: string) => props.typeCatalog.find((t) => t.value === type)?.allows_items ?? false;
const sourceLabel = (cat: string) => ({ manual: 'Konten manual', auto: 'Data otomatis', identity: 'Identitas sekolah' }[cat] ?? 'Konten manual');

const openCreateSection = () => {
    editingSection.value = null;
    sectionDialogOpen.value = true;
};

const openEditSection = (section: PublicSectionRecord) => {
    editingSection.value = section;
    sectionDialogOpen.value = true;
};

const toggleVisibility = (section: PublicSectionRecord) => {
    router.put(`/situs-publik/halaman/${props.pageMeta.slug}/sections/${section.id}`, {
        visible: !section.visible,
    }, { preserveScroll: true });
};

const moveSection = (index: number, delta: -1 | 1) => {
    const target = index + delta;
    if (target < 0 || target >= props.sections.length) return;
    const reordered = [...props.sections];
    const [moved] = reordered.splice(index, 1);
    reordered.splice(target, 0, moved);
    router.post(`/situs-publik/halaman/${props.pageMeta.slug}/sections/reorder`, {
        uuids: reordered.map((s) => s.uuid),
    }, { preserveScroll: true });
};

const onDropSection = (targetIndex: number) => {
    if (draggedSectionIndex.value === null || draggedSectionIndex.value === targetIndex) return;
    const reordered = [...props.sections];
    const [moved] = reordered.splice(draggedSectionIndex.value, 1);
    reordered.splice(targetIndex, 0, moved);
    draggedSectionIndex.value = null;
    router.post(`/situs-publik/halaman/${props.pageMeta.slug}/sections/reorder`, {
        uuids: reordered.map((s) => s.uuid),
    }, { preserveScroll: true });
};

const confirmDeleteSection = () => {
    if (!pendingDeleteSection.value) return;
    const target = pendingDeleteSection.value;
    pendingDeleteSection.value = null;
    router.delete(`/situs-publik/halaman/${props.pageMeta.slug}/sections/${target.id}`, { preserveScroll: true });
};

const openCreateItem = (section: PublicSectionRecord) => {
    itemParentSection.value = section;
    editingItem.value = null;
    itemDialogOpen.value = true;
};

const openEditItem = (section: PublicSectionRecord, item: PublicSectionItemRecord) => {
    itemParentSection.value = section;
    editingItem.value = item;
    itemDialogOpen.value = true;
};

const moveItem = (section: PublicSectionRecord, index: number, delta: -1 | 1) => {
    const target = index + delta;
    if (target < 0 || target >= section.items.length) return;
    const reordered = [...section.items];
    const [moved] = reordered.splice(index, 1);
    reordered.splice(target, 0, moved);
    router.post(`/situs-publik/halaman/${props.pageMeta.slug}/sections/${section.id}/items/reorder`, {
        uuids: reordered.map((i) => i.uuid),
    }, { preserveScroll: true });
};

const confirmDeleteItem = () => {
    if (!pendingDeleteItem.value) return;
    const { section, item } = pendingDeleteItem.value;
    pendingDeleteItem.value = null;
    router.delete(`/situs-publik/halaman/${props.pageMeta.slug}/sections/${section.id}/items/${item.id}`, { preserveScroll: true });
};

const submitSeo = () => {
    if (props.seoSection) {
        seoForm.transform((data) => ({ ...data, _method: 'put' }))
            .post(`/situs-publik/halaman/${props.pageMeta.slug}/sections/${props.seoSection.id}`, {
                forceFormData: true,
                preserveScroll: true,
            });
        return;
    }

    seoForm.transform((data) => ({ ...data, key: 'seo', type: 'seo', visible: true }))
        .post(`/situs-publik/halaman/${props.pageMeta.slug}/sections`, {
            forceFormData: true,
            preserveScroll: true,
        });
};
</script>

<template>
    <Head :title="`Editor ${pageMeta.label}`" />
    <AppLayout :title="pageMeta.label">
        <main class="view page-editor-view">
            <header class="page-head">
                <div>
                    <h1>{{ pageMeta.label }}</h1>
                    <p>{{ pageMeta.description }}</p>
                </div>
            </header>

            <DraftStatusBar :draft-status="draftStatus" :preview-url="pageMeta.url" />

            <div v-if="page.props.flash?.message" class="notice success" role="status">{{ page.props.flash.message }}</div>

            <div v-if="pageMeta.has_seo" class="editor-tabs" role="tablist" aria-label="Bagian editor halaman">
                <button type="button" role="tab" :aria-selected="activeTab === 'sections'" class="tab-btn" :class="{ 'is-active': activeTab === 'sections' }" @click="activeTab = 'sections'">
                    Section halaman ({{ sections.length }})
                </button>
                <button type="button" role="tab" :aria-selected="activeTab === 'seo'" class="tab-btn" :class="{ 'is-active': activeTab === 'seo' }" @click="activeTab = 'seo'">
                    SEO halaman
                </button>
            </div>

            <div v-if="activeTab === 'sections'" class="editor-grid">
                <section class="panel">
                    <div class="panel-head">
                        <h2>Section halaman ({{ sections.length }})</h2>
                        <AppButton variant="primary" size="sm" icon="plus" type="button" @click="openCreateSection">Tambah section</AppButton>
                    </div>

                    <div v-if="sections.length" class="section-list">
                        <article
                            v-for="(section, index) in sections"
                            :key="section.uuid"
                            class="section-row"
                            :class="{ 'is-hidden': !section.visible, 'is-dirty': section.is_dirty }"
                            draggable="true"
                            @dragstart="draggedSectionIndex = index"
                            @dragover.prevent
                            @drop.prevent="onDropSection(index)"
                        >
                            <div class="section-row__main">
                                <span class="drag-grip" aria-hidden="true" title="Seret untuk mengurutkan">⋮⋮</span>
                                <span class="order-badge">{{ String(index + 1).padStart(2, '0') }}</span>
                                <span class="source-tile" :class="`is-${section.source_category}`" :title="sourceLabel(section.source_category)">
                                    {{ sourceLabel(section.source_category).slice(0, 1) }}
                                </span>
                                <div class="section-row__info">
                                    <div class="section-row__title">
                                        <strong>{{ section.title || section.key }}</strong>
                                        <span v-if="!section.visible" class="tag-pill is-muted">Disembunyikan</span>
                                        <span v-if="section.is_dirty" class="tag-pill is-draft">Diubah</span>
                                    </div>
                                    <div class="section-row__meta">
                                        <span :class="`cat-text-${section.source_category}`">{{ sourceLabel(section.source_category) }}</span>
                                        <span> · {{ section.type }}</span>
                                        <span v-if="allowsItemsFor(section.type)"> · {{ section.items.length }} item</span>
                                    </div>
                                </div>

                                <div class="section-row__actions">
                                    <button
                                        type="button"
                                        role="switch"
                                        class="switch-control"
                                        :class="{ 'is-on': section.visible }"
                                        :aria-checked="section.visible"
                                        :aria-label="section.visible ? `Sembunyikan section ${section.title || section.key}` : `Tampilkan section ${section.title || section.key}`"
                                        :title="section.visible ? 'Ditampilkan — klik untuk sembunyikan' : 'Disembunyikan — klik untuk tampilkan'"
                                        @click="toggleVisibility(section)"
                                    >
                                        <span class="switch-track"><span class="switch-thumb" /></span>
                                        <span class="switch-text">{{ section.visible ? 'Ditampilkan' : 'Disembunyikan' }}</span>
                                    </button>
                                    <button type="button" class="icon-btn" :disabled="index === 0" title="Naikkan urutan" aria-label="Naikkan urutan section" @click="moveSection(index, -1)">↑</button>
                                    <button type="button" class="icon-btn" :disabled="index === sections.length - 1" title="Turunkan urutan" aria-label="Turunkan urutan section" @click="moveSection(index, 1)">↓</button>
                                    <AppButton v-if="allowsItemsFor(section.type)" type="button" variant="secondary" size="sm" @click="expandedItemsSectionId = expandedItemsSectionId === section.id ? null : section.id">
                                        Item ({{ section.items.length }})
                                    </AppButton>
                                    <AppButton type="button" variant="secondary" size="sm" icon="edit" icon-only title="Ubah section" aria-label="Ubah section" @click="openEditSection(section)" />
                                    <AppButton type="button" variant="danger" size="sm" icon="delete" icon-only title="Hapus section" aria-label="Hapus section" @click="pendingDeleteSection = section" />
                                </div>
                            </div>

                            <div v-if="allowsItemsFor(section.type) && expandedItemsSectionId === section.id" class="items-drawer">
                                <div class="items-drawer__head">
                                    <strong>Daftar item ({{ section.items.length }})</strong>
                                    <AppButton type="button" variant="primary" size="sm" icon="plus" @click="openCreateItem(section)">Tambah item</AppButton>
                                </div>
                                <table v-if="section.items.length" class="app-table">
                                    <thead>
                                        <tr>
                                            <th class="text-center">Judul</th>
                                            <th class="text-center">Status</th>
                                            <th class="text-center">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr v-for="(item, itemIdx) in section.items" :key="item.uuid">
                                            <td class="text-left">
                                                <span class="cell-text" :title="`${item.title || '(Tanpa judul)'}${item.subtitle ? ` · ${item.subtitle}` : ''}`">{{ item.title || '(Tanpa judul)' }}<template v-if="item.subtitle"> · {{ item.subtitle }}</template></span>
                                            </td>
                                            <td class="text-center"><StatusBadge :status="item.visible ? 'published' : 'draft'" :label="item.visible ? 'Tampil' : 'Tersembunyi'" /></td>
                                            <td class="is-actions">
                                                <div class="inline-flex items-center gap-1">
                                                    <RowActionButton action="edit" icon="chevron-up" label="Naikkan item" :disabled="itemIdx === 0" @click="moveItem(section, itemIdx, -1)" />
                                                    <RowActionButton action="edit" icon="chevron-down" label="Turunkan item" :disabled="itemIdx === section.items.length - 1" @click="moveItem(section, itemIdx, 1)" />
                                                    <RowActionButton action="edit" label="Ubah item" @click="openEditItem(section, item)" />
                                                    <RowActionButton action="delete" label="Hapus item" @click="pendingDeleteItem = { section, item }" />
                                                </div>
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                                <p v-else class="text-xs text-[var(--ink-soft)]">Belum ada item pada section ini.</p>
                            </div>
                        </article>
                    </div>

                    <div v-else class="empty-state">
                        <h2>Belum ada section di halaman ini</h2>
                        <p>Tambahkan section pertama menggunakan tombol Tambah section.</p>
                    </div>
                </section>

                <aside class="panel summary-aside">
                    <h2>Ringkasan</h2>
                    <dl class="summary-list">
                        <div><dt>Tampil di website</dt><dd>{{ visibleCount }}</dd></div>
                        <div><dt>Disembunyikan</dt><dd>{{ hiddenCount }}</dd></div>
                        <div><dt>Diubah di draft</dt><dd>{{ dirtyCount }}</dd></div>
                    </dl>
                </aside>
            </div>

            <section v-else class="panel seo-panel">
                <h2>SEO halaman {{ pageMeta.label }}</h2>
                <form class="seo-form" @submit.prevent="submitSeo">
                    <label class="field-group">
                        <span>Judul SEO (maks. 70 karakter disarankan)</span>
                        <input v-model="seoForm.title" type="text" maxlength="400" :placeholder="`${pageMeta.label} — ${schoolName}`" />
                        <small class="text-xs text-[var(--ink-soft)]">{{ seoForm.title.length }} / 70 karakter</small>
                    </label>
                    <label class="field-group">
                        <span>Deskripsi meta (maks. 160 karakter disarankan)</span>
                        <textarea v-model="seoForm.subtitle" rows="3" maxlength="2000"></textarea>
                        <small class="text-xs text-[var(--ink-soft)]">{{ seoForm.subtitle.length }} / 160 karakter</small>
                    </label>
                    <div class="field-group">
                        <span>Gambar pratinjau tautan (OG Image)</span>
                        <input type="file" accept="image/jpeg,image/png,image/webp" @change="(e) => { seoForm.media = (e.target as HTMLInputElement).files?.[0] ?? null; }" />
                    </div>
                    <div class="seo-preview">
                        <span class="text-xs text-[var(--ink-soft)]">Pratinjau hasil pencarian</span>
                        <strong class="seo-preview__title">{{ seoForm.title || `${pageMeta.label} — ${schoolName}` }}</strong>
                        <p class="seo-preview__desc">{{ seoForm.subtitle || pageMeta.description }}</p>
                    </div>
                    <div>
                        <AppButton type="submit" variant="primary" :disabled="seoForm.processing">
                            {{ seoForm.processing ? 'Menyimpan...' : 'Simpan SEO ke draft' }}
                        </AppButton>
                    </div>
                </form>
            </section>

            <SectionEditorDialog :open="sectionDialogOpen" :page-slug="pageMeta.slug" :section="editingSection" :type-catalog="typeCatalog" @close="sectionDialogOpen = false" />
            <SectionItemDialog :open="itemDialogOpen" :page-slug="pageMeta.slug" :section="itemParentSection" :item="editingItem" @close="itemDialogOpen = false" />
            <ConfirmDialog
                :open="pendingDeleteSection !== null"
                title="Hapus section dari draft?"
                message="Section akan dihapus dari draft. Perubahan belum memengaruhi situs publik sampai diterbitkan."
                confirm-label="Hapus section"
                @confirm="confirmDeleteSection"
                @cancel="pendingDeleteSection = null"
            />
            <ConfirmDialog
                :open="pendingDeleteItem !== null"
                title="Hapus item dari draft?"
                message="Item akan dihapus dari draft dan bisa dibatalkan lewat riwayat sebelum diterbitkan."
                confirm-label="Hapus item"
                @confirm="confirmDeleteItem"
                @cancel="pendingDeleteItem = null"
            />
        </main>
    </AppLayout>
</template>

<style scoped>
.page-editor-view { display: grid; gap: 16px; }
.page-editor-view :deep(.panel),
.page-editor-view .panel { padding: 18px 20px; }
.page-head h1 { margin: 0; font-size: 1.5rem; font-weight: 600; }
.page-head p { margin: 4px 0 0; color: var(--ink-soft); font-size: .875rem; }
.editor-tabs { display: flex; gap: 6px; border-bottom: 1px solid var(--line); }
.tab-btn {
    padding: 8px 14px;
    border: 0;
    border-bottom: 2px solid transparent;
    background: transparent;
    color: var(--ink-soft);
    font-weight: 500;
    cursor: pointer;
}
.tab-btn.is-active { color: var(--primary-strong); border-bottom-color: var(--primary); }
.editor-grid { display: grid; grid-template-columns: minmax(0, 1fr) 280px; gap: 16px; align-items: start; }
@media (max-width: 960px) { .editor-grid { grid-template-columns: 1fr; } }
.panel-head { display: flex; align-items: center; justify-content: space-between; gap: 12px; margin-bottom: 12px; }
.panel-head h2 { margin: 0; font-size: 1rem; font-weight: 600; }
.section-list { display: grid; gap: 8px; }
.section-row {
    border: 1px solid var(--line);
    border-radius: 8px;
    background: var(--surface);
    padding: 10px 12px;
}
.section-row.is-hidden { opacity: 0.72; background: var(--surface-subtle); }
.section-row.is-dirty { border-left: 3px solid #eab308; }
.section-row__main { display: flex; flex-wrap: wrap; align-items: center; gap: 10px; }
.drag-grip { cursor: grab; color: var(--ink-soft); font-size: .875rem; letter-spacing: -1px; user-select: none; }
.order-badge { font-family: monospace; font-size: .75rem; color: var(--ink-soft); }
.source-tile {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 28px;
    height: 28px;
    border-radius: 7px;
    font-size: .75rem;
    font-weight: 600;
}
.source-tile.is-manual { background: #dcfce7; color: #166534; }
.source-tile.is-auto { background: #dbeafe; color: #1d4ed8; }
.source-tile.is-identity { background: #f3e8ff; color: #7e22ce; }
.section-row__info { flex: 1; min-width: 180px; }
.section-row__title { display: flex; flex-wrap: wrap; align-items: center; gap: 6px; }
.section-row__meta { font-size: .75rem; color: var(--ink-soft); }
.cat-text-manual { color: #166534; font-weight: 500; }
.cat-text-auto { color: #1d4ed8; font-weight: 500; }
.cat-text-identity { color: #7e22ce; font-weight: 500; }
.tag-pill { padding: 1px 8px; border-radius: 999px; font-size: .75rem; font-weight: 500; }
.tag-pill.is-draft { background: #fef3c7; color: #92400e; }
.tag-pill.is-muted { background: #e2e8f0; color: #475569; }
.section-row__actions { display: flex; flex-wrap: wrap; align-items: center; gap: 6px; }
.switch-control {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    min-height: 32px;
    padding: 3px 10px 3px 4px;
    border: 1px solid var(--line);
    border-radius: 999px;
    background: var(--surface);
    color: var(--ink-soft);
    font-size: .75rem;
    font-weight: 500;
    cursor: pointer;
}
.switch-control.is-on { color: var(--ink); border-color: color-mix(in srgb, var(--primary) 35%, var(--line)); }
.switch-track {
    position: relative;
    display: inline-flex;
    align-items: center;
    width: 32px;
    height: 18px;
    border-radius: 999px;
    background: #cbd5e1;
    transition: background 150ms ease;
}
.switch-control.is-on .switch-track { background: var(--primary); }
.switch-thumb {
    width: 14px;
    height: 14px;
    margin-left: 2px;
    border-radius: 999px;
    background: #ffffff;
    transition: transform 150ms ease;
}
.switch-control.is-on .switch-thumb { transform: translateX(14px); }
.icon-btn {
    min-width: 30px;
    min-height: 30px;
    border: 1px solid var(--line);
    border-radius: 7px;
    background: var(--surface);
    color: var(--ink);
    cursor: pointer;
}
.icon-btn:disabled { opacity: 0.4; cursor: not-allowed; }
.items-drawer { margin-top: 12px; padding-top: 12px; border-top: 1px solid var(--line); display: grid; gap: 10px; }
.items-drawer__head { display: flex; align-items: center; justify-content: space-between; }
.summary-aside h2 { margin: 0 0 12px; font-size: 1rem; font-weight: 600; }
.summary-list { display: grid; gap: 8px; margin: 0; }
.summary-list > div { display: flex; justify-content: space-between; font-size: .875rem; }
.summary-list dt { color: var(--ink-soft); }
.summary-list dd { margin: 0; font-weight: 600; }
.seo-form { display: grid; gap: 14px; max-width: 640px; }
.field-group { display: grid; gap: 6px; font-size: .875rem; }
.field-group span { font-weight: 500; }
.field-group input, .field-group textarea { width: 100%; padding: 8px 10px; border: 1px solid var(--line); border-radius: 8px; }
.seo-preview { display: grid; gap: 4px; padding: 12px; border: 1px solid var(--line); border-radius: 8px; background: var(--surface-subtle); }
.seo-preview__title { color: #1d4ed8; font-size: 1rem; }
.seo-preview__desc { margin: 0; font-size: .875rem; color: var(--ink-soft); }
</style>
