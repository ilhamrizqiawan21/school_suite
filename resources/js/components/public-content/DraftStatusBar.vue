<script setup lang="ts">
import AppButton from '@/components/AppButton.vue';
import { Link, useForm } from '@inertiajs/vue3';
import { nextTick, ref, watch } from 'vue';
import type { DraftStatus } from './types';

const props = withDefaults(defineProps<{
    draftStatus: DraftStatus;
    previewUrl?: string;
}>(), {
    previewUrl: '/',
});

const showPublishDialog = ref(false);
const publishMode = ref<'now' | 'schedule'>('now');
const dialogRef = ref<HTMLElement | null>(null);

const form = useForm({
    expected_revision: props.draftStatus.current_revision,
    note: '',
    publish_at: '',
});

watch(() => props.draftStatus.current_revision, (rev) => {
    form.expected_revision = rev;
});

const openPublishDialog = async () => {
    form.expected_revision = props.draftStatus.current_revision;
    form.clearErrors();
    publishMode.value = 'now';
    showPublishDialog.value = true;
    await nextTick();
    dialogRef.value?.querySelector<HTMLElement>('input, textarea, button')?.focus();
};

const closeDialog = () => {
    if (!form.processing) {
        showPublishDialog.value = false;
    }
};

const handleKeydown = (e: KeyboardEvent) => {
    if (e.key === 'Escape') {
        e.preventDefault();
        closeDialog();
    }
};

const submitPublish = () => {
    const endpoint = publishMode.value === 'schedule' ? '/situs-publik/jadwalkan' : '/situs-publik/terbitkan';
    form.post(endpoint, {
        preserveScroll: true,
        onSuccess: () => {
            showPublishDialog.value = false;
            form.reset('note', 'publish_at');
        },
    });
};

const previewHref = () => {
    const sep = props.previewUrl.includes('?') ? '&' : '?';
    return `${props.previewUrl}${sep}preview_draft=1`;
};

const formatDate = (iso: string | null) => {
    if (!iso) return '';
    return new Date(iso).toLocaleString('id-ID', { dateStyle: 'medium', timeStyle: 'short' });
};
</script>

