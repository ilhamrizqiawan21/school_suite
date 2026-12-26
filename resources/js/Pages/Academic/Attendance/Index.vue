<script setup lang="ts">
import { requestConfirmation } from '@/composables/useActionConfirmation';
import AppButton from '@/components/AppButton.vue';
import { formatDate } from '@/lib/format';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, onMounted, reactive, ref, watch } from 'vue';
import AppLayout from '../../../layouts/AppLayout.vue';

type AttendanceStatus = 'present' | 'sick' | 'permitted' | 'absent';
interface ClassItem { id: number; name: string; grade_level: number }
interface SubjectItem { id: number; name: string; code: string }
interface SessionItem {
    id: number; date: string; meeting_number: number; start_time: string; end_time: string;
    status: string; attendance_count: number; student_count: number;
}
interface StudentItem {
    enrollment_id: number; student_id: number; nis: string; name: string; gender: 'L' | 'P';
    roll_number?: number | null; status: AttendanceStatus | null; notes: string;
    history: (AttendanceStatus | null)[];
}
interface PreviousSession { id: number; date: string; meeting_number: number }

const STATUS_OPTIONS: { value: AttendanceStatus; letter: string; label: string }[] = [
    { value: 'present', letter: 'H', label: 'Hadir' },
    { value: 'sick', letter: 'S', label: 'Sakit' },
    { value: 'permitted', letter: 'I', label: 'Izin' },
    { value: 'absent', letter: 'A', label: 'Alpa' },
];
const UNRECORDED_LABEL = 'Belum dicatat';
const statusOption = (status: AttendanceStatus | null) => STATUS_OPTIONS.find((option) => option.value === status);
const statusLabel = (status: AttendanceStatus | null) => statusOption(status)?.label ?? UNRECORDED_LABEL;
const statusLetter = (status: AttendanceStatus | null) => statusOption(status)?.letter ?? '—';

const props = defineProps<{
    classes: ClassItem[]; selected_class?: ClassItem | null; subjects: SubjectItem[];
    selected_subject?: SubjectItem | null; month: string; date: string;
    students: StudentItem[]; sessions: SessionItem[]; selected_session_id?: number | null;
    previous_sessions: PreviousSession[];
}>();

const cloneStudents = (students: StudentItem[]): StudentItem[] => students.map((student) => ({
    ...student,
    notes: student.notes || '',
}));

const classId = ref(props.selected_class?.id ? String(props.selected_class.id) : '');
const subjectId = ref(props.selected_subject?.id ? String(props.selected_subject.id) : '');
const month = ref(props.month);
const selectedSessionId = ref(props.selected_session_id ? String(props.selected_session_id) : '');
const studentList = ref<StudentItem[]>(cloneStudents(props.students));
const bulkStatus = ref<AttendanceStatus>('present');

const form = useForm({
    session_id: selectedSessionId.value,
    date: props.date,
    records: props.students.map((student) => ({
        enrollment_id: student.enrollment_id, status: student.status, notes: student.notes || '',
    })),
});

watch(() => [props.students, props.selected_session_id], () => {
    studentList.value = cloneStudents(props.students);
    selectedSessionId.value = props.selected_session_id ? String(props.selected_session_id) : '';
    form.session_id = selectedSessionId.value;
    form.date = props.date;
    form.records = props.students.map((student) => ({
        enrollment_id: student.enrollment_id, status: student.status, notes: student.notes || '',
    }));
    form.defaults();
}, { deep: true });

const isDirty = computed(() => JSON.stringify(studentList.value.map(({ enrollment_id, status, notes }) => ({ enrollment_id, status, notes }))
    ) !== JSON.stringify(props.students.map(({ enrollment_id, status, notes }) => ({ enrollment_id, status, notes }))));

const summary = computed(() => studentList.value.reduce((counts, student) => {
    if (!student.status) return counts;
    return { ...counts, [student.status]: counts[student.status] + 1 };
}, { present: 0, sick: 0, permitted: 0, absent: 0 }));
const unrecordedCount = computed(() => studentList.value.filter((student) => !student.status).length);
const recordedCount = computed(() => studentList.value.length - unrecordedCount.value);

