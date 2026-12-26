<script setup lang="ts">
import AppButton from '@/components/AppButton.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import { ref } from 'vue';
import AppLayout from '../../../layouts/AppLayout.vue';

interface CatalogEntry {
    id: number | null;
    code: string;
    default_label: string;
    label_override: string;
    available: boolean;
    maintenance_message: string;
    visible: boolean;
    sort_order: number;
}

const props = defineProps<{
    entries: CatalogEntry[];
    canEdit: boolean;
}>();

const page = usePage<{ flash?: { message?: string } }>();
const showModal = ref(false);
const editing = ref<CatalogEntry | null>(null);

const form = useForm({
    code: '',
    available: true,
    maintenance_message: '',
    label_override: '',
    visible: true,
    sort_order: 0,
});

const openEdit = (entry: CatalogEntry) => {
    editing.value = entry;
    form.code = entry.code;
    form.available = entry.available;
    form.maintenance_message = entry.maintenance_message ?? '';
    form.label_override = entry.label_override ?? '';
    form.visible = entry.visible;
    form.sort_order = entry.sort_order;
    form.clearErrors();
    showModal.value = true;
};

const toggleAvailable = (entry: CatalogEntry) => {
    router.post('/situs-publik/katalog-layanan', {
        code: entry.code,
        available: !entry.available,
        maintenance_message: entry.maintenance_message,
        label_override: entry.label_override,
        visible: entry.visible,
        sort_order: entry.sort_order,
    }, { preserveScroll: true });
};

const moveEntry = (index: number, delta: -1 | 1) => {
    const target = index + delta;
    if (target < 0 || target >= props.entries.length) return;
    const reordered = [...props.entries];
    const [moved] = reordered.splice(index, 1);
    reordered.splice(target, 0, moved);
    router.post('/situs-publik/katalog-layanan/reorder', {
        codes: reordered.map((e) => e.code),
    }, { preserveScroll: true });
};

const submit = () => {
    form.post('/situs-publik/katalog-layanan', {
        preserveScroll: true,
        onSuccess: () => { showModal.value = false; },
    });
};
</script>

<template>
    <Head title="Katalog E-Layanan" />
    <AppLayout title="Katalog E-Layanan">
        <main class="view public-catalog-view">
            <header class="page-head">
                <div>
                    <h1>Katalog E-Layanan</h1>
                    <p>Atur ketersediaan layanan, pesan pemeliharaan, dan urutan tampilan di halaman publik.</p>
                </div>
            </header>

            <div class="notice info" role="status">Perubahan ketersediaan layanan langsung berlaku di situs publik.</div>
            <div v-if="page.props.flash?.message" class="notice success" role="status">{{ page.props.flash.message }}</div>

            <section class="panel">
                <div class="table-scroll" tabindex="0" role="region" aria-label="Tabel katalog layanan">
                    <table class="app-table admin-table">
                        <thead>
                            <tr>
                                <th class="text-center">Layanan</th>
                                <th class="text-center">Label Tampil</th>
                                <th class="text-center">Status Layanan</th>
                                <th class="text-center">Pesan Pemeliharaan</th>
                                <th class="text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(entry, idx) in entries" :key="entry.code">
                                <td class="text-left">
                                    <strong>{{ entry.default_label }}</strong>
                                    <div class="text-xs font-mono text-[var(--ink-soft)]">{{ entry.code }}</div>
                                </td>
                                <td class="text-center">{{ entry.label_override || '—' }}</td>
                                <td class="is-status">
                                    <button type="button" class="inline-flex cursor-pointer bg-transparent border-0 p-0" :title="entry.available ? 'Ubah ke Pemeliharaan' : 'Aktifkan layanan'" @click="toggleAvailable(entry)">
                                        <StatusBadge :status="entry.available ? 'active' : 'maintenance'" :label="entry.available ? 'Tersedia' : 'Pemeliharaan'" />
                                    </button>
                                </td>
                                <td class="text-left text-xs text-[var(--ink-soft)]">{{ entry.maintenance_message || '—' }}</td>
                                <td class="is-actions">
                                    <div class="row-actions-group">
                                        <button type="button" class="icon-btn" :disabled="idx === 0" title="Naikkan urutan" aria-label="Naikkan urutan layanan" @click="moveEntry(idx, -1)">↑</button>
                                        <button type="button" class="icon-btn" :disabled="idx === entries.length - 1" title="Turunkan urutan" aria-label="Turunkan urutan layanan" @click="moveEntry(idx, 1)">↓</button>
                                        <AppButton type="button" variant="secondary" size="sm" icon="edit" icon-only title="Ubah layanan" aria-label="Ubah layanan" @click="openEdit(entry)" />
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>

            <Teleport to="body">
                <div v-if="showModal && editing" class="ss-modal-overlay" @click.self="showModal = false">
                    <div class="ss-modal-dialog" role="dialog" aria-modal="true" aria-labelledby="catalog-dialog-title">
                        <div class="ss-modal-header">
                            <h2 id="catalog-dialog-title">Ubah layanan: {{ editing.default_label }}</h2>
                            <button type="button" class="ss-modal-close" aria-label="Tutup dialog" @click="showModal = false">&times;</button>
                        </div>
                        <form class="ss-modal-body" @submit.prevent="submit">
                            <label class="field-group">
                                <span>Label khusus (opsional)</span>
                                <input v-model="form.label_override" type="text" maxlength="80" :placeholder="editing.default_label" />
                            </label>
                            <label class="checkbox-row">
                                <input v-model="form.available" type="checkbox" />
                                <span>Layanan tersedia untuk pengajuan baru</span>
                            </label>
                            <label class="field-group">
                                <span>Pesan pemeliharaan (ditampilkan jika ditutup)</span>
                                <textarea v-model="form.maintenance_message" rows="2" maxlength="255"></textarea>
                            </label>
                            <label class="checkbox-row">
                                <input v-model="form.visible" type="checkbox" />
                                <span>Tampilkan di katalog publik</span>
                            </label>
                            <div class="ss-modal-footer">
                                <AppButton type="button" variant="secondary" @click="showModal = false">Batal</AppButton>
                                <AppButton type="submit" variant="primary" :disabled="form.processing">
                                    {{ form.processing ? 'Menyimpan...' : 'Simpan' }}
                                </AppButton>
                            </div>
                        </form>
                    </div>
                </div>
            </Teleport>
        </main>
    </AppLayout>
