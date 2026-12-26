<script setup lang="ts">
import AppButton from '@/components/AppButton.vue';
import { formatDate, formatDateTime } from '@/lib/format';
import { Link, router } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import {
    isLessonDone, lessonAction, lessonProgress, weekSentence,
    type HomeroomOverview, type TeacherAttendanceStatus, type TeacherOverview, type TodoKey, type WeekDay,
} from './teacherHome';

const VISIBLE_LESSONS = 3;
const VISIBLE_FLAGGED = 5;
const STATUS_LABELS: Record<TeacherAttendanceStatus, string> = { present: 'Hadir', permitted: 'Izin', sick: 'Sakit', absent: 'Alpa' };
const TODO_LABELS: Record<TodoKey, { title: string; action: string }> = {
    attendance: { title: 'siswa belum dipresensi', action: 'Isi presensi' },
    journals: { title: 'pertemuan belum berjurnal', action: 'Isi jurnal' },
    reviews: { title: 'tugas menunggu dinilai', action: 'Nilai tugas' },
    scores: { title: 'nilai belum diisi', action: 'Isi nilai' },
    conflicts: { title: 'jadwal bentrok', action: 'Lihat jadwal' },
};

const props = defineProps<{ firstName: string; overview: TeacherOverview; homeroom?: HomeroomOverview }>();

const datePart = (date: string, options: Intl.DateTimeFormatOptions) =>
    new Intl.DateTimeFormat('id-ID', { ...options, timeZone: 'Asia/Jakarta' }).format(new Date(`${date}T00:00:00+07:00`));
const dayName = (date: string) => datePart(date, { weekday: 'long' });
const numberText = (value: number) => value.toLocaleString('id-ID');

const isReady = computed(() => props.overview.has_teacher_profile && props.overview.has_active_term);
const summary = computed(() => weekSentence(props.overview.week, props.homeroom?.class_name));
const termNotice = computed(() => {
    const notice = props.overview.term_notice;
    if (!notice) return '';
    return notice.state === 'ended'
        ? `Semester berakhir ${formatDate(notice.date)}. Jadwal mingguan tidak ditampilkan lagi.`
        : `Semester dimulai ${formatDate(notice.date)}. Jadwal mingguan tampil sejak tanggal itu.`;
});
const weekColumns = computed(() => props.overview.week.map((day) => `minmax(0, ${day.is_today ? 2.6 : 1}fr)`).join(' '));
// Pertemuan pertama yang belum selesai tampil penuh; bila semua selesai, yang terakhir.
const focusLessonKey = (day: WeekDay) => (day.lessons.find((lesson) => !isLessonDone(lesson)) ?? day.lessons.at(-1))?.key;
// Nomor pengganti mengikuti halaman Presensi bila nomor absen belum diatur.
const seats = computed(() => (props.homeroom?.students ?? []).map((student, index) => ({ ...student, number: student.roll_number || index + 1 })));
const flagged = computed(() => seats.value.filter((student) => student.needs_attention));
const seatsLabel = computed(() => {
    return `${seats.value.length} siswa menurut nomor absen, ${flagged.value.length} perlu perhatian`;
});

const saving = ref(false);
function markPresent() {
    if (!props.overview.teacher_id || props.overview.attendance_status || saving.value) return;
    router.post('/akademik/absensi-guru', {
        date: props.overview.date,
        records: [{ teacher_id: props.overview.teacher_id, status: 'present', notes: '' }],
    }, {
        preserveScroll: true,
        onStart: () => { saving.value = true; },
        onFinish: () => { saving.value = false; },
    });
}
</script>

