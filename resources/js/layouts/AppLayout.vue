<script setup lang="ts">
import AppButton from '@/components/AppButton.vue';
import { appUrl } from '@/lib/appUrl';
import { homeItem, navEntries, visibleNavSections } from '@/lib/navigation';
import { applyAdminBranding, type AdminTheme } from '@/lib/adminBranding';
import { useTheme } from '@/composables/useTheme';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { computed, nextTick, ref, onMounted, onBeforeUnmount, watch } from 'vue';
import TopNavbar from '../components/TopNavbar.vue';
import SidebarNavigation from '../components/SidebarNavigation.vue';
import Breadcrumbs from '../components/Breadcrumbs.vue';


const layoutProps = defineProps<{
    title?: string;
}>();

interface PageProps {
    appName?: string;
    school?: { name?: string; logo_url?: string | null; favicon_url?: string | null; theme_primary?: string; admin_theme?: AdminTheme };
    activePeriod?: { label?: string };
    auth?: { user?: { id?: number; role?: string } };
    navigation?: { visible_keys?: string[] };
    [key: string]: unknown;
}

const page = usePage<PageProps>();
const activePeriodLabel = computed(() => (page.props.activePeriod?.label ?? 'Periode belum diatur').replace(/Semester\s+Semester/gi, 'Semester'));
const adminLogoUrl = computed(() => page.props.school?.logo_url || appUrl('/brand/logos/school-suite-logo-symbol-transparent.png'));
const appBasePath = appUrl('/').replace(/\/$/, '');
const appName = computed(() => String(page.props.appName ?? '').trim() || 'School Suite');
const currentRole = computed(() => page.props.auth?.user?.role);
watch(appName, (name) => { document.documentElement.dataset.applicationName = name; }, { immediate: true });
const isTeacherWorkspace = computed(() => ['teacher', 'homeroom'].includes(currentRole.value ?? ''));
const { theme, toggleTheme } = useTheme();
const darkTheme = computed(() => theme.value === 'dark');
interface ToastItem {
    id: number;
    message: string;
    kind: 'success' | 'error';
}
const toasts = ref<ToastItem[]>([]);
let nextToastId = 1;
const toastTimers = new Map<number, ReturnType<typeof setTimeout>>();

const dismissToast = (id: number) => {
    const timer = toastTimers.get(id);
    if (timer) {
        clearTimeout(timer);
        toastTimers.delete(id);
    }
    toasts.value = toasts.value.filter((item) => item.id !== id);
};

const pushToast = (message: string, kind: 'success' | 'error') => {
    const clean = message.trim();
    if (!clean) return;
    const existing = toasts.value.find((item) => item.message === clean && item.kind === kind);
    if (existing) {
        dismissToast(existing.id);
    }
    const id = nextToastId++;
    toasts.value = [...toasts.value.slice(-3), { id, message: clean, kind }];
    toastTimers.set(id, setTimeout(() => dismissToast(id), 5000));
};
const searchInput = ref<HTMLInputElement | null>(null);
const searchRoot = ref<HTMLElement | null>(null);
const searchQuery = ref('');
const searchFocused = ref(false);
const activeSearchIndex = ref(0);
const menuEntries = computed(() => [
    { label: homeItem.name, href: homeItem.href, section: 'Menu' },
    ...navEntries(visibleNavSections(new Set(page.props.navigation?.visible_keys ?? []), currentRole.value), currentRole.value),
]);
const sidebarOpen = ref(false);
const menuTrigger = ref<HTMLButtonElement | null>(null);
const sidebarCollapsed = ref(false);
const sidebarPreferenceKey = computed(() => `school-sidebar:${page.props.auth?.user?.id ?? 'guest'}`);
const toggleDesktopSidebar = () => {
    sidebarCollapsed.value = !sidebarCollapsed.value;
    try { localStorage.setItem(sidebarPreferenceKey.value, String(sidebarCollapsed.value)); } catch { /* Storage may be unavailable. */ }
};
const restoreSidebarPreference = () => {
    try { sidebarCollapsed.value = localStorage.getItem(sidebarPreferenceKey.value) === 'true'; } catch { sidebarCollapsed.value = false; }
};
watch(sidebarPreferenceKey, restoreSidebarPreference);
const offline = ref(!navigator.onLine);
const updateConnection = () => { offline.value = !navigator.onLine; };
const removeNetworkErrorListener = router.on('networkError', (event) => {
    event.preventDefault();
    pushToast('Koneksi terputus. Perubahan belum dikonfirmasi tersimpan. Periksa koneksi lalu coba lagi.', 'error');
});
const isMobileViewport = ref(false);
const modalMenuOpen = computed(() => isMobileViewport.value && sidebarOpen.value);
let removeNavigateListener: VoidFunction | null = null;
let mobileMediaQuery: MediaQueryList | null = null;