</template>

<style scoped>
.public-catalog-view { display: grid; grid-template-columns: minmax(0, 1fr); gap: 16px; }
.public-catalog-view .panel { padding: 18px 20px; }
.page-head h1 { margin: 0; font-size: 1.5rem; font-weight: 600; }
.page-head p { margin: 4px 0 0; color: var(--ink-soft); font-size: .875rem; }
.status-toggle { padding: 3px 12px; border: 0; border-radius: 999px; font-size: .75rem; font-weight: 500; cursor: pointer; }
.status-toggle.is-open { background: #dcfce7; color: #166534; }
.status-toggle.is-closed { background: #fef3c7; color: #92400e; }
.icon-btn { min-width: 30px; min-height: 30px; border: 1px solid var(--line); border-radius: 7px; background: var(--surface); cursor: pointer; }
.icon-btn:disabled { opacity: 0.4; cursor: not-allowed; }
.ss-modal-overlay { position: fixed; inset: 0; z-index: 60; display: flex; align-items: center; justify-content: center; padding: 16px; background: rgba(15, 23, 42, 0.55); }
.ss-modal-dialog { width: 100%; max-width: 520px; border: 1px solid var(--line); border-radius: 8px; background: var(--surface); }
.ss-modal-header { display: flex; align-items: center; justify-content: space-between; padding: 16px 20px; border-bottom: 1px solid var(--line); }
.ss-modal-header h2 { margin: 0; font-size: 1rem; font-weight: 600; }
.ss-modal-close { width: 32px; height: 32px; border: 0; background: transparent; font-size: 1.25rem; cursor: pointer; }
.ss-modal-body { display: grid; gap: 12px; padding: 18px 20px; }
.ss-modal-footer { display: flex; justify-content: flex-end; gap: 8px; padding-top: 8px; border-top: 1px solid var(--line); }
.field-group { display: grid; gap: 6px; font-size: .875rem; }
.field-group input, .field-group textarea { width: 100%; padding: 8px 10px; border: 1px solid var(--line); border-radius: 8px; }
.checkbox-row { display: inline-flex; align-items: center; gap: 8px; font-size: .875rem; cursor: pointer; }
</style>
