<script setup lang="ts">
import { computed } from 'vue';

import { STATUS_MAP, type StatusTone } from '../lib/statusTone';
export type { StatusTone } from '../lib/statusTone';

const props = withDefaults(defineProps<{
    status: string;
    label?: string;
    tone?: StatusTone;
    size?: 'sm' | 'md';
}>(), {
    label: undefined,
    tone: undefined,
    size: 'md',
});


const normalizedKey = computed(() => props.status.trim().toLowerCase());
const resolved = computed(() => STATUS_MAP[normalizedKey.value] ?? {
    label: props.status,
    tone: 'neutral' as StatusTone,
    icon: 'M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z',
});

const displayLabel = computed(() => props.label || resolved.value.label);
const displayTone = computed(() => props.tone || resolved.value.tone);
</script>

<template>
    <span class="ss-status-badge" :class="[`ss-status-badge--${displayTone}`, `ss-status-badge--${size}`]">
        <svg class="ss-status-badge__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" :d="resolved.icon" />
        </svg>
        <span>{{ displayLabel }}</span>
    </span>
</template>

<style scoped>
.ss-status-badge {
    display: inline-flex;
    align-items: center;
    gap: .3rem;
    min-height: 22px;
    height: 22px;
    padding: 0 8px;
    border-radius: var(--radius-pill, 999px);
    font-size: var(--type-xs, 12px);
    font-weight: var(--weight-medium, 500);
    line-height: 1;
    white-space: nowrap;
    border: 1px solid transparent;
}

.ss-status-badge--sm {
    min-height: 22px;
    height: 22px;
    padding: 0 8px;
    font-size: var(--type-xs, 12px);
}

.ss-status-badge__icon {
    width: 12px;
    height: 12px;
    flex: 0 0 auto;
}

.ss-status-badge--neutral {
    color: var(--ink-soft, #536174);
    background: var(--surface-strong, #edf1f7);
    border-color: var(--line, #dee4ee);
}

.ss-status-badge--info {
    color: var(--info, #3167b9);
    background: var(--info-soft, #e6effd);
    border-color: color-mix(in srgb, var(--info, #3167b9) 24%, transparent);
}

.ss-status-badge--warning {
    color: var(--warning, #80500d);
    background: var(--warning-soft, #fff1d5);
    border-color: color-mix(in srgb, var(--warning, #80500d) 26%, transparent);
}

.ss-status-badge--success {
    color: var(--success, #277450);
    background: var(--success-soft, #e1f2e8);
    border-color: color-mix(in srgb, var(--success, #277450) 24%, transparent);
}

.ss-status-badge--danger {
    color: var(--destructive, #b13f38);
    background: var(--destructive-soft, #fbe9e7);
    border-color: var(--delete-line, #f4c6cd);
}
</style>
