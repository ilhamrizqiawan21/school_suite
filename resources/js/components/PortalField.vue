<script setup lang="ts">
import { computed } from 'vue';

/** Label, keterangan, dan pesan galat untuk satu isian. Pasang `field` pada kontrolnya. */
const props = defineProps<{ id: string; label: string; error?: string; help?: string }>();
const field = computed(() => ({
    id: props.id,
    'aria-describedby': [props.help && `${props.id}-ket`, props.error && `${props.id}-galat`].filter(Boolean).join(' ') || undefined,
    'aria-invalid': props.error ? ('true' as const) : undefined,
}));
</script>

<template>
    <div class="pt-field">
        <label :for="id">{{ label }}</label>
        <p v-if="help" :id="`${id}-ket`" class="pt-help">{{ help }}</p>
        <slot :field="field" />
        <p v-if="error" :id="`${id}-galat`" class="pt-error">{{ error }}</p>
    </div>
</template>
