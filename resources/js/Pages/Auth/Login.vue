<script setup lang="ts">
import AppButton from '@/components/AppButton.vue';
import FormField from '@/components/FormField.vue';
import { Head, useForm, usePage } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';

const props = defineProps<{
    status?: string;
    branding?: {
        school_name: string;
        logo_url?: string | null;
        favicon_url?: string | null;
        theme_primary?: string;
    } | null;
}>();

const form = useForm({
    identity: '',
    password: '',
    remember: false,
});

const page = usePage();
const man4 = computed(() => page.props.publicPortalTheme === 'madrasah');
const studentPortal = computed(() => man4.value && new URLSearchParams(page.url.split('?')[1]).get('portal') === 'siswa');

const showPassword = ref(false);
const showHelp = ref(false);
const currentYear = new Date().getFullYear();
const schoolName = computed(() => props.branding?.school_name || 'Portal Sekolah');
const appBasePath = document.querySelector<HTMLMetaElement>('meta[name="app-base-path"]')?.content?.replace(/\/+$/, '') ?? '';
const fallbackLogoUrl = `${appBasePath}/madrasah-theme/images/logo-kemenag.png`;
const logoSrc = computed(() => props.branding?.logo_url || fallbackLogoUrl);

const isEmptyFieldError = (msg?: string) => Boolean(msg && /wajib diisi|required/i.test(msg));
const credentialError = computed(() => {
    const err = form.errors.identity;
    if (!err || isEmptyFieldError(err)) return undefined;
    return err;
});
const identityFieldError = computed(() => (isEmptyFieldError(form.errors.identity) ? form.errors.identity : undefined));

onMounted(() => {
    document.documentElement.classList.add('login-page-active');

    try {
        const savedTheme = localStorage.getItem('school-suite-theme');
        if (!man4.value && (savedTheme === 'dark' || savedTheme === 'light')) {
            document.documentElement.setAttribute('data-theme', savedTheme);
            document.documentElement.style.colorScheme = savedTheme;
        }
    } catch {
        // Ignore storage errors in restricted contexts.
    }

    if (props.branding?.theme_primary) {
        document.documentElement.style.setProperty('--school-primary', props.branding.theme_primary);
    }

    if (props.branding?.favicon_url) {
        let link = document.querySelector<HTMLLinkElement>('link[rel="icon"]');
        if (!link) {
            link = document.createElement('link');
            link.rel = 'icon';
            document.head.appendChild(link);
        }
        link.href = props.branding.favicon_url;
    }
});

onBeforeUnmount(() => {
    document.documentElement.classList.remove('login-page-active');
    if (props.branding?.theme_primary) {
        document.documentElement.style.removeProperty('--school-primary');
    }
});

const submit = () => {
    // Keep the deployment prefix when the app is mounted below the domain root
    // (for example, /school_suite/login behind the shared Apache vhost).
    form.post(window.location.pathname, {
        onFinish: () => {
            form.reset('password');
        },
    });
};
</script>

