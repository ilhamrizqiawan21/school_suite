<script setup lang="ts">
import { appUrl } from '@/lib/appUrl';
import { usePublicContentText } from '@/composables/usePublicContentText';
import { router } from '@inertiajs/vue3';
import Head from '@/components/PublicHead.vue';
import { computed, onMounted, onUnmounted, ref } from 'vue';
import PublicHeader from '@/components/PublicHeader.vue';
import PublicPageHeader from '@/components/PublicPageHeader.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import MetricSummaryCard from '@/components/MetricSummaryCard.vue';
import StateFeedback from '@/components/StateFeedback.vue';
import { publicThemeStyle } from '@/composables/publicTheme';
const publicText = usePublicContentText();

interface AlumniEntry {
    id: number;
    full_name: string;
    graduation_year: number;
    major_or_class?: string | null;
    current_status?: string;
    status_label: string;
    institution_or_company?: string | null;
    position_or_program?: string | null;
    scholarship_info?: string | null;
    testimonial?: string | null;
    contact_email?: string | null;
    contact_phone?: string | null;
}

interface Opportunity {
    id: number;
    title: string;
    excerpt?: string | null;
    url: string;
}

const props = defineProps<{
    school: { name: string; logo_url?: string | null; theme?: { primary?: string | null } };
    summary: { total: number; studying: number; working: number; entrepreneur: number };
    statistics: { statuses: { status: string; label: string; total: number }[]; campuses: { name: string; total: number }[] };
    directory: {
        data: AlumniEntry[];
        total: number;
        current_page: number;
        last_page: number;
        per_page: number | 'all';
        years: { graduation_year: number; total: number }[];
        majors: string[];
    };
    spotlight: AlumniEntry[];
    filters: { search?: string; graduation_year?: string | number; current_status?: string; major_or_class?: string };
    statusOptions: { value: string; label: string }[];
    opportunities: { careers: Opportunity[]; scholarships: Opportunity[] };
    section?: string;
    contentBlocks?: Record<string, Record<string, any>>;
}>();

const heroBlock = computed(() => props.contentBlocks?.['alumni.hero'] ?? {});

const themeStyle = computed(() => publicThemeStyle(props.school.theme));
const query = ref(props.filters.search || '');
const heroQuery = ref(props.filters.search || '');
const year = ref(String(props.filters.graduation_year || ''));
const status = ref(props.filters.current_status || '');
const major = ref(props.filters.major_or_class || '');
const pageSize = ref(props.directory.per_page);
const view = ref<'gallery' | 'grid' | 'table'>('gallery');
const activeSection = ref(props.section || 'directory');
const searching = ref(false);
const careerSearch = ref('');
const scholarshipSearch = ref('');
const ekartuQuery = ref('');
const ekartuMatched = ref<{ id: number; full_name: string; graduation_year: number; major_or_class?: string | null; has_ekta?: boolean } | null>(null);
const ekartuSearched = ref(false);
const ekartuLoading = ref(false);
const selectedAlumnus = ref<AlumniEntry | null>(null);
const showStatsModal = ref(false);

const handleCustomTab = (event: Event) => {
    const detail = (event as CustomEvent<{ tab?: string }>).detail;
    if (detail?.tab) {
        selectTab(detail.tab);
        document.getElementById('ika-portal-tabs')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }
};

const handleCustomModal = (event: Event) => {
    const detail = (event as CustomEvent<{ modal?: string }>).detail;
    if (detail?.modal === 'stats') {
        showStatsModal.value = true;
    }
};

onMounted(() => {
    window.addEventListener('ika:select-tab', handleCustomTab);
    window.addEventListener('ika:open-modal', handleCustomModal);
    try {
        const saved = localStorage.getItem('alumni_theme_preference');
        if (saved && ['blue', 'red', 'green'].includes(saved)) {
            document.body.dataset.ikaTheme = saved;
            document.querySelectorAll('[data-ika-theme]').forEach((btn) => {
                btn.setAttribute('aria-pressed', String((btn as HTMLElement).dataset.ikaTheme === saved));
            });
        }
    } catch (_) {}
});

onUnmounted(() => {
    window.removeEventListener('ika:select-tab', handleCustomTab);
    window.removeEventListener('ika:open-modal', handleCustomModal);
});

const portalTabs = computed(() => [
    { id: 'directory', title: publicText("copy.vue_alumni_home", "text_12001", "Direktori Alumni"), icon: 'users', tone: 'text-[var(--public-primary)]' },
    { id: 'tracer', title: publicText("copy.vue_alumni_home", "text_12002", "Tracer Study Mandiri"), icon: 'pen-to-square', tone: 'text-[var(--gold)]' },
    { id: 'careers', title: `Bursa Karir (${props.opportunities.careers.length})`, icon: 'briefcase', tone: 'text-[var(--green)]' },
    { id: 'scholarships', title: `Pusat Beasiswa (${props.opportunities.scholarships.length})`, icon: 'graduation-cap', tone: 'text-[var(--violet)]' },
    { id: 'kta', title: publicText("copy.vue_alumni_home", "text_12003", "E-KTA Digital"), icon: 'id-card', tone: 'text-[var(--gold)]' },
]);

const services = computed(() => [
    {
        title: publicText("copy.vue_alumni_home", "text_12004", "Direktori Temu Alumni"),
        description: publicText("copy.vue_alumni_home", "text_12005", "Pencarian interaktif teman seangkatan, jaringan profesional, kontak lintas jurusan, dan persebaran domisili di seluruh Indonesia."),
        href: '/alumni#direktori-alumni',
        tab: 'directory',
        icon: 'users',
        iconBox: 'bg-[var(--primary-soft)] text-[var(--public-primary)]',
        linkColor: 'text-[var(--public-primary)] hover:opacity-80',
        action: 'Jelajahi Direktori',
    },
    {
        title: publicText("copy.vue_alumni_home", "text_12006", "Tracer Study Terintegrasi"),
        description: publicText("copy.vue_alumni_home", "text_12007", "Pendataan resmi kelanjutan studi, karir instansi, dan wirausaha untuk peningkatan akreditasi madrasah serta evaluasi kurikulum."),
        href: '/layanan/tracer-alumni',
        icon: 'chart-line',
        iconBox: 'bg-[var(--green-soft)] text-[var(--green)]',
        linkColor: 'text-[var(--green)] hover:opacity-80',
        action: 'Isi Tracer Study',
    },
    {
        title: publicText("copy.vue_alumni_home", "text_12008", "Bursa Karir & Info Magang"),
        description: publicText("copy.vue_alumni_home", "text_12009", "Peluang kerja aktif dari BUMN, swasta terpercaya, dan jejaring bisnis alumni untuk lulusan baru maupun tenaga profesional."),
        href: '/alumni?section=careers#ika-portal-tabs',
        tab: 'careers',
        icon: 'briefcase',
        iconBox: 'bg-[var(--gold-soft)] text-[var(--gold)]',
        linkColor: 'text-[var(--gold)] hover:opacity-80',
        action: `Lihat Lowongan (${props.opportunities.careers.length})`,
    },
    {
        title: publicText("copy.vue_alumni_home", "text_12010", "Pusat Info Beasiswa"),
        description: publicText("copy.vue_alumni_home", "text_12011", "Informasi lengkap beasiswa KIP Kuliah, beasiswa santri Kemenag, beasiswa prestasi PTN/PTS, serta program beasiswa unggulan S1/S2."),
        href: '/alumni?section=scholarships#ika-portal-tabs',
        tab: 'scholarships',
        icon: 'graduation-cap',
        iconBox: 'bg-[var(--violet-soft)] text-[var(--violet)]',
        linkColor: 'text-[var(--violet)] hover:opacity-80',
        action: `Peluang Beasiswa (${props.opportunities.scholarships.length})`,
    },
    {
        title: publicText("copy.vue_alumni_home", "text_12012", "KTA Digital & Legalisir Online"),
        description: publicText("copy.vue_alumni_home", "text_12013", "Cetak Kartu Tanda Anggota (KTA) resmi ber-QR Code secara instan dan nikmati kemudahan pengajuan legalisir ijazah online tanpa antre."),
        href: '/layanan/tracer-alumni#alumni-kta',
        tab: 'kta',
        icon: 'id-card',
        iconBox: 'bg-[var(--red-soft)] text-[var(--red)]',
        linkColor: 'text-[var(--red)] hover:opacity-80',
        action: 'Cetak KTA',
    },
    {
        title: publicText("copy.vue_alumni_home", "text_12014", "Mentorship & Almamater Care"),
        description: publicText("copy.vue_alumni_home", "text_12015", "Ruang kontribusi alumni untuk adik-adik kelas melalui webinar persiapan masuk PTN, pelatihan skill kerja, dan kegiatan sosial madrasah."),
        href: '/kontak',
        icon: 'handshake-angle',
        iconBox: 'bg-[var(--info-soft)] text-[var(--blue)]',
        linkColor: 'text-[var(--blue)] hover:opacity-80',
        action: 'Bangun Kolaborasi',
    },
]);

const shortcuts = computed(() => [
    { title: publicText("copy.vue_alumni_home", "text_12004", "Direktori Temu Alumni"), subtitle: publicText("copy.vue_alumni_home", "text_12016", "Pencarian Teman Seangkatan"), href: '/alumni#direktori-alumni', tab: 'directory', icon: 'users', tone: 'text-[var(--gold)]' },
    { title: publicText("copy.vue_alumni_home", "text_12002", "Tracer Study Mandiri"), subtitle: publicText("copy.vue_alumni_home", "text_12017", "Pembaruan Status & Karir"), href: '/layanan/tracer-alumni', icon: 'pen-to-square', tone: 'text-[var(--gold)]' },
    { title: publicText("copy.vue_alumni_home", "text_12018", "Bursa Karir & Magang"), subtitle: `${props.opportunities.careers.length} Lowongan Terverifikasi`, href: '/alumni?section=careers#ika-portal-tabs', tab: 'careers', icon: 'briefcase', tone: 'text-[var(--green)]' },
    { title: publicText("copy.vue_alumni_home", "text_12019", "Pusat Beasiswa"), subtitle: `${props.opportunities.scholarships.length} Peluang Aktif`, href: '/alumni?section=scholarships#ika-portal-tabs', tab: 'scholarships', icon: 'graduation-cap', tone: 'text-[var(--violet)]' },
    { title: publicText("copy.vue_alumni_home", "text_12020", "KTA Digital Resmi"), subtitle: publicText("copy.vue_alumni_home", "text_12021", "Kartu Anggota Ber-QR Code"), href: '/layanan/tracer-alumni#alumni-kta', tab: 'kta', icon: 'id-card', tone: 'text-[var(--gold)]' },
    { title: publicText("copy.vue_alumni_home", "text_12022", "Legalisir Ijazah Online"), subtitle: publicText("copy.vue_alumni_home", "text_12023", "Layanan Legalisir Tanpa Antre"), href: '/layanan/legalisir', icon: 'certificate', tone: 'text-[var(--red)]' },
    { title: publicText("copy.vue_alumni_home", "text_12024", "Statistik & Capaian"), subtitle: publicText("copy.vue_alumni_home", "text_12025", "Sebaran Kampus & Karir"), href: '#statistik-alumni', modal: 'stats', icon: 'chart-pie', tone: 'text-[var(--blue)]' },
]);

const groupedByYear = computed(() => {
    const groups = new Map<number, { year: number; total: number; items: AlumniEntry[] }>();
    for (const y of props.directory.years) {
        groups.set(y.graduation_year, { year: y.graduation_year, total: y.total, items: [] });
    }
    for (const entry of props.directory.data) {
        if (!groups.has(entry.graduation_year)) {
            groups.set(entry.graduation_year, { year: entry.graduation_year, total: 1, items: [] });
        }
        groups.get(entry.graduation_year)!.items.push(entry);
    }
    return [...groups.values()].filter((g) => g.items.length > 0);
});

const filteredCareers = computed(() => {
    const q = careerSearch.value.trim().toLowerCase();
    if (!q) return props.opportunities.careers;
    return props.opportunities.careers.filter((item) => `${item.title} ${item.excerpt || ''}`.toLowerCase().includes(q));
});

const filteredScholarships = computed(() => {
    const q = scholarshipSearch.value.trim().toLowerCase();
    if (!q) return props.opportunities.scholarships;
    return props.opportunities.scholarships.filter((item) => `${item.title} ${item.excerpt || ''}`.toLowerCase().includes(q));
});

