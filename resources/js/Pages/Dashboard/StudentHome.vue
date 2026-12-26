<script setup lang="ts">
import AppButton from '@/components/AppButton.vue';
import { formatDate } from '@/lib/format';
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import HomeNews from './HomeNews.vue';
import HomeSheet from './HomeSheet.vue';
import {
    isUrgentWork, longDay, shortDay, studentSentence, workAction, workDetail,
    type Announcement, type AttendanceStatus, type StudentOverview,
} from './roleHome';

const VISIBLE_WORK = 6;
const STATUS: Record<AttendanceStatus, { letter: string; label: string }> = {
    present: { letter: 'H', label: 'Hadir' }, permitted: { letter: 'I', label: 'Izin' }, sick: { letter: 'S', label: 'Sakit' }, absent: { letter: 'A', label: 'Alpa' },
};
const props = defineProps<{ firstName: string; overview: StudentOverview; announcements: Announcement[] }>();

const day = computed(() => props.overview.days[0]);
const focus = computed(() => day.value?.lessons[0]);
const nextDay = computed(() => {
    const next = props.overview.days[1];
    return next ? `${longDay(next.date)}: ${next.lessons.map((lesson) => `${lesson.subject_name} ${lesson.start_time}`).join(', ')}` : '';
});
const noLesson = computed(() => {
    const notice = props.overview.term_notice;
    if (!props.overview.class_name) return { title: 'Belum ada kelas', text: 'Hubungi wali kelas atau tata usaha supaya kamu dimasukkan ke rombel.' };
    if (notice?.state === 'ended') return { title: 'Semester sudah selesai', text: `Pelajaran berakhir ${formatDate(notice.date)}. Jadwal baru tampil setelah semester berikutnya dimulai.` };
    if (notice) return { title: 'Semester belum dimulai', text: `Pelajaran dimulai ${formatDate(notice.date)}.` };
    return { title: 'Tidak ada pelajaran', text: 'Jadwal kelasmu untuk tujuh hari ke depan belum terbit.' };
});
const work = computed(() => props.overview.work.slice(0, VISIBLE_WORK));
const hiddenWork = computed(() => props.overview.work.length - work.value.length);
const workNote = computed(() => [
    hiddenWork.value > 0 ? `${hiddenWork.value} lagi di halaman tugas.` : '',
    props.overview.awaiting_review ? `${props.overview.awaiting_review} tugas sudah dikumpulkan dan menunggu dinilai.` : '',
].filter(Boolean).join(' '));
const attendance = computed(() => props.overview.attendance);
const missed = computed(() => attendance.value.recent.filter((record) => record.status !== 'present')
    .map((record) => `${STATUS[record.status]?.label ?? record.status} ${shortDay(record.date)}`).join(', '));
</script>

