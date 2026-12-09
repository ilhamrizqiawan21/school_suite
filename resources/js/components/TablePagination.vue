<script setup lang="ts">
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';

type PageLink = { url: string | null; label: string; active: boolean };
type Pagination = { current: number; last: number; total: number; previous: string | null; next: string | null };
const props = withDefaults(defineProps<{
    links?: PageLink[];
    pagination?: Pagination;
    page?: number;
    total?: number;
    perPage?: number;
    summary?: string;
}>(), { links: () => [], perPage: 15 });
const emit = defineEmits<{ 'update:page': [page: number] }>();
const clientMode = computed(() => props.page !== undefined && !props.pagination && !props.links.length);
const last = computed(() => props.pagination ? Math.max(1, props.pagination.last) : clientMode.value
    ? Math.max(1, Math.ceil(Math.max(0, props.total ?? 0) / Math.max(1, props.perPage)))
    : Math.max(1, ...props.links.map(link => Number(link.label)).filter(Number.isFinite)));
const current = computed(() => Math.min(last.value, Math.max(1, props.pagination?.current ?? props.page
    ?? Number(props.links.find(link => link.active)?.label || 1))));
const summaryText = computed(() => props.summary ?? `Halaman ${current.value} dari ${last.value}${props.pagination || props.total !== undefined ? ` (${props.pagination?.total ?? props.total} data)` : ''}`);
const clientPages = computed(() => [...new Set([1, current.value - 1, current.value, current.value + 1, last.value])]
    .filter(page => page >= 1 && page <= last.value).sort((a, b) => a - b)
    .flatMap((page, index, pages) => index && page - pages[index - 1] > 1 ? [null, page] : [page]));
const serverLinks = computed<PageLink[]>(() => props.pagination ? [
    { url: props.pagination.previous, label: 'Sebelumnya', active: false },
    { url: null, label: String(current.value), active: true },
    { url: props.pagination.next, label: 'Berikutnya', active: false },
] : props.links);
function formatLabel(raw: string): string {
    const plain = raw.replace(/&laquo;|&raquo;|[\u00ab\u00bb]/g, '').trim();
    if (/^previous$/i.test(plain)) return 'Sebelumnya';
    if (/^next$/i.test(plain)) return 'Berikutnya';
    return plain;
}
function selectPage(page: number) {
    if (page >= 1 && page <= last.value && page !== current.value) emit('update:page', page);
}
</script>

<template>
    <div class="ss-pagination-footer">
        <div class="ss-pagination-summary" role="status" aria-live="polite" aria-atomic="true">{{ summaryText }}</div>
        <nav v-if="last > 1" class="ss-pagination-nav" aria-label="Navigasi halaman tabel">
            <template v-if="clientMode">
                <button type="button" class="ss-page-btn" :disabled="current <= 1" :aria-disabled="current <= 1" @click="selectPage(current - 1)">Sebelumnya</button>
                <template v-for="(number, index) in clientPages" :key="index">
                    <span v-if="number === null" class="ss-page-btn is-disabled" aria-hidden="true">&hellip;</span>
                    <button v-else type="button" class="ss-page-btn" :class="{ 'is-active': number === current }" :aria-label="`Halaman ${number}`" :aria-current="number === current ? 'page' : undefined" @click="selectPage(number)">{{ number }}</button>
                </template>
                <button type="button" class="ss-page-btn" :disabled="current >= last" :aria-disabled="current >= last" @click="selectPage(current + 1)">Berikutnya</button>
            </template>
            <template v-else v-for="(link, index) in serverLinks" :key="index">
                <span v-if="!link.url || link.active" class="ss-page-btn" :class="{ 'is-disabled': !link.active, 'is-active': link.active }" :aria-disabled="!link.active || undefined" :aria-current="link.active ? 'page' : undefined">{{ formatLabel(link.label) }}</span>
                <Link v-else :href="link.url" class="ss-page-btn" :aria-label="/^\d+$/.test(link.label) ? `Halaman ${link.label}` : formatLabel(link.label)" preserve-scroll>{{ formatLabel(link.label) }}</Link>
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
    background: var(--primary-action);
    border-color: var(--primary-action);
    color: var(--topbar-ribbon-ink);
    font-weight: var(--weight-semibold, 600);
}

.ss-page-btn.is-disabled {
    opacity: .45;
    cursor: default;
    border-color: transparent;
    background: transparent;
}
</style>

<style scoped>
.ss-page-btn:focus-visible { outline: 2px solid var(--primary); outline-offset: 2px; }
.ss-page-btn:disabled { opacity: .45; cursor: default; }
</style>
