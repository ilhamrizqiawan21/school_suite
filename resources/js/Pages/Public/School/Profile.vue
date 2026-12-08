<script setup lang="ts">
import { usePublicContentText } from '@/composables/usePublicContentText';
import AppButton from '@/components/AppButton.vue';
import { Link, usePage } from '@inertiajs/vue3';
import Head from '@/components/PublicHead.vue';
import { computed } from 'vue';
import { publicThemeStyle } from '@/composables/publicTheme';
import PublicHeader from '@/components/PublicHeader.vue';

interface SchoolProfile {
    name: string;
    theme?: { primary?: string | null };
    legal_name?: string | null;
    level?: string | null;
    school_status?: string | null;
    accreditation?: string | null;
    address?: string | null;
    phone?: string | null;
    email?: string | null;
    principal_name?: string | null;
    website?: string | null;
    about?: string | null;
    principal_message?: string | null;
    vision?: string | null;
    mission?: string | null;
    logo_url?: string | null;
}

interface NewsItem {
    id: number;
    title: string;
    slug: string;
    excerpt?: string | null;
    published_at?: string | null;
    photos: { id: number; url: string; name?: string | null }[];
}

interface GalleryPhoto {
    id: number;
    title?: string | null;
    caption?: string | null;
    url: string;
}

interface OrganizationMember {
    id: number;
    parent_id?: number | null;
    name: string;
    position: string;
    department?: string | null;
    photo_url?: string | null;
    depth: number;
}

const props = defineProps<{ school: SchoolProfile; news: NewsItem[]; gallery: GalleryPhoto[]; organization: OrganizationMember[] }>();
const preview = computed(() => usePage().props.publicPortalTheme === 'madrasah');
const sampleMission = 'Menguatkan karakter dan kebiasaan belajar.\nMengembangkan literasi, riset, dan kepedulian lingkungan.';
const principalMessage = computed(() => props.school.principal_message || (preview.value
    ? 'Selamat datang di Portal Madrasah. Mari membangun lingkungan belajar yang tertib, terbuka, dan mendorong rasa ingin tahu.'
    : ''));
const vision = computed(() => props.school.vision || (preview.value
    ? 'Mewujudkan madrasah yang berkarakter, unggul dalam pembelajaran, dan peduli lingkungan.'
    : ''));
const missionPoints = computed(() => (props.school.mission || (preview.value ? sampleMission : ''))
    .split(/\r?\n/)
    .map((item) => item.trim())
    .filter(Boolean));
const initial = computed(() => props.school.name.trim().charAt(0).toUpperCase() || 'S');
const themeStyle = computed(() => publicThemeStyle(props.school.theme));
const publicText = usePublicContentText();
</script>