<template>
    <div class="teacher-overview">
        <header class="dashboard-intro home-intro">
            <div class="intro-row">
                <h1>Pekan ini, {{ firstName }}</h1>
                <p v-if="isReady">{{ summary }}</p>
            </div>
            <div v-if="overview.can_record_attendance" class="own-attendance" aria-live="polite">
                <template v-if="overview.attendance_status">
                    <span class="own-status" :class="{ 'is-present': overview.attendance_status === 'present' }">
                        <svg v-if="overview.attendance_status === 'present'" viewBox="0 0 24 24" aria-hidden="true"><path d="M20 6 9 17l-5-5" /></svg>
                        Absensi Anda: {{ STATUS_LABELS[overview.attendance_status] }}
                    </span>
                    <Link href="/akademik/absensi-guru" :title="overview.attendance_recorded_at ? `Tercatat ${formatDateTime(overview.attendance_recorded_at)}` : undefined">Lihat absensi</Link>
                </template>
                <template v-else>
                    <span>Absensi Anda belum tercatat</span>
                    <AppButton variant="primary" :loading="saving" :disabled="saving" @click="markPresent">Hadir hari ini</AppButton>
                </template>
            </div>
        </header>

        <p v-if="!isReady" class="home-notice" role="status">
            {{ overview.has_teacher_profile
                ? 'Belum ada semester aktif. Hubungi operator sekolah untuk menetapkan periode mengajar.'
                : 'Akun Anda belum terhubung dengan data guru. Hubungi operator sekolah untuk menghubungkannya.' }}
        </p>

        <template v-else>
            <ol class="week" :style="{ '--week-columns': weekColumns }" aria-label="Agenda pekan ini">
                <li v-for="day in overview.week" :key="day.date" class="day" :class="{ 'is-today': day.is_today, 'is-empty': !day.lessons.length }" :aria-current="day.is_today ? 'date' : undefined">
                    <template v-if="day.is_today">
                        <span class="day-name">Hari ini, {{ dayName(day.date) }}</span>
                        <h2 class="day-date">{{ datePart(day.date, { day: 'numeric', month: 'long' }) }}</h2>
                        <ul v-if="day.lessons.length" class="today-lessons">
                            <li v-for="lesson in day.lessons" :key="lesson.key">
                                <template v-if="lesson.key === focusLessonKey(day)">
                                    <div>
                                        <span class="lesson-time">{{ lesson.start_time }}–{{ lesson.end_time }}<template v-if="lesson.room">, {{ lesson.room }}</template></span>
                                        <strong>{{ lesson.subject_name ?? 'Mata pelajaran' }}, {{ lesson.class_name ?? 'kelas belum diatur' }}</strong>
                                        <span>{{ lessonProgress(lesson) }}</span>
                                    </div>
                                    <Link :href="lesson.url" class="today-action" :class="{ 'is-next': !isLessonDone(lesson) }">{{ lessonAction(lesson) }}</Link>
                                </template>
                                <Link v-else :href="lesson.url" class="today-row" :aria-label="`${lessonAction(lesson)} ${lesson.subject_name ?? ''} ${lesson.class_name ?? ''}, ${lesson.start_time}`">
                                    <span class="lesson-time">{{ lesson.start_time }}</span>
                                    <span class="today-row-title">{{ lesson.subject_name }}, {{ lesson.class_name }}</span>
                                    <svg v-if="isLessonDone(lesson)" viewBox="0 0 24 24" aria-hidden="true"><path d="M20 6 9 17l-5-5" /></svg>
                                </Link>
                            </li>
                        </ul>
                        <p v-else class="today-empty">{{ termNotice || 'Tidak ada jam mengajar hari ini.' }}</p>
                    </template>
                    <template v-else>
                        <span class="day-name">{{ dayName(day.date) }}</span>
                        <span class="day-date">{{ datePart(day.date, { day: 'numeric' }) }}</span>
                        <ul v-if="day.lessons.length" class="day-lessons">
                            <li v-for="lesson in day.lessons.slice(0, VISIBLE_LESSONS)" :key="lesson.key">
                                <span class="lesson-time">{{ lesson.start_time }}</span>
                                <strong>{{ lesson.subject_name }}</strong>
                                <span>{{ lesson.class_name }}</span>
                            </li>
                            <li v-if="day.lessons.length > VISIBLE_LESSONS" class="day-more">+{{ day.lessons.length - VISIBLE_LESSONS }} pertemuan</li>
                        </ul>
                        <span class="day-count">{{ day.lessons.length ? `${day.lessons.length} jam` : 'Kosong' }}</span>
                    </template>
                </li>
            </ol>
            <p v-if="termNotice && overview.week.some((day) => day.is_today && day.lessons.length)" class="term-notice">{{ termNotice }}</p>

            <div class="home-columns" :class="{ 'has-homeroom': homeroom }">
                <section class="sheet" aria-labelledby="todo-title">
                    <header><h2 id="todo-title">Belum tuntas</h2><span v-if="overview.todos.length > 1">Diurutkan dari yang paling mendesak</span></header>
                    <ul v-if="overview.todos.length" class="todo">
                        <li v-for="todo in overview.todos" :key="todo.key">
                            <strong class="todo-count">{{ numberText(todo.count) }}</strong>
                            <div><strong>{{ TODO_LABELS[todo.key].title }}</strong><span>{{ todo.detail }}</span></div>
                            <AppButton as="link" :href="todo.url">{{ TODO_LABELS[todo.key].action }}</AppButton>
                        </li>
                    </ul>
                    <div v-else class="todo-empty">
                        <p>Presensi, jurnal, tugas, dan nilai yang sudah berjalan lengkap semua.</p>
                        <AppButton as="link" href="/akademik/jadwal">Lihat jadwal</AppButton>
                    </div>
                </section>

                <section v-if="homeroom" class="sheet" aria-labelledby="homeroom-title">
                    <header>
                        <h2 id="homeroom-title">Kelas {{ homeroom.class_name }}</h2>
                        <span>{{ homeroom.attendance_percentage === null ? 'Belum ada presensi' : `Kehadiran ${numberText(homeroom.attendance_percentage)}%` }}</span>
                    </header>
                    <div v-if="seats.length" class="seats" role="img" :aria-label="seatsLabel">
                        <span v-for="student in seats" :key="student.id" :class="{ 'is-flagged': student.needs_attention }" :title="student.name">{{ student.number }}</span>
                    </div>
                    <p v-else class="sheet-note">Belum ada siswa di kelas ini.</p>
                    <ul v-if="flagged.length" class="flagged">
                        <li v-for="student in flagged.slice(0, VISIBLE_FLAGGED)" :key="student.id">
                            <span class="flagged-number">{{ student.number }}</span>
                            <strong>{{ student.name }}</strong>
                            <span class="flagged-reason"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 9v4M12 17h.01M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0z" /></svg>{{ student.attention_reason }}</span>
                        </li>
                    </ul>
                    <p v-else-if="homeroom.attendance_percentage !== null" class="sheet-note">Tidak ada siswa dengan kehadiran rendah.</p>
                    <footer><Link href="/wali-kelas">{{ flagged.length > VISIBLE_FLAGGED ? `Lihat ${flagged.length} siswa yang perlu perhatian` : 'Buka kelas binaan' }}</Link></footer>
                </section>
            </div>
        </template>
    </div>
