<script setup lang="ts">
import AppButton from '@/components/AppButton.vue';
import { formatDate, formatDateTime } from '@/lib/format';
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import HomeNews from './HomeNews.vue';
import HomeQueue from './HomeQueue.vue';
import HomeSheet from './HomeSheet.vue';
import { SETUP_LABELS, numberText, type AdminOverview, type Announcement } from './roleHome';

const props = defineProps<{ overview: AdminOverview; metrics: Record<string, number>; announcements: Announcement[] }>();

const totals = computed(() => `${numberText(props.metrics.students ?? 0)} siswa aktif, ${numberText(props.metrics.teachers ?? 0)} guru, ${numberText(props.metrics.active_classes ?? 0)} rombel, dan ${numberText(props.metrics.active_subjects ?? 0)} mata pelajaran.`);
const todos = computed(() => props.overview.todos.map((item) => ({ ...item, ...SETUP_LABELS[item.key] })));
const reasonText = (reason: string | null) => (reason === 'inactive' ? 'akun nonaktif' : 'nama pengguna atau sandi salah');
</script>

<template>
    <div class="home admin-home">
        <header class="dashboard-intro"><h1>Yang perlu dibereskan</h1><p>{{ totals }}</p></header>

        <div v-if="overview.term_notice" class="home-notice" role="status">
            <p v-if="overview.term_notice.state === 'ended'"><strong>Semester sudah berakhir {{ formatDate(overview.term_notice.date) }}</strong>, tetapi masih menjadi periode aktif.</p>
            <p v-else><strong>Semester aktif baru dimulai {{ formatDate(overview.term_notice.date) }}</strong>. Jadwal dan presensi tampil sejak tanggal itu.</p>
            <AppButton as="link" href="/akademik/pengaturan">Atur periode</AppButton>
        </div>

        <div class="home-columns">
            <HomeSheet title="Belum lengkap" :note="todos.length > 1 ? 'Diurutkan dari yang paling menghambat' : undefined">
                <HomeQueue v-if="todos.length" :items="todos" />
                <p v-else class="home-empty">Rombel, wali kelas, jadwal, dan pendaftar SPMB sudah tertangani.</p>
            </HomeSheet>

            <div class="home-stack">
                <HomeSheet title="Keamanan akun">
                    <template #link><Link href="/pengaturan/keamanan" class="home-link">Log login</Link></template>
                    <p class="login-summary" :class="{ 'has-failure': overview.logins.failed }">
                        <svg v-if="overview.logins.failed" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 9v4M12 17h.01M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0z" /></svg>
                        <svg v-else viewBox="0 0 24 24" aria-hidden="true"><path d="M20 6 9 17l-5-5" /></svg>
                        <span>{{ overview.logins.failed ? `${numberText(overview.logins.failed)} login gagal` : 'Tidak ada login gagal' }} dalam 24 jam, {{ numberText(overview.logins.succeeded) }} berhasil</span>
                    </p>
                    <ul v-if="overview.logins.items.length" class="home-rows login-rows">
                        <li v-for="item in overview.logins.items" :key="item.id">
                            <strong>{{ item.user_name ?? 'Akun tidak dikenal' }}</strong>
                            <span>{{ reasonText(item.reason) }}, {{ item.ip_address ?? 'IP tidak tercatat' }}, {{ formatDateTime(item.created_at) }}</span>
                        </li>
                    </ul>
                </HomeSheet>
                <HomeNews :items="announcements" />
            </div>
        </div>
    </div>
</template>

<style scoped>
.login-summary { display: flex; gap: 8px; margin: 0; padding: 14px 16px; color: var(--success); font-weight: var(--weight-medium); }
.login-summary.has-failure { color: var(--destructive); }
.login-summary svg { margin-top: 2px; }
.login-rows { border-top: 1px solid var(--line); }
.login-rows li { display: grid; gap: 2px; padding: 10px 16px; overflow-wrap: anywhere; }
.login-rows strong { font-weight: var(--weight-semibold); }
.login-rows span { color: var(--ink-soft); font-size: var(--type-meta); }
</style>
