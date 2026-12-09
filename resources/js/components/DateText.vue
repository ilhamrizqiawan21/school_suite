<script setup lang="ts">
import { computed } from 'vue';
import { usePage } from '@inertiajs/vue3';
import { formatDate, formatDateTime, type DateInput } from '@/lib/format';

const props = withDefaults(defineProps<{
    value: DateInput;
    withTime?: boolean;
    fallback?: string;
    timeZone?: string;
}>(), {
    withTime: false,
    fallback: '—',
    timeZone: undefined,
});

const page = usePage();
const zone = computed(() => props.timeZone || (page.props.schoolTimezone as string | undefined) || 'Asia/Jakarta');
const formatted = computed(() =>
    props.withTime
        ? formatDateTime(props.value, { timeZone: zone.value, fallback: props.fallback })
        : formatDate(props.value, { timeZone: zone.value, fallback: props.fallback }),
);
</script>

<template>
    <span>{{ formatted }}</span>
</template>