const statusSegments = computed(() => {
    const colors: Record<string, string> = { studying: 'var(--gold)', working: 'var(--green)', civil_servant: 'var(--blue)', job_seeking: 'var(--violet)', entrepreneur: 'var(--public-accent)', freelance: 'var(--public-primary)', homemaker: 'var(--pink)', retired: 'var(--ink-faint)', training: 'var(--green)', other: 'var(--public-link)' };
    const total = props.statistics.statuses.reduce((sum, item) => sum + item.total, 0);
    let offset = 0;
    return props.statistics.statuses.map((item) => {
        const size = total ? item.total / total * 100 : 0;
        const segment = { ...item, color: colors[item.status] || 'var(--green)', size, offset };
        offset += size;
        return segment;
    });
});
const summaryMetrics = computed(() => [
    { label: 'Total alumni terdata', value: summaryValue(props.summary.total), icon: 'M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2M9 11a4 4 0 1 0-0.01 0M17 11a4 4 0 1 0 0-0.01M22 21v-2a4 4 0 0 0-3-3.87', tone: 'blue' as const },
    { label: 'Kuliah di kampus', value: summaryValue(props.summary.studying), icon: 'M22 10 12 5 2 10l10 5 10-5Zm-16 3.5V17l6 3 6-3v-3.5', tone: 'amber' as const },
    { label: 'Karir dan instansi', value: summaryValue(props.summary.working), icon: 'M3 21h18M5 21V9h4v12M15 21V5h4v16M9 21v-8h6v8', tone: 'green' as const },
    { label: 'Wirausaha dan bisnis', value: summaryValue(props.summary.entrepreneur), icon: 'M20 7h-4V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v2H4a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V9a2 2 0 0 0-2-2Zm-10-2h4v2h-4V5Z', tone: 'violet' as const },
]);
function summaryValue(value: number) {
    return value > 0 ? value : '—';
}
const campusScale = computed(() => Math.max(1, ...props.statistics.campuses.map((item) => item.total)));
const campusTicks = computed(() => Array.from({ length: Math.min(4, campusScale.value) + 1 }, (_, index) => {
    const steps = Math.min(4, campusScale.value);
    return Math.round(index * campusScale.value / steps);
}));

function filterDirectory(page = 1) {
    searching.value = true;
    router.get(
        '/alumni',
        {
            search: query.value || undefined,
            graduation_year: year.value || undefined,
            current_status: status.value || undefined,
            major_or_class: major.value || undefined,
            per_page: pageSize.value,
            page,
        },
        {
            preserveScroll: true,
            preserveState: true,
            replace: true,
            only: ['directory', 'filters'],
            onFinish: () => {
                searching.value = false;
            },
        },
    );
}

function submitHeroSearch() {
    query.value = heroQuery.value;
    activeSection.value = 'directory';
    filterDirectory(1);
    document.getElementById('direktori-alumni')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
}

function applyQuickStatus(statusValue: string) {
    status.value = statusValue;
    activeSection.value = 'directory';
    filterDirectory(1);
    document.getElementById('direktori-alumni')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
}

function openYearGrid(selectedYear: number) {
    year.value = String(selectedYear);
    view.value = 'grid';
    filterDirectory(1);
}

function resetDirectory() {
    query.value = '';
    heroQuery.value = '';
    year.value = '';
    status.value = '';
    major.value = '';
    filterDirectory(1);
}

function selectTab(section: string) {
    activeSection.value = section;
}

function handleShortcutClick(event: MouseEvent, item: { tab?: string; modal?: string }) {
    if (item.modal === 'stats') {
        event.preventDefault();
        showStatsModal.value = true;
        return;
    }
    if (item.tab) {
        event.preventDefault();
        selectTab(item.tab);
        const target = item.tab === 'directory' ? 'direktori-alumni' : 'ika-portal-tabs';
        document.getElementById(target)?.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }
}

async function checkEkartu() {
    const q = ekartuQuery.value.trim();
    ekartuSearched.value = true;
    if (q.length < 2) {
        ekartuMatched.value = null;
        return;
    }
    ekartuLoading.value = true;
    try {
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
        const res = await fetch(appUrl('/alumni/cek-ekta'), {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                ...(csrfToken ? { 'X-CSRF-TOKEN': csrfToken } : {}),
            },
            body: JSON.stringify({ query: q }),
        });
        if (res.ok) {
            const data = await res.json();
            ekartuMatched.value = data.matched || null;
        } else {
            ekartuMatched.value = null;
        }
    } finally {
        ekartuLoading.value = false;
    }
}

const initials = (name: string) =>
    name
        .trim()
        .split(/\s+/)
        .slice(0, 2)
        .map((part) => part[0])
        .join('')
        .toUpperCase();
</script>

