<script setup lang="ts">
import { formatDate } from '@/lib/format';
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import HomeNews from './HomeNews.vue';
import HomeSheet from './HomeSheet.vue';
import { joinWords, numberText, percentText, type Announcement, type PrincipalOverview } from './roleHome';

const VISIBLE_CLASSES = 8;
const RECAP_URL = '/kepsek/laporan/rekap-absensi';
const props = defineProps<{ overview: PrincipalOverview; metrics: Record<string, number>; announcements: Announcement[] }>();

const summary = computed(() => props.overview.summary);
const isBelow = (rate: number | null) => rate !== null && rate < props.overview.attendance_threshold;
const intro = computed(() => {
    const notice = props.overview.term_notice;
    const exams = summary.value.exams_live ? ` ${summary.value.exams_live} ujian sedang berlangsung.` : '';
    const term = notice ? ` Semester ${notice.state === 'ended' ? 'berakhir' : 'dimulai'} ${formatDate(notice.date)}.` : '';
    return `${numberText(summary.value.students)} siswa dan ${numberText(summary.value.teachers)} guru di ${numberText(props.metrics.active_classes ?? 0)} rombel.${exams}${term}`;
});
const verdict = computed(() => {
    const { attendance_rate: rate, attendance_present: present, attendance_total: total } = summary.value;
    if (rate === null) return 'Belum ada presensi pada rentang ini.';
    return `${isBelow(rate) ? 'Di bawah' : 'Memenuhi'} batas ${props.overview.attendance_threshold}%. Tercatat ${numberText(present)} hadir dari ${numberText(total)} presensi.`;
});
const trend = computed(() => {
    const recorded = props.overview.attendance_trend.filter((point) => point.total > 0);
    return recorded.length > 1 ? `${recorded.map((point) => `${point.label} ${percentText(point.rate)}`).join(', ')}.` : '';
});
const classes = computed(() => props.overview.attendance_by_class.slice(0, VISIBLE_CLASSES));
const hiddenClasses = computed(() => props.overview.attendance_by_class.length - classes.value.length);

const progress = computed(() => {
    const { admin, operator, teacher, homeroom, student } = props.overview.activity;
    const hasEnded = props.overview.term_notice?.state === 'ended';
    // Rapor dan tugas wajar belum selesai selama semester berjalan, jadi baru ditandai setelah semester berakhir.
    return [
        { title: 'Rapor terbit', owner: 'Wali kelas', done: homeroom.reports_published, total: homeroom.reports_total, empty: 'belum ada siswa', href: '/kepsek/laporan/nilai', due: hasEnded },
        { title: 'Mapel terjadwal', owner: 'Operator', done: operator.subjects_scheduled, total: operator.subjects_total, empty: 'belum ada penugasan', href: '/akademik/jadwal', due: true },
        { title: 'Jurnal mengajar', owner: 'Guru', done: teacher.journals_completed, total: teacher.sessions_total, empty: 'belum ada pertemuan', href: '/laporan', due: true },
        { title: 'Rombel berwali kelas', owner: 'Admin', done: admin.active_classes - admin.missing_homeroom, total: admin.active_classes, empty: 'belum ada rombel', href: '/akademik/kelas', due: true },
        { title: 'Tugas dikumpulkan', owner: 'Siswa', done: student.tasks_submitted, total: student.tasks_total, empty: 'belum ada tugas', href: '/pembelajaran/progress', due: hasEnded },
    ].map((row) => ({ ...row, rate: row.total ? Math.floor((row.done / row.total) * 100) : null, isBehind: row.due && row.done < row.total }));
});
const gradeNote = computed(() => {
    const grades = props.overview.learning_by_grade.filter((grade) => grade.rate !== null);
    return grades.length ? `Tugas terkumpul menurut jenjang: ${joinWords(grades.map((grade) => `${grade.label} ${percentText(grade.rate)}`))}.` : '';
});
</script>

