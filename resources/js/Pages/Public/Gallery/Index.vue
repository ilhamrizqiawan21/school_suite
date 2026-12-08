<script setup lang="ts">
import { usePublicContentText } from '@/composables/usePublicContentText';
import { Link } from '@inertiajs/vue3';
import Head from '@/components/PublicHead.vue';
import { computed } from 'vue';
import PublicHeader from '@/components/PublicHeader.vue';
import { publicThemeStyle } from '@/composables/publicTheme';

interface GalleryPhoto {
    id: number;
    name?: string | null;
    url: string;
}

interface GalleryAlbum {
    id: number;
    title: string;
    caption?: string | null;
    photos: GalleryPhoto[];
}

const props = defineProps<{
    school: { name: string; logo_url?: string | null; theme?: { primary?: string | null } };
    albums: GalleryAlbum[];
}>();
const themeStyle = computed(() => publicThemeStyle(props.school.theme));
const publicText = usePublicContentText();
</script>

<template>
    <Head :title="`Galeri — ${school.name}`" />
    <main class="public-site public-gallery" :style="themeStyle">
        <div class="identity-watermark" aria-hidden="true"><img v-if="school.logo_url" :src="school.logo_url" alt="" /><span v-else>{{ school.name.slice(0, 1) }}</span></div>
        <PublicHeader :school="school" active="gallery" />

        <section class="gallery-intro"><p class="kicker">{{ publicText("copy.vue_gallery_index", "text_001", "Portofolio sekolah") }}</p><h1>{{ publicText("copy.vue_gallery_index", "text_002", "Ruang untuk momen yang berarti.") }}</h1><p>{{ publicText("copy.vue_gallery_index", "text_9001", "Lihat kegiatan, ruang belajar, dan cerita kecil yang membentuk keseharian") }} {{ school.name }}.</p></section>

        <section class="album-grid" :aria-label="publicText('copy.vue_gallery_index', 'aria_label_007', 'Galeri foto sekolah')">
            <article v-for="album in albums" :key="album.id" class="album-card">
                <div class="album-images">
                    <img v-if="album.photos[0]" class="album-photo album-photo-feature" :src="album.photos[0].url" :alt="album.photos[0].name || album.title" />
                    <div class="album-thumbnails">
                        <img v-for="photo in album.photos.slice(1, 3)" :key="photo.id" class="album-photo" :src="photo.url" :alt="photo.name || album.title" />
                        <span v-if="album.photos.length > 3" class="more-photos">+{{ album.photos.length - 3 }}</span>
                    </div>
                </div>
                <div class="album-copy">
                    <div class="album-meta"><span>{{ publicText("copy.vue_gallery_index", "text_003", "Album foto") }}</span><small>{{ album.photos.length }} {{ publicText("copy.vue_gallery_index", "text_9002", "foto") }}</small></div>
                    <h2>{{ album.title }}</h2>
                    <p v-if="album.caption">{{ album.caption }}</p>
                </div>
            </article>
            <div v-if="!albums.length" class="empty-gallery"><strong>{{ publicText("copy.vue_gallery_index", "text_004", "Galeri sedang disiapkan.") }}</strong><p>{{ publicText("copy.vue_gallery_index", "text_005", "Foto kegiatan dan suasana sekolah akan tampil di sini.") }}</p></div>
        </section>

        <footer><Link href="/" class="back-link">{{ publicText("copy.vue_gallery_index", "text_006", "← Kembali ke beranda") }}</Link></footer>
    </main>
</template>

