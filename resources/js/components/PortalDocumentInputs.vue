<script setup lang="ts">
import { ref } from 'vue';
import PortalField from '@/components/PortalField.vue';
import { compressImage, MAX_UPLOAD_BYTES } from '@/lib/uploadFile';
import type { RequiredDocument } from '@/types/portal-ptsp';

/** Satu pemilih berkas untuk tiap syarat. `stored` adalah nama berkas yang sudah tersimpan di server. */
withDefaults(defineProps<{ documents: RequiredDocument[]; stored: Record<string, { document_id: number; original_name: string }>; errors: object; replacing?: boolean; name?: string; idPrefix?: string }>(), { name: 'attachments', idPrefix: 'syarat' });
defineEmits<{ remove: [documentId: number] }>();
const files = defineModel<Record<string, File>>({ required: true });
const refused = ref<Record<string, string>>({});

const pick = async (key: string, event: Event) => {
    const input = event.target as HTMLInputElement;
    const file = input.files?.[0];
    const { [key]: _previous, ...rest } = files.value;
    const { [key]: _message, ...messages } = refused.value;
    files.value = rest;
    refused.value = messages;
    if (!file) return;
    const upload = await compressImage(file);
    const problem = !['application/pdf', 'image/jpeg', 'image/png', 'image/webp'].includes(upload.type) ? 'Pilih PDF atau foto.'
        : upload.size > MAX_UPLOAD_BYTES ? 'Berkas lebih besar dari 5 MB.' : '';
    if (problem) {
        input.value = '';
        refused.value = { ...messages, [key]: problem };
        return;
    }
    files.value = { ...rest, [key]: upload };
};
</script>

<template>
    <PortalField
        v-for="document in documents" :id="`${idPrefix}-${document.key}`" :key="`${document.key}-${stored[document.key]?.document_id}`" v-slot="{ field }"
        :label="document.required ? document.label : `${document.label} (bila ada)`"
        :help="stored[document.key] ? `Tersimpan: ${stored[document.key].original_name}` : undefined"
        :error="refused[document.key] || (errors as Record<string, string>)[`${name}.${document.key}`]"
    >
        <input v-bind="field" type="file" accept="application/pdf,image/jpeg,image/png,image/webp" :required="document.required && !stored[document.key]" @change="pick(document.key, $event)">
        <button v-if="stored[document.key] && !replacing" class="pt-button pt-button-secondary pt-button-small pt-below" type="button" :aria-label="`Hapus ${stored[document.key].original_name}`" @click="$emit('remove', stored[document.key].document_id)">Hapus berkas tersimpan</button>
    </PortalField>
</template>
