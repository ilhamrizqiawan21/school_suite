<script setup lang="ts">
import { usePublicContentText } from '@/composables/usePublicContentText';
import { Link } from '@inertiajs/vue3';
import Head from '@/components/PublicHead.vue';
import PublicHeader from '@/components/PublicHeader.vue';
import { computed } from 'vue';
import { publicThemeStyle } from '@/composables/publicTheme';
import { formatDate as formatDateShared } from '@/lib/format';
interface Photo { id: number; url: string; name?: string | null; caption?: string | null }
const props = defineProps<{ school: { name: string; logo_url?: string | null; theme?: { primary?: string | null } }; news: { title: string; body: string; published_at?: string | null; photos: Photo[] } }>();
const themeStyle = computed(() => publicThemeStyle(props.school.theme));
const formatDate = (value?: string | null) => formatDateShared(value, { fallback: '' });
const publicText = usePublicContentText();
</script>

<template>
    <Head :title="`${news.title} — ${school.name}`" />
    <main class="public-site article-page" :style="themeStyle"><div class="identity-watermark" aria-hidden="true"><span>{{ school.name.slice(0, 1) }}</span></div><PublicHeader :school="school" active="news" /><article><Link href="/berita" class="back">{{ publicText("copy.vue_news_show", "text_001", "← Kembali ke berita") }}</Link><small>{{ formatDate(news.published_at) }}</small><h1>{{ news.title }}</h1><div class="article-body">{{ news.body }}</div><div v-if="news.photos.length" class="article-gallery"><figure v-for="photo in news.photos" :key="photo.id"><img :src="photo.url" :alt="photo.caption || photo.name || news.title" /><figcaption v-if="photo.caption">{{ photo.caption }}</figcaption></figure></div></article></main>
</template>

<style scoped>
.article-page{min-height:100vh;padding:1.5rem clamp(1rem,4vw,4rem);color:var(--public-ink);background:var(--public-paper)}.article-page .public-site-header{max-width:900px;margin:0 auto}.brand,.back,.login-link{color:var(--public-link);font-weight:var(--weight-bold)}.article-page article{max-width:900px;margin:5rem auto 3rem}.article-page article>small{display:block;margin-top:2rem;color:var(--public-muted)}.article-page h1{max-width:760px;margin:.5rem 0 2rem;font-size:clamp(2rem,5vw,4rem);line-height:1.08;letter-spacing:-.05em}.article-body{white-space:pre-line;color:var(--public-muted-strong);font-size:1.05rem;line-height:1.85}.article-gallery{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:1rem;margin-top:2.5rem}.article-gallery figure{margin:0}.article-gallery img{display:block;width:100%;max-height:420px;object-fit:cover;border-radius:var(--public-radius-lg)}.article-gallery figcaption{margin-top:.4rem;color:var(--public-muted);font-size:var(--type-meta)}@media(max-width:560px){.article-page article{margin-top:3rem}.article-gallery{grid-template-columns:1fr}}
</style>

<style scoped>
:global(body) { margin: 0; background: var(--public-paper); }
.article-page { --ink: var(--public-ink); --muted: var(--public-muted); --paper: var(--public-paper); min-height: 100vh; color: var(--ink); background: var(--paper); }
.article-page .public-site-header { padding: 1.4rem 0 0; }
.brand { color: var(--ink); font-family: var(--font-display); font-size: var(--type-md); text-decoration: none; }
.article-page .public-nav a { color: var(--muted); }
.article-page .public-nav a:hover, .article-page .public-nav a:focus-visible { color: var(--ink); }
.article-page .login-link { padding: .65rem .9rem; color: var(--public-on-deep); background: var(--public-deep); border-radius: var(--public-radius-sm); }
.article-page article { margin-top: 6rem; }
.article-page .back { color: var(--public-link); text-decoration: none; }
.article-page article > small { color: var(--muted); }
.article-page h1 { font-family: var(--font-ui); font-weight: var(--weight-regular); }
.article-body { color: var(--muted); }
.article-gallery figcaption { color: var(--muted); }
.article-page a:focus-visible { outline: 2px solid var(--public-primary); outline-offset: 2px; border-radius: var(--public-radius-sm); }
</style>