<template>
    <Head :title="`PORTAL ALUMNI (IKA) - ${school.name}`" />
    <div class="ika-home-page public-inner-page" :style="themeStyle">
        <PublicHeader :school="school" />

        <PublicPageHeader
            :title="heroBlock.title || 'Portal alumni'"
            :description="heroBlock.description || `Wadah resmi penelusuran lulusan, jejaring karir, dan kontribusi alumni ${school.name}.`"
            :breadcrumbs="[{ label: 'Beranda', href: '/' }, { label: 'Alumni' }]"
        />

        <section id="statistik-alumni" class="alumni-summary-strip" aria-label="Ringkasan alumni">
            <MetricSummaryCard v-for="metric in summaryMetrics" :key="metric.label" v-bind="metric" />
        </section>

        <!-- ================= 4. LUXURY HERO SECTION (12-KOLOM) ================= -->
        <section v-if="contentBlocks?.['alumni.hero']?.visible !== false" class="ika-home-hero" aria-labelledby="ika-home-title">
            <div class="ika-hero-glow ika-hero-glow--top" aria-hidden="true"></div>
            <div class="ika-hero-glow ika-hero-glow--bottom" aria-hidden="true"></div>

            <div class="ika-home-container ika-hero-grid">
                <!-- Left 7 Columns -->
                <div class="ika-hero-left">
                    <p class="ika-home-badge">
                        <span class="animate-pulse"></span>
                        <span>{{ heroBlock.badge || 'Official alumni network dan career hub' }}</span>
                    </p>

                    <h1 id="ika-home-title">
                        {{ heroBlock.title || 'Temu Silaturahmi,' }} <span>{{ heroBlock.highlight || 'Keluarga Besar Alumni' }}</span> {{ publicText("copy.vue_alumni_home", "text_001", "& Karir") }}
                    </h1>

                    <p class="ika-home-description">
                        <template v-if="heroBlock.description">{{ heroBlock.description }}</template>
                        <template v-else>{{ publicText("copy.vue_alumni_home", "text_002", "Wadah resmi penelusuran lulusan (") }}<em>{{ publicText("copy.vue_alumni_home", "text_003", "tracer study") }}</em>{{ publicText("copy.vue_alumni_home", "text_9001", "), jejaring karir profesional, peluang beasiswa perguruan tinggi, bursa kerja aktif, dan kontribusi nyata bagi almamater tercinta") }} {{ school.name }}.</template>
                    </p>

                    <form action="/alumni#direktori-alumni" method="get" class="ika-home-search" @submit.prevent="submitHeroSearch">
                        <label for="ika-alumni-search" class="sr-only">{{ publicText("copy.vue_alumni_home", "text_004", "Cari alumni") }}</label>
                        <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                        <input
                            id="ika-alumni-search"
                            v-model="heroQuery"
                            name="search"
                            type="search"
                            maxlength="150"
                            :placeholder="publicText('copy.vue_alumni_home', 'placeholder_101', 'Cari nama alumni, kampus (PTN/PTS), instansi, atau profesi...')"
                        />
                        <button type="submit">{{ publicText("copy.vue_alumni_home", "text_005", "Cari Alumni") }}</button>
                    </form>

                    <div class="ika-home-filters">
                        <strong><i class="fa-solid fa-bolt" aria-hidden="true"></i> {{ publicText("copy.vue_alumni_home", "text_006", "Filter Cepat:") }}</strong>
                        <a :href="publicText('copy.vue_alumni_home', 'href_102', '/alumni?current_status=studying#direktori-alumni')" @click.prevent="applyQuickStatus('studying')">{{ publicText("copy.vue_alumni_home", "text_007", "🎓 Kuliah") }}</a>
                        <a :href="publicText('copy.vue_alumni_home', 'href_103', '/alumni?current_status=working#direktori-alumni')" @click.prevent="applyQuickStatus('working')">{{ publicText("copy.vue_alumni_home", "text_008", "💼 Bekerja") }}</a>
                        <a :href="publicText('copy.vue_alumni_home', 'href_104', '/alumni?current_status=civil_servant#direktori-alumni')" @click.prevent="applyQuickStatus('civil_servant')">{{ publicText("copy.vue_alumni_home", "text_009", "🏛️ ASN/TNI/Polri") }}</a>
                        <a :href="publicText('copy.vue_alumni_home', 'href_105', '/alumni?current_status=entrepreneur#direktori-alumni')" @click.prevent="applyQuickStatus('entrepreneur')">{{ publicText("copy.vue_alumni_home", "text_010", "🚀 Bisnis Mandiri") }}</a>
                    </div>

                    <div class="ika-home-actions">
                        <a :href="publicText('copy.vue_alumni_home', 'href_106', '#direktori-alumni')" @click="selectTab('directory')">
                            <i class="fa-solid fa-users text-[var(--public-primary)]" aria-hidden="true"></i>
                            <span>{{ publicText("copy.vue_alumni_home", "text_011", "Jelajahi Direktori Alumni") }}</span>
                        </a>
                        <a :href="publicText('copy.vue_alumni_home', 'href_107', '/layanan/tracer-alumni#tracer-form')">
                            <i class="fa-solid fa-pen-to-square" aria-hidden="true"></i>
                            <span>{{ publicText("copy.vue_alumni_home", "text_012", "Isi Tracer Study") }}</span>
                        </a>
                        <a :href="publicText('copy.vue_alumni_home', 'href_108', '/alumni?section=careers#ika-portal-tabs')" @click.prevent="selectTab('careers')">
                            <i class="fa-solid fa-briefcase text-[var(--gold)]" aria-hidden="true"></i>
                            <span>{{ publicText("copy.vue_alumni_home", "text_9002", "Bursa Karir (") }}{{ opportunities.careers.length }})</span>
                        </a>
                    </div>

                </div>

                <!-- Right 5 Columns: Frame Gambar & Floating Badges -->
                <div class="ika-hero-right">
                    <figure class="ika-home-visual group">
                        <img :src="publicText('copy.vue_alumni_home', 'src_109', '/madrasah-theme/images/library.webp')" :alt="publicText('copy.vue_alumni_home', 'alt_110', 'Komunitas Alumni Berprestasi')" />
                        <div class="ika-visual-overlay" aria-hidden="true"></div>

                        <!-- Floating Badge 1 (Top Left) -->
                        <div class="ika-floating-badge ika-floating-badge--top">
                            <div class="ika-badge-icon ika-badge-icon--gold">
                                <i class="fa-solid fa-medal" aria-hidden="true"></i>
                            </div>
                            <div>
                                <span class="ika-badge-eyebrow text-[var(--gold)]">{{ publicText("copy.vue_alumni_home", "text_017", "Jejaring kuat") }}</span>
                                <strong class="ika-badge-title">{{ publicText("copy.vue_alumni_home", "text_018", "Lintas Angkatan Nusantara") }}</strong>
                            </div>
                        </div>

                        <!-- Floating Badge 2 (Bottom Right) -->
                        <div class="ika-floating-badge ika-floating-badge--right">
                            <div class="ika-badge-icon ika-badge-icon--emerald">
                                <i class="fa-solid fa-graduation-cap" aria-hidden="true"></i>
                            </div>
                            <div>
                                <span class="ika-badge-eyebrow text-[var(--green)]">{{ publicText("copy.vue_alumni_home", "text_019", "Tracer study terintegrasi") }}</span>
                                <strong class="ika-badge-title">{{ publicText("copy.vue_alumni_home", "text_020", "Akreditasi & Validasi Resmi") }}</strong>
                            </div>
                        </div>

                        <figcaption class="ika-visual-caption">
                            <span class="ika-caption-pill">{{ publicText("copy.vue_alumni_home", "text_021", "SILATURAHMI & SINERGI") }}</span>
                            <h3>{{ publicText("copy.vue_alumni_home", "text_022", "Membangun Kolaborasi Lulusan Berkelanjutan") }}</h3>
                            <p>{{ publicText("copy.vue_alumni_home", "text_023", "Menghubungkan alumni sukses dengan almamater madrasah tercinta.") }}</p>
                        </figcaption>
                    </figure>
                </div>
            </div>
        </section>

        <!-- ================= 5. RUNNING QUICK CARDS MARQUEE ================= -->
        <section class="ika-quick-strip" :aria-label="publicText('copy.vue_alumni_home', 'aria_label_111', 'Pintasan layanan alumni')">
            <div class="ika-quick-inner">
                <div class="ika-quick-fade ika-quick-fade--left" aria-hidden="true"></div>
                <div class="ika-quick-fade ika-quick-fade--right" aria-hidden="true"></div>

                <div class="ika-quick-viewport">
                    <div class="ika-quick-track">
                        <nav class="ika-shortcuts">
                            <a
                                v-for="service in shortcuts"
                                :key="service.title"
                                :href="service.href"
                                @click="handleShortcutClick($event, service)"
                            >
                                <i :class="`fa-solid fa-${service.icon} ${service.tone}`" aria-hidden="true"></i>
                                <div>
                                    <strong>{{ service.title }}</strong>
                                    <span>{{ service.subtitle }}</span>
                                </div>
                            </a>
                        </nav>
                        <nav class="ika-shortcuts" aria-hidden="true">
                            <a
                                v-for="service in shortcuts"
                                :key="`dup-${service.title}`"
                                :href="service.href"
                                tabindex="-1"
                                @click="handleShortcutClick($event, service)"
                            >
                                <i :class="`fa-solid fa-${service.icon} ${service.tone}`" aria-hidden="true"></i>
                                <div>
                                    <strong>{{ service.title }}</strong>
                                    <span>{{ service.subtitle }}</span>
                                </div>
                            </a>
                        </nav>
                    </div>
                </div>
            </div>
        </section>

        <!-- ================= 6. MAIN CONTENT AREA ================= -->
        <main class="ika-content">
            <!-- TAB SWITCHER NAVIGASI HORIZONTAL + UPDATE STATUS CTA -->
            <div id="ika-portal-tabs" class="ika-tabs-bar">
                <div class="ika-tabs" role="tablist" :aria-label="publicText('copy.vue_alumni_home', 'aria_label_112', 'Portal alumni')">
                    <button
                        v-for="tab in portalTabs"
                        :id="`tab-${tab.id}`"
                        :key="tab.id"
                        type="button"
                        role="tab"
                        :aria-selected="activeSection === tab.id"
                        aria-controls="ika-tab-panel"
                        @click="selectTab(tab.id)"
                    >
                        <i :class="`fa-solid fa-${tab.icon} ${activeSection === tab.id ? '' : tab.tone}`" aria-hidden="true"></i>
                        <span>{{ tab.title }}</span>
                    </button>
                </div>

                <a :href="publicText('copy.vue_alumni_home', 'href_107', '/layanan/tracer-alumni#tracer-form')" class="ika-update-cta">
                    <i class="fa-solid fa-user-plus" aria-hidden="true"></i>
                    <span>{{ publicText("copy.vue_alumni_home", "text_024", "Update Status Anda") }}</span>
                </a>
            </div>

            <div id="ika-tab-panel" role="tabpanel" :aria-labelledby="`tab-${activeSection}`" class="ika-tab-content">
                <!-- TAB 1: DIREKTORI ALUMNI -->
                <template v-if="activeSection === 'directory'">
                    <!-- HALL OF FAME -->
                    <section class="alumni-hall-of-fame-card ika-panel">
                        <div class="ika-section-heading">
                            <div>
                                <span class="ika-eyebrow"><i class="fa-solid fa-star text-[var(--gold)] mr-1" aria-hidden="true"></i> {{ publicText("copy.vue_alumni_home", "text_025", "Hall of fame") }}</span>
                                <h2>{{ publicText("copy.vue_alumni_home", "text_026", "Sorotan Tokoh & Kisah Alumni Pilihan") }}</h2>
                                <p>{{ publicText("copy.vue_alumni_home", "text_027", "Inspirasi karir, dedikasi profesional, dan jejak prestasi alumni kebanggaan madrasah.") }}</p>
                            </div>
                            <a class="ika-outline-link" :href="publicText('copy.vue_alumni_home', 'href_106', '#direktori-alumni')" @click="resetDirectory">
                                {{ publicText("copy.vue_alumni_home", "text_028", "Lihat Semua Alumni") }} <i class="fa-solid fa-arrow-right ml-1" aria-hidden="true"></i>
                            </a>
                        </div>

                        <div v-if="spotlight.length" class="ika-spotlight-grid">
                            <article
                                v-for="alumnus in spotlight"
                                :key="alumnus.id"
                                class="ika-person"
                                role="button"
                                tabindex="0"
                                @click="selectedAlumnus = alumnus"
                            >
                                <span class="ika-avatar" aria-hidden="true">{{ initials(alumnus.full_name) }}</span>
                                <div class="min-w-0">
                                    <h3 class="truncate">{{ alumnus.full_name }}</h3>
                                    <p>
                                        {{ publicText("copy.vue_alumni_home", "text_9003", "Angkatan") }} {{ alumnus.graduation_year }}
                                        <template v-if="alumnus.major_or_class"> • {{ alumnus.major_or_class }}</template>
                                    </p>
                                    <span class="ika-status">
                                        <i class="fa-solid fa-circle-check mr-1" aria-hidden="true"></i>
                                        {{ alumnus.position_or_program || alumnus.status_label }}
                                    </span>
                                </div>
                            </article>
                        </div>
                        <StateFeedback
                            v-else
                            state="empty"
                            :title="publicText('copy.vue_alumni_home', 'text_029', 'Belum ada alumni pilihan')"
                            :description="publicText('copy.vue_alumni_home', 'text_029_desc', 'Sorotan tampil setelah profil alumni disetujui untuk publikasi.')"
                            action-label="Lihat direktori"
                            @action="resetDirectory"
                        />
                    </section>

                    <!-- DIREKTORI TEMU ALUMNI -->
                    <section id="direktori-alumni" class="ika-panel" :aria-busy="searching">
                        <div class="ika-section-heading">
                            <div>
                                <h2>
                                    <i class="fa-solid fa-users" aria-hidden="true"></i>
                                    {{ publicText("copy.vue_alumni_home", "text_030", "Direktori Temu Alumni & Jejaring Almamater") }}
                                </h2>
                                <p>{{ publicText("copy.vue_alumni_home", "text_031", "Cari teman seangkatan, jaringan profesional lintas jurusan, dan kontak domisili seluruh Indonesia.") }}</p>
                            </div>
                            <button type="button" class="ika-reset" @click="resetDirectory">
                                <i class="fa-solid fa-arrow-rotate-right mr-1" aria-hidden="true"></i> {{ publicText("copy.vue_alumni_home", "text_032", "Reset Filter") }}
                            </button>
                        </div>

                        <div class="ika-toolbar-row">
                            <div class="ika-year-chips">
                                <strong><i class="fa-solid fa-graduation-cap text-[var(--public-primary)] mr-1" aria-hidden="true"></i> {{ publicText("copy.vue_alumni_home", "text_033", "Pilih angkatan:") }}</strong>
                                <button type="button" :class="{ selected: !year }" @click="year = ''; filterDirectory()">
                                    {{ publicText("copy.vue_alumni_home", "text_9004", "Semua Angkatan (") }}{{ summary.total }})
                                </button>
                                <button
                                    v-for="item in directory.years"
                                    :key="item.graduation_year"
                                    type="button"
                                    :class="{ selected: year === String(item.graduation_year) }"
                                    @click="year = String(item.graduation_year); filterDirectory()"
                                >
                                    {{ publicText("copy.vue_alumni_home", "text_9003", "Angkatan") }} {{ item.graduation_year }} <span>({{ item.total }})</span>
                                </button>
                            </div>

                            <div class="ika-directory-toolbar">
                                <div class="ika-view-buttons" :aria-label="publicText('copy.vue_alumni_home', 'aria_label_113', 'Mode tampilan')">
                                    <button
                                        v-for="mode in ([
                                            { id: 'gallery', title: 'Foto Berjalan', icon: 'fa-film' },
                                            { id: 'grid', title: 'Grid Kartu', icon: 'fa-table-cells-large' },
                                            { id: 'table', title: 'Tabel Rapi', icon: 'fa-table-list' },
                                        ] as const)"
                                        :key="mode.id"
                                        type="button"
                                        :aria-pressed="view === mode.id"
                                        @click="view = mode.id"
                                    >
                                        <i :class="`fa-solid ${mode.icon} mr-1`" aria-hidden="true"></i>
                                        {{ mode.title }}
                                    </button>
                                </div>
                                <label>
                                    {{ publicText("copy.vue_alumni_home", "text_034", "Tampilkan:") }}
                                    <select v-model="pageSize" @change="filterDirectory()">
                                        <option :value="24">{{ publicText("copy.vue_alumni_home", "text_035", "24 per halaman") }}</option>
                                        <option :value="48">{{ publicText("copy.vue_alumni_home", "text_036", "48 per halaman") }}</option>
                                        <option :value="100">{{ publicText("copy.vue_alumni_home", "text_037", "100 per halaman") }}</option>
                                        <option value="all">{{ publicText("copy.vue_alumni_home", "text_038", "Tampilkan Semua Sekaligus") }}</option>
                                    </select>
                                </label>
                            </div>
                        </div>

                        <form class="ika-directory-filters" @submit.prevent="filterDirectory()">
                            <label class="ika-filter-col-3">
                                <span><i class="fa-solid fa-calendar-check text-[var(--public-primary)] mr-1" aria-hidden="true"></i> {{ publicText("copy.vue_alumni_home", "text_039", "Tahun kelulusan:") }}</span>
                                <select v-model="year" @change="filterDirectory()">
                                    <option value="">{{ publicText("copy.vue_alumni_home", "text_040", "🎓 Semua Angkatan") }}</option>
                                    <option v-for="item in directory.years" :key="item.graduation_year" :value="String(item.graduation_year)">
                                        {{ publicText("copy.vue_alumni_home", "text_9005", "Lulusan") }} {{ item.graduation_year }}
                                    </option>
                                </select>
                            </label>
                            <label class="ika-filter-col-3">
                                <span><i class="fa-solid fa-briefcase text-[var(--green)] mr-1" aria-hidden="true"></i> {{ publicText("copy.vue_alumni_home", "text_041", "Status aktivitas:") }}</span>
                                <select v-model="status" @change="filterDirectory()">
                                    <option value="">{{ publicText("copy.vue_alumni_home", "text_042", "🌟 Semua Status") }}</option>
                                    <option v-for="option in statusOptions" :key="option.value" :value="option.value">{{ option.label }}</option>
                                </select>
                            </label>
                            <label class="ika-filter-col-2">
                                <span><i class="fa-solid fa-graduation-cap text-[var(--gold)] mr-1" aria-hidden="true"></i> {{ publicText("copy.vue_alumni_home", "text_043", "Jurusan:") }}</span>
                                <select v-model="major" @change="filterDirectory()">
                                    <option value="">{{ publicText("copy.vue_alumni_home", "text_044", "📚 Semua Jurusan") }}</option>
                                    <option v-for="item in directory.majors" :key="item" :value="item">{{ item }}</option>
                                </select>
                            </label>
                            <label class="ika-filter-col-4">
                                <span><i class="fa-solid fa-magnifying-glass text-[var(--public-primary)] mr-1" aria-hidden="true"></i> {{ publicText("copy.vue_alumni_home", "text_045", "Cari alumni / kampus / kantor:") }}</span>
                                <div class="ika-filter-search">
                                    <input v-model="query" type="search" :placeholder="publicText('copy.vue_alumni_home', 'placeholder_114', 'Nama, kampus, tempat kerja...')" maxlength="150" />
                                    <button type="submit" :disabled="searching">{{ publicText("copy.vue_alumni_home", "text_046", "Cari") }}</button>
                                </div>
                            </label>
                        </form>

                        <!-- Summary Bar -->
                        <div class="ika-summary-bar">
                            <p class="ika-result-count">
                                <i class="fa-solid fa-circle-check text-[var(--green)] mr-1" aria-hidden="true"></i>
                                {{ publicText("copy.vue_alumni_home", "text_047", "Menampilkan") }} <strong>{{ directory.total }} {{ publicText("copy.vue_alumni_home", "text_9006", "alumni ditemukan") }}</strong>
                                <template v-if="groupedByYear.length"> ({{ groupedByYear.length }} {{ publicText("copy.vue_alumni_home", "text_9007", "Angkatan)") }}</template>
                            </p>
                            <p class="ika-summary-hint">
                                <i class="fa-solid fa-hand-pointer text-[var(--public-primary)] mr-1" aria-hidden="true"></i>
                                {{ publicText("copy.vue_alumni_home", "text_048", "Sentuh/Arahkan kursor untuk jeda, klik kartu untuk melihat profil lengkap") }}
                            </p>
                        </div>

                        <p v-if="!directory.data.length" class="ika-empty">
                            {{ publicText("copy.vue_alumni_home", "text_049", "Belum ada alumni yang sesuai dengan pencarian. Profil tampil setelah disetujui dan alumni mengizinkan publikasi.") }}
                        </p>

                        <!-- Mode 3: Tabel Rapi -->
                        <div v-else-if="view === 'table'" class="ika-table-scroll">
                            <table class="app-table">
                                <thead>
                                    <tr>
                                        <th>{{ publicText("copy.vue_alumni_home", "text_050", "Profil") }}</th>
                                        <th>{{ publicText("copy.vue_alumni_home", "text_051", "Nama Alumni") }}</th>
                                        <th>{{ publicText("copy.vue_alumni_home", "text_052", "Angkatan / Jurusan") }}</th>
                                        <th>{{ publicText("copy.vue_alumni_home", "text_053", "Status") }}</th>
                                        <th>{{ publicText("copy.vue_alumni_home", "text_054", "Kampus / Instansi") }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr v-for="alumnus in directory.data" :key="alumnus.id" class="cursor-pointer alumni-row" @click="selectedAlumnus = alumnus">
                                        <td>
                                            <span class="alumni-table-thumb">{{ initials(alumnus.full_name) }}</span>
                                        </td>
                                        <td class="font-bold text-[var(--public-ink)]">{{ alumnus.full_name }}</td>
                                        <td>{{ alumnus.graduation_year }} / {{ alumnus.major_or_class || 'Madrasah Aliyah' }}</td>
                                        <td>
                                            <StatusBadge :status="alumnus.current_status || 'inactive'" :label="alumnus.status_label" size="sm" />
                                        </td>
                                        <td>{{ alumnus.institution_or_company || '—' }}</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <!-- Mode 2: Grid Kartu 6-Kolom -->
                        <div v-else-if="view === 'grid'" class="alumni-grid-wrapper" :aria-label="publicText('copy.vue_alumni_home', 'aria_label_115', 'Daftar alumni')">
                            <article
                                v-for="alumnus in directory.data"
                                :key="alumnus.id"
                                class="alumni-grid-card"
                                @click="selectedAlumnus = alumnus"
                            >
                                <div>
                                    <div class="alumni-grid-photo-box">
                                        <img
                                            :src="publicText('copy.vue_alumni_home', 'src_116', '/madrasah-theme/images/kiosk/avatar-1.png')"
                                            :alt="`Foto ${alumnus.full_name}`"
                                            class="alumni-photo-img"
                                            loading="lazy"
                                        />
                                        <span class="alumni-card-year-badge">{{ alumnus.graduation_year }}</span>
                                    </div>
                                    <h3 class="alumni-card-name" :title="alumnus.full_name">{{ alumnus.full_name }}</h3>
                                    <p class="alumni-card-jurusan">{{ alumnus.major_or_class || 'Madrasah Aliyah' }}</p>
                                    <div v-if="alumnus.institution_or_company" class="alumni-activity-box">
                                        <span class="alumni-activity-title">{{ alumnus.institution_or_company }}</span>
                                        <span v-if="alumnus.position_or_program" class="alumni-activity-sub">{{ alumnus.position_or_program }}</span>
                                    </div>
                                </div>
                                <div>
                                    <StatusBadge :status="alumnus.current_status || 'inactive'" :label="alumnus.status_label" size="sm" />
                                    <button type="button" class="btn-profile-card">{{ publicText("copy.vue_alumni_home", "text_055", "Lihat Profil") }}</button>
                                </div>
                            </article>
                        </div>

                        <!-- Mode 1: Foto Berjalan Per Angkatan (Default seperti Referensi) -->
                        <div v-else class="space-y-5" :aria-label="publicText('copy.vue_alumni_home', 'aria_label_117', 'Daftar alumni per angkatan')">
                            <div v-for="group in groupedByYear" :key="group.year" class="alumni-angkatan-box">
                                <div class="alumni-angkatan-header">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="badge-angkatan-pill">
                                            <i class="fa-solid fa-graduation-cap" aria-hidden="true"></i>
                                            {{ publicText("copy.vue_alumni_home", "text_9003", "Angkatan") }} {{ group.year }}
                                        </span>
                                        <span class="badge-count-pill">{{ group.total }} {{ publicText("copy.vue_alumni_home", "text_9008", "Alumni Terdata") }}</span>
                                    </div>
                                    <button type="button" class="btn-link-grid" @click="openYearGrid(group.year)">
                                        <span>{{ publicText("copy.vue_alumni_home", "text_9009", "Lihat Semua Angkatan") }} {{ group.year }} {{ publicText("copy.vue_alumni_home", "text_9010", "(Grid)") }}</span>
                                        <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                                    </button>
                                </div>

                                <div class="alumni-marquee-container">
                                    <div class="alumni-marquee-track" :class="{ 'is-static': group.items.length < 5 }">
                                        <article
                                            v-for="(alumnus, idx) in (group.items.length >= 4 ? [...group.items, ...group.items] : group.items)"
                                            :key="`${group.year}-${alumnus.id}-${idx}`"
                                            class="alumni-marquee-card"
                                            @click="selectedAlumnus = alumnus"
                                        >
                                            <div>
                                                <div class="alumni-card-photo-box">
                                                    <img
                                                        :src="publicText('copy.vue_alumni_home', 'src_116', '/madrasah-theme/images/kiosk/avatar-1.png')"
                                                        :alt="`Foto ${alumnus.full_name}`"
                                                        class="alumni-photo-img"
                                                        loading="lazy"
                                                    />
                                                    <span class="alumni-card-year-badge">{{ alumnus.graduation_year }}</span>
                                                </div>
                                                <h3 class="alumni-card-name" :title="alumnus.full_name">{{ alumnus.full_name }}</h3>
                                                <p class="alumni-card-jurusan">{{ alumnus.major_or_class || 'Madrasah Aliyah' }}</p>
                                            </div>
                                            <StatusBadge :status="alumnus.current_status || 'inactive'" :label="alumnus.status_label" size="sm" />
                                        </article>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <nav v-if="directory.last_page > 1" class="ika-pagination" :aria-label="publicText('copy.vue_alumni_home', 'aria_label_118', 'Halaman direktori')">
                            <button type="button" :disabled="searching || directory.current_page <= 1" @click="filterDirectory(directory.current_page - 1)">
                                {{ publicText("copy.vue_alumni_home", "text_056", "← Sebelumnya") }}
                            </button>
                            <span>{{ publicText("copy.vue_alumni_home", "text_9011", "Halaman") }} {{ directory.current_page }} {{ publicText("copy.vue_alumni_home", "text_9012", "dari") }} {{ directory.last_page }}</span>
                            <button
                                type="button"
                                :disabled="searching || directory.current_page >= directory.last_page"
                                @click="filterDirectory(directory.current_page + 1)"
                            >
                                {{ publicText("copy.vue_alumni_home", "text_057", "Berikutnya →") }}
                            </button>
                        </nav>
                    </section>
                </template>

                <!-- TAB 2: TRACER STUDY MANDIRI -->
                <section v-else-if="activeSection === 'tracer'" class="ika-tracer-box">
                    <div class="ika-tracer-banner">
                        <div class="flex flex-wrap items-center justify-between gap-4">
                            <div>
                                <span class="ika-tracer-badge">
                                    <i class="fa-solid fa-shield-halved" aria-hidden="true"></i> {{ publicText("copy.vue_alumni_home", "text_058", "Formulir resmi mandiri") }}
                                </span>
                                <h2>{{ publicText("copy.vue_alumni_home", "text_059", "Pendaftaran & Pembaruan Status Alumni") }}</h2>
                                <p>{{ publicText("copy.vue_alumni_home", "text_060", "Alumni angkatan lama maupun baru dapat memperbarui aktivitas perkuliahan atau karir secara mandiri.") }}</p>
                            </div>
                            <span class="ika-tracer-db-pill">
                                <i class="fa-solid fa-circle-check text-[var(--green)]" aria-hidden="true"></i>
                                {{ publicText("copy.vue_alumni_home", "text_061", "Terintegrasi Database Madrasah") }}
                            </span>
                        </div>

                        <div class="ika-tracer-steps">
                            <div><span>1</span><strong>{{ publicText("copy.vue_alumni_home", "text_062", "Cari / Isi Data Diri") }}</strong></div>
                            <div><span>2</span><strong>{{ publicText("copy.vue_alumni_home", "text_063", "Pilih Status Karir/Kuliah") }}</strong></div>
                            <div><span>3</span><strong>{{ publicText("copy.vue_alumni_home", "text_064", "Foto Profil & Simpan") }}</strong></div>
                        </div>
                    </div>

                    <div class="ika-tracer-body">
                        <div class="ika-tracer-step1-box">
                            <div class="flex items-center gap-2.5 text-[var(--gold)] font-black text-sm sm:text-base mb-1.5">
                                <span class="w-7 h-7 rounded-lg bg-[var(--gold)] text-[var(--public-on-deep)] flex items-center justify-center text-xs shrink-0">
                                    <i class="fa-solid fa-bolt" aria-hidden="true"></i>
                                </span>
                                <span>{{ publicText("copy.vue_alumni_home", "text_065", "Langkah 1: Pembaruan Profil & Tracer Study Terverifikasi") }}</span>
                            </div>
                            <p class="text-xs sm:text-sm text-[var(--gold)] mb-4">
                                {{ publicText("copy.vue_alumni_home", "text_066", "Demi keamanan data pribadi dan kontrol persetujuan publikasi direktori (") }}<em>{{ publicText("copy.vue_alumni_home", "text_067", "opt-in") }}</em>{{ publicText("copy.vue_alumni_home", "text_068", "), pengisian serta pembaruan data tracer study dilakukan melalui Portal Tracer Alumni terautentikasi.") }}
                            </p>
                            <div class="flex flex-wrap items-center gap-3">
                                <a class="ika-primary-link" :href="publicText('copy.vue_alumni_home', 'href_107', '/layanan/tracer-alumni#tracer-form')">
                                    <i class="fa-solid fa-pen-to-square mr-1.5" aria-hidden="true"></i>
                                    {{ publicText("copy.vue_alumni_home", "text_069", "Buka Formulir Tracer Study →") }}
                                </a>
                                <a class="ika-outline-link" :href="publicText('copy.vue_alumni_home', 'href_119', '/layanan/ptsp/akun?return_to=/layanan/tracer-alumni')">
                                    <i class="fa-solid fa-user-lock mr-1" aria-hidden="true"></i>
                                    {{ publicText("copy.vue_alumni_home", "text_070", "Masuk / Daftar Akun Alumni") }}
                                </a>
                            </div>
                        </div>
                    </div>
                </section>

                <!-- TAB 3 & 4: BURSA KARIR & PUSAT BEASISWA -->
                <section v-else-if="activeSection === 'careers' || activeSection === 'scholarships'" class="ika-panel">
                    <div class="flex flex-wrap items-center justify-between gap-4 mb-6">
                        <div>
                            <h2 class="flex items-center gap-2.5">
                                <span
                                    class="w-9 h-9 rounded-xl flex items-center justify-center text-base shrink-0"
                                    :class="activeSection === 'careers' ? 'bg-[var(--green-soft)] text-[var(--green)]' : 'bg-[var(--violet-soft)] text-[var(--violet)]'"
                                >
                                    <i :class="`fa-solid ${activeSection === 'careers' ? 'fa-briefcase' : 'fa-graduation-cap'}`" aria-hidden="true"></i>
                                </span>
                                <span>{{ activeSection === 'careers' ? 'Bursa Karir & Peluang Kerja Alumni' : 'Pusat Informasi Beasiswa Alumni' }}</span>
                            </h2>
                            <p class="mt-1">
                                {{
                                    activeSection === 'careers'
                                        ? 'Lowongan kerja resmi dari instansi pemerintah, BUMN, dan mitra korporat almamater.'
                                        : 'Program beasiswa S1, S2, santri berprestasi Kemenag, dan beasiswa kemitraan perguruan tinggi.'
                                }}
                            </p>
                        </div>
                        <div class="relative w-full sm:w-72">
                            <input
                                v-if="activeSection === 'careers'"
                                v-model="careerSearch"
                                type="search"
                                :placeholder="publicText('copy.vue_alumni_home', 'placeholder_120', 'Cari posisi, instansi, kota...')"
                                class="w-full rounded-2xl border border-[var(--public-line)] bg-[var(--public-surface-alt)] px-3.5 py-2 text-xs sm:text-sm"
                            />
                            <input
                                v-else
                                v-model="scholarshipSearch"
                                type="search"
                                :placeholder="publicText('copy.vue_alumni_home', 'placeholder_121', 'Cari nama beasiswa, kampus...')"
                                class="w-full rounded-2xl border border-[var(--public-line)] bg-[var(--public-surface-alt)] px-3.5 py-2 text-xs sm:text-sm"
                            />
                        </div>
                    </div>

                    <div v-if="(activeSection === 'careers' ? filteredCareers : filteredScholarships).length" class="ika-opportunities">
                        <article v-for="item in activeSection === 'careers' ? filteredCareers : filteredScholarships" :key="item.id">
                            <h3>{{ item.title }}</h3>
                            <p>{{ item.excerpt }}</p>
                            <a :href="item.url">{{ publicText("copy.vue_alumni_home", "text_071", "Lihat Informasi →") }}</a>
                        </article>
                    </div>
                    <p v-else class="ika-empty">{{ publicText("copy.vue_alumni_home", "text_072", "Belum ada informasi yang dipublikasikan.") }}</p>
                </section>

                <!-- TAB 5: CETAK E-KTA DIGITAL -->
                <section v-else class="ika-panel ika-ekartu-box">
                    <div class="w-14 h-14 rounded-2xl bg-[var(--gold-soft)] text-[var(--gold)] flex items-center justify-center text-2xl mx-auto mb-4">
                        <i class="fa-solid fa-id-card" aria-hidden="true"></i>
                    </div>
                    <h2>{{ publicText("copy.vue_alumni_home", "text_073", "Cetak Kartu Tanda Anggota (E-KTA) Digital") }}</h2>
                    <p class="max-w-xl mx-auto mt-1 mb-6">
                        {{ publicText("copy.vue_alumni_home", "text_074", "Kartu identitas resmi alumni ber-QR Code untuk verifikasi keanggotaan dan akses layanan almamater.") }}
                    </p>

                    <form class="flex items-center gap-2 max-w-md mx-auto mb-6" @submit.prevent="checkEkartu">
                        <input
                            v-model="ekartuQuery"
                            type="search"
                            :placeholder="publicText('copy.vue_alumni_home', 'placeholder_122', 'Masukkan Nama Alumni...')"
                            class="w-full bg-[var(--public-surface-alt)] border border-[var(--public-line-strong)] rounded-xl px-3.5 py-2.5 text-xs sm:text-sm"
                        />
                        <button type="submit" class="ika-primary-link shrink-0 flex items-center gap-1.5">
                            <i class="fa-solid fa-qrcode" aria-hidden="true"></i>
                            <span>{{ publicText("copy.vue_alumni_home", "text_075", "Cek KTA") }}</span>
                        </button>
                    </form>

                    <div v-if="ekartuSearched && ekartuMatched" class="max-w-md mx-auto mb-6 rounded-[var(--public-radius-md)] border border-[color-mix(in_srgb,var(--green)_35%,var(--public-line))] bg-[var(--green-soft)] p-4 text-left text-xs space-y-1">
                        <p class="font-bold text-[var(--public-ink)] text-sm">{{ ekartuMatched.full_name }}</p>
                        <p class="text-[var(--green)]">{{ publicText("copy.vue_alumni_home", "text_9003", "Angkatan") }} {{ ekartuMatched.graduation_year }} • {{ ekartuMatched.major_or_class || 'Alumni Terverifikasi' }}</p>
                        <p class="text-[var(--public-muted)]">{{ publicText("copy.vue_alumni_home", "text_076", "Profil ditemukan di direktori. Silakan masuk ke akun alumni Anda untuk mengunduh PDF E-KTA resmi ber-QR.") }}</p>
                    </div>
                    <div v-else-if="ekartuSearched" class="max-w-md mx-auto mb-6 rounded-[var(--public-radius-md)] border border-[color-mix(in_srgb,var(--gold)_35%,var(--public-line))] bg-[var(--gold-soft)] p-4 text-xs text-[var(--gold)]">
                        {{ publicText("copy.vue_alumni_home", "text_077", "Untuk mengunduh file PDF E-KTA resmi ber-QR Code, silakan masuk ke akun alumni dan pastikan profil telah disetujui.") }}
                    </div>

                    <a class="ika-primary-link" :href="publicText('copy.vue_alumni_home', 'href_123', '/layanan/tracer-alumni#alumni-kta')">
                        {{ publicText("copy.vue_alumni_home", "text_078", "Buka Profil & Unduh E-KTA Digital →") }}
                    </a>
                </section>
            </div>

            <!-- ================= PILAR PROGRAM & LAYANAN UNGGULAN ================= -->
            <section id="program-ika" class="ika-program">
                <div class="ika-program-header">
                    <span class="ika-program-badge">{{ publicText("copy.vue_alumni_home", "text_079", "Program dan layanan unggulan") }}</span>
                    <h2>{{ publicText("copy.vue_alumni_home", "text_080", "Membangun Jejaring, Memberdayakan Alumni") }}</h2>
                    <p>{{ publicText("copy.vue_alumni_home", "text_081", "Ekosistem terintegrasi yang dirancang untuk mendukung perjalanan karir, silaturahmi, dan kontribusi nyata bagi almamater madrasah tercinta.") }}</p>
                </div>

                <div class="ika-program-grid">
                    <article v-for="service in services" :key="service.title">
                        <div>
                            <div :class="`w-12 h-12 rounded-xl flex items-center justify-center text-xl mb-4 ${service.iconBox}`">
                                <i :class="`fa-solid fa-${service.icon}`" aria-hidden="true"></i>
                            </div>
                            <h3>{{ service.title }}</h3>
                            <p>{{ service.description }}</p>
                        </div>
                        <div class="flex items-center gap-3 mt-auto pt-2">
                            <a
                                :href="service.href"
                                :class="service.linkColor"
                                @click="service.tab ? handleShortcutClick($event, { tab: service.tab }) : undefined"
                            >
                                {{ service.action }} <i v-if="service.icon !== 'id-card'" class="fa-solid fa-arrow-right ml-1" aria-hidden="true"></i>
                            </a>
                            <template v-if="service.icon === 'id-card'">
                                <span class="text-[var(--ink-faint)]">•</span>
                                <a :href="publicText('copy.vue_alumni_home', 'href_124', '/layanan/legalisir')" class="text-[var(--red)] hover:opacity-80">{{ publicText("copy.vue_alumni_home", "text_082", "Legalisir ↗") }}</a>
                            </template>
                        </div>
                    </article>
                </div>
            </section>

            <!-- ================= FAQ ALUMNI ================= -->
            <section id="faq-alumni" class="alumni-panel ika-faq">
                <h2>{{ publicText("copy.vue_alumni_home", "text_083", "Pertanyaan Umum") }}</h2>
                <details>
                    <summary>{{ publicText("copy.vue_alumni_home", "text_084", "Bagaimana memperbarui data alumni?") }}</summary>
                    <p>{{ publicText("copy.vue_alumni_home", "text_085", "Masuk dengan akun alumni, lengkapi formulir tracer study, lalu simpan pembaruan. Pengelola akan memeriksa data sebelum ditampilkan di direktori.") }}</p>
                </details>
                <details>
                    <summary>{{ publicText("copy.vue_alumni_home", "text_086", "Apakah kontak saya ditampilkan ke publik?") }}</summary>
                    <p>{{ publicText("copy.vue_alumni_home", "text_087", "Kontak hanya ditampilkan sesuai pilihan persetujuan pada profil Anda. Anda dapat memperbarui persetujuan melalui formulir tracer study.") }}</p>
                </details>
                <details>
                    <summary>{{ publicText("copy.vue_alumni_home", "text_088", "Bagaimana mendapatkan KTA Digital?") }}</summary>
                    <p>{{ publicText("copy.vue_alumni_home", "text_089", "Setelah profil disetujui dan kartu diterbitkan, tombol unduh E-KTA tersedia pada profil alumni Anda.") }}</p>
                </details>
            </section>
        </main>

        <!-- Modal Detail Profil Alumni -->
        <div
            v-if="selectedAlumnus"
            role="dialog"
            aria-modal="true"
            :aria-label="publicText('copy.vue_alumni_home', 'aria_label_125', 'Detail profil alumni')"
            class="fixed inset-0 z-50 flex items-center justify-center bg-[color-mix(in_srgb,var(--public-deep)_60%,transparent)] p-4 backdrop-blur-sm"
            @click.self="selectedAlumnus = null"
        >
            <div class="relative w-full max-w-lg rounded-3xl bg-white p-6 shadow-2xl">
                <button
                    type="button"
                    :aria-label="publicText('copy.vue_alumni_home', 'aria_label_126', 'Tutup detail alumni')"
                    class="absolute right-4 top-4 flex h-8 w-8 items-center justify-center rounded-full bg-[var(--public-surface-alt)] text-[var(--public-muted)] hover:opacity-80"
                    @click="selectedAlumnus = null"
                >
                    <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                </button>

                <div class="flex flex-col sm:flex-row items-center sm:items-start gap-4">
                    <div class="w-24 h-32 rounded-2xl overflow-hidden bg-[var(--public-surface-alt)] border border-[var(--public-line)] shrink-0">
                        <img :src="publicText('copy.vue_alumni_home', 'src_116', '/madrasah-theme/images/kiosk/avatar-1.png')" :alt="selectedAlumnus.full_name" class="w-full h-full object-cover" />
                    </div>
                    <div class="space-y-2 text-center sm:text-left">
                        <span class="inline-block rounded-full bg-[var(--primary-soft)] px-3 py-0.5 text-xs font-extrabold text-[var(--public-primary)]">
                            {{ publicText("copy.vue_alumni_home", "text_9003", "Angkatan") }} {{ selectedAlumnus.graduation_year }}
                        </span>
                        <h3 class="text-lg font-extrabold text-[var(--public-ink)]">{{ selectedAlumnus.full_name }}</h3>
                        <p class="text-xs font-semibold text-[var(--public-muted)]">{{ selectedAlumnus.major_or_class || 'Madrasah Aliyah' }}</p>
                        <StatusBadge :status="selectedAlumnus.current_status || 'inactive'" :label="selectedAlumnus.status_label" size="sm" />
                    </div>
                </div>

                <div class="mt-5 space-y-2.5 border-t border-[var(--public-line)] pt-4 text-xs text-[var(--public-ink-soft)]">
                    <p v-if="selectedAlumnus.institution_or_company">
                        <strong>{{ publicText("copy.vue_alumni_home", "text_090", "Kampus / Instansi:") }}</strong> {{ selectedAlumnus.institution_or_company }}
                    </p>
                    <p v-if="selectedAlumnus.position_or_program">
                        <strong>{{ publicText("copy.vue_alumni_home", "text_091", "Program Studi / Jabatan:") }}</strong> {{ selectedAlumnus.position_or_program }}
                    </p>
                    <p v-if="selectedAlumnus.scholarship_info">
                        <strong>{{ publicText("copy.vue_alumni_home", "text_092", "Beasiswa / Prestasi:") }}</strong> {{ selectedAlumnus.scholarship_info }}
                    </p>
                    <blockquote v-if="selectedAlumnus.testimonial" class="rounded-xl bg-[var(--public-surface-alt)] p-3 italic text-[var(--public-muted)]">
                        “{{ selectedAlumnus.testimonial }}”
                    </blockquote>
                    <p v-if="selectedAlumnus.contact_email">
                        <strong>{{ publicText("copy.vue_alumni_home", "text_093", "Kontak Profesional:") }}</strong> {{ selectedAlumnus.contact_email }}
                    </p>
                </div>
            </div>
        </div>

        <!-- Modal Statistik Sebaran Alumni -->
        <div
            v-if="showStatsModal"
            role="dialog"
            aria-modal="true"
            :aria-label="publicText('copy.vue_alumni_home', 'aria_label_127', 'Statistik Sebaran Alumni')"
            class="fixed inset-0 z-50 flex items-center justify-center bg-[color-mix(in_srgb,var(--public-deep)_60%,transparent)] p-4 backdrop-blur-sm"
            @click.self="showStatsModal = false"
        >
            <div class="ika-statistics-modal relative w-full rounded-3xl bg-white p-6 sm:p-8 shadow-2xl">
                <button
                    type="button"
                    :aria-label="publicText('copy.vue_alumni_home', 'aria_label_128', 'Tutup statistik')"
                    class="absolute right-4 top-4 flex h-8 w-8 items-center justify-center rounded-full bg-[var(--public-surface-alt)] text-[var(--public-muted)] hover:opacity-80"
                    @click="showStatsModal = false"
                >
                    <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                </button>
                <div class="text-center mb-6">
                    <span class="inline-block bg-[var(--primary-soft)] text-[var(--public-primary)] text-xs font-bold px-3 py-1 rounded-full">{{ publicText("copy.vue_alumni_home", "text_094", "Data realtime") }}</span>
                    <h3 class="text-xl font-bold text-[var(--public-ink)] mt-1">{{ publicText("copy.vue_alumni_home", "text_095", "Statistik sebaran alumni & tracer study") }}</h3>
                </div>
                <div class="ika-statistics-charts">
                    <section class="ika-statistics-chart">
                        <h4>{{ publicText("copy.vue_alumni_home", "text_096", "Distribusi status karir") }}</h4>
                        <svg v-if="statusSegments.length" class="ika-status-donut" viewBox="0 0 200 200" role="img" aria-labelledby="ika-status-chart-title">
                            <title id="ika-status-chart-title">{{ publicText("copy.vue_alumni_home", "text_9013", "Distribusi") }} {{ summary.total }} {{ publicText("copy.vue_alumni_home", "text_9014", "alumni berdasarkan status aktivitas") }}</title>
                            <circle v-for="segment in statusSegments" :key="segment.status" cx="100" cy="100" r="72" fill="none" :stroke="segment.color" stroke-width="36" pathLength="100" :stroke-dasharray="`${Math.max(0, segment.size - .4)} ${100 - Math.max(0, segment.size - .4)}`" :stroke-dashoffset="-segment.offset" transform="rotate(-90 100 100)">
                                <title>{{ segment.label }}: {{ segment.total }} {{ publicText("copy.vue_alumni_home", "text_9015", "alumni") }}</title>
                            </circle>
                        </svg>
                        <p v-else class="ika-chart-empty">{{ publicText("copy.vue_alumni_home", "text_097", "Belum ada data alumni yang dipublikasikan.") }}</p>
                        <ul class="ika-chart-legend"><li v-for="segment in statusSegments" :key="segment.status"><span :style="{ background: segment.color }"></span>{{ segment.label }} ({{ segment.total }})</li></ul>
                    </section>
                    <section class="ika-statistics-chart">
                        <h4>{{ publicText("copy.vue_alumni_home", "text_098", "Top kampus / perguruan tinggi") }}</h4>
                        <svg v-if="statistics.campuses.length" class="ika-campus-bars" viewBox="0 0 320 260" role="img" aria-labelledby="ika-campus-chart-title">
                            <title id="ika-campus-chart-title">{{ publicText("copy.vue_alumni_home", "text_099", "Lima kampus terbanyak dari alumni yang mengizinkan publikasi karir") }}</title>
                            <g v-for="tick in campusTicks" :key="tick" class="ika-chart-grid"><line x1="42" x2="306" :y1="150 - tick / campusScale * 125" :y2="150 - tick / campusScale * 125" /><text x="32" :y="154 - tick / campusScale * 125" text-anchor="end">{{ tick }}</text></g>
                            <g v-for="(campus, index) in statistics.campuses" :key="campus.name">
                                <rect :x="50 + index * 51" :y="150 - campus.total / campusScale * 125" width="28" :height="campus.total / campusScale * 125" rx="6" fill="var(--public-accent)"><title>{{ campus.name }}: {{ campus.total }} {{ publicText("copy.vue_alumni_home", "text_9015", "alumni") }}</title></rect>
                                <text :transform="`translate(${72 + index * 51} 170) rotate(-25)`" text-anchor="end" class="ika-campus-label">{{ campus.name.length > 25 ? campus.name.slice(0, 24) + '…' : campus.name }}<title>{{ campus.name }}</title></text>
                            </g>
                        </svg>
                        <p v-else class="ika-chart-empty">{{ publicText("copy.vue_alumni_home", "text_100", "Belum ada data kampus yang diizinkan untuk publikasi.") }}</p>
                    </section>
                </div>
            </div>
        </div>
    </div>
</template>

<style scoped>
.ika-statistics-modal { max-width: 768px; max-height: 90dvh; overflow-y: auto; }
.ika-statistics-charts { display: grid; grid-template-columns: repeat(2,minmax(0,1fr)); gap: 24px; }
.ika-statistics-chart { min-width: 0; border: 1px solid var(--public-line); border-radius: var(--public-radius-md); background: var(--public-surface-alt); padding: 16px; text-align: center; }
.ika-statistics-chart h4 { font-size: var(--type-xs); font-weight: var(--weight-bold); color: var(--public-ink); margin-bottom: 10px; }
.ika-status-donut { display: block; width: 184px; height: 184px; margin: 0 auto 4px; }
.ika-chart-legend { display: flex; flex-wrap: wrap; justify-content: center; gap: 5px 10px; margin: 0; padding: 0; list-style: none; }
.ika-chart-legend li { display: inline-flex; align-items: center; gap: 4px; font-size: var(--type-xs); color: var(--public-muted); font-weight: var(--weight-semibold); }
.ika-chart-legend span { width: 9px; height: 9px; }
.ika-status-donut circle { stroke-linecap: butt; }
.ika-campus-bars { display: block; width: 100%; height: auto; aspect-ratio: 320 / 260; }
.ika-campus-bars rect { stroke: none; }
.ika-campus-bars text { stroke: none; font-weight: var(--weight-regular); }
.ika-chart-grid line { stroke: var(--public-line); stroke-width: 1; }
.ika-chart-grid text,.ika-campus-label { fill: var(--public-muted); font: var(--type-xs) var(--font-ui); }
.ika-chart-empty { color: var(--public-muted); padding: 56px 12px; font-size: var(--type-sm); }
@media(max-width:600px) { .ika-statistics-charts { grid-template-columns: 1fr; gap: 16px; } }
.ika-home-page {
    background: var(--public-paper);
    color: var(--public-ink);
}

/* ================= HERO 12-COLUMN ================= */
.ika-home-hero {
    position: relative;
    overflow: hidden;
    color: var(--public-on-deep);
    background: var(--public-paper);
    padding: 56px 32px 64px;
}
.public-inner-page .ika-home-hero {
    color: var(--public-ink);
    background: var(--public-paper);
    padding: 0 32px 32px;
}
.public-inner-page .ika-home-hero .ika-home-badge,
.public-inner-page .ika-home-hero h1,
.public-inner-page .ika-home-hero .ika-home-description { display: none; }
.public-inner-page .ika-home-hero .ika-home-search {
    max-width: 100%;
    border-color: var(--public-line-strong);
    background: var(--public-surface);
}
.public-inner-page .ika-home-hero .ika-home-search input { color: var(--public-ink); }
.public-inner-page .ika-home-hero .ika-home-search input::placeholder { color: var(--public-muted); }
.public-inner-page .ika-home-hero .ika-home-search button { color: var(--public-on-deep); background: var(--public-primary); }
.public-inner-page .ika-home-hero .ika-hero-glow,
.public-inner-page .ika-home-hero .ika-visual-overlay { display: none; }
.public-inner-page .ika-home-hero .ika-home-container { width: min(1180px, 100%); }
.public-inner-page .ika-home-hero .ika-home-filters,
.public-inner-page .ika-home-hero .ika-home-actions,
.public-inner-page .ika-home-hero .ika-home-stats { color: var(--public-ink); }
.public-inner-page .ika-home-hero .ika-home-filters a,
.public-inner-page .ika-home-hero .ika-home-actions a { color: var(--public-primary); }
.public-inner-page .ika-home-hero .ika-home-stats > div { background: var(--public-surface); border-color: var(--public-line); }
.public-inner-page .ika-home-hero .ika-home-stats strong { color: var(--public-primary); }
.ika-hero-glow {
    display: none;
}
.ika-home-container {
    position: relative;
    max-width: 1536px;
    margin-inline: auto;
}
.ika-hero-grid {
    display: grid;
    grid-template-columns: repeat(12, minmax(0, 1fr));
    gap: 40px;
    align-items: center;
}
.ika-hero-left {
    grid-column: span 7 / span 7;
}
.ika-hero-right {
    grid-column: span 5 / span 5;
}
.ika-home-badge {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 6px 14px;
    border: 1px solid color-mix(in srgb, var(--public-on-deep) 24%, transparent);
    background: color-mix(in srgb, var(--public-on-deep) 14%, transparent);
    border-radius: 999px;
    font-size: var(--type-xs);
    font-weight: var(--weight-semibold);
}
.ika-home-badge span:first-child {
    width: 8px;
    height: 8px;
    background: var(--public-accent);
    border-radius: 50%;
}
.ika-home-hero h1 {
    font-size: clamp(30px, 3.8vw, 54px);
    font-weight: var(--weight-bold);
    line-height: 1.15;
    letter-spacing: -0.025em;
    margin: 20px 0;
    color: var(--public-on-deep);
}
.ika-home-hero h1 span {
    color: var(--public-accent);
}
.ika-home-description {
    font-size: var(--type-md);
    line-height: 1.625;
    max-width: 672px;
    color: var(--public-on-deep-muted);
    margin: 0 0 24px;
}
.ika-home-search {
    display: flex;
    align-items: center;
    gap: 10px;
    max-width: 576px;
    padding: 6px 6px 6px 16px;
    border: 1px solid color-mix(in srgb, var(--public-on-deep) 25%, transparent);
    border-radius: var(--public-radius-md);
    background: color-mix(in srgb, var(--public-on-deep) 10%, transparent);
}
.ika-home-search i {
    color: var(--public-accent);
    font-size: var(--type-sm);
}
.ika-home-search input {
    flex: 1;
    min-width: 0;
    color: var(--public-on-deep);
    border: 0;
    background: transparent;
    outline: 0;
    font-size: var(--type-sm);
    padding: 8px 4px;
}
.ika-home-search input::placeholder {
    color: var(--public-on-deep-muted);
}
.ika-home-search button {
    padding: 10px 18px;
    border-radius: var(--public-radius-sm);
    color: var(--mix-deep);
    font-size: var(--type-xs);
    font-weight: var(--weight-bold);
    background: var(--public-accent);
    white-space: nowrap;
    transition: opacity 0.15s ease;
}
.ika-home-search button:hover {
    opacity: 0.92;
}
.ika-home-filters {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 8px;
    margin-top: 10px;
    font-size: var(--type-xs);
}
.ika-home-filters strong {
    color: var(--public-accent);
}
.ika-home-filters a {
    padding: 3px 10px;
    border: 1px solid color-mix(in srgb, var(--public-on-deep) 18%, transparent);
    border-radius: 999px;
    background: color-mix(in srgb, var(--public-on-deep) 10%, transparent);
    color: var(--public-on-deep-muted);
    transition: background 0.15s ease;
}
.ika-home-filters a:hover {
    background: color-mix(in srgb, var(--public-on-deep) 20%, transparent);
}
.ika-home-actions {
    display: flex;
    flex-wrap: wrap;
    gap: 12px;
    margin-top: 24px;
    padding-bottom: 24px;
}
.ika-home-actions a {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 12px 20px;
    border-radius: var(--public-radius-sm);
    font-size: var(--type-sm);
    font-weight: var(--weight-bold);
    background: var(--public-surface);
    color: var(--public-ink);
    box-shadow: var(--public-shadow);
    transition: transform 0.15s ease;
}
.ika-home-actions a:hover {
    transform: scale(1.02);
}
.ika-home-actions a:nth-child(2) {
    background: var(--public-accent);
    color: var(--mix-deep);
}
.ika-home-actions a:nth-child(3) {
    background: color-mix(in srgb, var(--public-on-deep) 15%, transparent);
    color: var(--public-on-deep);
    border: 1px solid color-mix(in srgb, var(--public-on-deep) 30%, transparent);
    font-weight: var(--weight-bold);
}
.ika-home-stats {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 12px;
    border-top: 1px solid color-mix(in srgb, var(--public-on-deep) 20%, transparent);
    padding-top: 24px;
}
.ika-home-stats > div {
    display: grid;
    gap: 4px;
    justify-items: center;
    padding: 12px;
    border: 1px solid color-mix(in srgb, var(--public-on-deep) 15%, transparent);
    border-radius: var(--public-radius-md);
    background: color-mix(in srgb, var(--public-on-deep) 10%, transparent);
    cursor: pointer;
    transition: background 0.15s ease;
}
.ika-home-stats > div:hover {
    background: color-mix(in srgb, var(--public-on-deep) 16%, transparent);
}
.ika-home-stats strong {
    font-size: var(--type-3xl);
    font-weight: var(--weight-bold);
    line-height: 1.1;
}
.ika-home-stats > div:nth-child(even) strong {
    color: var(--public-accent);
}
.ika-home-stats span {
    font-size: var(--type-xs);
    color: var(--public-on-deep-muted);
    text-align: center;
    font-weight: var(--weight-medium);
}

/* Right Hero Image Frame */
.ika-home-visual {
    position: relative;
    border-radius: var(--public-radius-lg);
    overflow: hidden;
    border: 3px solid color-mix(in srgb, var(--public-on-deep) 20%, transparent);
    background: var(--public-deep);
    box-shadow: var(--public-shadow);
}
.ika-home-visual img {
    width: 100%;
    height: 384px;
    object-fit: cover;
    transition: transform 0.7s ease;
}
.ika-home-visual:hover img {
    transform: scale(1.03);
}
.ika-visual-overlay {
    position: absolute;
    inset: 0;
    background: var(--public-deep);
}
.ika-floating-badge {
    position: absolute;
    z-index: 2;
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 8px 14px;
    border-radius: var(--public-radius-md);
    background: color-mix(in srgb, var(--mix-deep) 90%, transparent);
    border: 1px solid color-mix(in srgb, var(--public-on-deep) 20%, transparent);
}
.ika-floating-badge--top {
    top: 16px;
    left: 16px;
}
.ika-floating-badge--right {
    bottom: 84px;
    right: 16px;
}
.ika-badge-icon {
    width: 32px;
    height: 32px;
    border-radius: var(--public-radius-sm);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: var(--type-sm);
    font-weight: var(--weight-bold);
}
.ika-badge-icon--gold {
    background: var(--public-accent);
    color: var(--mix-deep);
}
.ika-badge-icon--emerald {
    background: var(--green);
    color: var(--public-on-deep);
}
.ika-badge-eyebrow {
    display: block;
    font-size: var(--type-xs);
    font-weight: var(--weight-semibold);
}
.ika-badge-title {
    display: block;
    font-size: var(--type-xs);
    font-weight: var(--weight-bold);
    color: var(--public-on-deep);
}
.ika-visual-caption {
    position: absolute;
    bottom: 16px;
    left: 16px;
    right: 16px;
    z-index: 2;
    color: var(--public-on-deep);
}
.ika-caption-pill {
    display: inline-block;
    background: var(--public-accent);
    color: var(--mix-deep);
    font-size: var(--type-xs);
    font-weight: var(--weight-bold);
    padding: 2px 10px;
    border-radius: 999px;
}
.ika-visual-caption h3 {
    font-size: var(--type-md);
    font-weight: var(--weight-bold);
    margin-top: 4px;
    color: var(--public-on-deep);
}
.ika-visual-caption p {
    font-size: var(--type-xs);
    color: var(--public-on-deep-muted);
}

/* ================= 5. RUNNING QUICK CARDS STRIP ================= */
.ika-quick-strip {
    position: relative;
    background: var(--public-deep);
    padding: 14px 0;
    border-bottom: 1px solid color-mix(in srgb, var(--public-primary) 40%, transparent);
    overflow: hidden;
}
.ika-quick-inner {
    position: relative;
    max-width: 1600px;
    margin-inline: auto;
    padding-inline: 32px;
}
.ika-quick-viewport {
    overflow: hidden;
    border-radius: var(--public-radius-md);
}
.ika-quick-track {
    display: flex;
    width: max-content;
    animation: ikaQuickMarquee 50s linear infinite;
}
.ika-quick-track:hover {
    animation-play-state: paused;
}
@keyframes ikaQuickMarquee {
    0% {
        transform: translateX(0%);
    }
    100% {
        transform: translateX(-50%);
    }
}
.ika-shortcuts {
    display: flex;
    align-items: center;
    gap: 14px;
    padding-inline: 7px;
}
.ika-shortcuts a {
    display: inline-flex;
    align-items: center;
    gap: 12px;
    padding: 8px 14px;
    border-radius: var(--public-radius-md);
    background: color-mix(in srgb, var(--public-on-deep) 10%, transparent);
    border: 1px solid color-mix(in srgb, var(--public-on-deep) 15%, transparent);
    color: var(--public-on-deep);
    white-space: nowrap;
    transition: border-color 0.15s ease;
}
.ika-shortcuts a:hover {
    border-color: var(--public-accent);
}
.ika-shortcuts i {
    font-size: var(--type-md);
}
.ika-shortcuts strong {
    display: block;
    font-size: var(--type-xs);
    font-weight: var(--weight-bold);
}
.ika-shortcuts span {
    display: block;
    font-size: var(--type-xs);
    color: var(--public-on-deep-muted);
}

/* ================= 6. MAIN CONTENT & TABS ================= */
.ika-content {
    max-width: 1536px;
    width: calc(100% - 64px);
    margin: 36px auto 64px;
    display: grid;
    gap: 32px;
}
.ika-content section,
.ika-tabs-bar,
#statistik-alumni {
    scroll-margin-top: 164px;
}
.ika-tabs-bar {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    padding-bottom: 20px;
    border-bottom: 1px solid var(--public-line);
}
.ika-tabs {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
}
.ika-tabs button {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 9px 16px;
    border-radius: var(--public-radius-sm);
    background: var(--public-surface);
    border: 1px solid var(--public-line);
    color: var(--public-ink);
    font-size: var(--type-sm);
    font-weight: var(--weight-semibold);
    transition: all 0.15s ease;
}
.ika-tabs button:hover {
    background: var(--public-surface-alt);
}
.ika-tabs button[aria-selected='true'] {
    background: var(--public-primary);
    border-color: var(--public-primary);
    color: var(--public-on-deep);
    box-shadow: var(--public-shadow);
}
.ika-update-cta {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 9px 16px;
    border-radius: var(--public-radius-sm);
    background: var(--public-accent);
    color: var(--mix-deep);
    font-size: var(--type-sm);
    font-weight: var(--weight-bold);
    box-shadow: var(--public-shadow);
}
.ika-tab-content {
    display: grid;
    gap: 32px;
}
.ika-panel {
    padding: 28px 32px;
    background: var(--public-surface);
    border: 1px solid var(--public-line);
    border-radius: var(--public-radius-md);
    min-width: 0;
    box-shadow: var(--public-shadow);
}
.ika-panel h2,
.ika-program h2 {
    font-size: var(--type-2xl);
    font-weight: var(--weight-bold);
    letter-spacing: -0.02em;
    line-height: 1.3;
    color: var(--public-ink);
}
.ika-panel p,
.ika-program p {
    font-size: var(--type-sm);
    color: var(--public-muted);
    line-height: 1.6;
}
.ika-section-heading {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 20px;
    margin-bottom: 20px;
}
.ika-section-heading h2 i {
    color: var(--public-primary);
    margin-right: 6px;
}
.ika-outline-link,
.ika-reset {
    flex-shrink: 0;
    font-size: var(--type-xs);
    font-weight: var(--weight-bold);
    padding: 8px 14px;
    border-radius: 999px;
    border: 1px solid var(--public-line);
    color: var(--public-primary);
    background: var(--public-surface);
}
.ika-reset {
    background: var(--public-surface-alt);
    border: 0;
    color: var(--public-muted);
    border-radius: var(--public-radius-sm);
}

/* HALL OF FAME */
.ika-spotlight {
    background: var(--gold-soft);
    border-color: color-mix(in srgb, var(--gold) 35%, transparent);
}
.ika-eyebrow {
    display: inline-flex;
    align-items: center;
    font-size: var(--type-xs);
    font-weight: var(--weight-semibold);
    color: var(--gold);
    background: var(--gold-soft);
    border-radius: 999px;
    padding: 3px 10px;
    margin-bottom: 6px;
}
.ika-spotlight-grid {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 16px;
}
.ika-person {
    display: flex;
    align-items: center;
    gap: 14px;
    padding: 16px;
    background: var(--public-surface);
    border: 1px solid var(--public-line);
    border-radius: var(--public-radius-md);
    min-width: 0;
    cursor: pointer;
    transition: all 0.2s ease;
}
.ika-person:hover {
    border-color: var(--public-primary);
    box-shadow: var(--public-shadow);
}
.ika-avatar {
    display: grid;
    place-items: center;
    width: 56px;
    height: 56px;
    flex-shrink: 0;
    background: var(--primary-soft);
    border: 2px solid var(--public-accent);
    border-radius: 50%;
    color: var(--public-primary);
    font-size: var(--type-lg);
    font-weight: var(--weight-bold);
}
.ika-person h3 {
    font-size: var(--type-sm);
    font-weight: var(--weight-bold);
    color: var(--public-ink);
}
.ika-person p {
    font-size: var(--type-xs);
    font-weight: var(--weight-semibold);
    color: var(--public-muted);
}
.ika-status {
    display: inline-flex;
    align-items: center;
    margin-top: 4px;
    padding: 2px 8px;
    border-radius: var(--public-radius-sm);
    background: var(--green-soft);
    color: var(--green);
    font-size: var(--type-xs);
    font-weight: var(--weight-bold);
}

/* DIRECTORY FILTERS & TOOLBAR */
.ika-toolbar-row {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    padding-bottom: 16px;
    margin-bottom: 18px;
    border-bottom: 1px solid var(--public-line);
}
.ika-year-chips {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 6px;
    font-size: var(--type-xs);
}
.ika-year-chips strong {
    color: var(--public-muted);
    margin-right: 4px;
}
.ika-year-chips button {
    padding: 4px 12px;
    border-radius: 999px;
    background: var(--public-surface-alt);
    border: 1px solid var(--public-line);
    color: var(--public-ink);
    font-weight: var(--weight-bold);
    font-size: var(--type-xs);
}
.ika-year-chips button.selected {
    color: var(--public-on-deep);
    background: var(--public-primary);
    border-color: var(--public-primary);
}
.ika-directory-toolbar {
    display: flex;
    flex-wrap: wrap;
    gap: 12px;
    align-items: center;
    font-size: var(--type-xs);
    font-weight: var(--weight-bold);
    color: var(--public-muted);
}
.ika-view-buttons {
    display: flex;
    padding: 2px;
    border: 1px solid var(--public-line);
    border-radius: var(--public-radius-sm);
    background: var(--public-surface-alt);
}
.ika-view-buttons button {
    padding: 5px 10px;
    font-weight: var(--weight-bold);
    font-size: var(--type-xs);
    border-radius: var(--public-radius-sm);
    color: var(--public-muted);
}
.ika-view-buttons button[aria-pressed='true'] {
    background: var(--public-surface);
    color: var(--public-primary);
    box-shadow: var(--public-shadow);
}
.ika-directory-toolbar select {
    margin-left: 6px;
    padding: 5px 10px;
    border: 1px solid var(--public-line);
    border-radius: var(--public-radius-sm);
    background: var(--public-surface-alt);
    font-weight: var(--weight-bold);
    color: var(--public-ink);
}
.ika-directory-filters {
    display: grid;
    grid-template-columns: repeat(12, minmax(0, 1fr));
    gap: 14px;
    margin-bottom: 20px;
}
.ika-filter-col-3 {
    grid-column: span 3 / span 3;
}
.ika-filter-col-2 {
    grid-column: span 2 / span 2;
}
.ika-filter-col-4 {
    grid-column: span 4 / span 4;
}
.ika-directory-filters label {
    display: grid;
    gap: 6px;
    font-size: var(--type-xs);
    color: var(--public-ink);
    font-weight: var(--weight-bold);
    min-width: 0;
}
.ika-directory-filters select,
.ika-directory-filters input {
    min-width: 0;
    width: 100%;
    border: 1px solid var(--public-line);
    border-radius: var(--public-radius-sm);
    background: var(--public-surface-alt);
    padding: 9px 12px;
    font-size: var(--type-sm);
    font-weight: var(--weight-semibold);
    color: var(--public-ink);
}
.ika-filter-search {
    display: flex;
    gap: 6px;
}
.ika-filter-search button,
.ika-primary-link {
    background: var(--public-primary);
    color: var(--public-on-deep);
    padding: 9px 16px;
    border-radius: var(--public-radius-sm);
    font-size: var(--type-xs);
    font-weight: var(--weight-bold);
}
.ika-summary-bar {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    margin-bottom: 16px;
    font-size: var(--type-xs);
    color: var(--public-muted);
}
.ika-result-count,
.ika-summary-hint {
    font-size: var(--type-xs) !important;
    margin: 0;
}

/* ================= MARQUEE & GRID CARDS ================= */
.alumni-photo-img {
    width: 100% !important;
    height: 100% !important;
    object-fit: cover !important;
    object-position: center top !important;
    display: block !important;
    border-radius: inherit;
    transition: transform 0.35s ease;
}
.alumni-angkatan-box {
    background: var(--public-surface);
    border: 1px solid var(--public-line);
    border-radius: var(--public-radius-md);
    padding: 16px 20px;
    box-shadow: var(--public-shadow);
}
.alumni-angkatan-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 12px;
    margin-bottom: 14px;
    padding-bottom: 12px;
    border-bottom: 1px solid var(--public-line);
}
.badge-angkatan-pill {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    background: var(--primary-soft);
    color: var(--public-primary);
    border: 1px solid var(--public-line);
    font-weight: var(--weight-bold);
    font-size: var(--type-sm);
    padding: 4px 14px;
    border-radius: 999px;
}
.badge-count-pill {
    display: inline-flex;
    align-items: center;
    background: var(--public-surface-alt);
    color: var(--public-muted);
    border: 1px solid var(--public-line);
    font-weight: var(--weight-bold);
    font-size: var(--type-xs);
    padding: 4px 12px;
    border-radius: 999px;
}
.btn-link-grid {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    font-size: var(--type-xs);
    font-weight: var(--weight-bold);
    color: var(--public-primary);
    background: var(--primary-soft);
    border: 1px solid var(--public-line);
    padding: 5px 14px;
    border-radius: var(--public-radius-sm);
    transition: all 0.2s ease;
}
.btn-link-grid:hover {
    background: var(--public-primary);
    color: var(--public-on-deep);
}
.alumni-marquee-container {
    position: relative;
    width: 100%;
    overflow: hidden;
    padding: 6px 0 12px;
}
.alumni-marquee-track {
    display: flex;
    flex-direction: row;
    flex-wrap: nowrap;
    align-items: stretch;
    gap: 16px;
    width: max-content;
    animation: alumniMarqueeSlide 42s linear infinite;
}
.alumni-marquee-track.is-static {
    animation: none;
    flex-wrap: wrap;
}
.alumni-marquee-container:hover .alumni-marquee-track {
    animation-play-state: paused;
}
@keyframes alumniMarqueeSlide {
    0% {
        transform: translateX(0);
    }
    100% {
        transform: translateX(-50%);
    }
}
.alumni-marquee-card {
    flex: 0 0 165px;
    width: 165px;
    max-width: 165px;
    background: var(--public-surface);
    border: 1px solid var(--public-line);
    border-radius: var(--public-radius-md);
    padding: 10px;
    cursor: pointer;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    transition: all 0.25s ease;
    box-shadow: var(--public-shadow);
}
.alumni-marquee-card:hover,
.alumni-grid-card:hover {
    transform: translateY(-2px);
    border-color: var(--public-primary);
    box-shadow: var(--public-shadow);
}
.alumni-card-photo-box {
    position: relative;
    width: 100%;
    aspect-ratio: 3 / 4;
    height: 195px;
    border-radius: var(--public-radius-lg);
    overflow: hidden;
    background: var(--public-surface-alt);
}
.alumni-card-year-badge {
    position: absolute;
    top: 7px;
    right: 7px;
    background: var(--mix-deep);
    color: var(--public-accent);
    font-size: var(--type-xs);
    font-weight: var(--weight-bold);
    padding: 2px 7.5px;
    border-radius: 999px;
    z-index: 2;
}
.alumni-card-name {
    font-size: var(--type-xs);
    font-weight: var(--weight-bold);
    color: var(--public-ink);
    margin-top: 9px;
    margin-bottom: 2px;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}