const selectedSession = computed(() => props.sessions.find((session) => String(session.id) === selectedSessionId.value));
const remainingLabel = computed(() => recordedCount.value ? `Tandai ${unrecordedCount.value} sisanya hadir` : 'Tandai semua hadir');
const canSave = computed(() => studentList.value.length > 0 && unrecordedCount.value === 0 && isDirty.value);
const isSessionComplete = (session: SessionItem) => session.student_count > 0 && session.attendance_count >= session.student_count;
const shortDate = (date: string) => `${Number(date.slice(8, 10))}/${Number(date.slice(5, 7))}`;

function visit(overrides: Record<string, string | undefined> = {}) {
    router.get('/akademik/presensi', {
        class_group_id: classId.value || undefined,
        subject_id: subjectId.value || undefined,
        month: month.value || undefined,
        session_id: selectedSessionId.value || undefined,
        ...overrides,
    }, { preserveScroll: true, preserveState: false, replace: true });
}

function changeClass() {
    subjectId.value = '';
    selectedSessionId.value = '';
    visit({ subject_id: undefined, session_id: undefined });
}

function changeSubject() {
    selectedSessionId.value = '';
    visit({ session_id: undefined });
}

function changeMonth() {
    selectedSessionId.value = '';
    visit({ session_id: undefined });
}

function selectSession(session: SessionItem) {
    selectedSessionId.value = String(session.id);
    visit();
}

function applyBulkStatus() {
    studentList.value = studentList.value.map((student) => ({ ...student, status: bulkStatus.value }));
}

function markRemainingPresent() {
    studentList.value = studentList.value.map((student) => ({ ...student, status: student.status ?? 'present' }));
}

async function resetChanges() {
    if (!isDirty.value || !await requestConfirmation('Reset perubahan absensi yang belum disimpan?')) return;
    studentList.value = cloneStudents(props.students);
}

function submitAttendance() {
    if (!selectedSession.value || form.processing || !canSave.value) return;
    form.session_id = String(selectedSession.value.id);
    form.date = selectedSession.value.date;
    form.records = studentList.value.map(({ enrollment_id, status, notes }) => ({
        enrollment_id, status, notes: notes || '',
    }));
    form.post('/akademik/presensi', { preserveScroll: true });
}

function exportSessionCsv() {
    if (!selectedSession.value) return;
    const escapeCsv = (value: string | number) => `"${String(value).replaceAll('"', '""')}"`;
    const rows = [
        ['No', 'NIS', 'Nama siswa', 'JK', 'Status', 'Catatan'],
        ...studentList.value.map((student, index) => [student.roll_number || index + 1, student.nis, student.name, student.gender, statusLabel(student.status), student.notes]),
    ];
    const content = `\uFEFF${rows.map((row) => row.map(escapeCsv).join(',')).join('\r\n')}`;
    const url = URL.createObjectURL(new Blob([content], { type: 'text/csv;charset=utf-8' }));
    const link = document.createElement('a');
    link.href = url;
    link.download = `presensi-${props.selected_class?.name.replaceAll(/[^a-z0-9-]/gi, '-')}-${selectedSession.value.date}.csv`;
    link.click();
    window.setTimeout(() => URL.revokeObjectURL(url), 1000);
}

function restoreSelection() {
    classId.value = props.selected_class?.id ? String(props.selected_class.id) : '';
    subjectId.value = props.selected_subject?.id ? String(props.selected_subject.id) : '';
    month.value = props.month;
    selectedSessionId.value = props.selected_session_id ? String(props.selected_session_id) : '';
}

const warnBeforeUnload = (event: BeforeUnloadEvent) => {
    if (isDirty.value) { event.preventDefault(); event.returnValue = ''; }
};

let removeBeforeListener: (() => void) | undefined;
let leaveApproved = false;
onMounted(() => {
    window.addEventListener('beforeunload', warnBeforeUnload);
    removeBeforeListener = router.on('before', event => {
        if (!leaveApproved && event.detail.visit.method === 'get' && isDirty.value) {
            event.preventDefault();
            const visit = event.detail.visit;
            void requestConfirmation('Ada perubahan absensi yang belum disimpan. Tinggalkan perubahan?').then((accepted) => {
                if (!accepted) { restoreSelection(); return; }
                leaveApproved = true;
                router.visit(visit.url, { ...visit, onFinish: () => { leaveApproved = false; } });
            });
        }
    });
});
onBeforeUnmount(() => { window.removeEventListener('beforeunload', warnBeforeUnload); removeBeforeListener?.(); });

