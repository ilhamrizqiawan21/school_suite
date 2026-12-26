<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { appUrl } from '@/lib/appUrl';
import { homeItem, navItemLabel, resolveForRole, visibleNavSections, type NavItem, type NavSection } from '@/lib/navigation';
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';

const props = withDefaults(defineProps<{ mode?: 'sidebar' | 'topbar'; collapsed?: boolean }>(), { mode: 'sidebar', collapsed: false });

const page = usePage();
const currentUrl = computed(() => {
    const prefix = appUrl('/');
    return prefix !== '/' && page.url.startsWith(prefix) ? page.url.slice(prefix.length - 1) : page.url;
});
const userId = computed(() => (page.props.auth as any)?.user?.id as number | undefined);
const currentRole = computed(() => (page.props.auth as any)?.user?.role as string | undefined);
const displayName = (item: NavItem) => navItemLabel(item, currentRole.value);

const isItemActive = (item: NavItem): boolean => {
    const rawPath = currentUrl.value.split('#')[0].split('?')[0];
    const currentPath = rawPath.length > 1 && rawPath.endsWith('/') ? rawPath.slice(0, -1) : rawPath;
    const targetHref = item.href.length > 1 && item.href.endsWith('/') ? item.href.slice(0, -1) : item.href;

    if (item.activePrefixes?.length) {
        const matchesAnyPrefix = item.activePrefixes.some((rawPrefix) => {
            const prefix = rawPrefix.length > 1 && rawPrefix.endsWith('/') ? rawPrefix.slice(0, -1) : rawPrefix;
            return currentPath === prefix || currentPath.startsWith(prefix + '/');
        });
        if (matchesAnyPrefix) return true;
    }

    if (item.exact || targetHref === '/') {
        return currentPath === targetHref;
    }
    if (item.activePrefix) {
        const prefix = item.activePrefix.length > 1 && item.activePrefix.endsWith('/')
            ? item.activePrefix.slice(0, -1)
            : item.activePrefix;

        return currentPath === prefix || currentPath.startsWith(prefix + '/');
    }
    return currentPath === targetHref;
};

const homeLink = computed(() => resolveForRole(homeItem, currentRole.value));
const visibleKeys = computed(() => new Set<string>((page.props as any).navigation?.visible_keys ?? []));
const visibleSections = computed(() => visibleNavSections(visibleKeys.value, currentRole.value));

const shouldShowSubGroup = (items: NavItem[], index: number): boolean => {
    const subGroup = items[index]?.subGroup;
    if (!subGroup) return false;
    return index === 0 || items[index - 1]?.subGroup !== subGroup;
};
const activeSectionKey = computed(() => visibleSections.value.find((section) =>
    section.items.some((item) => isItemActive(item) || item.children?.some((child) => isItemActive(child))),
)?.title ?? null);
const expandedGroups = ref<Record<string, boolean>>({});
const groupsLoaded = ref(false);
const navRoot = ref<HTMLElement | null>(null);
const prefersReducedMotion = () => typeof window !== 'undefined' && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

const onAccordionEnter = (el: Element) => {
    const htmlEl = el as HTMLElement;
    if (prefersReducedMotion()) return;
    htmlEl.style.overflow = 'hidden';
    htmlEl.style.height = '0px';
    htmlEl.style.opacity = '0';
    // Force reflow so the browser registers the starting height.
    void htmlEl.offsetHeight;
    htmlEl.style.transition = 'height 220ms var(--ease, cubic-bezier(0.2, 0.8, 0.2, 1)), opacity 180ms ease';
    htmlEl.style.height = `${htmlEl.scrollHeight}px`;
    htmlEl.style.opacity = '1';
};

const onAccordionAfterEnter = (el: Element) => {
    const htmlEl = el as HTMLElement;
    htmlEl.style.height = '';
    htmlEl.style.overflow = '';
    htmlEl.style.opacity = '';
    htmlEl.style.transition = '';
};

const onAccordionLeave = (el: Element) => {
    const htmlEl = el as HTMLElement;
    if (prefersReducedMotion()) return;
    htmlEl.style.overflow = 'hidden';
    htmlEl.style.height = `${htmlEl.scrollHeight}px`;
    htmlEl.style.opacity = '1';
    void htmlEl.offsetHeight;
    htmlEl.style.transition = 'height 190ms var(--ease, cubic-bezier(0.2, 0.8, 0.2, 1)), opacity 150ms ease';
    htmlEl.style.height = '0px';
    htmlEl.style.opacity = '0';
};

