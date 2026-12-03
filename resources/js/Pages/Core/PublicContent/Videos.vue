<script setup lang="ts">
import AppButton from '@/components/AppButton.vue';
import StateFeedback from '@/components/StateFeedback.vue';
import ConfirmDialog from '@/components/ConfirmDialog.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import { ref } from 'vue';
import AppLayout from '../../../layouts/AppLayout.vue';

interface VideoRecord {
    id: number;
    title: string;
    youtube_id: string | null;
    description: string | null;
    is_featured: boolean;
    visible: boolean;
    sort_order: number;
}

const props = defineProps<{
    videos: VideoRecord[];
    canEdit: boolean;
}>();

const page = usePage<{ flash?: { message?: string } }>();
const showModal = ref(false);
const editing = ref<VideoRecord | null>(null);
const pendingDelete = ref<VideoRecord | null>(null);

const form = useForm({
    title: '',
    youtube_url: '',
    description: '',
    is_featured: false,
    visible: true,
});

const openCreate = () => {
    editing.value = null;
    form.reset();
    form.visible = true;
    form.clearErrors();
    showModal.value = true;
};

const openEdit = (video: VideoRecord) => {
    editing.value = video;
    form.title = video.title;
    form.youtube_url = video.youtube_id ? `https://youtu.be/${video.youtube_id}` : '';
    form.description = video.description ?? '';
    form.is_featured = video.is_featured;
    form.visible = video.visible;
    form.clearErrors();
    showModal.value = true;
};

const submit = () => {
    if (editing.value) {
        form.put(`/situs-publik/video/${editing.value.id}`, {
            preserveScroll: true,
            onSuccess: () => { showModal.value = false; },
        });
        return;
    }

    form.post('/situs-publik/video', {
        preserveScroll: true,
        onSuccess: () => { showModal.value = false; },
    });
};

const confirmDelete = () => {
    if (!pendingDelete.value) return;
    const id = pendingDelete.value.id;
    pendingDelete.value = null;
    router.delete(`/situs-publik/video/${id}`, { preserveScroll: true });
};

const moveVideo = (index: number, delta: -1 | 1) => {
    const target = index + delta;
    if (target < 0 || target >= props.videos.length) return;
    const reordered = [...props.videos];
    const [moved] = reordered.splice(index, 1);
    reordered.splice(target, 0, moved);
    router.post('/situs-publik/video/reorder', { ids: reordered.map((v) => v.id) }, { preserveScroll: true });
};
</script>

<template>
    <Head title="Video" />
    <AppLayout title="Video">
        <main class="view public-videos-view">
            <header class="page-head">
                <div>
                    <h1>Galeri video</h1>
                    <p>Video yang disimpan di sini langsung tampil di situs publik tanpa perlu terbit ulang.</p>
                </div>
                <AppButton v-if="canEdit" variant="primary" icon="plus" type="button" @click="openCreate">Tambah video</AppButton>
            </header>

            <div class="notice info" role="status">Perubahan pada daftar video langsung tayang di halaman publik.</div>
            <div v-if="page.props.flash?.message" class="notice success" role="status">{{ page.props.flash.message }}</div>

            <section class="panel">
                <div v-if="videos.length" class="table-scroll">
                    <table class="app-table admin-table">
                        <thead>
                            <tr>
                                <th class="text-center">Judul Video</th>
                                <th class="text-center">ID YouTube</th>
                                <th class="text-center">Unggulan</th>
                                <th class="text-center">Status</th>
                                <th class="text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(video, idx) in videos" :key="video.id">
                                <td class="text-left">
                                    <strong>{{ video.title }}</strong>
                                    <div v-if="video.description" class="text-xs text-[var(--ink-soft)]">{{ video.description }}</div>
                                </td>
                                <td class="text-center font-mono text-xs">{{ video.youtube_id || '—' }}</td>
                                <td class="text-center">{{ video.is_featured ? 'Ya' : '—' }}</td>
                                <td class="is-status"><StatusBadge :status="video.visible ? 'active' : 'inactive'" :label="video.visible ? 'Tampil' : 'Tersembunyi'" /></td>
                                <td class="is-actions">
                                    <div class="row-actions-group">
                                        <button type="button" class="icon-btn" :disabled="idx === 0" title="Naikkan urutan" aria-label="Naikkan urutan video" @click="moveVideo(idx, -1)">↑</button>
                                        <button type="button" class="icon-btn" :disabled="idx === videos.length - 1" title="Turunkan urutan" aria-label="Turunkan urutan video" @click="moveVideo(idx, 1)">↓</button>
                                        <AppButton type="button" variant="secondary" size="sm" icon="edit" icon-only title="Ubah video" aria-label="Ubah video" @click="openEdit(video)" />
                                        <AppButton type="button" variant="danger" size="sm" icon="delete" icon-only title="Hapus video" aria-label="Hapus video" @click="pendingDelete = video" />
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <StateFeedback
                    v-else
                    state="empty"
                    title="Belum ada video"
                    description="Tambahkan tautan video YouTube resmi sekolah untuk ditampilkan di galeri video."
                />
            </section>

            <Teleport to="body">
                <div v-if="showModal" class="ss-modal-overlay" @click.self="showModal = false">
                    <div class="ss-modal-dialog" role="dialog" aria-modal="true" aria-labelledby="video-dialog-title">
                        <div class="ss-modal-header">
                            <h2 id="video-dialog-title">{{ editing ? 'Ubah video' : 'Tambah video' }}</h2>
                            <button type="button" class="ss-modal-close" aria-label="Tutup dialog" @click="showModal = false">&times;</button>
                        </div>
                        <form class="ss-modal-body" @submit.prevent="submit">
                            <label class="field-group">
                                <span>Judul video</span>
                                <input v-model="form.title" type="text" required maxlength="250" />
                                <em v-if="form.errors.title" class="field-error">{{ form.errors.title }}</em>
                            </label>
                            <label class="field-group">
                                <span>URL atau ID YouTube</span>
                                <input v-model="form.youtube_url" type="text" required placeholder="https://youtu.be/..." />
                                <em v-if="form.errors.youtube_url" class="field-error">{{ form.errors.youtube_url }}</em>
                            </label>
                            <label class="field-group">
                                <span>Deskripsi singkat (opsional)</span>
                                <textarea v-model="form.description" rows="2" maxlength="2000"></textarea>
                            </label>
                            <label class="checkbox-row">
                                <input v-model="form.is_featured" type="checkbox" />
                                <span>Jadikan video unggulan utama</span>
                            </label>
                            <label class="checkbox-row">
                                <input v-model="form.visible" type="checkbox" />
                                <span>Tampilkan di situs publik</span>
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

            <ConfirmDialog
                :open="pendingDelete !== null"
                title="Hapus video?"
                message="Video yang dihapus tidak lagi tampil di situs publik."
                confirm-label="Hapus video"
                @confirm="confirmDelete"
                @cancel="pendingDelete = null"
            />
        </main>
    </AppLayout>
</template>

<style scoped>
.public-videos-view { display: grid; gap: 16px; }
.public-videos-view .panel { padding: 18px 20px; }
.page-head { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px; }
.page-head h1 { margin: 0; font-size: 1.5rem; font-weight: 600; }
.page-head p { margin: 4px 0 0; color: var(--ink-soft); font-size: .875rem; }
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
.field-error { color: #b91c1c; font-style: normal; font-size: .875rem; }
</style>
