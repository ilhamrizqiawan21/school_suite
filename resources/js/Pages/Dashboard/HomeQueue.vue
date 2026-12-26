<script setup lang="ts">
import AppButton from '@/components/AppButton.vue';
import { numberText } from './roleHome';

defineProps<{ items: Array<{ key: string; count: number; title: string; detail?: string; url?: string; action?: string }> }>();
</script>

<template>
    <ul class="home-rows">
        <li v-for="item in items" :key="item.key" class="queue-row">
            <strong class="queue-count">{{ numberText(item.count) }}</strong>
            <div><strong>{{ item.title }}</strong><span v-if="item.detail">{{ item.detail }}</span></div>
            <AppButton v-if="item.url" as="link" :href="item.url">{{ item.action }}</AppButton>
        </li>
    </ul>
</template>

<style scoped>
.queue-row { display: grid; grid-template-columns: 64px minmax(0, 1fr) auto; gap: 16px; align-items: center; padding: 14px 16px; }
.queue-count { font-size: var(--type-3xl); font-weight: var(--weight-bold); line-height: 1; text-align: right; font-variant-numeric: tabular-nums; }
.queue-row > div { display: grid; gap: 2px; overflow-wrap: anywhere; }
.queue-row > div strong { font-weight: var(--weight-semibold); }
.queue-row > div span { color: var(--ink-soft); }
@media (max-width: 560px) {
    .queue-row { grid-template-columns: 52px minmax(0, 1fr); }
    .queue-row > :nth-child(3) { grid-column: 2; justify-self: start; }
}
</style>