.alumni-card-jurusan {
    font-size: var(--type-xs);
    color: var(--public-muted);
    font-weight: var(--weight-semibold);
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
    margin-bottom: 6px;
}
/* Grid 6 Kolom */
.alumni-grid-wrapper {
    display: grid;
    grid-template-columns: repeat(6, minmax(0, 1fr));
    gap: 16px;
}
.alumni-grid-card {
    background: var(--public-surface);
    border: 1px solid var(--public-line);
    border-radius: var(--public-radius-md);
    padding: 10px;
    cursor: pointer;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    transition: all 0.25s ease;
    box-shadow: var(--public-shadow);
}
.alumni-grid-photo-box {
    position: relative;
    width: 100%;
    aspect-ratio: 3 / 4;
    min-height: 170px;
    border-radius: var(--public-radius-lg);
    overflow: hidden;
    background: var(--public-surface-alt);
}
.alumni-activity-box {
    background: var(--public-surface-alt);
    border: 1px solid var(--public-line);
    border-radius: var(--public-radius-sm);
    padding: 6px 8px;
    margin-bottom: 8px;
    font-size: var(--type-xs);
}
.alumni-activity-title {
    display: block;
    font-weight: var(--weight-bold);
    color: var(--public-ink);
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}
.alumni-activity-sub {
    display: block;
    color: var(--public-muted);
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}
.btn-profile-card {
    width: 100%;
    border-radius: 999px;
    font-size: var(--type-xs);
    font-weight: var(--weight-bold);
    padding: 5px 10px;
    color: var(--public-primary);
    background: var(--primary-soft);
    border: 1px solid var(--public-line);
    margin-top: 6px;
}
.alumni-table-thumb {
    width: 40px;
    height: 40px;
    border-radius: var(--public-radius-sm);
    background: var(--primary-soft);
    color: var(--public-primary);
    font-weight: var(--weight-bold);
    font-size: var(--type-sm);
    display: inline-grid;
    place-items: center;
}