<style scoped>
:global(body){margin:0;background:var(--public-paper)}.public-gallery{min-height:100vh;padding:1.5rem clamp(1rem,4vw,4rem);color:var(--public-ink);background:var(--public-paper);font-family:var(--font-ui)}.site-header{display:flex;align-items:center;justify-content:space-between;gap:2rem;width:min(1180px,100%);margin:0 auto}.brand{display:flex;align-items:center;gap:.7rem;color:var(--public-ink);font-size:var(--type-md);font-weight:var(--weight-bold);text-decoration:none}.brand-mark{display:grid;place-items:center;width:2.4rem;height:2.4rem;overflow:hidden;color:var(--mix-deep);background:var(--public-accent);border-radius:var(--public-radius-md);font-family:var(--font-display);font-size:var(--type-lg)}.brand-mark img{width:100%;height:100%;object-fit:contain;background:var(--public-surface)}.site-header nav{display:flex;align-items:center;gap:1.1rem;font-size:var(--type-meta)}.site-header nav a{color:var(--public-muted);text-decoration:none}.site-header nav a:hover,.site-header nav a:focus-visible{color:var(--public-ink)}.site-header nav .login-link{padding:.65rem .9rem;color:var(--public-on-deep);background:var(--public-deep);border-radius:var(--public-radius-sm);font-weight:var(--weight-bold)}.gallery-intro{width:min(760px,100%);margin:6rem auto 3.5rem;text-align:center}.kicker{margin:0;color:var(--public-link);font-size:var(--type-meta);font-weight:var(--weight-bold);letter-spacing:.01em}.gallery-intro h1{margin:.9rem 0 1rem;font-family:var(--font-ui);font-size:clamp(2.8rem,6vw,5.8rem);font-weight:var(--weight-regular);letter-spacing:-.065em;line-height:.98}.gallery-intro>p:last-child{max-width:560px;margin:0 auto;color:var(--public-muted);font-size:var(--type-md);line-height:1.8}.album-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:1.2rem;width:min(1180px,100%);margin:0 auto}.album-card{overflow:hidden;background:var(--public-surface);border-radius:var(--public-radius-md);box-shadow:var(--public-shadow)}.album-card:nth-child(3n+2){transform:translateY(2.2rem)}.album-images{display:grid;grid-template-columns:repeat(2,1fr);grid-template-rows:repeat(2,1fr);gap:2px;height:250px;background:var(--public-surface-alt)}.album-images img{display:block;width:100%;height:100%;object-fit:cover}.album-copy{display:grid;gap:.35rem;padding:1rem 1.1rem}.album-copy h2{margin:0;font-family:var(--font-ui);font-size:var(--type-lg);font-weight:var(--weight-regular)}.album-copy p{margin:0;color:var(--public-muted);font-size:var(--type-meta);line-height:1.5}.album-copy small{color:var(--public-link);font-size:var(--type-meta);font-weight:var(--weight-bold)}.empty-gallery{grid-column:1/-1;padding:5rem 1rem;text-align:center;color:var(--public-muted)}.empty-gallery strong{display:block;color:var(--public-ink);font-family:var(--font-ui);font-size:var(--type-xl);font-weight:var(--weight-regular)}.empty-gallery p{margin:.5rem 0 0}footer{width:min(1180px,100%);margin:6rem auto 2rem;padding-top:1.4rem;border-top:1px solid var(--public-line-strong)}@media(max-width:800px){.album-grid{grid-template-columns:repeat(2,minmax(0,1fr))}.album-card:nth-child(3n+2){transform:none}.album-card:nth-child(2n){transform:translateY(1.5rem)}}@media(max-width:560px){.site-header{align-items:flex-start;flex-direction:column;gap:1rem}.site-header nav{flex-wrap:wrap}.gallery-intro{margin-top:4rem}.album-grid{grid-template-columns:1fr}.album-card:nth-child(2n){transform:none}.album-images{height:220px}footer{margin-top:4rem}}
</style>

<style scoped>
.album-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 1.5rem;
}

.album-card:nth-child(3n + 2) {
    transform: none;
}

.album-images {
    display: grid;
    grid-template-columns: minmax(0, 1.45fr) minmax(130px, .75fr);
    grid-template-rows: repeat(2, minmax(0, 1fr));
    gap: .45rem;
    height: 320px;
    padding: .45rem;
    background: var(--public-surface-alt);
}

.album-photo {
    min-width: 0;
    min-height: 0;
    border-radius: var(--public-radius-sm);
}

.album-photo-feature {
    grid-row: 1 / 3;
}

.album-thumbnails {
    position: relative;
    display: grid;
    grid-template-rows: repeat(2, minmax(0, 1fr));
    gap: .45rem;
    min-width: 0;
    min-height: 0;
}

.more-photos {
    position: absolute;
    right: .6rem;
    bottom: .6rem;
    padding: .35rem .5rem;
    color: var(--public-on-deep);
    background: color-mix(in srgb, var(--mix-deep) 85%, transparent);
    border-radius: var(--public-radius-sm);
    font-size: var(--type-meta);
    font-weight: var(--weight-bold);
}

.album-copy {
    min-height: 142px;
    padding: 1.2rem 1.3rem 1.35rem;
}

.album-meta {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 1rem;
    color: var(--public-link);
    font-size: var(--type-meta);
    font-weight: var(--weight-bold);
    letter-spacing: .01em;
}

.album-meta small {
    color: var(--public-muted);
    font-size: var(--type-meta);
    font-weight: var(--weight-bold);
    letter-spacing: 0;
    text-transform: none;
}

.album-copy h2 {
    margin-top: .65rem;
    font-size: 1.4rem;
}

@media (max-width: 560px) {
    .album-grid {
        grid-template-columns: 1fr;
    }

    .album-images {
        height: 260px;
    }

    .album-copy {
        min-height: 0;
    }
}
</style>