const onAccordionAfterLeave = (el: Element) => {
    const htmlEl = el as HTMLElement;
    htmlEl.style.height = '';
    htmlEl.style.overflow = '';
    htmlEl.style.opacity = '';
    htmlEl.style.transition = '';
};
const isExpanded = (key: string, active = false) => Object.hasOwn(expandedGroups.value, key)
    ? expandedGroups.value[key] === true
    : props.mode === 'topbar' ? false : active || (page.props as any).school?.admin_theme?.navigation_default === 'expanded';
const isSectionActive = (section: NavSection) => section.items.some((item) =>
    isItemActive(item) || item.children?.some((child) => isItemActive(child)),
);
const isNestedGroupActive = (item: NavItem) => item.children?.some((child) => isItemActive(child)) ?? false;
const toggleGroup = (key: string, active: boolean) => {
    const nextOpen = !isExpanded(key, active);
    const nextGroups = {
        ...expandedGroups.value,
        [key]: nextOpen,
    };

    if (props.mode === 'topbar' && nextOpen) {
        const ownerSection = visibleSections.value.find((section) =>
            section.title === key || section.items.some((item) => item.key === key),
        );

        for (const section of visibleSections.value) {
            if (section.title !== ownerSection?.title) delete nextGroups[section.title];
        }
        for (const item of ownerSection?.items ?? []) {
            if (item.key !== key) delete nextGroups[item.key];
        }
    }

    expandedGroups.value = nextGroups;
    persistExpandedGroups();
};
const closeTopbarGroups = () => {
    activeOverflowGroup.value = null;
    if (props.mode !== 'topbar' || Object.keys(expandedGroups.value).length === 0) return;
    expandedGroups.value = {};
};
const viewportWidth = ref(typeof window !== 'undefined' ? window.innerWidth : 1440);
const activeOverflowGroup = ref<string | null>(null);
const updateViewportWidth = () => {
    viewportWidth.value = window.innerWidth;
};
const overflowOrder = ['Komunikasi', 'Tata Usaha', 'Kesiswaan', 'Penilaian & Rapor'];
const overflowTitles = computed<string[]>(() => {
    if (props.mode !== 'topbar' || visibleSections.value.length <= 6) return [];
    if (viewportWidth.value >= 1400) return [];
    const maxMove = viewportWidth.value < 1160 ? 4 : 3;
    return overflowOrder.filter((title) => visibleSections.value.some((s) => s.title === title)).slice(0, maxMove);
});
const primarySections = computed(() =>
    props.mode === 'topbar'
        ? visibleSections.value.filter((section) => !overflowTitles.value.includes(section.title))
        : visibleSections.value,
);
const overflowSections = computed(() =>
    props.mode === 'topbar'
        ? overflowTitles.value
              .map((title) => visibleSections.value.find((section) => section.title === title))
              .filter((section): section is NavSection => Boolean(section))
        : [],
);
const isOverflowActive = computed(() => overflowSections.value.some((section) => isSectionActive(section)));
const activeOverflowSection = computed(() =>
    overflowSections.value.find((section) => section.title === activeOverflowGroup.value) ?? null,
);
const isRightAlignedDropdown = (title: string) => ['Situs Publik', 'Pengaturan', 'Tata Usaha', 'Komunikasi'].includes(title);
const isMegaDropdown = (section: NavSection) => props.mode === 'topbar' && section.title === 'Akademik' && section.items.length >= 10;
const megaColumns = (items: NavItem[]) => {
    const col1 = items.filter((i) => i.subGroup === 'Data Induk' || i.subGroup === 'Kegiatan Belajar');
    const col2 = items.filter((i) => i.subGroup === 'Kehadiran');
    const col3 = items.filter((i) => i.subGroup === 'Siklus Siswa' || !i.subGroup);
    return [col1, col2, col3].filter((col) => col.length > 0);
};
const handleTopbarPointerdown = (event: PointerEvent) => {
    if (props.mode !== 'topbar') return;
    if (navRoot.value && !navRoot.value.contains(event.target as Node)) {
        closeTopbarGroups();
    }
};
const handleTopbarKeydown = (event: KeyboardEvent) => {
    if (props.mode === 'topbar' && event.key === 'Escape') {
        closeTopbarGroups();
    }
};
const groupId = (key: string) => `nav-group-${key.toLowerCase().replace(/[^a-z0-9]+/g, '-')}`;
const openActiveGroups = () => {
    if (!groupsLoaded.value || props.mode === 'topbar') return;

    const nextGroups = { ...expandedGroups.value };
    if (activeSectionKey.value) {
        nextGroups[activeSectionKey.value] = true;
    }
    const activeNested = visibleSections.value.flatMap((section) => section.items).find((item) => isNestedGroupActive(item));
    if (activeNested) {
        nextGroups[activeNested.key] = true;
    }
    if (JSON.stringify(nextGroups) !== JSON.stringify(expandedGroups.value)) {
        expandedGroups.value = nextGroups;
    }
};
const loadExpandedGroups = () => {
    groupsLoaded.value = false;
    expandedGroups.value = {};
    if (props.mode === 'topbar') {
        groupsLoaded.value = true;
        return;
    }
    try {
        const saved = localStorage.getItem(`school-suite-nav-groups:${userId.value ?? 'guest'}`);
        const parsed = saved ? JSON.parse(saved) : null;
        if (parsed && typeof parsed === 'object' && !Array.isArray(parsed)) {
            expandedGroups.value = Object.fromEntries(
                Object.entries(parsed).filter(([, value]) => typeof value === 'boolean'),
            ) as Record<string, boolean>;
        }
    } catch { /* Storage may be unavailable or contain invalid data. */ }
    groupsLoaded.value = true;
    openActiveGroups();
    persistExpandedGroups();
};
const persistExpandedGroups = () => {
    if (props.mode !== 'sidebar') return;
    try {
        localStorage.setItem(`school-suite-nav-groups:${userId.value ?? 'guest'}`, JSON.stringify(expandedGroups.value));
    } catch { /* Storage may be unavailable in private browsing. */ }
};

