<script setup lang="ts">
import AppButton from '@/components/AppButton.vue';
import { useForm } from '@inertiajs/vue3';
import { computed, nextTick, ref, watch } from 'vue';
import type { PublicSectionRecord, PublicSectionTypeOption } from './types';

const props = defineProps<{
    open: boolean;
    pageSlug: string;
    section: PublicSectionRecord | null;
    typeCatalog: PublicSectionTypeOption[];
}>();

const emit = defineEmits<{ close: [] }>();
const dialogRef = ref<HTMLElement | null>(null);

const form = useForm({
    key: '',
    type: 'text',
    visible: true,
    visible_from: '',
    visible_until: '',
    eyebrow: '',
    title: '',
    subtitle: '',
    body: '',
    cta_label: '',
    cta_url: '',
    media_alt: '',
    media: null as File | null,
    remove_media: false,
    options: {} as Record<string, string | number | boolean | null>,
});

watch(() => [props.open, props.section], async () => {
    if (!props.open) return;
    form.clearErrors();
    if (props.section) {
        form.key = props.section.key;
        form.type = props.section.type;
        form.visible = props.section.visible;
        form.visible_from = props.section.visible_from ?? '';
        form.visible_until = props.section.visible_until ?? '';
        form.eyebrow = props.section.eyebrow ?? '';
        form.title = props.section.title ?? '';
        form.subtitle = props.section.subtitle ?? '';
        form.body = props.section.body ?? '';
        form.cta_label = props.section.cta_label ?? '';
        form.cta_url = props.section.cta_url ?? '';
        form.media_alt = props.section.media_alt ?? '';
        form.media = null;
        form.remove_media = false;
        form.options = { ...(props.section.options ?? {}) } as Record<string, string | number | boolean | null>;
    } else {
        form.reset();
        form.type = props.typeCatalog[0]?.value ?? 'text';
        form.visible = true;
        form.options = {};
    }
    await nextTick();
    dialogRef.value?.querySelector<HTMLElement>('input, select, textarea, button')?.focus();
}, { immediate: true });

const activeTypeSpec = computed(() => props.typeCatalog.find((t) => t.value === form.type));
const allowsField = (field: string) => activeTypeSpec.value?.fields.allowed.includes(field) ?? false;
const allowsOption = (opt: string) => {
    const opts = activeTypeSpec.value?.fields.option_allowed ?? [];
    return opts.includes('*') || opts.includes(opt);
};
const needsAltWarning = computed(() => (Boolean(form.media) || (Boolean(props.section?.media_url) && !form.remove_media)) && !form.media_alt.trim());

const onFileChange = (e: Event) => {
    const input = e.target as HTMLInputElement;
    form.media = input.files?.[0] ?? null;
    if (form.media) form.remove_media = false;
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
    if (props.section) {
        form.transform((data) => ({ ...data, _method: 'put' }))
            .post(`/situs-publik/halaman/${props.pageSlug}/sections/${props.section.id}`, {
                forceFormData: true,
                preserveScroll: true,
                onSuccess: () => emit('close'),
            });
        return;
    }

    form.transform((data) => data)
        .post(`/situs-publik/halaman/${props.pageSlug}/sections`, {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => emit('close'),
        });
};
</script>