<template>
    <main
        class="login-page"
        :class="{ 'is-madrasah-login': man4, 'is-student-portal': studentPortal }"
        :style="branding?.theme_primary ? { '--login-primary': branding.theme_primary } : undefined"
    >
        <Head :title="`Masuk — ${schoolName}`" />
        <section class="login-layout" aria-label="Login portal sekolah">
            <aside class="login-brand-panel">
                <template v-if="man4">
                    <div class="madrasah-ambient" aria-hidden="true">
                        <span class="ambient-orb ambient-orb--top" />
                        <span class="ambient-orb ambient-orb--bottom" />
                    </div>

                    <div class="madrasah-top-bar">
                        <div class="school-brand">
                            <div class="school-logo-frame">
                                <div class="school-logo-inner">
                                    <img :src="logoSrc" :alt="`Logo ${schoolName}`" />
                                </div>
                            </div>
                            <div class="brand-copy">
                                <span class="brand-pill">
                                    {{ studentPortal ? 'Portal Siswa & Wali Murid' : 'Sistem Informasi Akademik' }}
                                </span>
                                <strong class="brand-title">{{ schoolName }}</strong>
                            </div>
                        </div>

                        <a :href="`${appBasePath}/`" class="back-home-pill">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 12H5m6 6-6-6 6-6" />
                            </svg>
                            <span>Kembali ke Beranda</span>
                        </a>
                    </div>

                    <div class="madrasah-hero">
                        <div class="welcome-kicker-pill">
                            <span class="kicker-dot" aria-hidden="true" />
                            <span>{{ studentPortal ? 'Layanan Informasi Akademik Mandiri' : 'Portal Satu Pintu Terpadu' }}</span>
                        </div>

                        <h1 class="madrasah-headline">
                            {{
                                studentPortal
                                    ? 'Pantau Perkembangan Akademik & Administrasi Siswa'
                                    : 'Pusat Manajemen Database & Layanan Administrasi Digital'
                            }}
                        </h1>

                        <p class="brand-summary">
                            {{
                                studentPortal
                                    ? 'Kemudahan bagi siswa dan orang tua untuk melihat profil, mengajukan izin, cek pelanggaran & prestasi, serta mengakses perpustakaan madrasah secara real-time.'
                                    : 'Kelola data kesiswaan, kepegawaian guru, mutasi, presensi terintegrasi, dan layanan madrasah dalam satu platform modern yang aman & cepat.'
                            }}
                        </p>

                        <div class="madrasah-feature-grid">
                            <template v-if="studentPortal">
                                <div class="madrasah-feature-card">
                                    <span class="feature-icon" aria-hidden="true">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                            <rect x="3" y="4" width="18" height="16" rx="2" />
                                            <circle cx="9" cy="10" r="2" />
                                            <path d="M6 16c.8-1.5 2-2 3-2s2.2.5 3 2M15 9h3m-3 4h3" />
                                        </svg>
                                    </span>
                                    <strong>Biodata &amp; Profil</strong>
                                    <span>Cek NISN, data kelas, jurusan, dan kartu pelajar digital.</span>
                                </div>
                                <div class="madrasah-feature-card">
                                    <span class="feature-icon" aria-hidden="true">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                            <path d="M4 6h16v12H4z" />
                                            <path d="m4 7 8 6 8-6" />
                                        </svg>
                                    </span>
                                    <strong>Pengajuan Izin</strong>
                                    <span>Form izin sakit atau dispensasi langsung diverifikasi wali kelas.</span>
                                </div>
                                <div class="madrasah-feature-card">
                                    <span class="feature-icon" aria-hidden="true">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                            <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20" />
                                            <path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z" />
                                        </svg>
                                    </span>
                                    <strong>Perpustakaan</strong>
                                    <span>Katalog buku digital, riwayat peminjaman, dan bebas pustaka.</span>
                                </div>
                                <div class="madrasah-feature-card">
                                    <span class="feature-icon" aria-hidden="true">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                            <circle cx="12" cy="8" r="5" />
                                            <path d="m9 13-1 8 4-2 4 2-1-8" />
                                        </svg>
                                    </span>
                                    <strong>Prestasi &amp; Catatan</strong>
                                    <span>Pantau poin kedisiplinan serta catatan prestasi penghargaan.</span>
                                </div>
                            </template>

                            <template v-else>
                                <div class="madrasah-feature-card">
                                    <span class="feature-icon" aria-hidden="true">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                            <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2" />
                                            <circle cx="9" cy="7" r="4" />
                                            <path d="M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75" />
                                        </svg>
                                    </span>
                                    <strong>Database &amp; Siswa</strong>
                                    <span>Data induk siswa, riwayat akademik, pelanggaran, dan presensi.</span>
                                </div>
                                <div class="madrasah-feature-card">
                                    <span class="feature-icon" aria-hidden="true">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                            <rect x="2" y="3" width="20" height="14" rx="2" />
                                            <path d="M8 21h8m-4-4v4" />
                                        </svg>
                                    </span>
                                    <strong>Tenaga Pendidik</strong>
                                    <span>Jurnal mengajar, absensi guru, dan administrasi kepegawaian.</span>
                                </div>
                                <div class="madrasah-feature-card">
                                    <span class="feature-icon" aria-hidden="true">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z" />
                                            <path d="M14 2v6h6M8 13h8M8 17h5" />
                                        </svg>
                                    </span>
                                    <strong>Lapor &amp; PTSP</strong>
                                    <span>Pengaduan madrasah, izin siswa, dan surat menyurat digital.</span>
                                </div>
                                <div class="madrasah-feature-card">
                                    <span class="feature-icon" aria-hidden="true">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                            <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z" />
                                            <path d="m9 12 2 2 4-4" />
                                        </svg>
                                    </span>
                                    <strong>Aman &amp; Terenkripsi</strong>
                                    <span>Sesi terproteksi, audit log aktivitas, dan hak akses bertingkat.</span>
                                </div>
                            </template>
                        </div>
                    </div>

                    <div class="madrasah-footer-bar">
                        <nav class="portal-switch-links" aria-label="Tautan layanan publik">
                            <template v-if="studentPortal">
                                <a :href="`${appBasePath}/login`">Login Guru / Admin</a>
                                <a :href="`${appBasePath}/layanan/lapor`">Portal Lapor</a>
                                <a :href="`${appBasePath}/layanan/ptsp`">PTSP Online</a>
                            </template>
                            <template v-else>
                                <a :href="`${appBasePath}/layanan/lapor`">Portal Lapor</a>
                                <a :href="`${appBasePath}/layanan/ptsp`">PTSP Online</a>
                                <a :href="`${appBasePath}/perpustakaan`">Perpustakaan</a>
                                <a :href="`${appBasePath}/alumni`">Alumni</a>
                            </template>
                        </nav>
                        <span class="copyright-note">© {{ currentYear }} {{ schoolName }}</span>
                    </div>
                </template>

                <template v-else>
                    <div class="school-brand">
                        <img :src="logoSrc" :alt="`Logo ${schoolName}`" />
                        <div class="brand-copy">
                            <strong>{{ schoolName }}</strong>
                            <span>School Suite</span>
                        </div>
                    </div>
                    <p class="brand-summary">
                        Kelola data akademik, administrasi sekolah, penilaian, dan layanan warga sekolah secara terpadu.
                    </p>
                </template>
            </aside>

            <section class="login-form-panel" aria-labelledby="login-title">
                <div v-if="man4" class="login-panel-topbar">
                    <div class="login-mobile-brand">
                        <img :src="logoSrc" :alt="`Logo ${schoolName}`" />
                        <div class="mobile-brand-text">
                            <span class="mobile-brand-kicker">{{ studentPortal ? 'Portal Siswa' : 'Database' }}</span>
                            <strong>{{ schoolName }}</strong>
                        </div>
                    </div>

                    <a :href="`${appBasePath}/`" class="login-panel-back">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m3 10.5 9-7 9 7V20a1 1 0 0 1-1 1h-5.5v-6h-5v6H4a1 1 0 0 1-1-1z" />
                        </svg>
                        <span>{{ studentPortal ? 'Beranda' : 'Portal Utama' }}</span>
                    </a>
                </div>

                <div class="login-form-box">
                    <header class="login-heading">
                        <span v-if="man4" class="login-heading-mark" aria-hidden="true">
                            <svg v-if="studentPortal" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 3 2 9l10 6 10-6-10-6Z" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 12v5c3 2 9 2 12 0v-5" />
                            </svg>
                            <svg v-else viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9">
                                <rect x="4" y="11" width="16" height="9" rx="2" />
                                <path stroke-linecap="round" d="M8 11V7a4 4 0 0 1 8 0v4" />
                            </svg>
                        </span>
                        <h1 id="login-title">{{ man4 ? (studentPortal ? 'Login Siswa' : 'Selamat Datang') : 'Masuk ke Portal' }}</h1>
                        <p>
                            {{
                                man4
                                    ? studentPortal
                                        ? 'Masuk dengan NISN atau akun siswa Anda untuk mengakses informasi dan layanan siswa.'
                                        : 'Masuk dengan kredensial akun Anda untuk mengakses sistem database.'
                                    : 'Gunakan email atau nama pengguna akun sekolah Anda.'
                            }}
                        </p>
                    </header>

                    <div v-if="man4" class="login-info-box" :class="{ 'is-hint-banner': studentPortal }">
                        <template v-if="studentPortal">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
                                <circle cx="12" cy="12" r="9" />
                                <path stroke-linecap="round" d="M12 10v6m0-9h.01" />
                            </svg>
                            <div>
                                <strong>Petunjuk Login Default:</strong>
                                <span>Gunakan username, email, atau <b>NISN</b> yang diberikan operator sekolah.</span>
                            </div>
                        </template>
                        <template v-else>
                            <div class="info-label">
                                <span class="kicker-dot" aria-hidden="true" />
                                <span>Akses Terpadu:</span>
                            </div>
                            <div class="info-tags">
                                <b>Admin</b>
                                <b>Guru</b>
                                <b>Staf TU</b>
                            </div>
                        </template>
                    </div>

                    <div v-if="status" class="login-status" role="status">
                        {{ status }}
                    </div>

                    <div v-if="credentialError" class="login-alert" role="alert">
                        {{ credentialError }}
                    </div>

                    <form autocomplete="on" novalidate class="login-form" @submit.prevent="submit">
                        <FormField
                            id="identity"
                            :label="studentPortal ? 'Username / NISN Siswa' : 'Email atau nama pengguna'"
                            required
                            :error="identityFieldError"
                            v-slot="{ inputId, describedBy, invalid }"
                        >
                            <div class="field-icon-wrap" :class="{ 'has-prefix-icon': man4 }">
                                <span v-if="man4" class="input-prefix-icon" aria-hidden="true">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                        <circle cx="12" cy="8" r="4" />
                                        <path stroke-linecap="round" d="M5 20a7 7 0 0 1 14 0" />
                                    </svg>
                                </span>
                                <input
                                    :id="inputId"
                                    v-model="form.identity"
                                    type="text"
                                    name="identity"
                                    autocomplete="username"
                                    :placeholder="studentPortal ? 'Username atau NISN' : 'nama@sekolah.sch.id'"
                                    required
                                    :aria-invalid="invalid"
                                    :aria-describedby="describedBy"
                                />
                            </div>
                        </FormField>

                        <FormField
                            id="password"
                            label="Kata sandi"
                            required
                            :error="form.errors.password"
                            v-slot="{ inputId, describedBy, invalid }"
                        >
                            <div class="password-input-wrap" :class="{ 'has-prefix-icon': man4 }">
                                <span v-if="man4" class="input-prefix-icon" aria-hidden="true">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                        <rect x="4" y="11" width="16" height="9" rx="2" />
                                        <path stroke-linecap="round" d="M8 11V7a4 4 0 0 1 8 0v4" />
                                    </svg>
                                </span>
                                <input
                                    :id="inputId"
                                    v-model="form.password"
                                    :type="showPassword ? 'text' : 'password'"
                                    name="password"
                                    autocomplete="current-password"
                                    placeholder="Masukkan kata sandi"
                                    required
                                    :aria-invalid="invalid"
                                    :aria-describedby="describedBy"
                                />
                                <button
                                    type="button"
                                    class="eye-toggle"
                                    :aria-label="showPassword ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'"
                                    :aria-pressed="showPassword"
                                    @click="showPassword = !showPassword"
                                >
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.5 12s3.4-6 9.5-6 9.5 6 9.5 6-3.4 6-9.5 6-9.5-6-9.5-6Z" />
                                        <circle cx="12" cy="12" r="2.5" />
                                        <path v-if="showPassword" stroke-linecap="round" d="m4 4 16 16" />
                                    </svg>
                                </button>
                            </div>
                        </FormField>

                        <div class="options-row">
                            <label class="remember-row">
                                <input v-model="form.remember" type="checkbox" name="remember" />
                                <span>Ingat sesi di perangkat ini</span>
                            </label>
                            <button
                                v-if="man4"
                                type="button"
                                class="forgot-link"
                                :aria-expanded="showHelp"
                                @click="showHelp = !showHelp"
                            >
                                Lupa sandi?
                            </button>
                        </div>

                        <div v-if="man4 && showHelp" class="help-disclosure" role="region" aria-label="Bantuan akses akun">
                            <p>
                                Jika lupa kata sandi atau akun belum aktif:
                                {{ studentPortal ? 'hubungi Wali Kelas atau petugas Tata Usaha.' : 'hubungi Operator SIM Akademik / Tata Usaha sekolah.' }}
                            </p>
                        </div>

                        <AppButton
                            variant="primary"
                            size="md"
                            type="submit"
                            :loading="form.processing"
                            :disabled="form.processing"
                            class="w-full justify-center login-submit-btn"
                        >
                            {{
                                form.processing
                                    ? 'Memproses…'
                                    : man4
                                      ? studentPortal
                                          ? 'Masuk ke Akun Siswa'
                                          : 'Masuk ke Dashboard'
                                      : 'Masuk'
                            }}
                        </AppButton>
                    </form>

                    <footer class="login-links">
                        <a :href="`${appBasePath}/`">Beranda publik</a>
                        <a v-if="man4" :href="studentPortal ? `${appBasePath}/login` : `${appBasePath}/login?portal=siswa`">
                            {{ studentPortal ? 'Masuk Guru / Admin' : 'Masuk Siswa' }}
                        </a>
                        <span class="login-help">Kendala masuk? Hubungi administrator SIM atau staf Tata Usaha.</span>
                    </footer>
                </div>

                <p v-if="man4" class="login-mobile-copyright">© {{ currentYear }} {{ schoolName }}</p>
            </section>
        </section>
    </main>