const openNotes = reactive(new Set<number>());
</script>

<template>
    <AppLayout title="Presensi Siswa">
        <Head title="Presensi Siswa" />
        <div class="view attendance-register mx-auto w-full max-w-[1440px]">
            <header class="register-heading">
                <div>
                    <h1>{{ selectedSession ? `Presensi ${selected_subject?.name}, ${selected_class?.name}` : 'Presensi siswa' }}</h1>
                    <p v-if="selectedSession">Pertemuan {{ selectedSession.meeting_number }}. {{ formatDate(selectedSession.date, { weekday: 'long' }) }}, {{ selectedSession.start_time }}–{{ selectedSession.end_time }}.</p>
                    <p v-else>Pilih kelas, mata pelajaran, dan bulan untuk mencatat presensi.</p>
                </div>
                <div class="register-actions">
                    <AppButton as="link" href="/dashboard">Kembali</AppButton>
                    <AppButton icon="excel" class="file-action-button file-action-button--excel" :disabled="!selectedSession || !studentList.length" @click="exportSessionCsv">Ekspor CSV</AppButton>
                </div>
            </header>

            <section v-if="classes.length" class="register-sheet">
                <div class="register-filters" role="group" aria-label="Filter presensi">
                    <label>Kelas
                        <select v-model="classId" @change="changeClass">
                            <option value="" disabled>Pilih kelas</option>
                            <option v-for="item in classes" :key="item.id" :value="String(item.id)">{{ item.name }} · Tingkat {{ item.grade_level }}</option>
                        </select>
                    </label>
                    <label>Mata pelajaran
                        <select v-model="subjectId" :disabled="subjects.length === 0" @change="changeSubject">
                            <option value="" disabled>Pilih mata pelajaran</option>
                            <option v-for="item in subjects" :key="item.id" :value="String(item.id)">{{ item.name }} ({{ item.code }})</option>
                        </select>
                    </label>
                    <label>Bulan
                        <input v-model="month" type="month" @change="changeMonth">
                    </label>
                    <div v-if="studentList.length" class="register-bulk">
                        <label>Input massal
                            <select v-model="bulkStatus">
                                <option v-for="option in STATUS_OPTIONS" :key="option.value" :value="option.value">{{ option.label }}</option>
                            </select>
                        </label>
                        <AppButton @click="applyBulkStatus">Terapkan ke semua</AppButton>
                    </div>
                </div>

                <nav v-if="sessions.length" class="register-sessions" aria-label="Riwayat pertemuan">
                    <button v-for="session in sessions" :key="session.id" type="button" :aria-current="String(session.id) === selectedSessionId ? 'true' : undefined" @click="selectSession(session)">
                        <strong>{{ formatDate(session.date) }}</strong>
                        <span>Pertemuan {{ session.meeting_number }} · {{ isSessionComplete(session) ? 'Lengkap' : `${session.attendance_count}/${session.student_count} tercatat` }}</span>
                    </button>
                </nav>

                <form v-if="selectedSession" @submit.prevent="submitAttendance">
                    <div class="register-table-wrap table-scroll" tabindex="0" role="region" aria-label="Buku absen">
                        <table class="app-table register-table">
                            <thead>
                                <tr>
                                    <th scope="col" class="col-number">No</th>
                                    <th scope="col" class="col-nis">NIS</th>
                                    <th scope="col" class="col-name">Nama siswa</th>
                                    <th scope="col" class="col-gender">L/P</th>
                                    <th v-for="session in previous_sessions" :key="session.id" scope="col" class="col-history" :title="`Pertemuan ${session.meeting_number}, ${formatDate(session.date)}`">{{ shortDate(session.date) }}</th>
                                    <th scope="col" class="col-status">Pertemuan {{ selectedSession.meeting_number }}</th>
                                    <th scope="col">Keterangan</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="(student, index) in studentList" :key="student.enrollment_id">
                                    <td class="is-code">{{ student.roll_number || index + 1 }}</td>
                                    <td class="is-code">{{ student.nis }}</td>
                                    <td class="col-name">{{ student.name }}</td>
                                    <td class="is-code">{{ student.gender }}</td>
                                    <td v-for="(status, position) in student.history" :key="previous_sessions[position]?.id" class="col-history" :class="status ? `mark-${status}` : undefined">
                                        <span aria-hidden="true" :title="statusLabel(status)">{{ statusLetter(status) }}</span><span class="sr-only">{{ statusLabel(status) }}</span>
                                    </td>
                                    <td class="col-status">
                                        <div class="status-picker" role="group" :aria-label="`Status presensi ${student.name}`">
                                            <button v-for="option in STATUS_OPTIONS" :key="option.value" type="button" class="status-button" :class="`is-${option.value}`" :aria-pressed="student.status === option.value" :aria-label="option.label" :title="option.label" @click="student.status = option.value">{{ option.letter }}</button>
                                        </div>
                                    </td>
                                    <td class="col-note">
                                        <input v-if="student.status" v-model="student.notes" type="text" maxlength="255" placeholder="Opsional" :aria-label="`Keterangan ${student.name}`">
                                        <span v-else>{{ UNRECORDED_LABEL }}</span>
                                    </td>
                                </tr>
                                <tr v-if="studentList.length === 0"><td :colspan="6 + previous_sessions.length" class="register-empty">Belum ada siswa pada kelas dan semester aktif ini.</td></tr>
                            </tbody>
                        </table>
                    </div>

                    <div class="register-cards" aria-label="Daftar presensi siswa">
                        <article v-for="student in studentList" :key="student.enrollment_id">
                            <div>
                                <strong>{{ student.name }}</strong>
                                <small>NIS {{ student.nis }} · {{ student.gender }}<template v-if="!student.status"> · {{ UNRECORDED_LABEL }}</template></small>
                            </div>
                            <div class="status-picker" role="group" :aria-label="`Status presensi ${student.name}`">
                                <button v-for="option in STATUS_OPTIONS" :key="option.value" type="button" class="status-button" :class="`is-${option.value}`" :aria-pressed="student.status === option.value" @click="student.status = option.value">{{ option.label }}</button>
                            </div>
                            <label v-if="student.status && (openNotes.has(student.enrollment_id) || student.notes || student.status !== 'present')">Keterangan<input v-model="student.notes" type="text" maxlength="255" placeholder="Opsional"></label>
                            <button v-else-if="student.status" type="button" class="note-toggle" :aria-label="`Tambah keterangan ${student.name}`" @click="openNotes.add(student.enrollment_id)">+ Keterangan</button>
                        </article>
                        <p v-if="!studentList.length" class="register-empty">Belum ada siswa pada kelas dan semester aktif ini.</p>
                    </div>

                    <div class="register-footer">
                        <div class="register-recap">
                            <p><strong>{{ recordedCount }}</strong> dari {{ studentList.length }} terisi</p>
                            <p class="recap-detail" :class="{ 'is-partial': unrecordedCount > 0 }">{{ summary.present }} hadir, {{ summary.sick }} sakit, {{ summary.permitted }} izin, {{ summary.absent }} alpa</p>
                            <p role="status" aria-live="polite" :class="{ 'is-pending': isDirty || unrecordedCount > 0 }">
                                <template v-if="unrecordedCount">Isi {{ unrecordedCount }} siswa lagi untuk menyimpan</template>
                                <template v-else-if="isDirty">Ada perubahan yang belum disimpan</template>
                                <template v-else-if="studentList.length">Semua perubahan tersimpan</template>
                            </p>
                        </div>
                        <div class="register-actions">
                            <AppButton v-if="isDirty" variant="ghost" @click="resetChanges">Reset</AppButton>
                            <AppButton v-if="unrecordedCount" :aria-label="remainingLabel" @click="markRemainingPresent"><span class="label-full">{{ remainingLabel }}</span><span class="label-short">{{ recordedCount ? 'Sisanya hadir' : 'Semua hadir' }}</span></AppButton>
                            <AppButton variant="primary" type="submit" :disabled="form.processing || !canSave">{{ form.processing ? 'Menyimpan…' : 'Simpan presensi' }}</AppButton>
                        </div>
                    </div>
                </form>
                <p v-else class="register-empty">{{ subjects.length ? 'Belum ada pertemuan untuk kelas, mata pelajaran, dan bulan ini.' : 'Kelas ini belum memiliki mata pelajaran yang ditugaskan kepada Anda.' }}</p>
            </section>

            <section v-else class="register-sheet register-empty">
                <h2>Belum ada penugasan mengajar</h2>
                <p>Anda belum memiliki kelas pada periode akademik aktif.</p>
            </section>
        </div>
    </AppLayout>