</template>

<style scoped>
.teacher-overview { display: grid; gap: 24px; font-size: var(--type-sm); color: var(--ink); }
.teacher-overview ul, .teacher-overview ol { margin: 0; padding: 0; list-style: none; }
.sheet h2 { margin: 0; }
.teacher-overview .home-intro { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px 24px; margin: 0; }
.home-intro .intro-row { min-width: 0; }
.home-intro h1 { margin: 0; font-size: var(--type-2xl); font-weight: var(--weight-semibold); line-height: 1.333; letter-spacing: -.01em; }
.home-intro p { margin: 4px 0 0; color: var(--ink-soft); }
.own-attendance { display: flex; flex-wrap: wrap; align-items: center; gap: 8px 16px; color: var(--ink-soft); }
.own-status { display: inline-flex; align-items: center; gap: 6px; font-weight: var(--weight-medium); }
.own-status.is-present { color: var(--success); }
.own-attendance a, .sheet footer a { color: var(--primary-strong); font-weight: var(--weight-semibold); }
.own-attendance a:hover, .sheet footer a:hover { text-decoration: underline; }
.teacher-overview svg { width: 16px; height: 16px; flex: 0 0 16px; fill: none; stroke: currentColor; stroke-width: 2; stroke-linecap: round; stroke-linejoin: round; }
.home-notice, .term-notice { margin: 0; color: var(--ink-soft); }
.home-notice { padding: 16px; color: var(--ink); background: var(--warning-soft); border-radius: var(--radius-lg); }
.term-notice { margin-top: -12px; }

