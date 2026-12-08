<script setup lang="ts">
import { usePublicContentText } from '@/composables/usePublicContentText';
import Head from '@/components/PublicHead.vue';
import { computed } from 'vue';
import PublicHeader from '@/components/PublicHeader.vue';
import { publicThemeStyle } from '@/composables/publicTheme';

interface SchoolBrand {
    name: string;
    logo_url?: string | null;
    theme?: { primary?: string | null };
}

const props = defineProps<{
    school: SchoolBrand;
    title: string;
    eyebrow: string;
    description: string;
    active: 'programs' | 'student-life' | 'contact';
}>();
const themeStyle = computed(() => publicThemeStyle(props.school.theme));
const publicText = usePublicContentText();
</script>

<template>
    <Head :title="`${title} — ${school.name}`" />
    <main class="public-site public-section-page" :style="themeStyle">
        <PublicHeader :school="school" :active="active" />
        <section class="section-hero madrasah-profile-hero" aria-labelledby="section-title">
            <p class="eyebrow">{{ eyebrow }}</p>
            <h1 id="section-title">{{ title }}</h1>
            <p>{{ description }}</p>
        </section>
        <slot />
        <footer class="section-footer">
            <span>{{ school.name }}</span>
            <span>{{ publicText("copy.vue_publicsectionlayout", "text_001", "Informasi resmi sekolah") }}</span>
        </footer>
    </main>
</template>

<style scoped>
:global(body) {
    margin: 0;
    background: var(--public-paper);
}

.public-section-page {
    --ink: var(--public-ink);
    --muted: var(--public-muted);
    --paper: var(--public-paper);
    --deep: var(--public-primary);
    --gold: var(--public-accent);
    min-height: 100vh;
    color: var(--ink);
    background: var(--paper);
    font-family: var(--font-ui);
}

.section-hero,
.section-content,
.section-footer {
    width: min(1180px, calc(100% - 3rem));
    margin-inline: auto;
}

.section-hero {
    padding: clamp(4rem, 9vw, 8rem) 0 4rem;
}

.eyebrow {
    margin: 0;
    color: var(--gold);
    font-size: var(--type-meta);
    font-weight: var(--weight-semibold);
    letter-spacing: .01em;
}

.section-hero h1 {
    max-width: 820px;
    margin: .8rem 0 1.25rem;
    font-family: var(--font-ui);
    font-size: clamp(3rem, 7vw, 6.5rem);
    font-weight: var(--weight-regular);
    letter-spacing: -.065em;
    line-height: .98;
}

.section-hero > p:last-child {
    max-width: 680px;
    margin: 0;
    color: var(--muted);
    font-size: 1.05rem;
    line-height: 1.8;
}

.section-footer {
    display: flex;
    justify-content: space-between;
    gap: 1rem;
    margin-top: 6rem;
    padding: 1.3rem 0 3rem;
    color: var(--muted);
    border-top: 1px solid var(--public-line-strong);
    font-size: var(--type-caption);
}

@media (max-width: 560px) {
    .section-hero,
    .section-content,
    .section-footer {
        width: calc(100% - 2rem);
    }

    .section-footer {
        align-items: flex-start;
        flex-direction: column;
    }
}
</style>
