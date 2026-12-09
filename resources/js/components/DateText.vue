<script setup lang="ts">
import { computed } from 'vue';
import { usePage } from '@inertiajs/vue3';
import { formatDate, formatDateTime, type DateInput } from '@/lib/format';

const props = withDefaults(defineProps<{
    value: DateInput;
    endValue?: DateInput;
    weekday?: 'short' | 'long';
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
const formatValue = (value: DateInput, fallback: string) =>
    props.withTime
        ? formatDateTime(value, { timeZone: zone.value, fallback })
        : formatDate(value, { timeZone: zone.value, fallback, weekday: props.weekday });
const formatted = computed(() => {
    if (props.endValue === undefined) return formatValue(props.value, props.fallback);
    const from = formatValue(props.value, '');
    const to = formatValue(props.endValue, '');
    return from && to ? `${from} – ${to}` : from || to || props.fallback;
});
</script>

<template>
    <span>{{ formatted }}</span>
</template>
