<script setup lang="ts">
import { usePublicContentText } from '@/composables/usePublicContentText';
import Head from '@/components/PublicHead.vue';
import { computed } from 'vue';
import PublicHeader from '@/components/PublicHeader.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import { publicThemeStyle } from '@/composables/publicTheme';

const props = defineProps<{
    school: { name: string; logo_url?: string | null; theme?: { primary?: string | null } };
    prayerSchedule: {
        timezone: string;
        date: string;
        location: string;
        source: string;
        is_fallback: boolean;
        next_prayer: { name: string; time: string };
        times: { name: string; time: string }[];
    };
    visitStats: { today: number; month: number; total: number };
}>();

const themeStyle = computed(() => publicThemeStyle(props.school.theme));
const publicText = usePublicContentText();
</script>

<template>
    <Head :title="`Jadwal Salat & Statistik — ${school.name}`" />
    <main class="public-site public-portal-page" :style="themeStyle">
        <PublicHeader :school="school" />
        <section class="portal-container">
            <header class="portal-hero madrasah-profile-hero">
                <p class="eyebrow">{{ publicText("copy.vue_prayer_index", "text_001", "Jadwal Salat & Statistik Portal") }}</p>
                <h1>{{ publicText("copy.vue_prayer_index", "text_9001", "Jadwal Salat Wilayah") }} {{ prayerSchedule.location }}</h1>
                <p>{{ publicText("copy.vue_prayer_index", "text_9002", "Menggunakan zona waktu sekolah (") }}{{ prayerSchedule.timezone }}{{ publicText("copy.vue_prayer_index", "text_9003", ") untuk tanggal") }} {{ prayerSchedule.date }}.</p>
            </header>

            <article class="prayer-card">
                <div class="prayer-card__head">
                    <div v-if="!prayerSchedule.is_fallback">
                        <small>{{ publicText("copy.vue_prayer_index", "text_002", "Waktu berikutnya") }}</small>
                        <h2>{{ prayerSchedule.next_prayer.name }} · {{ prayerSchedule.next_prayer.time }}</h2>
                    </div>
                    <StatusBadge
                        :status="prayerSchedule.is_fallback ? 'warning' : 'active'"
                        :label="prayerSchedule.is_fallback ? 'Jadwal belum diisi' : 'Jadwal sekolah aktif'"
                    />
                </div>

                <div v-if="!prayerSchedule.is_fallback" class="prayer-grid">
                    <div v-for="slot in prayerSchedule.times" :key="slot.name" class="prayer-slot">
                        <span>{{ slot.name }}</span>
                        <strong>{{ slot.time }}</strong>
                    </div>
                </div>
                <p v-else class="stats-note">Sekolah belum mengisi jadwal salat.</p>
            </article>

            <article class="prayer-card">
                <h2>{{ publicText("copy.vue_prayer_index", "text_003", "Statistik Kunjungan Anonim") }}</h2>
                <p class="stats-note">{{ publicText("copy.vue_prayer_index", "text_004", "Penghitung agregat tanpa menyimpan data pribadi atau identitas pengunjung.") }}</p>
                <div class="stats-grid">
                    <div class="prayer-slot"><span>{{ publicText("copy.vue_prayer_index", "text_005", "Hari Ini") }}</span><strong>{{ visitStats.today }}</strong></div>
                    <div class="prayer-slot"><span>{{ publicText("copy.vue_prayer_index", "text_006", "Bulan Ini") }}</span><strong>{{ visitStats.month }}</strong></div>
                    <div class="prayer-slot"><span>{{ publicText("copy.vue_prayer_index", "text_007", "Total Kunjungan") }}</span><strong>{{ visitStats.total }}</strong></div>
                </div>
            </article>
        </section>
    </main>
</template>

<style scoped>
.public-portal-page { min-height: 100vh; background: var(--public-paper); color: var(--public-ink); }
.portal-container { width: min(1180px, calc(100% - 2rem)); margin-inline: auto; padding: 2.5rem 0 4rem; display: grid; gap: 1.5rem; }
.portal-hero h1 { margin: .4rem 0 .65rem; font-size: clamp(2rem, 4vw, 3rem); }
.portal-hero p { margin: 0; color: var(--public-muted); }
.prayer-card { display: grid; gap: 1rem; padding: 1.35rem; background: var(--public-surface); border: 1px solid var(--public-panel-border); border-radius: var(--public-radius-md); }
.prayer-card__head { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: .75rem; }
.prayer-card__head h2 { margin: .15rem 0 0; }
.prayer-grid, .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(140px, 1fr)); gap: .85rem; }
.prayer-slot { padding: .9rem; background: var(--public-surface-alt); border-radius: var(--public-radius-md); display: grid; gap: .25rem; }
.prayer-slot span { font-size: var(--type-xs); color: var(--public-muted); }
.prayer-slot strong { font-size: var(--type-xl); color: var(--public-primary); }
.stats-note { margin: 0; color: var(--public-muted); font-size: var(--type-sm); }
</style>