onMounted(() => {
    loadExpandedGroups();
    if (props.mode === 'topbar') {
        updateViewportWidth();
        window.addEventListener('resize', updateViewportWidth);
        document.addEventListener('pointerdown', handleTopbarPointerdown);
        document.addEventListener('keydown', handleTopbarKeydown);
    }
});

onBeforeUnmount(() => {
    if (props.mode === 'topbar') {
        window.removeEventListener('resize', updateViewportWidth);
        document.removeEventListener('pointerdown', handleTopbarPointerdown);
        document.removeEventListener('keydown', handleTopbarKeydown);
    }
});

watch(userId, (nextUserId, previousUserId) => {
    if (nextUserId !== previousUserId) loadExpandedGroups();
});

watch(currentUrl, () => {
    if (props.mode === 'topbar') {
        closeTopbarGroups();
    }
});

watch([currentUrl, activeSectionKey, visibleSections], () => {
    if (!groupsLoaded.value) return;
    openActiveGroups();
    persistExpandedGroups();
});
</script>

<template>
    <nav ref="navRoot" class="nav-stack" :class="{ 'is-topbar': props.mode === 'topbar' }" aria-label="Navigasi Utama">
        <Link
            :href="appUrl(homeLink.href)"
            :class="['nav-item', isItemActive(homeLink) ? 'is-active' : '']"
            :aria-current="isItemActive(homeLink) ? 'page' : undefined"
            :aria-label="homeItem.name"
            :title="homeItem.name"
        >
            <svg
                fill="none"
                stroke="currentColor"
                viewBox="0 0 24 24"
                aria-hidden="true"
            >
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" :d="homeItem.icon" />
            </svg>
            <span>{{ homeItem.name }}</span>
        </Link>

        <template v-if="collapsed">
            <template v-for="section in visibleSections" :key="section.title">
                <template v-for="item in section.items" :key="item.key">
                    <Link v-for="entry in (item.children?.length ? item.children : [item])" :key="entry.key" :href="appUrl(entry.href)" class="nav-item" :class="{ 'is-active': isItemActive(entry) }" :aria-label="displayName(entry)" :title="displayName(entry)" :aria-current="isItemActive(entry) ? 'page' : undefined">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" :d="entry.icon" /></svg>
                    </Link>
                </template>
            </template>
        </template>
        <template v-else>
        <template v-for="section in primarySections" :key="section.title">
            <section class="nav-section">
                <button
                    type="button"
                    class="nav-section-trigger"
                    :class="{ 'is-active': isSectionActive(section) }"
                    :aria-expanded="isExpanded(section.title, isSectionActive(section))"
                    :aria-controls="groupId(section.title)"
                    :aria-label="section.title"
                    :title="section.title"
                    @click="toggleGroup(section.title, isSectionActive(section))"
                >
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" :d="section.icon" />
                    </svg>
                    <span class="nav-label">{{ section.title }}</span>
                    <svg class="nav-group-chevron" :class="{ 'is-expanded': isExpanded(section.title, isSectionActive(section)) }" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="m6 9 6 6 6-6" />
                    </svg>
                </button>
                <Transition
                    :name="props.mode === 'topbar' ? 'nav-dropdown' : undefined"
                    :css="props.mode === 'topbar'"
                    @enter="props.mode === 'sidebar' ? onAccordionEnter($event) : undefined"
                    @after-enter="props.mode === 'sidebar' ? onAccordionAfterEnter($event) : undefined"
                    @leave="props.mode === 'sidebar' ? onAccordionLeave($event) : undefined"
                    @after-leave="props.mode === 'sidebar' ? onAccordionAfterLeave($event) : undefined"
                >
                <div
                    :id="groupId(section.title)"
                    v-show="isExpanded(section.title, isSectionActive(section))"
                    class="nav-section-content"
                    :class="{
                        'is-align-right': props.mode === 'topbar' && isRightAlignedDropdown(section.title),
                        'is-mega': isMegaDropdown(section),
                        'is-rich-menu': props.mode === 'topbar' && section.title === 'Situs Publik',
                    }"
                >
                    <template v-if="isMegaDropdown(section)">
                        <div v-for="(colItems, colIdx) in megaColumns(section.items)" :key="colIdx" class="nav-mega-col">
                            <template v-for="(item, itemIndex) in colItems" :key="item.key">
                                <div v-if="shouldShowSubGroup(colItems, itemIndex)" class="nav-sub-heading" role="presentation">{{ item.subGroup }}</div>
                                <div v-else-if="itemIndex > 0 && !item.subGroup && colItems[itemIndex - 1]?.subGroup" class="nav-sub-heading" role="presentation">Konfigurasi</div>
                                <Link
                                    :href="appUrl(item.href)"
                                    :class="['nav-item', isItemActive(item) ? 'is-active' : '']"
                                    :aria-current="isItemActive(item) ? 'page' : undefined"
                                    :aria-label="displayName(item)"
                                    :title="displayName(item)"
                                >
                                    <span>{{ displayName(item) }}</span>
                                </Link>
                            </template>
                        </div>
                    </template>
                    <template v-else>
                    <template v-for="(item, itemIndex) in section.items" :key="item.key">
                        <div v-if="shouldShowSubGroup(section.items, itemIndex)" class="nav-sub-heading" role="presentation">{{ item.subGroup }}</div>
                        <template v-if="item.children?.length">
                            <div class="nav-nested-block">
                                <button
                                    type="button"
                                    class="nav-item nav-group-trigger"
                                    :aria-expanded="isExpanded(item.key, isNestedGroupActive(item))"
                                    :aria-controls="groupId(item.key)"
                                    :aria-label="displayName(item)"
                                    :title="displayName(item)"
                                    @click="toggleGroup(item.key, isNestedGroupActive(item))"
                                >
                                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" :d="item.icon" />
                                    </svg>
                                    <span>{{ displayName(item) }}</span>
                                    <svg class="nav-group-chevron" :class="{ 'is-expanded': isExpanded(item.key, isNestedGroupActive(item)) }" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="m6 9 6 6 6-6" />
                                    </svg>
                                </button>
                                <Transition
                                    :css="false"
                                    @enter="onAccordionEnter"
                                    @after-enter="onAccordionAfterEnter"
                                    @leave="onAccordionLeave"
                                    @after-leave="onAccordionAfterLeave"
                                >
                                <div :id="groupId(item.key)" v-show="isExpanded(item.key, isNestedGroupActive(item))" class="nav-submenu" role="group" :aria-label="displayName(item)">
                                    <Link
                                        v-for="child in item.children"
                                        :key="child.key"
                                        :href="appUrl(child.href)"
                                        :class="['nav-item', 'nav-subitem', isItemActive(child) ? 'is-active' : '']"
                                        :aria-current="isItemActive(child) ? 'page' : undefined"
                                        :aria-label="child.name"
                                        :title="child.name"
                                    >
                                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" :d="child.icon" />
                                        </svg>
                                        <span>{{ child.name }}</span>
                                    </Link>
                                </div>
                                </Transition>
                            </div>
                        </template>
                        <Link
                            v-else
                            :href="appUrl(item.href)"
                            :class="['nav-item', isItemActive(item) ? 'is-active' : '', item.desc && props.mode === 'topbar' ? 'is-rich-item' : '']"
                            :aria-current="isItemActive(item) ? 'page' : undefined"
                            :aria-label="displayName(item)"
                            :title="displayName(item)"
                        >
                            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" :d="item.icon" />
                            </svg>
                            <span class="nav-item-text">
                                <span>{{ displayName(item) }}</span>
                                <small v-if="item.desc && props.mode === 'topbar'" class="nav-item-desc">{{ item.desc }}</small>
                            </span>
                        </Link>
                    </template>
                    </template>
                </div>
                </Transition>
            </section>
        </template>

        <section v-if="props.mode === 'topbar' && overflowSections.length" class="nav-section nav-section--overflow">
            <button
                type="button"
                class="nav-section-trigger"
                :class="{ 'is-active': isOverflowActive }"
                :aria-expanded="isExpanded('__overflow__', false)"
                aria-controls="nav-group-overflow"
                aria-label="Menu lainnya"
                @click="activeOverflowGroup = null; toggleGroup('__overflow__', false)"
            >
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <circle cx="5" cy="12" r="1.5" fill="currentColor" />
                    <circle cx="12" cy="12" r="1.5" fill="currentColor" />
                    <circle cx="19" cy="12" r="1.5" fill="currentColor" />
                </svg>
                <span class="nav-label">Lainnya</span>
                <svg class="nav-group-chevron" :class="{ 'is-expanded': isExpanded('__overflow__', false) }" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="m6 9 6 6 6-6" />
                </svg>
            </button>
            <Transition name="nav-dropdown">
                <div id="nav-group-overflow" v-show="isExpanded('__overflow__', false)" class="nav-section-content is-align-right is-overflow-panel">
                    <template v-if="activeOverflowSection">
                        <button type="button" class="nav-overflow-back" @click="activeOverflowGroup = null">
                            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="m15 18-6-6 6-6" /></svg>
                            <span>{{ activeOverflowSection.title }}</span>
                        </button>
                        <template v-for="(item, itemIndex) in activeOverflowSection.items" :key="item.key">
                            <div v-if="shouldShowSubGroup(activeOverflowSection.items, itemIndex)" class="nav-sub-heading" role="presentation">{{ item.subGroup }}</div>
                            <template v-if="item.children?.length">
                                <Link
                                    v-for="child in item.children"
                                    :key="child.key"
                                    :href="appUrl(child.href)"
                                    :class="['nav-item', isItemActive(child) ? 'is-active' : '']"
                                    :aria-current="isItemActive(child) ? 'page' : undefined"
                                >
                                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" :d="child.icon" /></svg>
                                    <span>{{ child.name }}</span>
                                </Link>
                            </template>
                            <Link
                                v-else
                                :href="appUrl(item.href)"
                                :class="['nav-item', isItemActive(item) ? 'is-active' : '']"
                                :aria-current="isItemActive(item) ? 'page' : undefined"
                            >
                                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" :d="item.icon" /></svg>
                                <span>{{ displayName(item) }}</span>
                            </Link>
                        </template>
                    </template>
                    <template v-else>
                        <button
                            v-for="sec in overflowSections"
                            :key="sec.title"
                            type="button"
                            class="nav-item nav-overflow-group-btn"
                            :class="{ 'is-active': isSectionActive(sec) }"
                            @click="activeOverflowGroup = sec.title"
                        >
                            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" :d="sec.icon" /></svg>
                            <span>{{ sec.title }}</span>
                            <svg class="nav-overflow-arrow" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="m9 18 6-6-6-6" /></svg>
                        </button>
                    </template>
                </div>
            </Transition>
        </section>
        </template>
    </nav>
