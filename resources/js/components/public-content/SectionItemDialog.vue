<script setup lang="ts">
import AppButton from '@/components/AppButton.vue';
import { useForm } from '@inertiajs/vue3';
import { computed, nextTick, ref, watch } from 'vue';
import type { PublicSectionItemRecord, PublicSectionRecord } from './types';

const props = defineProps<{
    open: boolean;
    pageSlug: string;
    section: PublicSectionRecord | null;
    item: PublicSectionItemRecord | null;
}>();

const emit = defineEmits<{ close: [] }>();
const dialogRef = ref<HTMLElement | null>(null);
const featuresText = ref('');

const form = useForm({
    visible: true,
    visible_from: '',
    visible_until: '',
    title: '',
    subtitle: '',
    body: '',
    badge: '',
    icon: '',
    image_alt: '',
    image: null as File | null,
    remove_image: false,
    link_url: '',
    link_label: '',
    meta: {} as Record<string, string | number | boolean | string[] | null>,
});

const isCards = computed(() => props.section?.type === 'cards');
const needsAltWarning = computed(() => (Boolean(form.image) || (Boolean(props.item?.image_url) && !form.remove_image)) && !form.image_alt.trim());

watch(() => [props.open, props.item], async () => {
    if (!props.open) return;
    form.clearErrors();
    if (props.item) {
        form.visible = props.item.visible;
        form.visible_from = props.item.visible_from ?? '';
        form.visible_until = props.item.visible_until ?? '';
        form.title = props.item.title ?? '';
        form.subtitle = props.item.subtitle ?? '';
        form.body = props.item.body ?? '';
        form.badge = props.item.badge ?? '';
        form.icon = props.item.icon ?? '';
        form.image_alt = props.item.image_alt ?? '';
        form.image = null;
        form.remove_image = false;
        form.link_url = props.item.link_url ?? '';
        form.link_label = props.item.link_label ?? '';
        form.meta = { ...(props.item.meta ?? {}) } as Record<string, string | number | boolean | string[] | null>;
        const feat = Array.isArray(props.item.meta?.features) ? props.item.meta.features : [];
        featuresText.value = feat.map(String).join('\n');
    } else {
        form.reset();
        form.visible = true;
        form.meta = {};
        featuresText.value = '';
    }
    await nextTick();
    dialogRef.value?.querySelector<HTMLElement>('input, textarea, button')?.focus();
}, { immediate: true });

const onFileChange = (e: Event) => {
    const input = e.target as HTMLInputElement;
    form.image = input.files?.[0] ?? null;
    if (form.image) form.remove_image = false;
};

const close = () => {
    if (!form.processing) emit('close');
};

const onKeydown = (e: KeyboardEvent) => {
    if (e.key === 'Escape') {
        e.preventDefault();
        close();
    }
};

const submit = () => {
    if (!props.section) return;
    const features = featuresText.value
        .split('\n')
        .map((line) => line.trim())
        .filter(Boolean);

    const payloadMeta = isCards.value ? { ...form.meta, features } : form.meta;

    if (props.item) {
        form.transform((data) => ({ ...data, meta: payloadMeta, _method: 'put' }))
            .post(`/situs-publik/halaman/${props.pageSlug}/sections/${props.section.id}/items/${props.item.id}`, {
                forceFormData: true,
                preserveScroll: true,
                onSuccess: () => emit('close'),
            });
        return;
    }

    form.transform((data) => ({ ...data, meta: payloadMeta }))
        .post(`/situs-publik/halaman/${props.pageSlug}/sections/${props.section.id}/items`, {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => emit('close'),
        });
};
</script>

