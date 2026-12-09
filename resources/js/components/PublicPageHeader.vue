<script setup lang="ts">
import { Link } from '@inertiajs/vue3';

interface Crumb {
    label: string;
    href?: string;
}

withDefaults(defineProps<{
    title: string;
    description?: string;
    breadcrumbs?: Crumb[];
}>(), {
    description: '',
    breadcrumbs: () => [],
});
</script>

<template>
    <section class="public-page-header" aria-labelledby="public-page-title">
        <nav v-if="breadcrumbs.length" class="public-page-header__breadcrumbs" aria-label="Jejak halaman">
            <template v-for="(crumb, index) in breadcrumbs" :key="`${crumb.label}-${index}`">
                <span v-if="index" class="public-page-header__separator" aria-hidden="true">/</span>
                <Link v-if="crumb.href && index < breadcrumbs.length - 1" :href="crumb.href">{{ crumb.label }}</Link>
                <span v-else :aria-current="index === breadcrumbs.length - 1 ? 'page' : undefined">{{ crumb.label }}</span>
            </template>
        </nav>

        <div class="public-page-header__row">
            <div class="public-page-header__copy">
                <h1 id="public-page-title">{{ title }}</h1>
                <p v-if="description">{{ description }}</p>
            </div>
            <div v-if="$slots.actions" class="public-page-header__actions">
                <slot name="actions" />
            </div>
        </div>
    </section>
</template>

<style>
.public-page-header {
    width: min(1110px, calc(100% - 2rem));
    margin: 0 auto;
    padding: 1.35rem 0 1.1rem;
    color: var(--public-ink, var(--ink));
    background: var(--public-paper, var(--surface));
    border-bottom: 1px solid var(--public-line, var(--line));
}

.public-page-header__breadcrumbs {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: .45rem;
    margin-bottom: .7rem;
    color: var(--public-muted, var(--ink-soft));
    font-size: var(--type-xs);
}

.public-page-header__breadcrumbs a {
    color: var(--public-link, var(--primary));
    text-decoration: none;
}

.public-page-header__breadcrumbs a:hover,
.public-page-header__breadcrumbs a:focus-visible { text-decoration: underline; }
.public-page-header__separator { color: var(--public-muted, var(--ink-faint)); }

.public-page-header__row {
    display: flex;
    align-items: end;
    justify-content: space-between;
    gap: 1.25rem;
}

.public-page-header__copy { min-width: 0; }

.public-page-header h1 {
    margin: 0;
    color: var(--public-ink, var(--ink));
    font-size: var(--type-2xl, 1.5rem);
    font-weight: var(--weight-semibold, 600);
    letter-spacing: -.01em;
    line-height: 1.25;
}

.public-page-header p {
    max-width: 72ch;
    margin: .35rem 0 0;
    color: var(--public-muted, var(--ink-soft));
    font-size: var(--type-sm, .875rem);
    line-height: 1.5;
}

.public-page-header__actions {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: flex-end;
    gap: .5rem;
    flex: 0 0 auto;
}

.public-inner-page .public-page-header ~ main,
.public-inner-page .public-page-header ~ .public-content {
    width: min(1180px, calc(100% - 3rem));
    margin-inline: auto;
}

.public-inner-page .public-page-header ~ main { padding: 1.5rem 0 3.5rem; }

.public-inner-page .app-table {
    width: 100%;
    border-collapse: collapse;
}

.public-inner-page .app-table th,
.public-inner-page .app-table td {
    min-height: 40px;
    padding: .65rem .75rem;
    border-bottom: 1px solid var(--public-line, var(--line));
    vertical-align: middle;
}

.public-inner-page .app-table thead th {
    color: var(--public-ink, var(--ink));
    background: color-mix(in srgb, var(--public-primary, var(--primary)) 8%, transparent);
    font-size: var(--type-sm);
    font-weight: var(--weight-semibold);
}

.public-inner-page .app-table tbody tr:hover { background: color-mix(in srgb, var(--public-primary, var(--primary)) 4%, transparent); }
.public-inner-page .app-table th:first-child,
.public-inner-page .app-table td:first-child { text-align: center; }
.public-inner-page .app-table td[data-align="right"] { text-align: right; font-variant-numeric: tabular-nums; }

.public-inner-page input:not([type="checkbox"]):not([type="radio"]):not([type="file"]),
.public-inner-page select,
.public-inner-page textarea {
    min-height: 36px;
    padding: 6px 12px;
    color: var(--public-ink, var(--ink));
    background: var(--public-surface, var(--surface));
    border: 1px solid var(--public-line-strong, var(--line-strong));
    border-radius: 6px;
    font: inherit;
    font-size: var(--type-sm);
}

.public-inner-page textarea { min-height: 84px; }
.public-inner-page input:focus-visible,
.public-inner-page select:focus-visible,
.public-inner-page textarea:focus-visible {
    outline: 2px solid var(--public-primary, var(--primary));
    outline-offset: 1px;
}

.public-inner-page .public-filter-panel {
    display: grid;
    gap: .75rem;
    padding: 1rem;
    background: var(--public-surface, var(--surface));
    border: 1px solid var(--public-line, var(--line));
}

.public-inner-page .public-content-card {
    padding: 1.25rem;
    background: var(--public-surface, var(--surface));
    border: 1px solid var(--public-line, var(--line));
}

/* Legacy public mastheads remain content-bearing, but follow the shared page surface. */
.public-inner-page .madrasah-service-hero {
    color: var(--public-ink, var(--ink)) !important;
    background: var(--public-surface, var(--surface)) !important;
    border: 1px solid var(--public-line, var(--line));
    box-shadow: none;
}

.public-inner-page .madrasah-service-hero h1,
.public-inner-page .madrasah-service-hero p {
    color: var(--public-ink, var(--ink)) !important;
}

.public-inner-page .madrasah-service-hero h1 span {
    color: var(--public-primary, var(--primary)) !important;
}

.public-inner-page .madrasah-service-hero .madrasah-service-label {
    padding: 0;
    border: 0 !important;
    color: var(--public-primary, var(--primary));
    background: transparent;
}

.public-inner-page .parity-lapor-hero-mesh {
    background: var(--public-paper, var(--surface)) !important;
}

@media (max-width: 560px) {
    .public-page-header {
        width: calc(100% - 2rem);
        padding-top: 1rem;
    }

    .public-page-header__row { align-items: start; flex-direction: column; gap: .8rem; }
    .public-page-header__actions { justify-content: flex-start; }
    .public-inner-page .public-page-header ~ main,
    .public-inner-page .public-page-header ~ .public-content {
        width: calc(100% - 2rem);
    }
}
</style>