<template>
    <div class="home student-home">
        <header class="dashboard-intro"><h1>Hai, {{ firstName }}</h1><p>{{ studentSentence(overview) }}</p></header>

        <div class="home-columns">
            <section class="home-lead" aria-labelledby="lesson-title">
                <template v-if="day && focus">
                    <span>{{ day.is_today ? 'Hari ini, ' : 'Berikutnya, ' }}{{ longDay(day.date) }}</span>
                    <h2 id="lesson-title" class="lead-title">{{ focus.subject_name ?? 'Mata pelajaran' }}</h2>
                    <p>{{ focus.start_time }}–{{ focus.end_time }}<template v-if="focus.teacher_name">, {{ focus.teacher_name }}</template><template v-if="focus.room">, {{ focus.room }}</template></p>
                    <ul v-if="day.lessons.length > 1" class="later">
                        <li v-for="lesson in day.lessons.slice(1)" :key="lesson.id"><span>{{ lesson.start_time }}</span><strong>{{ lesson.subject_name }}</strong><span v-if="lesson.room">{{ lesson.room }}</span></li>
                    </ul>
                    <p v-if="nextDay" class="lead-note">{{ nextDay }}</p>
                </template>
                <template v-else><h2 id="lesson-title" class="lead-title">{{ noLesson.title }}</h2><p>{{ noLesson.text }}</p></template>
                <Link v-if="overview.class_name" href="/siswa/materi" class="lead-action">Buka materi</Link>
            </section>

            <HomeSheet title="Harus dikerjakan">
                <template #link><Link href="/siswa/tugas" class="home-link">Semua tugas</Link></template>
                <ul v-if="work.length" class="home-rows">
                    <li v-for="(item, index) in work" :key="item.key" class="work-row">
                        <div><strong>{{ item.title }}</strong><span :class="{ 'is-urgent': isUrgentWork(item) }">{{ workDetail(item) }}</span></div>
                        <AppButton as="link" :href="item.url" :variant="index === 0 && item.state !== 'exam_upcoming' ? 'primary' : 'secondary'">{{ workAction(item) }}</AppButton>
                    </li>
                </ul>
                <p v-else class="home-empty">Semua tugas dan ujian sudah kamu kerjakan.</p>
                <p v-if="workNote" class="work-note">{{ workNote }}</p>
            </HomeSheet>

            <HomeSheet title="Kehadiran saya" :note="attendance.total ? `${attendance.present} dari ${attendance.total} hadir` : undefined">
                <template v-if="attendance.recent.length">
                    <ol class="presence" :aria-label="`${attendance.recent.length} presensi terakhir`">
                        <li v-for="(record, index) in attendance.recent" :key="index" :class="`is-${record.status}`" :title="`${STATUS[record.status]?.label ?? record.status}, ${formatDate(record.date)}`">
                            <span aria-hidden="true">{{ STATUS[record.status]?.letter ?? '?' }}</span>
                            <span class="sr-only">{{ STATUS[record.status]?.label ?? record.status }}, {{ formatDate(record.date) }}</span>
                        </li>
                    </ol>
                    <p class="presence-note">{{ missed ? `Tidak hadir: ${missed}.` : `Hadir pada ${attendance.recent.length} presensi terakhir.` }}</p>
                </template>
                <p v-else class="home-empty">Belum ada presensi semester ini.</p>
            </HomeSheet>

            <HomeNews :items="announcements" />
        </div>
    </div>
</template>

<style scoped>
.later { display: grid; gap: 8px; margin: 12px 0 0; padding: 12px 0 0; border-top: 1px solid var(--topbar-ribbon-border); list-style: none; }
.later li { display: grid; grid-template-columns: 48px minmax(0, 1fr) auto; gap: 12px; }
.later strong { font-weight: var(--weight-medium); overflow-wrap: anywhere; }
.work-row { display: flex; align-items: center; justify-content: space-between; gap: 16px; padding: 14px 16px; }
.work-row > div { display: grid; min-width: 0; gap: 2px; overflow-wrap: anywhere; }
.work-row strong { font-weight: var(--weight-semibold); }
.work-row div span, .work-note, .presence-note { color: var(--ink-soft); }
.work-row div .is-urgent { color: var(--warning); font-weight: var(--weight-medium); }
.work-note { margin: 0; padding: 12px 16px; border-top: 1px solid var(--line); }
.presence { display: flex; flex-wrap: wrap; gap: 6px; margin: 0; padding: 16px 16px 8px; list-style: none; }
.presence li { display: grid; place-items: center; width: 40px; height: 40px; color: var(--ink); background: var(--surface-strong); border-radius: var(--radius-md); font-weight: var(--weight-semibold); }
.presence .is-present { color: var(--success); background: color-mix(in srgb, var(--success) 12%, var(--surface)); }
.presence .is-absent { color: var(--surface); background: var(--destructive); }
.presence .is-sick, .presence .is-permitted { color: var(--warning); background: var(--warning-soft); }
.presence-note { margin: 0; padding: 0 16px 16px; }
</style>