<template>
    <Teleport to="body">
        <div v-if="open" class="ss-modal-overlay" @click.self="close" @keydown="onKeydown">
            <div ref="dialogRef" class="ss-modal-dialog ss-modal-dialog--wide" role="dialog" aria-modal="true" aria-labelledby="section-editor-title">
                <div class="ss-modal-header">
                    <h2 id="section-editor-title">{{ section ? `Ubah section: ${section.title || section.key}` : 'Tambah section baru' }}</h2>
                    <button type="button" class="ss-modal-close" aria-label="Tutup dialog" @click="close">&times;</button>
                </div>

                <form class="ss-modal-body" @submit.prevent="submit">
                    <div v-if="!section" class="grid-2">
                        <label class="field-group">
                            <span>Jenis section</span>
                            <select v-model="form.type">
                                <option v-for="item in typeCatalog" :key="item.value" :value="item.value">{{ item.label }}</option>
                            </select>
                            <em v-if="form.errors.type" class="field-error">{{ form.errors.type }}</em>
                        </label>

                        <label class="field-group">
                            <span>Kode unik section</span>
                            <input v-model="form.key" type="text" required pattern="[a-z0-9_-]+" placeholder="mis. pengumuman-khusus" />
                            <em v-if="form.errors.key" class="field-error">{{ form.errors.key }}</em>
                        </label>
                    </div>

                    <label v-if="allowsField('eyebrow')" class="field-group">
                        <span>Label atas (eyebrow)</span>
                        <input v-model="form.eyebrow" type="text" maxlength="200" />
                        <em v-if="form.errors.eyebrow" class="field-error">{{ form.errors.eyebrow }}</em>
                    </label>

                    <label v-if="allowsField('title')" class="field-group">
                        <span>Judul section</span>
                        <input v-model="form.title" type="text" maxlength="400" />
                        <em v-if="form.errors.title" class="field-error">{{ form.errors.title }}</em>
                    </label>

                    <label v-if="allowsField('subtitle')" class="field-group">
                        <span>Subjudul / ringkasan</span>
                        <textarea v-model="form.subtitle" rows="2" maxlength="2000"></textarea>
                        <em v-if="form.errors.subtitle" class="field-error">{{ form.errors.subtitle }}</em>
                    </label>

                    <label v-if="allowsField('body')" class="field-group">
                        <span>Isi teks</span>
                        <textarea v-model="form.body" rows="4" maxlength="10000"></textarea>
                        <em v-if="form.errors.body" class="field-error">{{ form.errors.body }}</em>
                    </label>

                    <div v-if="allowsField('cta_label') || allowsField('cta_url')" class="grid-2">
                        <label v-if="allowsField('cta_label')" class="field-group">
                            <span>Label tombol (CTA)</span>
                            <input v-model="form.cta_label" type="text" maxlength="120" />
                            <em v-if="form.errors.cta_label" class="field-error">{{ form.errors.cta_label }}</em>
                        </label>
                        <label v-if="allowsField('cta_url')" class="field-group">
                            <span>Tautan tombol (URL)</span>
                            <input v-model="form.cta_url" type="text" maxlength="500" placeholder="/layanan/ptsp" />
                            <em v-if="form.errors.cta_url" class="field-error">{{ form.errors.cta_url }}</em>
                        </label>
                    </div>

                    <div v-if="allowsField('media_path')" class="media-box">
                        <div class="field-group">
                            <span>Gambar section (JPG, PNG, WebP, maks. 2 MB)</span>
                            <input type="file" accept="image/jpeg,image/png,image/webp" @change="onFileChange" />
                            <em v-if="form.errors.media" class="field-error">{{ form.errors.media }}</em>
                        </div>
                        <div v-if="section?.media_url && !form.remove_media" class="media-preview">
                            <img :src="section.media_url" :alt="form.media_alt || 'Pratinjau gambar section'" />
                            <AppButton type="button" variant="secondary" size="sm" @click="form.remove_media = true">Hapus gambar</AppButton>
                        </div>
                        <label class="field-group">
                            <span>Teks alternatif gambar (alt)</span>
                            <input v-model="form.media_alt" type="text" maxlength="200" placeholder="Jelaskan isi gambar untuk aksesibilitas" />
                            <em v-if="needsAltWarning" class="field-warn">Disarankan mengisi teks alternatif agar gambar ramah pembaca layar.</em>
                        </label>
                    </div>

                    <div v-if="allowsField('visible_from')" class="grid-2">
                        <label class="field-group">
                            <span>Mulai tayang (opsional)</span>
                            <input v-model="form.visible_from" type="datetime-local" />
                            <em v-if="form.errors.visible_from" class="field-error">{{ form.errors.visible_from }}</em>
                        </label>
                        <label class="field-group">
                            <span>Berakhir tayang (opsional)</span>
                            <input v-model="form.visible_until" type="datetime-local" />
                            <em v-if="form.errors.visible_until" class="field-error">{{ form.errors.visible_until }}</em>
                        </label>
                    </div>

                    <div v-if="allowsOption('variant')" class="grid-2">
                        <label class="field-group">
                            <span>Tingkat pengumuman</span>
                            <select v-model="form.options.variant">
                                <option value="info">Informasi</option>
                                <option value="warning">Peringatan</option>
                                <option value="urgent">Mendesak</option>
                            </select>
                        </label>
                    </div>

                    <div v-if="allowsOption('empty_message') || allowsOption('limit')" class="grid-2">
                        <label v-if="allowsOption('empty_message')" class="field-group">
                            <span>Pesan saat data kosong</span>
                            <input v-model="form.options.empty_message" type="text" maxlength="255" />
                        </label>
                        <label v-if="allowsOption('limit')" class="field-group">
                            <span>Jumlah item tampil</span>
                            <input v-model.number="form.options.limit" type="number" min="1" max="24" />
                        </label>
                    </div>

                    <label class="checkbox-row">
                        <input v-model="form.visible" type="checkbox" />
                        <span>Tampilkan section ini di situs publik</span>
                    </label>

                    <div class="ss-modal-footer">
                        <AppButton type="button" variant="secondary" :disabled="form.processing" @click="close">Batal</AppButton>
                        <AppButton type="submit" variant="primary" :disabled="form.processing">
                            {{ form.processing ? 'Menyimpan...' : 'Simpan ke draft' }}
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
    max-width: 640px;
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
.field-group select,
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
.media-preview img { width: 96px; height: 64px; object-fit: cover; border-radius: 6px; border: 1px solid var(--line); }
.checkbox-row { display: inline-flex; align-items: center; gap: 8px; font-size: 0.875rem; cursor: pointer; }
.field-error { color: #b91c1c; font-style: normal; font-size: 0.8125rem; }
.field-warn { color: #92400e; font-style: normal; font-size: 0.8125rem; }
</style>
