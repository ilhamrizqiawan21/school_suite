<script setup lang="ts">
import { requestActionInput, requestConfirmation } from '@/composables/useActionConfirmation';
import AppButton from '@/components/AppButton.vue';
import MetricSummaryCard from '@/components/MetricSummaryCard.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';

type SnapshotStudent = {
    enrollment_id: number;
    name: string;
    nis: string | null;
    status: 'online' | 'offline' | 'finished' | 'locked' | 'cheated' | 'not_started';
    answered: number;
    total_questions: number;
    violation_count: number;
    attempt_id?: number;
    expires_at?: string | null;
    last_heartbeat_at?: string | null;
};

const props = defineProps<{ exam: any; snapshot: { summary: Record<string, number>; students: SnapshotStudent[] }; server_now: string }>();
const search = ref('');
const status = ref('all');
const refreshing = ref(false);
let poller: number | undefined;

const filteredStudents = computed(() => props.snapshot.students.filter((student) => {
    const term = search.value.trim().toLowerCase();
    const matchesSearch = !term || `${student.name} ${student.nis ?? ''}`.toLowerCase().includes(term);
    return matchesSearch && (status.value === 'all' || student.status === status.value);
}));
const progress = (student: SnapshotStudent) => student.total_questions ? Math.round((student.answered / student.total_questions) * 100) : 0;
const statusLabel = (value: SnapshotStudent['status']) => ({ online: 'Online', offline: 'Offline', finished: 'Selesai', locked: 'Terkunci', cheated: 'Pelanggaran · nilai 0', not_started: 'Belum masuk' })[value];
const statusHint = (student: SnapshotStudent) => student.status === 'online' && student.last_heartbeat_at ? `Aktif ${new Date(student.last_heartbeat_at).toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' })}` : student.status === 'finished' ? 'Jawaban sudah dikirim' : student.status === 'cheated' ? 'Ujian dihentikan otomatis' : 'Belum ada aktivitas terbaru';
const formatDate = (value?: string | null) => value ? new Date(value).toLocaleString('id-ID', { dateStyle: 'medium', timeStyle: 'short' }) : '—';
const refresh = () => {
    refreshing.value = true;
    router.reload({ only: ['snapshot', 'server_now'], onFinish: () => { refreshing.value = false; } });
};
const postAction = (url: string, data: any = {}) => router.post(url, data, { preserveScroll: true, onSuccess: refresh });
const unlock = (student: SnapshotStudent) => student.attempt_id && postAction(`/ujian/attempt/${student.attempt_id}/buka-kunci`);
const extend = async (student: SnapshotStudent) => {
    if (! student.attempt_id) return;
    const minutes = await requestActionInput('Tambahkan berapa menit?', { initialValue: '10', required: true, type: 'number', integer: true, min: 1, max: 120 });
    if (minutes && Number(minutes) > 0) postAction(`/ujian/attempt/${student.attempt_id}/tambah-waktu`, { minutes: Number(minutes) });
};
const forceFinish = async (student: SnapshotStudent) => {
    if (student.attempt_id && await requestConfirmation(`Paksa sesi ${student.name} selesai? Jawaban yang sudah tersimpan akan dinilai.`)) postAction(`/ujian/attempt/${student.attempt_id}/paksa-selesai`);
};
onMounted(() => { poller = window.setInterval(refresh, 15000); });
onBeforeUnmount(() => { if (poller) window.clearInterval(poller); });
</script>

