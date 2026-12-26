<script setup lang="ts">
import { appUrl } from '@/lib/appUrl';
import type { NavEntry } from '@/lib/navigation';
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import HomeQueue from './HomeQueue.vue';
import HomeSheet from './HomeSheet.vue';
import { joinWords, numberText } from './roleHome';

/** Antrean per peran. `menu` menunjuk menu yang membukanya; tombol hanya tampil bila menu itu boleh dibuka. */
const QUEUES: Record<string, { noun: string; title: string; action: string; menu: string[] }> = {
    open_bk_cases: { noun: 'kasus BK', title: 'kasus BK belum selesai', action: 'Buka kasus', menu: ['bk-cases'] },
    assigned_complaints_open: { noun: 'aduan', title: 'aduan menunggu ditangani', action: 'Buka aduan', menu: ['task-force-complaints'] },
    ptsp_open: { noun: 'permohonan PTSP', title: 'permohonan PTSP menunggu', action: 'Buka antrean', menu: ['ptsp'] },
    external_letters_open: { noun: 'surat dinas', title: 'surat dinas belum selesai', action: 'Buka surat', menu: ['correspondence-incoming'] },
    pending_official_decisions: { noun: 'dokumen', title: 'dokumen menunggu keputusan', action: 'Periksa dokumen', menu: ['ptsp'] },
    admission_applicants_pending: { noun: 'pendaftar SPMB', title: 'pendaftar SPMB menunggu', action: 'Buka pendaftar', menu: ['admissions-applicants'] },
    library_reservations: { noun: 'reservasi buku', title: 'reservasi buku belum diserahkan', action: 'Serahkan buku', menu: ['library-manage'] },
    pending_procurements: { noun: 'usulan pengadaan', title: 'usulan pengadaan menunggu', action: 'Periksa usulan', menu: ['library-manage'] },
    active_loans: { noun: 'pinjaman buku', title: 'pinjaman belum kembali', action: 'Lihat pinjaman', menu: ['library-manage'] },
    active_guests: { noun: 'tamu', title: 'tamu masih di sekolah', action: 'Buka buku tamu', menu: ['guestbook'] },
    approved_permits_today: { noun: 'izin siswa', title: 'izin siswa berlaku hari ini', action: 'Lihat izin', menu: ['picket-passes', 'security-gate'] },
};
const ACCOUNT_MENUS = ['profile', 'security'];
const props = defineProps<{ firstName: string; roleLabel: string; metrics: Record<string, number>; entries: NavEntry[] }>();

const queues = computed(() => Object.entries(QUEUES).filter(([key]) => key in props.metrics).map(([key, queue]) => {
    const entry = props.entries.find((item) => queue.menu.includes(item.key));
    return { key, count: props.metrics[key], noun: queue.noun, title: queue.title, action: queue.action, url: entry ? appUrl(entry.href) : undefined };
}));
const waiting = computed(() => queues.value.filter((queue) => queue.count > 0));
const quiet = computed(() => queues.value.filter((queue) => queue.count === 0).map((queue) => queue.noun));
const summary = computed(() => {
    if (props.metrics.committee_assignments === 0) return 'Anda belum ditugaskan pada kepanitiaan SPMB. Hubungi admin sekolah untuk penugasan.';
    const collections = 'library_collections' in props.metrics ? ` Katalog memuat ${numberText(props.metrics.library_collections)} koleksi aktif.` : '';
    if (!queues.value.length) return `Masuk sebagai ${props.roleLabel}.`;
    return `${waiting.value.length ? `${waiting.value.map((queue) => `${numberText(queue.count)} ${queue.title}`).join(', ')}.` : 'Tidak ada antrean yang menunggu.'}${collections}`;
});
const workEntries = computed(() => props.entries.filter((entry) => !ACCOUNT_MENUS.includes(entry.key)));
const work = computed(() => (workEntries.value.length ? workEntries.value : props.entries));
const tickets = computed(() => props.metrics.my_tickets);
</script>

<template>
    <div class="home staff-home">
        <header class="dashboard-intro"><h1>{{ queues.length ? 'Antrean kerja' : `Selamat datang, ${firstName}` }}</h1><p>{{ summary }}</p></header>

        <div class="home-columns" :class="{ 'is-single': !queues.length && tickets === undefined }">
            <HomeSheet v-if="queues.length" title="Menunggu Anda">
                <HomeQueue v-if="waiting.length" :items="waiting" />
                <p v-if="quiet.length" class="home-empty" :class="{ 'has-line': waiting.length }">Tidak ada {{ joinWords(quiet).replace(' dan ', ' atau ') }} saat ini.</p>
            </HomeSheet>
            <HomeSheet v-else-if="tickets !== undefined" title="Permohonan saya">
                <HomeQueue v-if="tickets" :items="[{ key: 'tickets', count: tickets, title: 'permohonan pernah diajukan', detail: 'Status dicek dengan nomor tiket.', url: appUrl('/lacak'), action: 'Lacak permohonan' }]" />
                <p v-else class="home-empty">Belum ada permohonan. <a :href="appUrl('/e-layanan')" class="home-link">Lihat layanan sekolah</a></p>
            </HomeSheet>

            <HomeSheet v-if="work.length" :title="workEntries.length ? 'Halaman kerja' : 'Akun saya'">
                <ul class="home-rows">
                    <li v-for="entry in work" :key="entry.key">
                        <Link :href="appUrl(entry.href)" class="work-link">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path :d="entry.icon" /></svg>
                            <strong>{{ entry.label }}</strong><span>{{ entry.section }}</span>
                        </Link>
                    </li>
                </ul>
            </HomeSheet>
        </div>
    </div>
</template>

<style scoped>
.home-columns.is-single { grid-template-columns: minmax(0, 640px); }
.has-line { border-top: 1px solid var(--line); }
.work-link { display: grid; grid-template-columns: 16px minmax(0, 1fr) auto; gap: 12px; align-items: center; min-height: 44px; padding: 0 16px; }
.work-link:hover strong { text-decoration: underline; }
.work-link strong { font-weight: var(--weight-semibold); }
.work-link svg, .work-link span { color: var(--ink-soft); }
</style>