.week { display: grid; grid-template-columns: var(--week-columns); overflow: hidden; background: var(--surface); border: 1px solid var(--line); border-radius: var(--radius-lg); }
.day { display: flex; flex-direction: column; min-width: 0; min-height: 172px; padding: 12px 14px 16px; border-right: 1px solid var(--line); }
.day:last-child { border-right: 0; }
.day-name, .day-count, .day-lessons span, .day-more { color: var(--ink-soft); font-size: var(--type-meta); }
.day-date { margin: 0 0 12px; font-size: var(--type-xl); font-weight: var(--weight-semibold); line-height: 1.3; font-variant-numeric: tabular-nums; }
.day-lessons { display: grid; gap: 8px; }
.day-lessons li { display: grid; line-height: 1.4; overflow-wrap: anywhere; }
.day-lessons strong { font-weight: var(--weight-semibold); }
.day:not(.is-empty) .day-count { display: none; }
.lesson-time { font-variant-numeric: tabular-nums; }

.day.is-today { padding: 14px 20px 20px; color: var(--topbar-ribbon-ink); background: var(--topbar-ribbon-bg); border-right-color: var(--topbar-ribbon-bg); }
.is-today .day-name, .today-lessons span, .today-empty { color: var(--topbar-ribbon-muted); }
.is-today .day-name { font-size: var(--type-sm); }
.is-today .day-date { color: inherit; font-size: var(--type-3xl); font-weight: var(--weight-bold); line-height: 1.15; }
.today-lessons li { display: flex; flex-wrap: wrap; align-items: end; justify-content: space-between; gap: 12px 24px; }
.today-lessons li + li { margin-top: 12px; padding-top: 12px; border-top: 1px solid var(--topbar-ribbon-border); }
.today-lessons li > div { display: grid; min-width: 0; gap: 2px; }
.today-lessons strong { font-size: var(--type-lg); font-weight: var(--weight-semibold); line-height: 1.35; overflow-wrap: anywhere; }
.today-lessons li:has(> .today-row) { margin-top: 0; padding: 0; }
.today-lessons li:has(> .today-row) + li:not(:has(> .today-row)) { margin-top: 0; }
.today-lessons li:first-child { padding-top: 0; }
.today-lessons li:not(:has(> .today-row)):not(:last-child) { padding-bottom: 14px; }
.today-row { display: flex; align-items: center; gap: 12px; width: 100%; min-height: 40px; }
.today-row:hover .today-row-title { text-decoration: underline; }
.today-lessons .today-row-title { flex: 1; min-width: 0; color: var(--topbar-ribbon-ink); font-weight: var(--weight-medium); overflow-wrap: anywhere; }
.today-empty { margin: 0; line-height: 1.5; }
.today-action { display: inline-flex; align-items: center; min-height: 36px; padding: 0 14px; color: inherit; border: 1px solid var(--topbar-ribbon-muted); border-radius: var(--radius-md); font-weight: var(--weight-semibold); }
.today-action.is-next { color: var(--mix-deep); background: var(--topbar-accent); border-color: var(--topbar-accent); }
.today-action:hover { text-decoration: underline; }
.teacher-overview a:focus-visible { outline: 2px solid var(--primary); outline-offset: 3px; }
.teacher-overview .today-action:focus-visible { outline-color: var(--topbar-ribbon-ink); }

