<script setup lang="ts">
import { Link } from '@inertiajs/vue3';

defineProps<{
    links: Array<{ url: string | null; label: string; active: boolean }>;
    summary?: string;
}>();

function formatLabel(raw: string): string {
    const plain = raw
        .replace(/&laquo;|&raquo;/g, '')
        .replace(/[«»]/g, '')
        .trim();
    if (/^previous$/i.test(plain)) return 'Sebelumnya';
    if (/^next$/i.test(plain)) return 'Berikutnya';
    return plain;
}
</script>

<template>
    <div v-if="links.length > 3 || summary" class="ss-pagination-footer">
        <div v-if="summary" class="ss-pagination-summary">{{ summary }}</div>
        <nav v-if="links.length > 3" class="ss-pagination-nav" aria-label="Navigasi halaman tabel">
            <template v-for="(link, i) in links" :key="i">
                <span v-if="!link.url" class="ss-page-btn is-disabled" aria-disabled="true">
                    {{ formatLabel(link.label) }}
                </span>
                <Link
                    v-else
                    :href="link.url"
                    class="ss-page-btn"
                    :class="{ 'is-active': link.active }"
                    :aria-current="link.active ? 'page' : undefined"
                    preserve-scroll
                >
                    {{ formatLabel(link.label) }}
                </Link>
            </template>
        </nav>
    </div>
</template>

<style scoped>
.ss-pagination-footer {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    padding: 12px 16px;
    border-top: 1px solid var(--line);
    font-size: var(--type-meta, 12px);
    color: var(--ink-soft);
}

.ss-pagination-nav {
    display: inline-flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 6px;
}

.ss-page-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-width: 32px;
    height: 32px;
    padding: 0 10px;
    border: 1px solid var(--line);
    border-radius: var(--control-radius, 6px);
    background: var(--surface);
    color: var(--ink-soft);
    font-size: var(--type-sm, 14px);
    font-weight: var(--weight-medium, 500);
    text-decoration: none;
    white-space: nowrap;
    transition: background .15s ease, border-color .15s ease, color .15s ease;
}

.ss-page-btn:hover:not(.is-disabled):not(.is-active) {
    background: var(--surface-subtle);
    color: var(--ink);
}

.ss-page-btn.is-active {
    background: var(--primary);
    border-color: var(--primary);
    color: #fff;
    font-weight: var(--weight-semibold, 600);
}

.ss-page-btn.is-disabled {
    opacity: .45;
    cursor: default;
    border-color: transparent;
    background: transparent;
}
</style>