const searchResults = computed(() => {
    const query = searchQuery.value.trim().toLocaleLowerCase('id-ID');
    if (!query) return [];

    return menuEntries.value
        .filter((entry) => `${entry.label} ${entry.section}`.toLocaleLowerCase('id-ID').includes(query))
        .sort((a, b) => {
            const aStarts = a.label.toLocaleLowerCase('id-ID').startsWith(query);
            const bStarts = b.label.toLocaleLowerCase('id-ID').startsWith(query);
            return Number(bStarts) - Number(aStarts) || a.label.localeCompare(b.label, 'id');
        })
        .slice(0, 8);
});

const searchOpen = computed(() => searchFocused.value && searchQuery.value.trim().length > 0);

const resetSearchHighlight = () => { activeSearchIndex.value = 0; };

const closeMenuSearch = () => {
    searchFocused.value = false;
    searchQuery.value = '';
    activeSearchIndex.value = 0;
};

const selectSearchResult = () => {
    const result = searchResults.value[activeSearchIndex.value];
    if (!result) return;

    closeMenuSearch();
    router.visit(appUrl(result.href));
};

const handleSearchKeydown = (event: KeyboardEvent) => {
    if (event.key === 'ArrowDown') {
        event.preventDefault();
        if (searchResults.value.length) {
            activeSearchIndex.value = (activeSearchIndex.value + 1) % searchResults.value.length;
        }
    }
    if (event.key === 'ArrowUp') {
        event.preventDefault();
        if (searchResults.value.length) {
            activeSearchIndex.value = (activeSearchIndex.value - 1 + searchResults.value.length) % searchResults.value.length;
        }
    }
    if (event.key === 'Enter' && searchResults.value.length) {
        event.preventDefault();
        selectSearchResult();
    }
}

const handleDocumentPointerdown = (event: PointerEvent) => {
    if (searchRoot.value && !searchRoot.value.contains(event.target as Node)) closeMenuSearch();
};

const applySchoolTheme = (primary?: string) => {
    primary = page.props.school?.admin_theme?.primary ?? primary;
    if (primary && CSS.supports('color', primary)) document.documentElement.style.setProperty('--school-primary', primary);
    else document.documentElement.style.removeProperty('--school-primary');
};

const showFlashToast = () => {
    const flash = page.props.flash as { message?: string; error?: string } | undefined;
    if (flash?.error) pushToast(flash.error, 'error');
    if (flash?.message) pushToast(flash.message, 'success');
};

const closeSidebar = async () => {
    if (!sidebarOpen.value) return;
    sidebarOpen.value = false;
    await nextTick();
    if (isMobileViewport.value) menuTrigger.value?.focus();
};

const toggleNavigation = () => {
    if (!isMobileViewport.value) {
        toggleDesktopSidebar();
        return;
    }
    sidebarOpen.value = true;
};

const handleViewportMediaChange = (event: MediaQueryListEvent | MediaQueryList) => {
    isMobileViewport.value = event.matches;
    if (!event.matches) {
        closeSidebar();
    }
};

const closeOnEscape = (event: KeyboardEvent) => {
    if (event.defaultPrevented) return;
    if (event.key === 'Escape') {
        if (sidebarOpen.value) {
            closeSidebar();
            return;
        }
        if (searchOpen.value) {
            closeMenuSearch();
            searchInput.value?.focus();
            return;
        }
    }
    if (!modalMenuOpen.value && (event.metaKey || event.ctrlKey) && event.key.toLowerCase() === 'k') {
        event.preventDefault();
        searchFocused.value = true;
        searchInput.value?.focus();
    }
};

