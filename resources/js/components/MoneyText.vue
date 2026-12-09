<script setup lang="ts">
import { computed } from 'vue';
import { formatMoney } from '@/lib/format';

const props = withDefaults(defineProps<{
    value: number | string | null | undefined;
    fallback?: string;
}>(), {
    fallback: '—',
});

const formatted = computed(() => formatMoney(props.value, { fallback: props.fallback }));
</script>

<template>
    <span>{{ formatted }}</span>
</template>