</template>

<style scoped>
:global(html.login-page-active),
:global(html.login-page-active body),
:global(html.login-page-active #app) {
    min-height: 100dvh;
}

.login-page {
    --login-primary: var(--school-primary, #3157a4);
    min-height: 100dvh;
    display: grid;
    background: var(--canvas);
    color: var(--ink);
}

.login-layout {
    display: grid;
    grid-template-columns: minmax(0, 1fr) minmax(0, 1fr);
    min-height: 100dvh;
}

.login-brand-panel {
    display: flex;
    flex-direction: column;
    justify-content: center;
    gap: 20px;
    padding: clamp(32px, 6vw, 64px);
    background: linear-gradient(155deg, color-mix(in srgb, var(--login-primary) 10%, var(--surface)) 0%, var(--surface) 100%);
    border-right: 1px solid var(--line);
}

.school-brand {
    display: flex;
    align-items: center;
    gap: 14px;
}

.school-brand img {
    width: 48px;
    height: 48px;
    flex: 0 0 48px;
    border-radius: var(--radius-md, 8px);
    object-fit: contain;
    background: var(--surface);
    border: 1px solid var(--line);
}

.brand-copy {
    display: grid;
    gap: 2px;
    min-width: 0;
}

.brand-copy strong {
    font-size: var(--type-lg);
    font-weight: var(--weight-semibold);
    color: var(--ink);
    line-height: 1.3;
}

.brand-copy span {
    font-size: var(--type-xs);
    color: var(--ink-soft);
}

.brand-summary {
    margin: 0;
    max-width: 48ch;
    font-size: var(--type-sm);
    line-height: 1.65;
    color: var(--ink-soft);
}

.login-form-panel {
    display: grid;
    place-items: center;
    padding: clamp(24px, 5vw, 48px);
    background: var(--surface);
}

.login-form-box {
    width: min(420px, 100%);
    display: grid;
    gap: 18px;
}

.login-heading {
    display: grid;
    gap: 6px;
}

.login-heading h1 {
    margin: 0;
    font-size: var(--type-2xl);
    font-weight: var(--weight-semibold);
    line-height: 1.3;
    color: var(--ink);
}

.login-heading p {
    margin: 0;
    font-size: var(--type-sm);
    color: var(--ink-soft);
    line-height: 1.5;
}

.login-status {
    padding: 10px 12px;
    border: 1px solid color-mix(in srgb, var(--green) 40%, var(--line));
    border-radius: var(--radius-sm, 6px);
    background: var(--green-soft);
    color: var(--green);
    font-size: var(--type-sm);
}

.login-alert {
    padding: 10px 12px;
    border: 1px solid color-mix(in srgb, var(--red) 45%, var(--line));
    border-radius: var(--radius-sm, 6px);
    background: var(--red-soft);
    color: var(--red);
    font-size: var(--type-sm);
    font-weight: var(--weight-medium);
}

.login-form {
    display: grid;
    gap: 16px;
}

.field-icon-wrap,
.password-input-wrap {
    position: relative;
    display: flex;
    align-items: center;
    width: 100%;
}

.login-form :deep(.ss-form-field__control .field-icon-wrap input),
.login-form :deep(.ss-form-field__control .password-input-wrap input) {
    width: 100%;
}

.login-form :deep(.ss-form-field__control .has-prefix-icon input) {
    padding-left: 38px;
}

.input-prefix-icon {
    position: absolute;
    left: 12px;
    display: grid;
    place-items: center;
    color: var(--ink-soft);
    pointer-events: none;
    z-index: 1;
}

.input-prefix-icon svg {
    width: 16px;
    height: 16px;
}

.login-form :deep(.ss-form-field__control .password-input-wrap input) {
    padding-right: 40px;
}

.login-page.is-madrasah-login .login-form :deep(input::placeholder) {
    color: #94a3b8;
}

.eye-toggle {
    position: absolute;
    right: 4px;
    display: grid;
    place-items: center;
    width: 28px;
    height: 28px;
    padding: 0;
    border: 0;
    border-radius: var(--radius-sm, 6px);
    color: var(--ink-soft);
    background: transparent;
}

.eye-toggle:hover {
    color: var(--ink);
    background: var(--primary-soft);
}

.eye-toggle:focus-visible {
    outline: 2px solid var(--primary);
    outline-offset: 1px;
}

.eye-toggle svg {
    width: 16px;
    height: 16px;
}

.options-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    flex-wrap: wrap;
}