</template>
<style scoped>
.register-heading { display: flex; flex-wrap: wrap; align-items: end; justify-content: space-between; gap: 12px 24px; margin-bottom: 20px; }
.register-heading h1 { margin: 0; color: var(--ink); font-size: var(--type-2xl); font-weight: var(--weight-semibold); line-height: 1.333; }
.register-heading p { margin: 0; color: var(--ink-soft); font-size: var(--type-sm); }
.register-actions { display: flex; flex-wrap: wrap; gap: 8px; }

/* overflow: clip menjaga sudut kartu tanpa mematikan position: sticky pada baris rekap. */
.register-sheet { overflow: clip; background: var(--surface); border: 1px solid var(--line); border-radius: var(--radius-md); }
.register-filters { display: flex; flex-wrap: wrap; align-items: end; gap: 12px; padding: 12px 16px; border-bottom: 1px solid var(--line); }
.register-filters label { display: grid; gap: 4px; color: var(--ink-soft); font-size: var(--type-xs); font-weight: var(--weight-medium); }
.register-filters select, .register-filters input { min-width: 150px; height: 36px; padding: 0 10px; color: var(--ink); background-color: var(--surface); border: 1px solid var(--line-strong); border-radius: var(--radius-sm); font-size: var(--type-sm); }
.register-filters select { padding-right: 34px; }
:global(html[data-theme='dark'] .register-filters input[type='month']) { color-scheme: dark; }
.register-bulk { display: flex; align-items: end; gap: 8px; margin-left: auto; }
.register-bulk select { min-width: 100px; }

