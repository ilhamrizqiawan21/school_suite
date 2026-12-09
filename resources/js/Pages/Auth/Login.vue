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
        if (savedTheme === 'dark' || savedTheme === 'light') {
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
    <main class="login-page" :class="{ 'is-madrasah-login': man4, 'is-student-portal': studentPortal }">
        <Head :title="`Masuk — ${schoolName}`" />
        <section class="login-layout" aria-label="Login portal sekolah">
            <aside class="login-brand-panel">
                <div class="school-brand">
                    <img :src="logoSrc" :alt="`Logo ${schoolName}`" />
                    <div class="brand-copy">
                        <strong>{{ schoolName }}</strong>
                        <span>School Suite</span>
                    </div>
                </div>
                <p class="brand-summary">
                    {{
                        studentPortal
                            ? 'Akses profil akademik, pengajuan izin, catatan presensi, dan layanan perpustakaan sekolah dalam satu portal.'
                            : 'Kelola data akademik, administrasi sekolah, penilaian, dan layanan warga sekolah secara terpadu.'
                    }}
                </p>
            </aside>

            <section class="login-form-panel" aria-labelledby="login-title">
                <div class="login-form-box">
                    <header class="login-heading">
                        <h1 id="login-title">{{ studentPortal ? 'Masuk Siswa & Wali' : 'Masuk ke Portal' }}</h1>
                        <p>Gunakan email atau nama pengguna akun sekolah Anda.</p>
                    </header>

                    <div v-if="status" class="login-status" role="status">
                        {{ status }}
                    </div>

                    <div v-if="credentialError" class="login-alert" role="alert">
                        {{ credentialError }}
                    </div>

                    <form autocomplete="on" novalidate class="login-form" @submit.prevent="submit">
                        <FormField
                            id="identity"
                            label="Email atau nama pengguna"
                            required
                            :error="identityFieldError"
                            v-slot="{ inputId, describedBy, invalid }"
                        >
                            <input
                                :id="inputId"
                                v-model="form.identity"
                                type="text"
                                name="identity"
                                autocomplete="username"
                                :placeholder="studentPortal ? 'nama.pengguna atau NISN' : 'nama@sekolah.sch.id'"
                                required
                                :aria-invalid="invalid"
                                :aria-describedby="describedBy"
                            />
                        </FormField>

                        <FormField
                            id="password"
                            label="Kata sandi"
                            required
                            :error="form.errors.password"
                            v-slot="{ inputId, describedBy, invalid }"
                        >
                            <div class="password-input-wrap">
                                <input
                                    :id="inputId"
                                    v-model="form.password"
                                    :type="showPassword ? 'text' : 'password'"
                                    name="password"
                                    autocomplete="current-password"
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

                        <label class="remember-row">
                            <input v-model="form.remember" type="checkbox" name="remember" />
                            <span>Ingat saya di perangkat ini</span>
                        </label>

                        <AppButton
                            variant="primary"
                            size="md"
                            type="submit"
                            :loading="form.processing"
                            :disabled="form.processing"
                            class="w-full justify-center"
                        >
                            {{ form.processing ? 'Memproses…' : 'Masuk' }}
                        </AppButton>
                    </form>

                    <footer class="login-links">
                        <a href="/">Beranda publik</a>
                        <a v-if="man4" :href="studentPortal ? '/login' : '/login?portal=siswa'">
                            {{ studentPortal ? 'Masuk Guru / Admin' : 'Masuk Siswa' }}
                        </a>
                        <span class="login-help">Lupa kata sandi? Hubungi operator sekolah.</span>
                    </footer>
                </div>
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
    background: linear-gradient(155deg, color-mix(in srgb, var(--primary) 10%, var(--surface)) 0%, var(--surface) 100%);
    border-right: 1px solid var(--line);
}

.school-brand {
    display: flex;
    align-items: center;
    gap: 14px;
}

.school-brand img,
.brand-fallback {
    width: 48px;
    height: 48px;
    flex: 0 0 48px;
    border-radius: var(--admin-radius, 8px);
    object-fit: contain;
    background: var(--surface);
    border: 1px solid var(--line);
}

.brand-fallback {
    display: grid;
    place-items: center;
    font-size: var(--type-lg);
    font-weight: var(--weight-semibold);
    color: var(--primary-strong);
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
    max-width: 44ch;
    font-size: var(--type-sm);
    line-height: 1.6;
    color: var(--ink-soft);
}

.login-form-panel {
    display: grid;
    place-items: center;
    padding: clamp(24px, 5vw, 48px);
    background: var(--surface);
}

.login-form-box {
    width: min(400px, 100%);
    display: grid;
    gap: 20px;
}

.login-heading {
    display: grid;
    gap: 6px;
}

.login-heading h1 {
    margin: 0;
    font-size: var(--type-2xl);
    font-weight: var(--weight-semibold);
    line-height: 1.333;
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
    border-radius: 6px;
    background: var(--green-soft);
    color: var(--green);
    font-size: var(--type-sm);
}

.login-alert {
    padding: 10px 12px;
    border: 1px solid color-mix(in srgb, var(--red) 45%, var(--line));
    border-radius: 6px;
    background: var(--red-soft);
    color: var(--red);
    font-size: var(--type-sm);
    font-weight: var(--weight-medium);
}

.login-form {
    display: grid;
    gap: 16px;
}

.password-input-wrap {
    position: relative;
    display: flex;
    align-items: center;
}

.password-input-wrap input {
    padding-right: 40px;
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
    border-radius: 6px;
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

@media (max-width: 899px) {
    .login-layout {
        grid-template-columns: 1fr;
        min-height: 100dvh;
    }

    .login-brand-panel {
        padding: 24px 20px;
        border-right: 0;
        border-bottom: 1px solid var(--line);
    }

    .login-form-panel {
        align-items: start;
        padding: 24px 20px 32px;
    }
}
</style>