onMounted(() => {
    restoreSidebarPreference();
    window.addEventListener('online', updateConnection);
    window.addEventListener('offline', updateConnection);
    applySchoolTheme(page.props.school?.theme_primary);
    showFlashToast();
    // Let the active light/dark token decide --primary. Login branding may
    // leave an inline value behind, which would otherwise override dark mode.
    document.documentElement.style.removeProperty('--primary');
    if (page.props.school?.favicon_url) {
        let link = document.querySelector<HTMLLinkElement>('link[rel="icon"]');
        if (!link) { link = document.createElement('link'); link.rel = 'icon'; document.head.appendChild(link); }
        link.href = page.props.school.favicon_url;
    }
    document.addEventListener('keydown', closeOnEscape);
    document.addEventListener('pointerdown', handleDocumentPointerdown);
    mobileMediaQuery = window.matchMedia('(max-width: 1023px)');
    handleViewportMediaChange(mobileMediaQuery);
    mobileMediaQuery.addEventListener('change', handleViewportMediaChange);
    removeNavigateListener = router.on('navigate', () => {
        closeMenuSearch();
        closeSidebar();
    });
});

watch(() => page.props.school?.theme_primary, applySchoolTheme);
watch(() => page.props.school?.favicon_url, (url) => {
    const icons = Array.from(document.querySelectorAll<HTMLLinkElement>('link[rel="icon"]'));
    const icon = icons.shift() ?? document.createElement('link');
    icon.rel = 'icon';
    icon.removeAttribute('sizes');
    icon.removeAttribute('type');
    icon.href = url || `${appBasePath}/brand/favicon/favicon.ico`;
    icons.forEach((extra) => extra.remove());
    if (!icon.isConnected) document.head.appendChild(icon);
}, { immediate: true });
watch(() => page.props.school?.admin_theme, applyAdminBranding, { immediate: true, deep: true });
watch(() => page.props.flash, showFlashToast, { deep: true });

onBeforeUnmount(() => {
    window.removeEventListener('online', updateConnection);
    window.removeEventListener('offline', updateConnection);
    removeNetworkErrorListener();
    applyAdminBranding(null);
    toastTimers.forEach((timer) => clearTimeout(timer));
    toastTimers.clear();
    document.removeEventListener('keydown', closeOnEscape);
    document.removeEventListener('pointerdown', handleDocumentPointerdown);
    mobileMediaQuery?.removeEventListener('change', handleViewportMediaChange);
    removeNavigateListener?.();
});
</script>