.register-sessions { display: flex; gap: 4px; padding: 0 12px; overflow-x: auto; border-bottom: 1px solid var(--line); }
.register-sessions button { display: grid; flex: none; padding: 10px 12px 8px; color: var(--ink-soft); background: none; border: 0; border-bottom: 2px solid transparent; text-align: left; cursor: pointer; }
.register-sessions button:hover { background: var(--surface-subtle); }
.register-sessions strong { font-size: var(--type-sm); font-weight: var(--weight-medium); }
.register-sessions span { font-size: var(--type-xs); font-variant-numeric: tabular-nums; }
.register-sessions [aria-current='true'] { border-color: var(--primary); }
.register-sessions [aria-current='true'] strong { color: var(--ink); font-weight: var(--weight-semibold); }

.register-table-wrap { overflow-x: auto; }
.register-table { min-width: 860px; }
.register-table td { padding-block: 3px; }
.col-number { width: 52px; }
.col-nis { width: 104px; }
.register-table th.col-name { width: 260px; }
.register-table td.col-name { color: var(--ink); }
.col-gender { width: 52px; }
.register-table .col-history { width: 64px; padding-inline: 4px; text-align: center; border-left: 1px solid var(--line); }
.register-table .col-status { width: 200px; text-align: center; border-left: 1px solid var(--line-strong); }
.register-table td.col-status { background: color-mix(in srgb, var(--primary) 5%, transparent); }
.register-table td.mark-present { color: var(--ink-faint); }
.register-table td.mark-sick { color: var(--warning); font-weight: var(--weight-bold); }
.register-table td.mark-permitted { color: var(--info); font-weight: var(--weight-bold); }
.register-table td.mark-absent { color: var(--destructive); font-weight: var(--weight-bold); }
.register-table td.col-note input[type='text'] { width: 100%; height: 32px; min-height: 32px; padding: 0 8px; color: var(--ink); background: transparent; border: 1px solid transparent; border-radius: var(--radius-sm); }
.col-note input::placeholder { color: var(--ink-faint); }
.register-table td.col-note input[type='text']:is(:hover, :focus) { background: var(--surface); border-color: var(--line-strong); }
.col-note span { padding-left: 9px; color: var(--ink-soft); }