<template>
    <Head :title="school.name" />
    <a class="skip-link" :href="publicText('copy.vue_school_profile', 'href_020', '#main-content')">{{ publicText("copy.vue_school_profile", "text_001", "Lewati ke konten utama") }}</a>
    <main id="main-content" class="public-site school-profile" :style="themeStyle">
        <div class="identity-watermark" aria-hidden="true"><img v-if="school.logo_url" :src="school.logo_url" alt="" /><span v-else>{{ initial }}</span></div>
        <PublicHeader :school="school" active="profile" />

        <section class="madrasah-profile-hero hero" aria-labelledby="hero-title">
            <div class="hero-copy">
                <p class="kicker">{{ school.level || 'Sekolah' }} {{ publicText("copy.vue_school_profile", "text_9001", "· Profil resmi") }}</p>
                <h1 id="hero-title">{{ school.name }}<span class="hero-title-accent">{{ publicText("copy.vue_school_profile", "text_002", "ruang untuk tumbuh bersama.") }}</span></h1>
                <p class="lead">{{ school.about || 'Selamat datang di ruang informasi resmi sekolah kami.' }}</p>
                <div class="hero-actions"><AppButton variant="primary" as="a" :href="publicText('copy.vue_school_profile', 'href_021', '#tentang')" class="primary-button">{{ publicText("copy.vue_school_profile", "text_003", "Kenali sekolah kami") }}</AppButton><Link href="/galeri" class="quiet-link">{{ publicText("copy.vue_school_profile", "text_004", "Lihat galeri sekolah") }}</Link></div>
            </div>
            <div class="hero-visual" :aria-label="publicText('copy.vue_school_profile', 'aria_label_022', 'Identitas sekolah')">
                <div class="hero-empty-visual"><div class="orbit orbit-one" /><div class="orbit orbit-two" /><div class="hero-emblem"><img v-if="school.logo_url" :src="school.logo_url" :alt="'Logo ' + school.name" /><span v-else>{{ initial }}</span></div></div>
                <div class="hero-note"><span>{{ school.school_status || 'Ruang belajar bersama' }}</span><strong>{{ publicText("copy.vue_school_profile", "text_005", "Belajar. Berkarya. Berbagi.") }}</strong><small>{{ publicText("copy.vue_school_profile", "text_9002", "Portofolio resmi") }} {{ school.name }}</small></div>
            </div>
        </section>

        <section class="fact-strip" :aria-label="publicText('copy.vue_school_profile', 'aria_label_023', 'Informasi singkat sekolah')">
            <div v-if="school.level"><span>{{ publicText("copy.vue_school_profile", "text_006", "Jenjang") }}</span><strong>{{ school.level }}</strong></div>
            <div v-if="school.school_status"><span>{{ publicText("copy.vue_school_profile", "text_007", "Status") }}</span><strong>{{ school.school_status }}</strong></div>
            <div v-if="school.accreditation"><span>{{ publicText("copy.vue_school_profile", "text_008", "Akreditasi") }}</span><strong>{{ school.accreditation }}</strong></div>
            <div v-if="school.principal_name"><span>{{ publicText("copy.vue_school_profile", "text_009", "Kepala sekolah") }}</span><strong>{{ school.principal_name }}</strong></div>
        </section>

        <section id="tentang" class="content-section two-column">
            <div><p class="kicker">{{ publicText("copy.vue_school_profile", "text_010", "Tentang sekolah") }}</p><h2>{{ publicText("copy.vue_school_profile", "text_011", "Karakter yang dibangun setiap hari.") }}</h2></div>
            <div class="about-copy"><p>{{ school.about || 'Profil sekolah sedang disiapkan.' }}</p><p v-if="school.legal_name" class="muted">{{ school.legal_name }}</p></div>
        </section>

        <section v-if="principalMessage" id="sambutan" class="message-section">
            <div class="quote-mark" aria-hidden="true">“</div>
            <div><p class="kicker">{{ publicText("copy.vue_school_profile", "text_012", "Sambutan kepala sekolah") }}</p><blockquote>{{ principalMessage }}</blockquote><cite>{{ school.principal_message ? (school.principal_name || 'Kepala Sekolah') : 'Kepala Sekolah' }}</cite></div>
        </section>

        <section v-if="vision || missionPoints.length" id="arah" class="content-section two-column">
            <div><p class="kicker">{{ publicText("copy.vue_school_profile", "text_013", "Arah pendidikan") }}</p><h2>{{ publicText("copy.vue_school_profile", "text_014", "Visi dan Misi") }}</h2><p v-if="preview && (!school.vision || !school.mission)">{{ publicText("copy.vue_school_profile", "text_015", "Pratinjau konten profil") }}</p></div>
            <div class="direction-grid">
                <article v-if="vision"><span>{{ publicText("copy.vue_school_profile", "text_016", "Visi") }}</span><p>{{ vision }}</p></article>
                <article v-if="missionPoints.length"><span>{{ publicText("copy.vue_school_profile", "text_017", "Misi") }}</span><ul><li v-for="mission in missionPoints" :key="mission">{{ mission }}</li></ul></article>
            </div>
        </section>

        <footer id="kontak" class="contact-footer">
            <div><p class="kicker">{{ publicText("copy.vue_school_profile", "text_018", "Hubungi sekolah") }}</p><h2>{{ publicText("copy.vue_school_profile", "text_019", "Mari terhubung.") }}</h2></div>
            <div class="contact-list"><p v-if="school.address">{{ school.address }}</p><a v-if="school.phone" :href="'tel:' + school.phone">{{ school.phone }}</a><a v-if="school.email" :href="'mailto:' + school.email">{{ school.email }}</a><a v-if="school.website" :href="school.website" target="_blank" rel="noreferrer">{{ school.website }}</a></div>
        </footer>
    </main>