<template>
    <div class="home principal-home">
        <header class="dashboard-intro has-actions">
            <div><h1>Laporan sekolah</h1><p>{{ intro }}</p></div>
            <nav class="period" aria-label="Rentang waktu laporan">
                <Link href="/dashboard?period=30d" :aria-current="overview.period === '30d' ? 'page' : undefined" preserve-scroll>30 hari</Link>
                <Link href="/dashboard?period=term" :aria-current="overview.period === 'term' ? 'page' : undefined" preserve-scroll>Semester</Link>
            </nav>
        </header>

        <div class="home-columns">
            <section class="home-lead" aria-labelledby="attendance-title">
                <h2 id="attendance-title">Kehadiran siswa {{ overview.period === '30d' ? '30 hari terakhir' : 'semester ini' }}</h2>
                <strong class="lead-number">{{ percentText(summary.attendance_rate) }}</strong>
                <p>{{ verdict }}</p>
                <p v-if="trend" class="lead-note">{{ trend }}</p>
                <Link :href="RECAP_URL" class="lead-action">Buka rekap presensi</Link>
            </section>

            <HomeSheet title="Kehadiran per rombel" :note="`Garis tegak: batas ${overview.attendance_threshold}%`">
                <ul v-if="classes.length" class="class-bars" :style="{ '--threshold': `${overview.attendance_threshold}%` }">
                    <li v-for="item in classes" :key="item.id">
                        <Link :href="`${RECAP_URL}?class_group_id=${item.id}`">
                            <span class="bar-name">{{ item.name }}</span>
                            <span class="bar-track" aria-hidden="true"><i :class="{ 'is-below': isBelow(item.rate) }" :style="{ width: `${item.rate ?? 0}%` }" /></span>
                            <span class="bar-rate" :class="{ 'is-below': isBelow(item.rate) }">{{ item.rate === null ? 'belum ada' : percentText(item.rate) }}</span>
                        </Link>
                    </li>
                </ul>
                <p v-else class="home-empty">Belum ada rombel pada periode aktif.</p>
                <footer v-if="hiddenClasses > 0"><Link :href="RECAP_URL" class="home-link">Lihat {{ hiddenClasses }} rombel lain</Link></footer>
            </HomeSheet>

            <HomeSheet title="Kemajuan semester" note="Siapa sudah sampai mana">
                <table class="app-table progress">
                    <thead><tr><th scope="col">Pekerjaan</th><th scope="col">Penanggung jawab</th><th scope="col">Selesai</th><th scope="col">Capaian</th></tr></thead>
                    <tbody>
                        <tr v-for="row in progress" :key="row.title">
                            <th scope="row"><Link :href="row.href">{{ row.title }}</Link></th>
                            <td>{{ row.owner }}</td>
                            <td>{{ row.total ? `${numberText(row.done)} dari ${numberText(row.total)}` : row.empty }}</td>
                            <td :class="{ 'is-behind': row.isBehind }">{{ percentText(row.rate) }}</td>
                        </tr>
                    </tbody>
                </table>
                <p v-if="gradeNote" class="progress-note">{{ gradeNote }}</p>
            </HomeSheet>

            <HomeNews :items="announcements" href="/kepsek/pengumuman" />
        </div>
    </div>
</template>

<style scoped>
.period { display: inline-flex; gap: 2px; padding: 3px; background: var(--surface); border: 1px solid var(--line-strong); border-radius: var(--radius-lg); }
.period a { display: inline-flex; align-items: center; min-height: 32px; padding: 0 14px; color: var(--ink-soft); border-radius: var(--radius-md); font-weight: var(--weight-medium); }
.period a:hover { color: var(--ink); }
.period a[aria-current] { color: var(--surface); background: var(--ink); }
.home-lead > h2 { font-weight: var(--weight-regular, 400); }

.class-bars { padding: 8px 0; }
.class-bars a { display: grid; grid-template-columns: 64px minmax(0, 1fr) 72px; gap: 12px; align-items: center; min-height: 36px; padding: 0 16px; }
.class-bars a:hover .bar-name { text-decoration: underline; }
.bar-name { overflow: hidden; font-weight: var(--weight-semibold); text-overflow: ellipsis; white-space: nowrap; }
.bar-track { position: relative; height: 10px; background: var(--surface-strong); border-radius: 2px; }
.bar-track::after { position: absolute; top: -4px; bottom: -4px; left: var(--threshold); width: 2px; background: var(--ink); content: ''; }
.bar-track i { display: block; height: 100%; background: var(--primary); border-radius: 2px; }
.bar-track i.is-below { background: var(--warning); }
.bar-rate { text-align: right; font-weight: var(--weight-semibold); font-variant-numeric: tabular-nums; white-space: nowrap; }

.progress td { text-align: center; font-variant-numeric: tabular-nums; }
.progress tbody th[scope='row'] { text-align: left; font-weight: var(--weight-semibold); }
.progress tbody th a:hover { text-decoration: underline; }
.progress tbody tr:last-child td { border-bottom: 0; }
.progress td.is-behind, .bar-rate.is-below { color: var(--warning); font-weight: var(--weight-semibold); }
.progress-note { margin: 0; padding: 12px 16px; color: var(--ink-soft); border-top: 1px solid var(--line); }
@media (max-width: 560px) {
    .period a, .class-bars a { min-height: 44px; }
    .progress :is(th, td):nth-child(2) { display: none; }
    .progress tbody th a { display: inline-flex; align-items: center; min-height: 44px; }
    .progress :is(td, th) { padding-inline: 8px; white-space: normal; }
}
</style>