<template>
    <Head :title="`Monitor · ${exam.title}`" />
    <AppLayout>
        <main class="view space-y-6">
            <section class="hero-card monitor-hero">
                <div><h1>{{ exam.title }}</h1></div>
                <div class="hero-actions"><Link class="secondary-button ui-button ui-button--secondary ui-button--md" :href="`/ujian/${exam.id}/hasil`">Lihat hasil</Link><AppButton variant="secondary" class="secondary-button" type="button" :disabled="refreshing" @click="refresh">{{ refreshing ? 'Memuat…' : 'Segarkan' }}</AppButton></div>
            </section>
            <section class="monitor-meta"><span><strong>Jadwal</strong> {{ formatDate(exam.starts_at) }} — {{ formatDate(exam.ends_at) }}</span><span><strong>Durasi</strong> {{ exam.duration_minutes }} menit</span><span><strong>Batas pelanggaran</strong> {{ exam.max_violations }} kali</span></section>
            <section class="ss-summary-grid" aria-label="Ringkasan pengawasan ujian">
                <MetricSummaryCard
                    label="Total siswa"
                    :value="snapshot.summary.total ?? 0"
                    note="Peserta pada rombel ujian"
                    tone="blue"
                    icon="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"
                />
                <MetricSummaryCard
                    label="Online"
                    :value="snapshot.summary.online ?? 0"
                    note="Heartbeat < 45 detik"
                    tone="green"
                    icon="M8.111 16.404a5.5 5.5 0 017.778 0M12 20h.01m-7.08-7.071c3.904-3.905 10.236-3.905 14.141 0M1.394 9.393c5.857-5.857 15.355-5.857 21.213 0"
                />
                <MetricSummaryCard
                    label="Selesai"
                    :value="snapshot.summary.finished ?? 0"
                    note="Jawaban sudah dikirim"
                    tone="violet"
                    icon="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"
                />
                <MetricSummaryCard
                    label="Terkunci"
                    :value="snapshot.summary.locked ?? 0"
                    note="Melewati batas pelanggaran"
                    tone="rose"
                    icon="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"
                />
            </section>
            <section class="panel monitor-panel">
                <div class="panel-heading"><div><p class="eyebrow">Status peserta</p><h2>Daftar siswa</h2><p>{{ filteredStudents.length }} dari {{ snapshot.students.length }} siswa ditampilkan · diperbarui {{ formatDate(server_now) }}</p></div><div class="filters"><input v-model="search" class="search-control" type="search" aria-label="Cari siswa" placeholder="Cari nama atau NIS" /><select v-model="status" aria-label="Filter status"><option value="all">Semua status</option><option value="online">Online</option><option value="offline">Offline</option><option value="not_started">Belum masuk</option><option value="locked">Terkunci</option><option value="finished">Selesai</option></select></div></div>
                <div class="student-table-wrap table-scroll" tabindex="0" role="region" aria-label="Monitoring ujian"><table class="app-table student-table"><thead><tr><th scope="col">Siswa</th><th scope="col">Status</th><th scope="col">Progres</th><th scope="col">Pelanggaran</th><th scope="col">Sisa sesi</th><th scope="col">Aksi</th></tr></thead><tbody><tr v-for="student in filteredStudents" :key="student.enrollment_id"><td><strong>{{ student.name }}</strong><small>{{ student.nis || 'NIS belum diisi' }}</small></td><td><span class="status-pill" :class="`status-${student.status}`"><i />{{ statusLabel(student.status) }}</span><small>{{ statusHint(student) }}</small></td><td><div class="progress-copy"><b>{{ student.answered }}/{{ student.total_questions }}</b><span>{{ progress(student) }}%</span></div><div class="progress-track"><span :style="{ width: `${progress(student)}%` }" /></div></td><td><strong :class="{ danger: student.violation_count >= exam.max_violations }">{{ student.violation_count }}/{{ exam.max_violations }}</strong></td><td>{{ student.status === 'online' || student.status === 'offline' || student.status === 'locked' ? formatDate(student.expires_at) : '—' }}</td><td><div class="row-actions" v-if="student.attempt_id"><AppButton variant="secondary" v-if="student.status === 'locked'" class="action-button success" type="button" @click="unlock(student)">Buka kunci</AppButton><AppButton variant="secondary" v-if="student.status === 'online' || student.status === 'offline' || student.status === 'locked'" class="action-button" type="button" @click="extend(student)">+ Waktu</AppButton><AppButton variant="danger" v-if="student.status === 'online' || student.status === 'offline' || student.status === 'locked'" class="action-button danger-button" type="button" @click="forceFinish(student)">Paksa selesai</AppButton><span v-if="student.status === 'finished'" class="muted">Selesai</span></div><span v-else class="muted">Belum ada sesi</span></td></tr><tr v-if="!filteredStudents.length"><td colspan="6" class="empty-state">Tidak ada siswa yang sesuai filter.</td></tr></tbody></table></div>
            </section>
        </main>
    </AppLayout>