/* TRACER TAB BOX */
.ika-tracer-box {
    background: var(--public-surface);
    border-radius: var(--public-radius-md);
    border: 1px solid var(--public-line);
    overflow: hidden;
    max-width: 896px;
    margin-inline: auto;
    width: 100%;
    box-shadow: var(--public-shadow);
}
.ika-tracer-banner {
    background: var(--public-deep);
    padding: 28px 32px;
    color: var(--public-on-deep);
}
.ika-tracer-badge {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    background: color-mix(in srgb, var(--public-accent) 20%, transparent);
    color: var(--public-accent);
    border: 1px solid color-mix(in srgb, var(--public-accent) 40%, transparent);
    font-size: var(--type-xs);
    font-weight: var(--weight-bold);
    padding: 4px 12px;
    border-radius: 999px;
    margin-bottom: 10px;
}
.ika-tracer-banner h2 {
    font-size: var(--type-2xl);
    font-weight: var(--weight-bold);
    color: var(--public-on-deep);
}
.ika-tracer-banner p {
    font-size: var(--type-sm);
    color: var(--public-on-deep-muted);
    margin-top: 4px;
}
.ika-tracer-db-pill {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    background: var(--green-soft);
    color: var(--green);
    border: 1px solid var(--green);
    padding: 6px 14px;
    border-radius: 999px;
    font-size: var(--type-xs);
    font-weight: var(--weight-bold);
}
.ika-tracer-steps {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 10px;
    margin-top: 22px;
    padding-top: 18px;
    border-top: 1px solid color-mix(in srgb, var(--public-on-deep) 15%, transparent);
}
.ika-tracer-steps > div {
    display: flex;
    align-items: center;
    gap: 10px;
    background: color-mix(in srgb, var(--public-on-deep) 10%, transparent);
    padding: 8px 14px;
    border-radius: var(--public-radius-sm);
    font-size: var(--type-xs);
}
.ika-tracer-steps span {
    width: 24px;
    height: 24px;
    border-radius: 999px;
    background: var(--public-accent);
    color: var(--mix-deep);
    font-weight: var(--weight-bold);
    display: inline-grid;
    place-items: center;
}
.ika-tracer-body {
    padding: 28px 32px;
}
.ika-tracer-step1-box {
    background: var(--gold-soft);
    border: 1px solid var(--gold);
    border-radius: var(--public-radius-md);
    padding: 22px;
}
.ika-ekartu-box {
    text-align: center;
    max-width: 672px;
    margin-inline: auto;
    width: 100%;
}