<template>
    <Teleport to="body">
        <div v-if="open && section" class="ss-modal-overlay" @click.self="close" @keydown="onKeydown">
            <div ref="dialogRef" class="ss-modal-dialog" role="dialog" aria-modal="true" aria-labelledby="item-editor-title">
                <div class="ss-modal-header">
                    <h2 id="item-editor-title">{{ item ? 'Ubah item' : 'Tambah item baru' }}</h2>
                    <button type="button" class="ss-modal-close" aria-label="Tutup dialog" @click="close">&times;</button>
                </div>

                <form class="ss-modal-body" @submit.prevent="submit">
                    <label class="field-group">
                        <span>Judul item</span>
                        <input v-model="form.title" type="text" maxlength="300" required />
                        <em v-if="form.errors.title" class="field-error">{{ form.errors.title }}</em>
                    </label>

                    <label v-if="isCards" class="field-group">
                        <span>Subjudul singkat</span>
                        <input v-model="form.subtitle" type="text" maxlength="1000" />
                    </label>

                    <label v-if="!isCards" class="field-group">
                        <span>Deskripsi / isi</span>
                        <textarea v-model="form.body" rows="3" maxlength="5000"></textarea>
                    </label>

                    <div v-if="isCards" class="grid-2">
                        <label class="field-group">
                            <span>Badge (opsional)</span>
                            <input v-model="form.badge" type="text" maxlength="80" placeholder="mis. Unggulan" />
                        </label>
                        <label class="field-group">
                            <span>Nama ikon (opsional)</span>
                            <input v-model="form.icon" type="text" maxlength="80" placeholder="mis. flask-conical" />
                        </label>
                    </div>

                    <div v-if="isCards" class="grid-2">
                        <label class="field-group">
                            <span>Tautan URL (opsional)</span>
                            <input v-model="form.link_url" type="text" maxlength="500" />
                        </label>
                        <label class="field-group">
                            <span>Label tautan (opsional)</span>
                            <input v-model="form.link_label" type="text" maxlength="120" />
                        </label>
                    </div>

                    <label v-if="isCards" class="field-group">
                        <span>Daftar fitur (satu per baris, opsional)</span>
                        <textarea v-model="featuresText" rows="3" placeholder="Laboratorium lengkap&#10;Pendampingan riset"></textarea>
                    </label>

                    <div v-if="isCards" class="media-box">
                        <div class="field-group">
                            <span>Foto item (JPG, PNG, WebP, maks. 2 MB)</span>
                            <input type="file" accept="image/jpeg,image/png,image/webp" @change="onFileChange" />
                            <em v-if="form.errors.image" class="field-error">{{ form.errors.image }}</em>
                        </div>
                        <div v-if="item?.image_url && !form.remove_image" class="media-preview">
                            <img :src="item.image_url" :alt="form.image_alt || 'Pratinjau item'" />
                            <AppButton type="button" variant="secondary" size="sm" @click="form.remove_image = true">Hapus foto</AppButton>
                        </div>
                        <label class="field-group">
                            <span>Teks alternatif foto (alt)</span>
                            <input v-model="form.image_alt" type="text" maxlength="200" />
                            <em v-if="needsAltWarning" class="field-warn">Disarankan mengisi teks alternatif agar foto ramah pembaca layar.</em>
                        </label>
                    </div>

                    <div v-if="isCards" class="grid-2">
                        <label class="field-group">
                            <span>Mulai tayang (opsional)</span>
                            <input v-model="form.visible_from" type="datetime-local" />
                        </label>
                        <label class="field-group">
                            <span>Berakhir tayang (opsional)</span>
                            <input v-model="form.visible_until" type="datetime-local" />
                        </label>
                    </div>

                    <label class="checkbox-row">
                        <input v-model="form.visible" type="checkbox" />
                        <span>Tampilkan item ini</span>
                    </label>

                    <div class="ss-modal-footer">
                        <AppButton type="button" variant="secondary" :disabled="form.processing" @click="close">Batal</AppButton>
                        <AppButton type="submit" variant="primary" :disabled="form.processing">
                            {{ form.processing ? 'Menyimpan...' : 'Simpan item' }}
                        </AppButton>
                    </div>
                </form>
            </div>
        </div>
    </Teleport>
</template>

<style scoped>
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
    max-width: 600px;
    max-height: 90vh;
    overflow-y: auto;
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
.ss-modal-body { display: grid; gap: 14px; padding: 18px 20px; }
.ss-modal-footer { display: flex; justify-content: flex-end; gap: 8px; padding-top: 8px; border-top: 1px solid var(--line); }
.grid-2 { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 12px; }
.field-group { display: grid; gap: 6px; font-size: 0.875rem; }
.field-group span { font-weight: 500; color: var(--ink); }
.field-group input,
.field-group textarea {
    width: 100%;
    padding: 8px 10px;
    border: 1px solid var(--line);
    border-radius: 8px;
    background: var(--surface);
    color: var(--ink);
}
.media-box { display: grid; gap: 10px; padding: 12px; border: 1px solid var(--line); border-radius: 8px; background: var(--surface-subtle); }
.media-preview { display: flex; align-items: center; gap: 12px; }
.media-preview img { width: 88px; height: 60px; object-fit: cover; border-radius: 6px; border: 1px solid var(--line); }
.checkbox-row { display: inline-flex; align-items: center; gap: 8px; font-size: 0.875rem; cursor: pointer; }
.field-error { color: #b91c1c; font-style: normal; font-size: 0.8125rem; }
.field-warn { color: #92400e; font-style: normal; font-size: 0.8125rem; }
</style>