<template>
    <div class="draft-status-bar" :class="{ 'is-dirty': draftStatus.draft_changes_count > 0 }" role="region" aria-label="Status draft situs publik">
        <div class="draft-status-bar__info">
            <span class="draft-status-bar__badge">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 20h9M16.5 3.5a2.121 2.121 0 1 1 3 3L7 19l-4 1 1-4L16.5 3.5z" />
                </svg>
                <strong v-if="draftStatus.draft_changes_count > 0">Draft · {{ draftStatus.draft_changes_count }} perubahan belum terbit</strong>
                <strong v-else>Semua perubahan sudah terbit</strong>
            </span>
            <span class="draft-status-bar__meta">
                <template v-if="draftStatus.active_revision">
                    Revisi aktif #{{ draftStatus.active_revision.revision_no }}
                    <template v-if="draftStatus.active_revision.published_at"> · {{ formatDate(draftStatus.active_revision.published_at) }}</template>
                </template>
                <template v-else>Belum ada revisi terbit</template>
                <template v-if="draftStatus.scheduled_revision">
                    · Terjadwal #{{ draftStatus.scheduled_revision.revision_no }} ({{ formatDate(draftStatus.scheduled_revision.publish_at) }})
                </template>
            </span>
        </div>

        <div class="draft-status-bar__actions">
            <Link href="/situs-publik/riwayat" class="draft-bar-link">Riwayat revisi</Link>
            <AppButton variant="secondary" size="sm" as="a" :href="previewHref()" target="_blank" rel="noreferrer">Pratinjau draft</AppButton>
            <AppButton v-if="draftStatus.can_publish" variant="primary" size="sm" type="button" @click="openPublishDialog">
                Terbitkan perubahan
            </AppButton>
            <span v-else class="draft-status-bar__operator-note">Menunggu persetujuan admin</span>
        </div>
    </div>

    <Teleport to="body">
        <div v-if="showPublishDialog" class="ss-modal-overlay" @click.self="closeDialog" @keydown="handleKeydown">
            <div ref="dialogRef" class="ss-modal-dialog" role="dialog" aria-modal="true" aria-labelledby="publish-dialog-title">
                <div class="ss-modal-header">
                    <h2 id="publish-dialog-title">Terbitkan perubahan ke situs publik</h2>
                    <button type="button" class="ss-modal-close" aria-label="Tutup dialog" @click="closeDialog">&times;</button>
                </div>

                <div class="ss-modal-body">
                    <div v-if="(form.errors as Record<string, string>).expected_revision" class="notice error" role="alert">
                        <strong>Konflik revisi terdeteksi:</strong> {{ (form.errors as Record<string, string>).expected_revision }}
                    </div>
                    <div v-if="(form.errors as Record<string, string>).sections" class="notice error" role="alert">
                        {{ (form.errors as Record<string, string>).sections }}
                    </div>

                    <p class="text-sm text-[var(--ink-soft)]">
                        {{ draftStatus.draft_changes_count }} perubahan pada tabel draft akan disimpan sebagai snapshot revisi baru (#{{ draftStatus.current_revision + 1 }}).
                    </p>

                    <div class="mode-toggle" role="radiogroup" aria-label="Waktu terbit">
                        <label class="mode-option">
                            <input v-model="publishMode" type="radio" value="now" />
                            <span>Terbitkan sekarang</span>
                        </label>
                        <label class="mode-option">
                            <input v-model="publishMode" type="radio" value="schedule" />
                            <span>Jadwalkan terbit</span>
                        </label>
                    </div>

                    <label v-if="publishMode === 'schedule'" class="field-group">
                        <span>Waktu terbit</span>
                        <input v-model="form.publish_at" type="datetime-local" required />
                        <em v-if="form.errors.publish_at" class="field-error">{{ form.errors.publish_at }}</em>
                    </label>

                    <label class="field-group">
                        <span>Catatan revisi (opsional)</span>
                        <input v-model="form.note" type="text" maxlength="255" placeholder="Mis. Pembaruan hero dan jadwal pengumuman" />
                        <em v-if="form.errors.note" class="field-error">{{ form.errors.note }}</em>
                    </label>
                </div>

                <div class="ss-modal-footer">
                    <AppButton variant="secondary" type="button" :disabled="form.processing" @click="closeDialog">Batal</AppButton>
                    <AppButton variant="primary" type="button" :disabled="form.processing" @click="submitPublish">
                        {{ form.processing ? 'Memproses...' : (publishMode === 'schedule' ? 'Simpan jadwal' : 'Terbitkan sekarang') }}
                    </AppButton>
                </div>
            </div>
        </div>
    </Teleport>
</template>

<style scoped>
.draft-status-bar {
    position: sticky;
    top: 8px;
    z-index: 20;
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 10px 16px;
    min-height: 44px;
    padding: 8px 14px;
    border: 1px solid var(--line);
    border-radius: 10px;
    background: var(--surface);
    box-shadow: var(--shadow-sm);
}
.draft-status-bar.is-dirty {
    border-color: #eab308;
    background: #fefce8;
}
.draft-status-bar__info {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 8px 12px;
    font-size: 0.875rem;
}
.draft-status-bar__badge {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    color: var(--ink);
}
.draft-status-bar.is-dirty .draft-status-bar__badge { color: #854d0e; }
.draft-status-bar__meta { color: var(--ink-soft); font-size: 0.8125rem; }
.draft-status-bar__actions { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; }
.draft-bar-link {
    display: inline-flex;
    align-items: center;
    min-height: 32px;
    padding: 4px 10px;
    border: 1px solid var(--line);
    border-radius: 7px;
    background: var(--surface);
    color: var(--ink);
    font-size: 0.8125rem;
    font-weight: 500;
    text-decoration: none;
}
.draft-bar-link:hover { border-color: var(--primary); color: var(--primary-strong); }
.draft-status-bar__operator-note {
    padding: 4px 10px;
    border-radius: 6px;
    background: var(--surface-subtle);
    color: var(--ink-soft);
    font-size: 0.8125rem;
}
.ss-modal-overlay {
    position: fixed;
    inset: 0;
    z-index: 60;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 16px;
    background: rgba(15, 23, 42, 0.55);
}
.ss-modal-dialog {
    width: 100%;
    max-width: 520px;
    border: 1px solid var(--line);
    border-radius: 12px;
    background: var(--surface);
    box-shadow: var(--shadow-lg, 0 20px 45px rgba(0, 0, 0, 0.2));
}
.ss-modal-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 16px 20px;
    border-bottom: 1px solid var(--line);
}
.ss-modal-header h2 { margin: 0; font-size: 1.05rem; font-weight: 600; }
.ss-modal-close {
    width: 32px;
    height: 32px;
    border: 0;
    border-radius: 6px;
    background: transparent;
    color: var(--ink-soft);
    font-size: 1.35rem;
    cursor: pointer;
}
.ss-modal-close:hover { background: var(--surface-subtle); color: var(--ink); }
.ss-modal-body { display: grid; gap: 14px; padding: 18px 20px; }
.ss-modal-footer {
    display: flex;
    justify-content: flex-end;
    gap: 8px;
    padding: 14px 20px;
    border-top: 1px solid var(--line);
}
.mode-toggle { display: flex; flex-wrap: wrap; gap: 14px; }
.mode-option { display: inline-flex; align-items: center; gap: 6px; font-size: 0.875rem; cursor: pointer; }
.field-group { display: grid; gap: 6px; font-size: 0.875rem; }
.field-group span { font-weight: 500; color: var(--ink); }
.field-group input {
    width: 100%;
    padding: 8px 10px;
    border: 1px solid var(--line);
    border-radius: 8px;
    background: var(--surface);
    color: var(--ink);
}
.field-error { color: #b91c1c; font-style: normal; font-size: 0.8125rem; }
</style>