/* PILAR PROGRAM */
.ika-program {
    padding-top: 24px;
    border-top: 1px solid var(--public-line);
}
.ika-program-header {
    text-align: center;
    max-width: 768px;
    margin: 0 auto 36px;
}
.ika-program-badge {
    display: inline-block;
    background: var(--primary-soft);
    color: var(--public-primary);
    font-size: var(--type-xs);
    font-weight: var(--weight-semibold);
    padding: 4px 12px;
    border-radius: 999px;
    margin-bottom: 8px;
}
.ika-program-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 24px;
}
.ika-program-grid article,
.ika-opportunities article {
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    background: var(--public-surface);
    border: 1px solid var(--public-line);
    border-radius: var(--public-radius-md);
    padding: 24px;
    transition: all 0.2s ease;
}
.ika-program-grid article:hover {
    border-color: var(--public-primary);
    box-shadow: var(--public-shadow);
}
.ika-program-grid h3,
.ika-opportunities h3 {
    font-size: var(--type-md);
    font-weight: var(--weight-bold);
    color: var(--public-ink);
    margin-bottom: 6px;
}
.ika-program-grid a,
.ika-opportunities a {
    font-size: var(--type-xs);
    font-weight: var(--weight-bold);
}
.ika-opportunities {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 20px;
}
.ika-empty {
    padding: 32px 20px;
    text-align: center;
    border: 1px dashed var(--public-line-strong);
    border-radius: var(--public-radius-md);
    background: var(--public-surface-alt);
}
.ika-table-scroll {
    overflow: auto;
}
.ika-table-scroll table {
    width: 100%;
    border-collapse: collapse;
    font-size: var(--type-sm);
    text-align: left;
}
.ika-table-scroll td,
.ika-table-scroll th {
    padding: 12px;
    border-bottom: 1px solid var(--public-line);
}
.ika-table-scroll th {
    background: var(--primary-soft);
    font-weight: var(--weight-semibold);
    color: var(--public-ink);
}
.ika-pagination {
    display: flex;
    flex-wrap: wrap;
    justify-content: center;
    align-items: center;
    gap: 14px;
    margin-top: 24px;
    font-size: var(--type-xs);
}
.ika-pagination button {
    padding: 8px 14px;
    border: 1px solid var(--public-line);
    border-radius: var(--public-radius-sm);
    font-weight: var(--weight-bold);
}
.ika-faq {
    padding: 24px 28px;
    background: var(--public-surface);
    border: 1px solid var(--public-line);
    border-radius: var(--public-radius-md);
}
.ika-faq h2 {
    font-size: var(--type-xl);
    font-weight: var(--weight-bold);
    margin-bottom: 10px;
}
.ika-faq details {
    border-top: 1px solid var(--public-line);
    padding: 14px 0;
}
.ika-faq summary {
    cursor: pointer;
    font-weight: var(--weight-bold);
    font-size: var(--type-sm);
}
.ika-faq p {
    margin-top: 8px;
    color: var(--public-muted);
    font-size: var(--type-sm);
}