</template>

<style scoped>
.sidebar-workspace-label { display: block; margin: 12px 11px 7px; color: var(--ink-faint); font-size: var(--type-meta); }
.nav-sub-heading {
    margin: 8px 9px 2px;
    font-size: .75rem;
    font-weight: var(--weight-semibold, 600);
    color: var(--ink-faint);
}
.nav-sub-heading:first-child { margin-top: 2px; }
:global(.is-sidebar-rail) .sidebar-workspace-label { display: none; }
.nav-group-trigger {
    width: 100%;
    border: 0;
    background: transparent;
    color: inherit;
    font: inherit;
    text-align: left;
    cursor: pointer;
}

.nav-section-trigger {
    display: flex;
    width: 100%;
    min-height: 38px;
    align-items: center;
    gap: 11px;
    padding: 7px 11px;
    border: 0;
    border-radius: 8px;
    color: var(--ink);
    background: transparent;
    font: inherit;
    text-align: left;
    cursor: pointer;
}

.nav-section-trigger:hover { color: var(--primary-strong); background: var(--primary-soft); }
.nav-section-trigger.is-active { color: var(--primary-strong); background: var(--primary-soft); box-shadow: inset 3px 0 0 var(--primary); }
.nav-section-trigger:focus-visible { outline: 2px solid var(--sidebar-focus-token); outline-offset: 2px; }
.nav-section-trigger > svg:first-child { width: 18px; height: 18px; flex: 0 0 18px; }
.nav-section-trigger .nav-label { flex: 1; margin: 0; color: inherit; font-size: var(--type-control); font-weight: var(--weight-semibold); }
.nav-section-trigger .nav-label,
.nav-group-trigger > span,
.nav-subitem > span { min-width: 0; }