</template>

<style scoped>
:global(body){margin:0;background:var(--public-paper)}.school-profile{--ink:var(--public-ink);--muted:var(--public-muted);--paper:var(--public-paper);--deep:var(--public-primary);--gold:var(--public-accent);min-height:100vh;color:var(--ink);background:var(--paper);font-family:var(--font-ui)}.site-header,.hero,.content-section,.fact-strip,.contact-footer{width:min(1180px,calc(100% - 3rem));margin-inline:auto}.site-header{display:flex;align-items:center;justify-content:space-between;gap:2rem;padding:1.4rem 0}.brand{display:flex;align-items:center;gap:.7rem;color:var(--ink);font-size:var(--type-md);font-weight:var(--weight-bold);text-decoration:none}.brand-mark{display:grid;place-items:center;width:2.4rem;height:2.4rem;overflow:hidden;color:var(--deep);background:var(--gold);border-radius:var(--public-radius-md);font-family:var(--font-display);font-size:var(--type-lg)}.brand-mark img{width:100%;height:100%;object-fit:contain;background:var(--public-surface)}.site-nav{display:flex;align-items:center;gap:1.2rem;font-size:var(--type-meta)}.site-nav a{color:var(--muted);text-decoration:none}.site-nav a:hover,.site-nav a:focus-visible{color:var(--ink)}.site-nav .login-link{padding:.65rem .9rem;color:var(--public-on-deep);background:var(--deep);border-radius:var(--public-radius-sm);font-weight:var(--weight-bold)}.hero{display:grid;grid-template-columns:minmax(0,1.15fr) minmax(320px,.85fr);gap:4rem;align-items:center;padding:5rem 0 4.5rem}.kicker{margin:0;color:var(--public-link);font-size:var(--type-meta);font-weight:var(--weight-bold);letter-spacing:.01em}.hero h1{max-width:720px;margin:1rem 0 1.4rem;font-family:var(--font-ui);font-size:clamp(3rem,6vw,6.4rem);font-weight:var(--weight-regular);letter-spacing:-.065em;line-height:.98}.hero h1 em{color:var(--public-link);font-style:normal}.lead{max-width:560px;margin:0;color:var(--muted);font-size:var(--type-md);line-height:1.8}.hero-actions{display:flex;align-items:center;gap:1.2rem;margin-top:2rem}.quiet-link{color:var(--public-link);font-size:var(--type-sm);font-weight:var(--weight-bold);text-decoration:none}.quiet-link:hover,.quiet-link:focus-visible{text-decoration:underline}.hero-visual{position:relative;min-height:450px;overflow:hidden;background:var(--deep);border-radius:var(--public-radius-lg)}.hero-visual:after{position:absolute;right:-8%;bottom:-16%;width:270px;height:270px;border:1px solid color-mix(in srgb,var(--public-accent) 50%,transparent);border-radius:50%;content:""}.orbit{position:absolute;border:1px solid color-mix(in srgb,var(--public-accent) 33%,transparent);border-radius:50%;transform:rotate(-24deg)}.orbit-one{inset:12% -25% 34% 8%}.orbit-two{inset:30% 8% 10% -22%}.hero-emblem{position:absolute;top:20%;left:17%;display:grid;place-items:center;width:145px;height:145px;overflow:hidden;color:var(--deep);background:var(--gold);border-radius:50%;font-family:var(--font-display);font-size:4.5rem}.hero-emblem img{width:100%;height:100%;object-fit:contain;background:var(--public-surface)}.hero-note{position:absolute;right:12%;bottom:14%;display:grid;gap:.35rem;max-width:220px;color:var(--public-on-deep)}.hero-note span{color:var(--gold);font-size:var(--type-meta);font-weight:var(--weight-bold);letter-spacing:.01em}.hero-note strong{font-family:var(--font-ui);font-size:var(--type-2xl);font-weight:var(--weight-regular);line-height:1.05}.hero-note small{color:var(--public-on-deep-muted);font-size:var(--type-meta)}.fact-strip{display:grid;grid-template-columns:repeat(4,1fr);border-top:1px solid var(--public-line-strong);border-bottom:1px solid var(--public-line-strong)}.fact-strip div{display:grid;gap:.3rem;padding:1.15rem 1rem;border-right:1px solid var(--public-line-strong)}.fact-strip div:first-child{padding-left:0}.fact-strip div:last-child{border-right:0}.fact-strip span{color:var(--muted);font-size:var(--type-meta)}.fact-strip strong{font-size:var(--type-md)}.content-section{padding:6rem 0}.two-column{display:grid;grid-template-columns:.75fr 1.25fr;gap:5rem}.two-column h2,.section-heading h2,.contact-footer h2{max-width:420px;margin:.7rem 0 0;font-family:var(--font-ui);font-size:clamp(2rem,3.8vw,3.7rem);font-weight:var(--weight-regular);letter-spacing:-.05em;line-height:1.03}.about-copy>p:first-child{margin:0;font-family:var(--font-display);font-size:clamp(1.55rem,2.5vw,2.35rem);line-height:1.25}.muted{margin-top:1.5rem;color:var(--muted);font-size:var(--type-meta)}.message-section{display:grid;grid-template-columns:110px 1fr;gap:2rem;align-items:start;width:min(1020px,calc(100% - 3rem));margin:0 auto;padding:3.5rem 4rem;color:var(--public-on-deep);background:var(--deep);border-radius:var(--public-radius-md)}.quote-mark{color:var(--gold);font-family:var(--font-display);font-size:8rem;line-height:.55}.message-section blockquote{max-width:760px;margin:1rem 0 1.2rem;font-family:var(--font-display);font-size:clamp(1.8rem,3.4vw,3.3rem);font-weight:var(--weight-regular);letter-spacing:-.04em;line-height:1.12}.message-section cite{color:var(--public-on-deep-muted);font-size:var(--type-meta);font-style:normal}.direction-grid{display:grid;grid-template-columns:1fr 1fr;gap:1.3rem}.direction-grid article{padding:1.5rem 0;border-top:2px solid var(--gold)}.direction-grid article>span{color:var(--public-link);font-size:var(--type-meta);font-weight:var(--weight-bold)}.direction-grid p,.direction-grid li{color:var(--muted);font-size:var(--type-md);line-height:1.75}.direction-grid ul{padding-left:1.1rem}.section-heading{display:flex;align-items:end;justify-content:space-between;gap:2rem;margin-bottom:2rem}.news-list{border-top:1px solid var(--public-line-strong)}.news-row{display:grid;grid-template-columns:120px minmax(0,1fr) auto;gap:1.2rem;align-items:center;padding:1rem 0;color:inherit;border-bottom:1px solid var(--public-line-strong);text-decoration:none}.news-image{display:grid;place-items:center;width:120px;height:88px;overflow:hidden;color:var(--gold);background:var(--deep);font-family:var(--font-ui);font-size:var(--type-3xl)}.news-image img{width:100%;height:100%;object-fit:cover}.news-row small{color:var(--muted);font-size:var(--type-meta)}.news-row h3{margin:.35rem 0;font-family:var(--font-ui);font-size:var(--type-xl);font-weight:var(--weight-regular)}.news-row p{margin:0;color:var(--muted);font-size:var(--type-sm);line-height:1.5}.news-arrow{color:var(--public-link);font-size:var(--type-xl)}.news-row:hover h3,.news-row:focus-visible h3{color:var(--public-link)}.empty-news{padding:2rem 0;color:var(--muted)}.contact-footer{display:grid;grid-template-columns:1fr 1fr;gap:3rem;padding:4rem 0 5rem;border-top:1px solid var(--public-line-strong)}.contact-list{display:grid;align-content:start;gap:.45rem;color:var(--muted);font-size:var(--type-md);line-height:1.6}.contact-list p{margin:0}.contact-list a{color:inherit;text-decoration:none}.contact-list a:hover,.contact-list a:focus-visible{color:var(--ink);text-decoration:underline}.site-nav a:focus-visible, .quiet-link:focus-visible, .news-row:focus-visible, .brand:focus-visible, .contact-list a:focus-visible{outline:2px solid var(--public-primary);outline-offset:2px;border-radius:var(--public-radius-sm)}@media(max-width:800px){.site-header{align-items:flex-start}.site-nav{flex-wrap:wrap;justify-content:flex-end}.hero{grid-template-columns:1fr;gap:2.5rem;padding-top:3.5rem}.hero-visual{min-height:350px}.two-column{grid-template-columns:1fr;gap:2rem}.message-section{padding:2.5rem 2rem}.fact-strip{grid-template-columns:repeat(2,1fr)}.fact-strip div:nth-child(2){border-right:0}.fact-strip div:nth-child(-n+2){border-bottom:1px solid var(--public-line-strong)}.fact-strip div:first-child{padding-left:1rem}}@media(max-width:560px){.site-header,.hero,.content-section,.fact-strip,.contact-footer,.message-section{width:calc(100% - 2rem)}.site-header{display:grid;gap:1rem}.site-nav{justify-content:flex-start;gap:.8rem}.site-nav a:nth-child(-n+3){display:none}.hero h1{font-size:3.2rem}.hero-actions{align-items:flex-start;flex-direction:column;gap:1rem}.hero-visual{min-height:320px}.hero-emblem{left:10%;width:110px;height:110px;font-size:3.5rem}.hero-note{right:8%;bottom:12%;max-width:175px}.hero-note strong{font-size:var(--type-xl)}.message-section{grid-template-columns:1fr;gap:1rem;padding:2rem 1.2rem}.quote-mark{font-size:5rem}.direction-grid,.contact-footer{grid-template-columns:1fr}.section-heading{align-items:flex-start;flex-direction:column}.news-row{grid-template-columns:72px minmax(0,1fr) auto;gap:.7rem}.news-image{width:72px;height:70px}.news-row h3{font-size:var(--type-md)}.news-row p{display:none}.news-arrow{font-size:var(--type-lg)}}
.portfolio-gallery{padding-top:0}.portfolio-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:1rem}.portfolio-card{display:block;overflow:hidden;color:inherit;background:var(--public-surface);border-radius:var(--public-radius-md);text-decoration:none}.portfolio-card:nth-child(2){transform:translateY(1.5rem)}.portfolio-card img{display:block;width:100%;height:230px;object-fit:cover;transition:transform .25s ease}.portfolio-card span{display:block;padding:.7rem .8rem;color:var(--ink);font-family:var(--font-ui);font-size:var(--type-md)}.portfolio-card:hover img,.portfolio-card:focus-visible img{transform:scale(1.03)}@media(max-width:800px){.portfolio-grid{grid-template-columns:repeat(2,1fr)}.portfolio-card:nth-child(2){transform:none}.portfolio-card:nth-child(3){transform:translateY(1rem)}}@media(max-width:560px){.portfolio-grid{grid-template-columns:1fr}.portfolio-card:nth-child(3){transform:none}.portfolio-card img{height:220px}}
.organization-tree{display:grid;gap:.7rem}.organization-node{display:grid;grid-template-columns:5px 48px minmax(0,1fr);gap:.85rem;align-items:center;margin-left:calc(var(--depth) * 1.5rem);padding:1rem 1.1rem;background:var(--public-surface);border:1px solid var(--public-line);border-radius:var(--public-radius-md);box-shadow:var(--public-shadow)}.node-line{height:100%;min-height:52px;background:var(--gold);border-radius:999px}.node-avatar{display:grid;place-items:center;width:48px;height:48px;overflow:hidden;color:var(--deep);background:var(--primary-soft);border-radius:50%;font-family:var(--font-ui);font-size:var(--type-lg)}.node-avatar img{width:100%;height:100%;object-fit:cover}.node-position{color:var(--public-link);font-size:var(--type-meta);font-weight:var(--weight-bold);letter-spacing:.01em}.organization-node h3{margin:.25rem 0 0;font-family:var(--font-ui);font-size:var(--type-xl);font-weight:var(--weight-regular)}.organization-node p{margin:.25rem 0 0;color:var(--muted);font-size:var(--type-meta)}@media(max-width:560px){.organization-node{margin-left:calc(var(--depth) * .65rem)}}
</style>

