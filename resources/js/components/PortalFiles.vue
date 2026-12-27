<script setup lang="ts">
import { computed, ref } from 'vue';
import PortalField from '@/components/PortalField.vue';
import { compressImage, MAX_UPLOAD_BYTES } from '@/lib/uploadFile';

/** Beberapa berkas yang bisa ditambah bertahap; berkas terpilih tidak hilang saat memilih lagi. */
const props = withDefaults(defineProps<{ id: string; label: string; errors?: object; name: string; max?: number; help?: string }>(), { errors: () => ({}), max: 5, help: '' });
const files = defineModel<File[]>({ required: true });
const refused = ref('');
const busy = ref(false);
const ALLOWED = ['application/pdf', 'image/jpeg', 'image/png', 'image/webp'];

const error = computed(() => refused.value || Object.entries(props.errors as Record<string, string>).find(([key]) => key === props.name || key.startsWith(`${props.name}.`))?.[1]);
const rules = computed(() => `${props.help ? `${props.help} ` : ''}PDF atau foto, paling banyak ${props.max} berkas, masing-masing 5 MB.`);

const add = async (event: Event) => {
    const input = event.target as HTMLInputElement;
    const picked = Array.from(input.files ?? []);
    busy.value = true;
    refused.value = '';
    const next = [...files.value];
    for (const file of picked) {
        if (!ALLOWED.includes(file.type)) { refused.value = `${file.name} bukan PDF atau foto.`; continue; }
        if (next.length >= props.max) { refused.value = `Paling banyak ${props.max} berkas.`; break; }
        const upload = await compressImage(file);
        if (upload.size > MAX_UPLOAD_BYTES) { refused.value = `${file.name} lebih besar dari 5 MB.`; continue; }
        next.push(upload);
    }
    files.value = next;
    input.value = '';
    busy.value = false;
};
const remove = (index: number) => { files.value = files.value.filter((_, position) => position !== index); };
</script>

<template>
    <PortalField v-slot="{ field }" :id="id" :label="label" :help="rules" :error="error">
        <input v-bind="field" type="file" multiple accept="application/pdf,image/jpeg,image/png,image/webp" :disabled="busy" @change="add">
        <ul v-if="files.length" class="pt-files pt-picked" aria-label="Berkas terpilih">
            <li v-for="(file, index) in files" :key="`${file.name}-${index}`">
                {{ file.name }}
                <button class="pt-button pt-button-secondary pt-button-small" type="button" :aria-label="`Hapus ${file.name}`" @click="remove(index)">Hapus</button>
            </li>
        </ul>
    </PortalField>
</template>
