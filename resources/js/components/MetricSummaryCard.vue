<script setup lang="ts">
import { Link } from '@inertiajs/vue3';

withDefaults(defineProps<{
    label: string;
    value: string | number;
    note?: string;
    icon: string;
    href?: string;
    tone?: 'blue' | 'green' | 'amber' | 'violet' | 'rose' | 'slate';
}>(), {
    tone: 'blue',
});
</script>

<template>
    <component
        :is="href ? Link : 'article'"
        :href="href"
        class="ss-metric-card"
        :class="[`ss-metric-card--${tone}`, { 'ss-metric-card--link': Boolean(href) }]"
    >
        <div class="ss-metric-head">
            <span class="ss-metric-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24"><path :d="icon" /></svg>
            </span>
            <span class="ss-metric-label">{{ label }}</span>
        </div>
        <strong class="ss-metric-value">{{ value }}</strong>
        <small v-if="note" class="ss-metric-note">{{ note }}</small>
        <slot />
    </component>
</template>

<style scoped>
/* Kartu informasi berciri pembeda (standar-ui-project rule 11): garis aksen atas 3 px,
 * tile ikon bertint kategori, isi rata kiri, angka berwarna foreground. */
.ss-metric-card {
    --metric-accent: #2563eb;
    position: relative;
    display: grid;
    grid-template-columns: auto minmax(0, 1fr);
    grid-template-areas:
        "icon label"
        "value value"
        "note note";
    align-items: center;
    column-gap: 12px;
    row-gap: 4px;
    min-width: 0;
    padding: 16px;
    color: var(--ink);
    text-align: left;
    background: var(--surface);
    border: 1px solid var(--line);
    border-top: 3px solid var(--metric-accent);
    border-radius: 8px;
}

.ss-metric-card--link {
    text-decoration: none;
    cursor: pointer;
    transition: transform .15s ease-out, box-shadow .15s ease-out, border-color .15s ease-out;
}

.ss-metric-card--link:hover {
    transform: translateY(-1px);
    border-color: color-mix(in srgb, var(--metric-accent) 40%, var(--line));
    box-shadow: 0 6px 16px -10px rgb(15 23 42 / 28%);
}

.ss-metric-card--link:active { transform: scale(.99); }

.ss-metric-card--link:focus-visible {
    outline: 2px solid var(--primary);
    outline-offset: 2px;
}

.ss-metric-card--blue { --metric-accent: #2563eb; }
.ss-metric-card--green { --metric-accent: #16a34a; }
.ss-metric-card--amber { --metric-accent: #d97706; }
.ss-metric-card--violet { --metric-accent: #7c3aed; }
.ss-metric-card--rose { --metric-accent: #e11d48; }
.ss-metric-card--slate { --metric-accent: #475569; }

.ss-metric-head { display: contents; }

.ss-metric-icon {
    grid-area: icon;
    display: grid;
    place-items: center;
    width: 40px;
    height: 40px;
    color: var(--metric-accent);
    background: color-mix(in srgb, var(--metric-accent) 12%, var(--surface));
    border-radius: 8px;
}

.ss-metric-icon svg {
    width: 20px;
    height: 20px;
    fill: none;
    stroke: currentColor;
    stroke-width: 1.75;
    stroke-linecap: round;
    stroke-linejoin: round;
}

.ss-metric-label {
    grid-area: label;
    min-width: 0;
    color: var(--ink-soft);
    font-size: var(--type-sm);
    font-weight: var(--weight-medium);
    line-height: 1.25;
}

.ss-metric-value {
    grid-area: value;
    display: block;
    margin: 8px 0 0;
    color: var(--ink);
    font-size: var(--type-3xl);
    font-weight: var(--weight-bold);
    font-variant-numeric: tabular-nums;
    letter-spacing: -.01em;
    line-height: 1.2;
}

.ss-metric-note {
    grid-area: note;
    display: block;
    color: var(--ink-soft);
    font-size: var(--type-xs);
    line-height: 1.4;
}

@media (prefers-reduced-motion: reduce) {
    .ss-metric-card--link { transition: none; }
    .ss-metric-card--link:hover { transform: none; }
}
</style>