.home-columns { display: grid; gap: 24px; align-items: start; }
.home-columns.has-homeroom { grid-template-columns: minmax(0, 1.25fr) minmax(0, 1fr); }
.sheet { min-width: 0; background: var(--surface); border: 1px solid var(--line); border-radius: var(--radius-lg); }
.sheet > header { display: flex; flex-wrap: wrap; align-items: baseline; justify-content: space-between; gap: 4px 16px; padding: 14px 16px; border-bottom: 1px solid var(--line); }
.sheet > header h2 { font-size: var(--type-lg); font-weight: var(--weight-semibold); }
.sheet > header span { color: var(--ink-soft); font-variant-numeric: tabular-nums; }
.sheet > footer { padding: 12px 16px; border-top: 1px solid var(--line); }
.sheet-note { margin: 0; padding: 0 16px 16px; color: var(--ink-soft); }
.todo li { display: grid; grid-template-columns: 64px minmax(0, 1fr) auto; gap: 16px; align-items: center; padding: 14px 16px; border-bottom: 1px solid var(--line); }
.todo li:last-child { border-bottom: 0; }
.todo-count { font-size: var(--type-3xl); font-weight: var(--weight-bold); line-height: 1; text-align: right; font-variant-numeric: tabular-nums; }
.todo li > div { display: grid; gap: 2px; overflow-wrap: anywhere; }
.todo li > div strong { font-weight: var(--weight-semibold); }
.todo li > div span { color: var(--ink-soft); }
.todo-empty { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px; padding: 16px; }
.todo-empty p { margin: 0; color: var(--ink-soft); }

.seats { display: grid; grid-template-columns: repeat(8, minmax(0, 1fr)); gap: 4px; padding: 16px; }
.seats span { display: grid; place-items: center; height: 34px; color: var(--ink-soft); background: var(--surface-strong); border-radius: var(--radius-md); font-size: var(--type-meta); font-weight: var(--weight-medium); font-variant-numeric: tabular-nums; }
.seats .is-flagged { color: var(--surface); background: var(--destructive); font-size: var(--type-sm); font-weight: var(--weight-bold); }
.flagged li { display: grid; grid-template-columns: 24px minmax(0, 1fr) auto; gap: 12px; align-items: center; padding: 10px 16px; border-top: 1px solid var(--line); }
.flagged strong { font-weight: var(--weight-semibold); }
.flagged-number { font-weight: var(--weight-semibold); font-variant-numeric: tabular-nums; }
.flagged-reason { display: inline-flex; align-items: center; gap: 6px; color: var(--destructive); font-size: var(--type-meta); font-weight: var(--weight-medium); }

@media (max-width: 1100px) {
    .week { grid-template-columns: repeat(6, minmax(0, 1fr)); }
    .day { min-height: 0; padding: 10px 12px; }
    .day.is-today { grid-column: 1 / -1; grid-row: 1; padding: 16px; }
    .day-date { margin-bottom: 0; }
    .is-today .day-date { margin: 0 0 12px; }
    .day-lessons { display: none; }
    .day:not(.is-empty) .day-count { display: inline; color: var(--ink); font-weight: var(--weight-semibold); }
}
@media (max-width: 900px) { .home-columns.has-homeroom { grid-template-columns: minmax(0, 1fr); } }
@media (max-width: 560px) {
    .day { padding: 8px 6px; }
    .day-name { overflow: hidden; }
    .todo li { grid-template-columns: 52px minmax(0, 1fr); }
    .todo li > :last-child { grid-column: 2; justify-self: start; }
    .today-action, .today-row { min-height: 44px; }
    .own-attendance a, .sheet footer a { display: inline-flex; align-items: center; min-height: 44px; }
    .sheet > footer { padding-block: 4px; }
    .flagged li { grid-template-columns: 24px minmax(0, 1fr); }
    .flagged-reason { grid-column: 2; }
}
</style>