</template>

<style scoped>
.monitor-hero,.panel-heading,.hero-actions{display:flex;align-items:center;justify-content:space-between;gap:1rem}.hero-actions{flex-wrap:wrap}.monitor-meta{display:flex;gap:.75rem;flex-wrap:wrap;color:var(--ink-soft);font-size:var(--type-sm)}.monitor-meta span{padding:.65rem .8rem;border:1px solid var(--line);border-radius:8px;background: var(--surface)}.monitor-meta strong{margin-right:.25rem;color:var(--ink)}.monitor-stats{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:1rem}.stat{display:grid;gap:.25rem;padding:1rem 1.15rem;border:1px solid var(--line);border-top:3px solid var(--ink-faint);border-radius:8px;background: var(--surface)}.stat span,.stat small,.panel-heading p,.student-table small{color:var(--ink-soft);font-size:var(--type-meta)}.stat strong{font-size:1.875rem}.stat-online{border-top-color:#16a34a}.stat-online strong{color:var(--green)}.stat-finished{border-top-color:var(--primary)}.stat-finished strong{color:var(--primary)}.stat-locked{border-top-color:#dc2626}.stat-locked strong{color:var(--red)}.monitor-panel{padding:1.2rem}.panel-heading{align-items:flex-end;padding-bottom:1rem;border-bottom:1px solid var(--surface-strong)}.panel-heading h2{margin:.25rem 0;font-size:1.125rem;font-weight:var(--weight-bold)}.panel-heading p{margin:0}.filters{display:flex;gap:.55rem;flex-wrap:wrap}.filters input,.filters select{min-height:40px;border:1px solid var(--line-strong);border-radius:8px;padding:.55rem .7rem;background: var(--surface);color:var(--ink)}.student-table-wrap{overflow-x:auto}.student-table{width:100%;min-width:900px;border-collapse:collapse}.student-table th,.student-table td{padding:.85rem .65rem;border-bottom:1px solid var(--surface-strong);text-align:left;vertical-align:middle;font-size:var(--type-sm)}.student-table th{color:var(--ink-soft);font-size:var(--type-meta);}.student-table td strong,.student-table td small{display:block}.student-table td small{margin-top:.18rem}.status-pill{display:inline-flex;align-items:center;gap:.35rem;padding:.25rem .55rem;border-radius:999px;font-size:var(--type-meta);font-weight:var(--weight-bold)}.status-pill i{width:7px;height:7px;border-radius:50%;background:currentColor}.status-online{background:var(--green-soft);color:var(--green)}.status-offline{background:var(--gold-soft);color:var(--gold)}.status-finished{background:var(--primary-soft);color:var(--primary)}.status-locked{background:var(--red-soft);color:var(--red)}.status-not_started{background:var(--surface-strong);color:var(--ink-soft)}.progress-copy{display:flex;justify-content:space-between;gap:.5rem;margin-bottom:.3rem;font-size:var(--type-meta)}.progress-track{height:7px;min-width:120px;overflow:hidden;border-radius:999px;background:var(--surface-strong)}.progress-track span{display:block;height:100%;border-radius:inherit;background:var(--primary)}.row-actions{display:flex;gap:.35rem;flex-wrap:wrap}.muted{color:var(--ink-faint);font-size:var(--type-meta)}.empty-state{padding:2rem!important;text-align:center!important;color:var(--ink-soft)}@media(max-width:900px){.monitor-stats{grid-template-columns:repeat(2,minmax(0,1fr))}.monitor-hero,.panel-heading{align-items:stretch;flex-direction:column}.hero-actions,.filters{width:100%}.filters>*{flex:1;min-width:0}}@media(max-width:520px){.monitor-stats{grid-template-columns:1fr}.hero-actions>*{flex:1}.monitor-meta{display:grid;grid-template-columns:1fr}}
/* Center status, progress, numeric values, session time, and actions in the monitoring table. */
.student-table th:nth-child(n+2), .student-table td:nth-child(n+2) { text-align: center; }
.progress-copy { justify-content: center; }
.progress-track { margin-inline: auto; }
.row-actions { justify-content: center; }
</style>