<template>
    <div class="app-shell blueprint-shell" :class="{ 'role-guru-shell': isTeacherWorkspace, 'is-sidebar-rail': sidebarCollapsed && !isMobileViewport }">
        <Head :title="title" />

        <!-- Accessibility: Skip Link -->
        <a
            href="#main-content"
            class="skip-link"
            :inert="modalMenuOpen"
        >
            Lewati ke konten utama
        </a>

        <div v-if="isMobileViewport" class="sidebar-backdrop" :class="{ 'is-visible': sidebarOpen }" aria-hidden="true" @click="closeSidebar" />
        <aside
            id="panel-sidebar"
            class="sidebar kp-sidebar"
            :class="{ 'kp-mobile-sidebar': isMobileViewport, 'is-open': modalMenuOpen }"
            :role="modalMenuOpen ? 'dialog' : undefined"
            :aria-modal="modalMenuOpen || undefined"
            :inert="isMobileViewport && !sidebarOpen"
            aria-label="Menu navigasi"
        >
            <div class="sidebar-header kp-sidebar-header">
                <Link :href="appUrl('/dashboard')" class="brand" :aria-label="`Buka beranda ${appName}`" @click="closeSidebar">
                    <div class="brand-mark kp-brand-mark" aria-hidden="true">
                        <img :src="adminLogoUrl" :alt="`Logo ${page.props.school?.name ?? appName}`">
                    </div>
                    <div class="brand-copy">
                        <strong>{{ appName }}</strong>
                        <small>{{ page.props.school?.name ?? 'Portal sekolah' }}</small>
                    </div>
                </Link>
                <button v-if="isMobileViewport" type="button" class="kp-ribbon-btn sidebar-close" aria-label="Tutup menu" @click="closeSidebar">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M18 6 6 18M6 6l12 12" /></svg>
                </button>
            </div>
            <div class="sidebar-nav-scroll">
                <SidebarNavigation :collapsed="sidebarCollapsed && !isMobileViewport" />
            </div>
            <p v-if="isMobileViewport" class="drawer-period">
                <span>Periode aktif</span>
                <strong>{{ activePeriodLabel }}</strong>
            </p>
        </aside>

        <div class="workspace kp-workspace" :inert="modalMenuOpen">
            <header class="topbar kp-topbar">
                <div class="topbar-main kp-topbar-ribbon">
                    <button
                        ref="menuTrigger"
                        type="button"
                        class="kp-ribbon-btn sidebar-toggle"
                        aria-controls="panel-sidebar"
                        :aria-expanded="isMobileViewport ? sidebarOpen : !sidebarCollapsed"
                        :aria-label="isMobileViewport ? 'Buka menu navigasi' : sidebarCollapsed ? 'Perluas sidebar' : 'Ringkas sidebar'"
                        :title="isMobileViewport ? 'Buka menu navigasi' : sidebarCollapsed ? 'Perluas sidebar' : 'Ringkas sidebar'"
                        @click="toggleNavigation"
                    >
                        <svg viewBox="0 0 24 24" aria-hidden="true">
                            <path v-if="isMobileViewport" d="M4 6h16M4 12h16M4 18h16" />
                            <path v-else d="M9 4v16M4 4h16v16H4z" />
                        </svg>
                    </button>
                    <div ref="searchRoot" class="global-search kp-search" :class="{ 'is-focused': searchFocused }">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/></svg>
                        <span class="sr-only">Cari di {{ appName }}</span>
                        <input
                            ref="searchInput"
                            v-model="searchQuery"
                            class="kp-search-input"
                            type="search"
                            role="combobox"
                            aria-autocomplete="list"
                            aria-label="Cari menu sekolah"
                            aria-controls="global-search-results"
                            :aria-expanded="searchOpen"
                            :aria-activedescendant="searchOpen && searchResults.length ? `menu-result-${activeSearchIndex}` : undefined"
                            placeholder="Cari menu…"
                            @focus="searchFocused = true; resetSearchHighlight()"
                            @input="resetSearchHighlight"
                            @keydown="handleSearchKeydown"
                        />
                        <div v-if="searchOpen" id="global-search-results" class="global-search-results" role="listbox" aria-label="Hasil pencarian menu">
                            <template v-if="searchResults.length">
                                <Link
                                    v-for="(entry, index) in searchResults"
                                    :key="entry.href + '-' + entry.label"
                                    :id="`menu-result-${index}`"
                                    :href="appUrl(entry.href)"
                                    class="global-search-result"
                                    :class="{ 'is-highlighted': index === activeSearchIndex }"
                                    role="option"
                                    :aria-selected="index === activeSearchIndex"
                                    @click="closeMenuSearch"
                                >
                                    <span>{{ entry.label }}</span>
                                    <small>{{ entry.section }}</small>
                                </Link>
                            </template>
                            <p v-else class="global-search-empty">Menu tidak ditemukan.</p>
                        </div>
                    </div>
                    <div class="context-switcher kp-period" aria-label="Periode aktif">
                        <div><small>Tahun ajaran aktif</small><strong>{{ activePeriodLabel }}</strong></div>
                    </div>
                    <button
                        type="button"
                        class="kp-ribbon-btn theme-toggle"
                        :aria-pressed="darkTheme"
                        :aria-label="darkTheme ? 'Gunakan tema terang' : 'Gunakan tema gelap'"
                        :title="darkTheme ? 'Gunakan tema terang' : 'Gunakan tema gelap'"
                        @click="toggleTheme"
                    >
                        <svg viewBox="0 0 24 24" aria-hidden="true">
                            <template v-if="darkTheme"><circle cx="12" cy="12" r="4"/><path d="M12 2v2m0 16v2M4.93 4.93l1.42 1.42m11.3 11.3 1.42 1.42M2 12h2m16 0h2M4.93 19.07l1.42-1.42m11.3-11.3 1.42-1.42"/></template>
                            <path v-else d="M20.9 13.2A9 9 0 0 1 10.8 3.1a9 9 0 1 0 10.1 10.1Z"/>
                        </svg>
                    </button>
                    <TopNavbar />
                </div>
            </header>
            <main id="main-content" class="kp-main" tabindex="-1" :class="{ 'role-guru-main': isTeacherWorkspace }">
                <Breadcrumbs :title="layoutProps.title" />
                <p v-if="offline" class="connection-notice" role="status">Koneksi terputus. Perubahan yang belum dikirim tetap ada di formulir.</p>
                <slot />
            </main>
            <footer class="workspace-footer">© {{ new Date().getFullYear() }} {{ appName }}<span>{{ page.props.school?.name }}</span></footer>
        </div>
        <div v-if="toasts.length" class="app-toast-stack" role="region" aria-label="Notifikasi sistem" aria-live="polite">
            <div v-for="item in toasts" :key="item.id" class="app-toast" :class="`app-toast--${item.kind}`" :role="item.kind === 'error' ? 'alert' : 'status'">
                <span class="app-toast-mark" aria-hidden="true">
                    <svg v-if="item.kind === 'success'" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="m9 12 2 2 4-4"/></svg>
                    <svg v-else-if="item.kind === 'error'" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 8v4"/><path d="M12 16h.01"/></svg>
                    <svg v-else viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 16v-4"/><path d="M12 8h.01"/></svg>
                </span>
                <span class="app-toast-message">{{ item.message }}</span>
                <AppButton variant="ghost" size="sm" icon="close" icon-only type="button" class="app-toast-close" aria-label="Tutup notifikasi" title="Tutup notifikasi" @click="dismissToast(item.id)">Tutup</AppButton>
            </div>
        </div>
    </div>