.remember-row {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    font-size: var(--type-sm);
    color: var(--ink-soft);
    cursor: pointer;
}

.remember-row input {
    width: 16px;
    height: 16px;
    accent-color: var(--primary);
}

.login-links {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 8px 16px;
    padding-top: 12px;
    border-top: 1px solid var(--line);
    font-size: var(--type-xs);
    color: var(--ink-soft);
}

.login-links a {
    color: var(--primary-strong);
    font-weight: var(--weight-medium);
    text-decoration: none;
}

.login-links a:hover {
    text-decoration: underline;
}

.login-links a:focus-visible {
    outline: 2px solid var(--primary);
    outline-offset: 2px;
    border-radius: 4px;
}

.login-help {
    color: var(--ink-soft);
}

/* Madrasah / MAN 4 Banjar Parity Theme — synced dynamically with --login-primary */
.login-page.is-madrasah-login {
    --login-accent: var(--public-accent, #fbc128);
    --login-light-accent: color-mix(in srgb, var(--login-primary) 42%, #f8fafc);
    --login-soft-surface: color-mix(in srgb, var(--login-primary) 16%, transparent);
    --login-soft-border: color-mix(in srgb, var(--login-primary) 38%, transparent);
    --login-left-bg-start: color-mix(in srgb, var(--login-primary) 18%, #020617);
    --login-left-bg-mid: color-mix(in srgb, var(--login-primary) 45%, #040a14);
    --login-left-bg-end: #0f172a;
    --login-right-bg: color-mix(in srgb, var(--login-primary) 8%, #0a101d);
    --ink: #f8fafc;
    --ink-soft: #cbd5e1;
    --surface: #1e293b;
    --line: #334155;
    --line-strong: #475569;
    --primary: var(--login-primary);
    --primary-strong: var(--login-light-accent);
    --primary-soft: color-mix(in srgb, var(--login-primary) 24%, transparent);
    --primary-action: var(--login-primary);
    --shadow-focus: 0 0 0 3px color-mix(in srgb, var(--login-primary) 28%, transparent);
    --red: #fda4af;
    --red-soft: color-mix(in srgb, #e11d48 22%, #0f172a);
    --green: #86efac;
    --green-soft: color-mix(in srgb, #16a34a 20%, #0f172a);
    color-scheme: dark;
    background: #080d18;
    color: var(--ink);
}

.login-page.is-madrasah-login :deep(input:not([type='checkbox']):-webkit-autofill),
.login-page.is-madrasah-login :deep(input:not([type='checkbox']):-webkit-autofill:hover),
.login-page.is-madrasah-login :deep(input:not([type='checkbox']):-webkit-autofill:focus),
.login-page.is-madrasah-login :deep(input:not([type='checkbox']):autofill) {
    -webkit-text-fill-color: #f8fafc !important;
    caret-color: #f8fafc;
    -webkit-box-shadow: 0 0 0 1000px #1e293b inset !important;
    box-shadow: 0 0 0 1000px #1e293b inset !important;
}

.login-page.is-madrasah-login .login-layout {
    grid-template-columns: minmax(0, 7fr) minmax(0, 5fr);
}

.login-page.is-madrasah-login .login-brand-panel {
    position: relative;
    overflow: hidden;
    justify-content: space-between;
    gap: 28px;
    padding: 40px 48px;
    background: linear-gradient(135deg, var(--login-left-bg-start) 0%, var(--login-left-bg-mid) 52%, var(--login-left-bg-end) 100%);
    border-right: 1px solid var(--login-soft-border);
}

.madrasah-ambient {
    position: absolute;
    inset: 0;
    pointer-events: none;
    overflow: hidden;
}

.ambient-orb {
    position: absolute;
    border-radius: 50%;
    filter: blur(88px);
}

.ambient-orb--top {
    width: 340px;
    height: 340px;
    top: -90px;
    left: -90px;
    background: color-mix(in srgb, var(--login-primary) 28%, transparent);
}

.ambient-orb--bottom {
    width: 440px;
    height: 440px;
    bottom: 20px;
    right: -60px;
    background: color-mix(in srgb, var(--login-primary) 20%, transparent);
}

.madrasah-top-bar,
.madrasah-hero,
.madrasah-footer-bar {
    position: relative;
    z-index: 1;
}

.madrasah-top-bar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
}

.school-logo-frame {
    width: 54px;
    height: 54px;
    flex: 0 0 54px;
    padding: 2px;
    border-radius: 12px;
    background: linear-gradient(135deg, var(--login-primary), var(--login-light-accent));
    box-shadow: 0 10px 24px color-mix(in srgb, var(--login-primary) 35%, transparent);
}

.school-logo-inner {
    width: 100%;
    height: 100%;
    border-radius: 10px;
    background: rgb(2 6 23 / 82%);
    display: grid;
    place-items: center;
    padding: 6px;
}

.login-page.is-madrasah-login .school-logo-inner img {
    width: 100%;
    height: 100%;
    border: 0;
    border-radius: 6px;
    background: transparent;
}

.brand-pill {
    display: inline-flex;
    align-items: center;
    width: fit-content;
    padding: 3px 10px;
    border-radius: 999px;
    background: var(--login-soft-surface);
    border: 1px solid var(--login-soft-border);
    color: var(--login-light-accent);
    font-size: 12px;
    font-weight: var(--weight-semibold);
}

.login-page.is-madrasah-login .brand-title {
    margin-top: 2px;
    font-size: var(--type-lg);
    font-weight: var(--weight-semibold);
    color: #ffffff;
    line-height: 1.3;
}

.back-home-pill {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 8px 14px;
    border-radius: var(--radius-md, 8px);
    background: rgb(30 41 59 / 68%);
    border: 1px solid rgb(148 163 184 / 24%);
    color: #e2e8f0;
    font-size: var(--type-sm);
    font-weight: var(--weight-medium);
    text-decoration: none;
    white-space: nowrap;
    transition: background-color 150ms ease, color 150ms ease, border-color 150ms ease;
}

.back-home-pill:hover {
    background: rgb(30 41 59 / 95%);
    border-color: var(--login-soft-border);
    color: #ffffff;
}

.back-home-pill svg {
    width: 14px;
    height: 14px;
}

.madrasah-hero {
    margin-block: auto;
    padding-block: 16px;
    display: grid;
    gap: 16px;
}

.welcome-kicker-pill {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    width: fit-content;
    padding: 5px 12px;
    border-radius: 999px;
    background: var(--login-soft-surface);
    border: 1px solid var(--login-soft-border);
    color: var(--login-light-accent);
    font-size: 12px;
    font-weight: var(--weight-medium);
}

.kicker-dot {
    width: 8px;
    height: 8px;
    border-radius: 50%;
    background: var(--login-light-accent);
    flex: 0 0 8px;
}

.madrasah-headline {
    margin: 0;
    max-width: 24ch;
    font-size: clamp(24px, 2.2vw, 32px);
    font-weight: var(--weight-semibold);
    line-height: 1.24;
    color: #ffffff;
}

.login-page.is-madrasah-login .brand-summary {
    color: #cbd5e1;
    font-size: 15px;
    max-width: 54ch;
}

.madrasah-feature-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 14px;
    max-width: 560px;
    margin-top: 8px;
}

.madrasah-feature-card {
    padding: 14px 16px;
    border-radius: 12px;
    background: rgb(15 23 42 / 64%);
    border: 1px solid rgb(148 163 184 / 16%);
    display: grid;
    gap: 4px;
    transition: border-color 150ms ease, background-color 150ms ease;
}

.madrasah-feature-card:hover {
    border-color: var(--login-soft-border);
    background: rgb(15 23 42 / 84%);
}

.feature-icon {
    width: 34px;
    height: 34px;
    border-radius: var(--radius-md, 8px);
    background: var(--login-soft-surface);
    color: var(--login-light-accent);
    display: grid;
    place-items: center;
    margin-bottom: 6px;
}

.feature-icon svg {
    width: 18px;
    height: 18px;
}

.madrasah-feature-card strong {
    font-size: var(--type-sm);
    font-weight: var(--weight-semibold);
    color: #ffffff;
}

.madrasah-feature-card span:last-child {
    font-size: var(--type-xs);
    line-height: 1.45;
    color: #cbd5e1;
}

.madrasah-footer-bar {
    padding-top: 18px;
    border-top: 1px solid rgb(148 163 184 / 16%);
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 12px 16px;
    font-size: var(--type-xs);
}

.portal-switch-links {
    display: flex;
    flex-wrap: wrap;
    gap: 8px 18px;
}

.portal-switch-links a {
    color: #cbd5e1;
    text-decoration: none;
    font-weight: var(--weight-medium);
    transition: color 150ms ease;
}

.portal-switch-links a:hover {
    color: var(--login-light-accent);
    text-decoration: underline;
}

.copyright-note {
    color: #94a3b8;
}

.login-page.is-madrasah-login .login-form-panel {
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    align-items: stretch;
    padding: 32px clamp(24px, 4vw, 48px);
    background: var(--login-right-bg);
}

.login-panel-topbar {
    display: flex;
    align-items: center;
    justify-content: flex-end;
    gap: 12px;
    margin-bottom: 16px;
}

.login-mobile-brand {
    display: none;
    align-items: center;
    gap: 10px;
    min-width: 0;
}

.login-mobile-brand img {
    width: 38px;
    height: 38px;
    object-fit: contain;
    flex: 0 0 38px;
}

.mobile-brand-text {
    display: grid;
    min-width: 0;
}

.mobile-brand-kicker {
    font-size: 12px;
    font-weight: var(--weight-semibold);
    color: var(--login-light-accent);
}

.mobile-brand-text strong {
    font-size: var(--type-sm);
    font-weight: var(--weight-semibold);
    color: #ffffff;
    line-height: 1.25;
}

.login-panel-back {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 7px 12px;
    border-radius: var(--radius-md, 8px);
    background: rgb(30 41 59 / 75%);
    border: 1px solid var(--line);
    color: #cbd5e1;
    font-size: var(--type-xs);
    font-weight: var(--weight-medium);
    text-decoration: none;
    white-space: nowrap;
}

.login-panel-back:hover {
    color: #ffffff;
    border-color: var(--login-soft-border);
}

.login-panel-back svg {
    width: 14px;
    height: 14px;
}

.login-page.is-madrasah-login .login-form-box {
    width: min(440px, 100%);
    margin: auto;
    padding-block: 12px;
}

.login-heading-mark {
    display: grid;
    place-items: center;
    width: 44px;
    height: 44px;
    margin-bottom: 6px;
    border-radius: 10px;
    background: var(--login-primary);
    color: #ffffff;
    box-shadow: 0 8px 20px color-mix(in srgb, var(--login-primary) 34%, transparent);
}

.login-heading-mark svg {
    width: 22px;
    height: 22px;
}

.login-info-box {
    padding: 10px 14px;
    border-radius: 10px;
    background: rgb(30 41 59 / 55%);
    border: 1px solid var(--line);
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    font-size: var(--type-xs);
    color: #e2e8f0;
}

.login-info-box.is-hint-banner {
    justify-content: flex-start;
    align-items: flex-start;
    flex-wrap: nowrap;
    gap: 10px;
    background: var(--login-soft-surface);
    border-color: var(--login-soft-border);
    line-height: 1.5;
}

.login-info-box.is-hint-banner svg {
    width: 18px;
    height: 18px;
    flex: 0 0 18px;
    margin-top: 2px;
    color: var(--login-light-accent);
}

.info-label {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    font-weight: var(--weight-medium);
}

.info-tags {
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
}

.info-tags b {
    padding: 2px 8px;
    border-radius: var(--radius-sm, 6px);
    background: rgb(51 65 85 / 65%);
    color: #f8fafc;
    font-weight: var(--weight-medium);
}

.forgot-link {
    border: 0;
    padding: 0;
    background: transparent;
    color: var(--login-light-accent);
    font-size: var(--type-xs);
    font-weight: var(--weight-medium);
    cursor: pointer;
}

.forgot-link:hover {
    text-decoration: underline;
}

.forgot-link:focus-visible,
.back-home-pill:focus-visible,
.login-panel-back:focus-visible,
.portal-switch-links a:focus-visible {
    outline: 2px solid var(--login-light-accent);
    outline-offset: 2px;
}

.help-disclosure {
    padding: 10px 12px;
    border-radius: var(--radius-md, 8px);
    background: var(--login-soft-surface);
    border: 1px solid var(--login-soft-border);
    font-size: var(--type-xs);
    line-height: 1.5;
    color: #e2e8f0;
}

.help-disclosure p {
    margin: 0;
}

.login-mobile-copyright {
    display: none;
    margin: 24px 0 0;
    text-align: center;
    font-size: var(--type-xs);
    color: #94a3b8;
}

@media (min-width: 1280px) {
    .login-page.is-madrasah-login .login-layout {
        grid-template-columns: minmax(0, 3fr) minmax(0, 2fr);
    }

    .login-page.is-madrasah-login .login-brand-panel {
        padding: 48px 64px;
    }
}

@media (max-width: 1023px) {
    .login-layout {
        grid-template-columns: 1fr;
        min-height: 100dvh;
    }

    .login-page:not(.is-madrasah-login) .login-brand-panel {
        padding: 24px 20px;
        border-right: 0;
        border-bottom: 1px solid var(--line);
    }

    .login-page.is-madrasah-login .login-layout {
        grid-template-columns: 1fr;
    }

    .login-page.is-madrasah-login .login-brand-panel {
        display: none;
    }

    .login-page.is-madrasah-login .login-form-panel {
        padding: 20px 20px 24px;
    }

    .login-page.is-madrasah-login .login-panel-topbar {
        justify-content: space-between;
    }

    .login-page.is-madrasah-login .login-mobile-brand {
        display: flex;
    }

    .login-page.is-madrasah-login .login-mobile-copyright {
        display: block;
    }

    .login-form-panel {
        align-items: start;
        padding: 28px 20px;
    }
}
</style>