.nav-group-trigger:focus-visible,
.nav-subitem:focus-visible {
    outline: 2px solid currentColor;
    outline-offset: 2px;
}

.nav-group-chevron {
    width: 0.9rem;
    height: 0.9rem;
    margin-left: auto;
    transition: transform 160ms ease;
}

.nav-group-chevron.is-expanded {
    transform: rotate(180deg);
}

.nav-group-trigger .nav-group-chevron { flex: 0 0 0.9rem; }

.nav-submenu {
    display: grid;
    gap: 0.2rem;
    margin: 0.2rem 0 0.4rem 0.85rem;
    padding-left: 0.55rem;
    border-left: 1px solid var(--line);
}

.nav-subitem {
    min-height: 2.5rem;
    padding-left: 0.65rem;
}

.nav-section-content {
    display: grid;
    gap: 3px;
    margin: 0.2rem 0 0.4rem 0.85rem;
    padding: 2px 0 5px 0.55rem;
    border-left: 1px solid var(--line);
}
.nav-nested-block {
    position: relative;
    z-index: 1;
    margin-left: -0.55rem;
    padding-left: 0.55rem;
    background: var(--sidebar-bg);
}
.nav-section-trigger .nav-group-chevron { width: 14px; height: 14px; flex: 0 0 14px; margin-left: auto; }