.status-picker { display: inline-flex; gap: 4px; }
.status-button { width: 36px; height: 32px; color: var(--ink-soft); background: var(--surface); border: 1px solid var(--line-strong); border-radius: var(--radius-sm); font-size: var(--type-sm); font-weight: var(--weight-semibold); cursor: pointer; transition: background-color .15s, border-color .15s; }
.status-button:hover { border-color: var(--ink-soft); }
.status-button:focus-visible, .register-sessions button:focus-visible, .note-toggle:focus-visible, .register-sheet :is(select, input):focus-visible { outline: 2px solid var(--primary); outline-offset: 1px; }
.status-button[aria-pressed='true'] { color: var(--surface); border-color: transparent; }
.status-button.is-present[aria-pressed='true'] { background: var(--success); }
.status-button.is-sick[aria-pressed='true'] { background: var(--warning); }
.status-button.is-permitted[aria-pressed='true'] { background: var(--info); }
.status-button.is-absent[aria-pressed='true'] { background: var(--destructive); }

.register-cards, .label-short { display: none; }
.register-footer { position: sticky; bottom: 0; z-index: 3; display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 8px 20px; padding: 10px 16px; background: var(--surface); border-top: 1px solid var(--line-strong); }
.register-recap { display: flex; flex-wrap: wrap; align-items: baseline; gap: 2px 20px; color: var(--ink-soft); font-size: var(--type-sm); font-variant-numeric: tabular-nums; }
.register-recap p { margin: 0; }
.register-recap strong { color: var(--ink); font-size: var(--type-xl); font-weight: var(--weight-bold); }
.register-recap .is-pending { color: var(--warning); font-weight: var(--weight-medium); }
.register-empty { padding: 40px 24px; color: var(--ink-soft); text-align: center; }
.register-empty h2 { margin: 0 0 4px; color: var(--ink); font-size: var(--type-md); font-weight: var(--weight-semibold); }

@media (max-width: 720px) {
    .register-filters { display: grid; grid-template-columns: minmax(0, 1fr); }
    .register-filters select, .register-filters input { width: 100%; min-width: 0; height: 44px; }
    .register-bulk { margin-left: 0; }
    .register-bulk label { flex: 1 1 0; }
    .register-table-wrap { display: none; }
    .register-cards { display: block; }
    .register-cards article { position: relative; display: grid; gap: 8px; padding: 12px 16px; border-bottom: 1px solid var(--line); }
    .register-cards strong, .register-cards small { display: block; }
    .register-cards strong { color: var(--ink); font-size: var(--type-md); font-weight: var(--weight-semibold); }
    .register-cards small { color: var(--ink-soft); font-size: var(--type-xs); }
    .register-cards .status-picker { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); }
    .register-cards .status-button { width: 100%; height: 44px; }
    .register-cards label { display: grid; gap: 4px; color: var(--ink-soft); font-size: var(--type-xs); font-weight: var(--weight-medium); }
    .register-cards input { width: 100%; height: 44px; padding: 0 10px; color: var(--ink); background: var(--surface); border: 1px solid var(--line-strong); border-radius: var(--radius-sm); font-size: var(--type-md); }
    .note-toggle { position: absolute; top: 0; right: 4px; min-height: 44px; padding: 0 12px; color: var(--primary); background: none; border: 0; font-size: var(--type-xs); font-weight: var(--weight-semibold); }
    .label-full { display: none; }
    .label-short { display: inline; }
    .recap-detail.is-partial { display: none; }
    .register-footer .register-actions { flex-wrap: nowrap; width: 100%; }
    .register-footer .register-actions > * { flex: 1 1 auto; padding-inline: 8px; white-space: nowrap; }
}
@media (prefers-reduced-motion: reduce) { .status-button { transition: none; } }
</style>