</template>

<style scoped>
.blueprint-shell { --sidebar: 248px; --topbar: 60px; --workspace-inset: var(--sidebar); }
.blueprint-shell.is-sidebar-rail { --sidebar: 72px; }
.blueprint-shell .kp-workspace {
    display: flex;
    flex-direction: column;
    min-height: 100dvh;
    margin-inline-start: var(--workspace-inset);
    padding-top: var(--topbar);
}
.blueprint-shell .kp-sidebar { display: flex; padding: 0 10px; }
.blueprint-shell .kp-topbar {
    position: fixed;
    inset: 0 0 auto var(--workspace-inset);
    z-index: 60;
    padding: 0;
    border: 0;
}
.kp-topbar-ribbon {
    display: flex;
    align-items: center;
    gap: 12px;
    min-height: var(--topbar);
    padding: 0 24px;
    background: var(--topbar-ribbon-bg);
    color: var(--topbar-ribbon-ink);
    border-bottom: 1px solid var(--topbar-ribbon-border);
}
.kp-brand-mark {
    width: 34px;
    height: 34px;
    flex: 0 0 34px;
    border-radius: var(--radius-sm);
    padding: 3px;
    background: var(--topbar-accent, #fbc128);
    overflow: hidden;
    display: grid;
    place-items: center;
}
.kp-brand-mark img { display: block; width: 100%; height: 100%; object-fit: contain; }
.kp-topbar-ribbon .kp-search {
    flex: 0 1 320px;
    min-width: 0;
    margin-inline-end: auto;
    height: var(--control-height-sm, 36px);
    background: rgba(255, 255, 255, 0.1);
    border: 1px solid rgba(255, 255, 255, 0.18);
    border-radius: var(--radius-sm);
    color: rgba(255, 255, 255, 0.85);
}
.kp-topbar-ribbon .kp-search.is-focused {
    background: rgba(255, 255, 255, 0.16);
    border-color: var(--topbar-accent, #fbc128);
}
.kp-topbar-ribbon .kp-search > svg { color: rgba(255, 255, 255, 0.75); }
.kp-topbar-ribbon .kp-search input.kp-search-input:not([type='checkbox']) {
    height: auto;
    min-height: 0;
    color-scheme: dark;
    color: var(--topbar-ribbon-ink);
    background: transparent;
    border: 0;
    box-shadow: none;
}
.kp-topbar-ribbon .kp-search .kp-search-input::placeholder { color: rgba(255, 255, 255, 0.65); }
.kp-period {
    background: transparent !important;
    border: 0 !important;
    padding: 0 8px !important;
    color: var(--topbar-ribbon-ink);
}
.kp-period small { display: block; font-size: var(--type-xs); color: var(--topbar-ribbon-muted, rgba(255, 255, 255, 0.72)); }
.kp-period strong { display: block; font-size: var(--type-sm); font-weight: 600; color: var(--topbar-ribbon-ink); }
.kp-ribbon-btn {
    display: inline-grid;
    flex: 0 0 auto;
    place-items: center;
    width: 34px;
    height: 34px;
    border-radius: var(--radius-sm);
    border: 1px solid rgba(255, 255, 255, 0.18);
    background: rgba(255, 255, 255, 0.1);
    color: var(--topbar-ribbon-ink);
    cursor: pointer;
    transition: background-color 140ms ease, border-color 140ms ease;
}
.kp-ribbon-btn:hover { background: rgba(255, 255, 255, 0.2); border-color: rgba(255, 255, 255, 0.3); }
.kp-ribbon-btn:focus-visible { outline: 2px solid var(--topbar-accent, #fbc128); outline-offset: 2px; }
.kp-ribbon-btn svg { width: 17px; height: 17px; fill: none; stroke: currentColor; stroke-width: 1.8; stroke-linecap: round; stroke-linejoin: round; }
.blueprint-shell .sidebar-toggle { display: inline-grid; }
.kp-sidebar-header { min-height: var(--topbar); padding: 8px 2px; }
.kp-sidebar-header .brand { border-bottom: 0; }
.kp-sidebar .sidebar-nav-scroll { overscroll-behavior: contain; }
.drawer-period {
    display: grid;
    gap: 2px;
    margin: 0;
    padding: 12px 4px;
    border-top: 1px solid var(--line);
    font-size: var(--type-sm);
}
.drawer-period span { color: var(--ink-soft); font-size: var(--type-xs); }
.blueprint-shell .kp-main {
    flex: 1;
    min-width: 0;
    width: 100%;
    max-width: 1440px;
    margin-inline: auto;
    padding: 20px 24px 32px;
}
.workspace-footer { display: flex; justify-content: space-between; gap: 16px; padding: 16px 24px; border-top: 1px solid var(--line); background: var(--surface); color: var(--ink-soft); font-size: var(--type-meta); }
@media (max-width: 1023px) {
    .blueprint-shell { --topbar: 56px; --workspace-inset: 0px; }
    .blueprint-shell .kp-mobile-sidebar {
        z-index: 80;
        width: min(var(--sidebar), calc(100vw - 48px));
        transform: translateX(-105%);
        visibility: hidden;
    }
    .blueprint-shell .kp-mobile-sidebar.is-open { transform: none; visibility: visible; }
    .blueprint-shell .sidebar-backdrop {
        display: block;
        position: fixed;
        inset: 0;
        z-index: 75;
        visibility: hidden;
        background: rgb(0 0 0 / 45%);
    }
    .blueprint-shell .sidebar-backdrop.is-visible { visibility: visible; }
    .kp-topbar-ribbon { padding: 0 12px; gap: 8px; }
    .kp-topbar-ribbon .kp-search { flex: 1 1 auto; }
    .kp-topbar-ribbon .global-search-results { width: min(320px, calc(100vw - 72px)); }
    .kp-period { display: none; }
    .sidebar-close { color: var(--ink); background: var(--surface); border-color: var(--line); }
    .sidebar-close:hover { background: var(--primary-soft); border-color: var(--line); }
    .blueprint-shell .kp-main { padding: 16px 16px 28px; }
    .workspace-footer { justify-content: center; padding: 14px 16px; }
    .workspace-footer > span { display: none; }
}
.app-toast-stack { position: fixed; top: auto; right: max(20px, env(safe-area-inset-right)); bottom: max(20px, env(safe-area-inset-bottom)); z-index: 130; display: grid; gap: 8px; width: min(440px, calc(100vw - 32px)); pointer-events: none; }
.app-toast-stack .app-toast { pointer-events: auto; position: static; width: auto; }
.connection-notice { padding: .75rem 1rem; margin: 0 0 1rem; border: 1px solid var(--gold); border-radius: var(--radius-sm); background: var(--gold-soft); color: var(--gold); }
.brand-copy { min-width: 0; }
@media (max-width: 1023px) { .kp-topbar :deep(.profile-copy) { display: none; } }
@media (max-width: 720px) { .app-toast-stack { top: auto; right: 12px; bottom: max(16px, env(safe-area-inset-bottom)); left: 12px; width: auto; } }
</style>