.nav-stack.is-topbar {
    flex-direction: row;
    align-items: center;
    justify-content: center;
    gap: 2px;
    padding: 0;
    flex-wrap: nowrap;
    overflow: visible;
}
.nav-stack.is-topbar > .sidebar-workspace-label { display: none; }
.nav-stack.is-topbar > .nav-item,
.nav-stack.is-topbar > .nav-section { flex: 0 0 auto; }
.nav-stack.is-topbar > .nav-item {
    width: auto;
    min-height: 44px;
    padding: 0 12px;
    border-radius: 0;
    white-space: nowrap;
    font-size: .875rem;
    font-weight: 500;
    color: var(--ink);
}
.nav-stack.is-topbar > .nav-item:hover { color: var(--primary); background: var(--primary-soft); }
.nav-stack.is-topbar > .nav-item.is-active {
    color: var(--primary);
    background: transparent;
    font-weight: 600;
    box-shadow: inset 0 -3px 0 var(--topbar-accent, #fbc128);
}
.nav-stack.is-topbar > .nav-section { position: relative; }
.nav-stack.is-topbar .nav-section-trigger {
    width: auto;
    min-height: 44px;
    gap: 7px;
    padding: 0 11px;
    border-radius: 0;
    white-space: nowrap;
    font-size: .875rem;
    font-weight: 500;
    color: var(--ink);
}
.nav-stack.is-topbar .nav-section-trigger .nav-label { font-size: .875rem; font-weight: 500; letter-spacing: 0; }
.nav-stack.is-topbar .nav-section-trigger > svg:first-child { width: 16px; height: 16px; flex-basis: 16px; color: var(--ink-soft); }
.nav-stack.is-topbar .nav-section-trigger:hover { color: var(--primary); background: var(--primary-soft); }
.nav-stack.is-topbar .nav-section-trigger:hover > svg:first-child,
.nav-stack.is-topbar .nav-section-trigger.is-active > svg:first-child { color: var(--primary); }
.nav-stack.is-topbar .nav-section-trigger.is-active {
    color: var(--primary);
    background: transparent;
    box-shadow: inset 0 -3px 0 var(--topbar-accent, #fbc128);
}
.nav-stack.is-topbar .nav-section-trigger.is-active .nav-label { font-weight: 600; }
.nav-stack.is-topbar .nav-section-content {
    position: absolute;
    top: calc(100% + 1px);
    left: 0;
    z-index: 70;
    display: grid;
    min-width: 260px;
    max-height: min(74vh, 580px);
    overflow-y: auto;
    gap: 2px;
    margin: 0;
    padding: 10px;
    border: 1px solid var(--line);
    border-radius: 8px;
    background: var(--surface);
    box-shadow: 0 16px 36px rgba(15, 23, 42, 0.12);
}
.nav-stack.is-topbar .nav-section-content.is-align-right { left: auto; right: 0; }
.nav-stack.is-topbar .nav-section-content.is-mega {
    min-width: 660px;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 16px;
    padding: 16px 18px;
}
.nav-mega-col { display: grid; align-content: start; gap: 2px; }
.nav-stack.is-topbar .nav-section-content.is-rich-menu { min-width: 310px; padding: 12px; }
.nav-stack.is-topbar .nav-section-content .nav-item {
    min-height: 36px;
    padding: 7px 10px;
    border-radius: 8px;
    font-size: .875rem;
}
.nav-stack.is-topbar .nav-section-content .nav-item.is-rich-item { align-items: flex-start; padding: 8px 10px; gap: 10px; }
.nav-stack.is-topbar .nav-section-content .nav-item.is-rich-item > svg { margin-top: 2px; }
.nav-item-text { display: grid; gap: 1px; min-width: 0; }
.nav-item-desc { font-size: .75rem; font-weight: 400; color: var(--ink-faint); line-height: 1.3; }
.nav-stack.is-topbar .nav-section-content .nav-item.is-active {
    background: var(--primary-soft);
    color: var(--primary);
    font-weight: 600;
    box-shadow: none;
}
.nav-overflow-group-btn { width: 100%; border: 0; background: transparent; cursor: pointer; font: inherit; color: var(--ink); justify-content: flex-start; }
.nav-overflow-arrow { width: 14px; height: 14px; margin-left: auto; color: var(--ink-faint); }
.nav-overflow-back {
    display: flex; align-items: center; gap: 6px; padding: 6px 8px 8px; margin-bottom: 4px;
    border: 0; border-bottom: 1px solid var(--line); background: transparent; cursor: pointer;
    font-size: .875rem; font-weight: 600; color: var(--primary); text-align: left;
}
.nav-overflow-back > svg { width: 15px; height: 15px; }
.nav-stack.is-topbar .nav-nested-block {
    margin-left: 0;
    padding-left: 0;
    background: transparent;
}
.nav-stack.is-topbar .nav-submenu {
    margin-left: .5rem;
    padding-left: .45rem;
}
@media (max-width: 960px) {
    .nav-stack.is-topbar {
        flex-wrap: wrap;
        width: auto;
        min-width: 0;
    }
    .nav-stack.is-topbar .nav-section-content {
        position: fixed;
        top: calc(var(--topbar) + 43px);
        left: 12px;
        min-width: min(290px, calc(100vw - 24px));
        max-height: calc(100vh - var(--topbar) - 24px);
        border-radius: 8px;
    }
}
.nav-dropdown-enter-active {
    transform-origin: top left;
    transition: opacity 240ms cubic-bezier(0.16, 1, 0.3, 1), transform 240ms cubic-bezier(0.16, 1, 0.3, 1);
    will-change: opacity, transform;
}
.nav-dropdown-leave-active {
    transform-origin: top left;
    transition: opacity 170ms cubic-bezier(0.4, 0, 1, 1), transform 170ms cubic-bezier(0.4, 0, 1, 1);
    will-change: opacity, transform;
}
.nav-dropdown-enter-from,
.nav-dropdown-leave-to {
    opacity: 0;
    transform: translateY(-10px) scale(0.97);
}
@media (prefers-reduced-motion: reduce) {
    .nav-group-chevron,
    .nav-dropdown-enter-active,
    .nav-dropdown-leave-active {
        transition: none;
    }
}
</style>