@media (max-width: 1024px) {
    .ika-hero-grid {
        grid-template-columns: 1fr;
    }
    .ika-hero-left,
    .ika-hero-right {
        grid-column: span 1 / span 1;
    }
    .ika-spotlight-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
    .ika-directory-filters {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
    .ika-filter-col-3,
    .ika-filter-col-2,
    .ika-filter-col-4 {
        grid-column: span 1 / span 1;
    }
    .alumni-grid-wrapper {
        grid-template-columns: repeat(3, minmax(0, 1fr));
    }
    .ika-program-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}

@media (max-width: 640px) {
    .ika-home-hero {
        padding: 32px 16px 40px;
    }
    .ika-content {
        width: calc(100% - 32px);
    }
    .ika-panel {
        padding: 20px;
    }
    .ika-home-stats {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
    .ika-floating-badge--right {
        display: none;
    }
    .ika-spotlight-grid,
    .ika-directory-filters,
    .ika-program-grid,
    .ika-opportunities,
    .ika-tracer-steps {
        grid-template-columns: 1fr;
    }
    .alumni-grid-wrapper {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
    .ika-home-actions a {
        width: 100%;
        justify-content: center;
    }
}
    .alumni-summary-strip {
        width: min(1180px, calc(100% - 64px));
        margin: 0 auto 24px;
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 12px;
    }

    .public-inner-page .ika-quick-strip {
        background: var(--public-paper);
        border-block: 1px solid var(--public-line);
        padding: 12px 0;
    }

    .public-inner-page .ika-quick-track {
        display: block;
        animation: none;
    }

    .public-inner-page .ika-shortcuts {
        display: grid;
        grid-template-columns: repeat(7, minmax(0, 1fr));
        gap: 10px;
    }

    .public-inner-page .ika-shortcuts[aria-hidden="true"] { display: none; }

    .public-inner-page .ika-shortcuts a {
        min-width: 0;
        color: var(--public-ink);
        background: var(--public-surface);
        border: 1px solid var(--public-line);
        border-radius: var(--public-radius-sm, 8px);
        box-shadow: none;
    }

    .public-inner-page .ika-shortcuts a:hover,
    .public-inner-page .ika-shortcuts a:focus-visible {
        border-color: var(--public-primary);
        background: var(--public-surface-alt);
    }

    .alumni-hall-of-fame-card {
        background: var(--public-surface);
        border: 1px solid var(--public-line);
        border-top: 3px solid var(--public-accent);
        border-radius: var(--public-radius-sm, 8px);
    }

    .alumni-hall-of-fame-card .ss-state-feedback {
        background: var(--public-surface);
        border-color: var(--public-line);
    }

    @media (max-width: 900px) {
        .alumni-summary-strip { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .public-inner-page .ika-shortcuts { grid-template-columns: repeat(4, minmax(0, 1fr)); }
    }

    @media (max-width: 600px) {
        .alumni-summary-strip { width: calc(100% - 32px); grid-template-columns: 1fr 1fr; }
        .public-inner-page .ika-shortcuts { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    }
</style>