<style scoped>
.skip-link {
    position: fixed;
    top: -4rem;
    left: 1rem;
    z-index: 10;
    padding: .7rem 1rem;
    color: var(--public-on-deep);
    background: var(--public-deep);
    border-radius: var(--public-radius-sm);
    font-size: var(--type-meta);
    font-weight: var(--weight-bold);
    text-decoration: none;
}

.skip-link:focus { top: 1rem; }
.site-header, .hero, .content-section, .fact-strip, .contact-footer, .service-section { width: min(1180px, calc(100% - 3rem)); }
.hero-title-accent { display: block; color: var(--public-link); }
.hero-meta { display: flex; flex-wrap: wrap; gap: .55rem 1rem; margin-top: 1.8rem; color: var(--muted); font-size: var(--type-meta); }
.hero-meta span { display: flex; align-items: center; gap: .35rem; }
.hero-meta strong { color: var(--ink); font-size: var(--type-md); }
.hero-visual:after { z-index: 2; pointer-events: none; }
.hero-collage { position: absolute; inset: 0; background: var(--deep); }
.hero-photo { position: absolute; display: block; object-fit: cover; filter: saturate(.82); box-shadow: var(--public-shadow); }
.hero-photo-1 { inset: 0 23% 30% 0; width: 77%; height: 70%; border-radius: var(--public-radius-lg); }
.hero-photo-2 { right: 0; bottom: 0; width: 53%; height: 52%; border-top: 10px solid var(--deep); border-left: 10px solid var(--deep); border-radius: var(--public-radius-lg); }
.hero-photo-3 { top: 13%; right: 10%; width: 31%; height: 31%; border: 8px solid var(--deep); border-radius: 50%; object-fit: cover; }
.hero-empty-visual { position: absolute; inset: 0; }
.hero-note { z-index: 3; }
.service-section { padding: 6rem 0 2rem; }
.service-intro { display: grid; grid-template-columns: .75fr 1.25fr; gap: 5rem; margin-bottom: 2rem; }
.service-intro h2 { max-width: 620px; margin: .7rem 0 0; font-family: var(--font-ui); font-size: clamp(2rem, 3.8vw, 3.7rem); font-weight: var(--weight-regular); letter-spacing: -.05em; line-height: 1.03; }
.service-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 1rem; }
.service-card { display: grid; align-content: start; gap: .7rem; min-height: 205px; padding: 1.35rem; color: var(--ink); background: var(--public-surface); border: 1px solid var(--public-line); border-radius: var(--public-radius-md); text-decoration: none; box-shadow: var(--public-shadow); transition: transform .2s ease, box-shadow .2s ease; }
.service-card:hover, .service-card:focus-visible { transform: translateY(-2px); box-shadow: var(--public-shadow); }
.service-number { color: var(--public-link); font-size: var(--type-meta); font-weight: var(--weight-bold); letter-spacing: .01em; }
.service-card strong { font-family: var(--font-ui); font-size: var(--type-xl); font-weight: var(--weight-regular); }
.service-card p { margin: 0; color: var(--muted); font-size: var(--type-meta); line-height: 1.6; }
.service-link { align-self: end; margin-top: auto; color: var(--public-link); font-size: var(--type-meta); font-weight: var(--weight-bold); }
.site-nav a:focus-visible, .quiet-link:focus-visible, .news-row:focus-visible, .brand:focus-visible, .contact-list a:focus-visible, .service-card:focus-visible { outline: 2px solid var(--public-primary); outline-offset: 2px; border-radius: var(--public-radius-sm); }

@media (max-width: 800px) {
    .service-intro { grid-template-columns: 1fr; gap: 2rem; }
    .service-grid { grid-template-columns: repeat(2, 1fr); }
}

@media (max-width: 560px) {
    .site-header, .hero, .content-section, .fact-strip, .contact-footer, .message-section, .service-section { width: calc(100% - 2rem); }
    .hero-photo-1 { inset: 0 15% 28% 0; width: 85%; }
    .hero-photo-2 { width: 62%; height: 50%; }
    .hero-photo-3 { top: 12%; right: 8%; width: 34%; height: 30%; }
    .service-section { padding-top: 4rem; }
    .service-grid { grid-template-columns: 1fr; }
    .service-card { min-height: 170px; }
}

@media (prefers-reduced-motion: reduce) {
    .service-card, .portfolio-card img { transition: none; }
}
</style>
