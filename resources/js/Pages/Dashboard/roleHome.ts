export interface TermNotice { state: 'ended' | 'upcoming'; date: string }
export interface Announcement { id: number; title: string; author_name?: string | null; published_at?: string | null }
export interface QueueItem<Key extends string = string> { key: Key; count: number; detail: string; url: string }

export type SetupKey = 'unassigned' | 'homeroom' | 'schedules' | 'admissions' | 'teacher_attendance';

export interface AdminOverview {
    term_notice: TermNotice | null;
    todos: QueueItem<SetupKey>[];
    logins: {
        failed: number;
        succeeded: number;
        items: Array<{ id: number; user_name: string | null; reason: string | null; ip_address: string | null; created_at: string | null }>;
    };
}

export interface ClassReadiness {
    id: number;
    name: string;
    capacity: number;
    homeroom_name: string | null;
    students: number;
    accounts: number;
    subjects: number;
    scheduled: number;
}

export interface OperatorOverview { term_notice: TermNotice | null; classes: ClassReadiness[]; todos: QueueItem<SetupKey>[] }

export interface ClassAttendance { id: number; name: string; present: number; total: number; rate: number | null }

export interface PrincipalOverview {
    period: 'term' | '30d';
    term_notice: TermNotice | null;
    summary: {
        attendance_rate: number | null;
        attendance_present: number;
        attendance_total: number;
        exams_live: number;
        students: number;
        teachers: number;
    };
    attendance_threshold: number;
    attendance_trend: Array<{ month_key: string; label: string; rate: number | null; total: number }>;
    attendance_by_class: ClassAttendance[];
    learning_by_grade: Array<{ grade: string; label: string; rate: number | null }>;
    activity: {
        admin: { active_classes: number; missing_homeroom: number };
        operator: { subjects_total: number; subjects_scheduled: number };
        teacher: { sessions_total: number; journals_completed: number };
        homeroom: { reports_total: number; reports_published: number };
        student: { tasks_total: number; tasks_submitted: number };
    };
}

export interface StudentLesson {
    id: number;
    subject_name: string | null;
    teacher_name: string | null;
    start_time: string;
    end_time: string;
    room: string | null;
}

export type WorkState = 'exam_running' | 'exam_open' | 'exam_upcoming' | 'assignment_open' | 'assignment_late' | 'assignment_revision';
export type AttendanceStatus = 'present' | 'permitted' | 'sick' | 'absent';

export interface StudentWork { key: string; state: WorkState; title: string; subject_name: string | null; deadline: string | null; url: string }

export interface StudentOverview {
    class_name: string | null;
    term_notice: TermNotice | null;
    days: Array<{ date: string; is_today: boolean; lessons: StudentLesson[] }>;
    work: StudentWork[];
    awaiting_review: number;
    attendance: { present: number; total: number; recent: Array<{ date: string; status: AttendanceStatus }> };
}

export const SETUP_LABELS: Record<SetupKey, { title: string; action: string }> = {
    unassigned: { title: 'siswa belum ada rombel', action: 'Tempatkan' },
    homeroom: { title: 'rombel tanpa wali kelas', action: 'Tetapkan' },
    schedules: { title: 'mapel belum dijadwalkan', action: 'Susun jadwal' },
    admissions: { title: 'pendaftar SPMB menunggu', action: 'Buka SPMB' },
    teacher_attendance: { title: 'guru belum tercatat absensinya', action: 'Isi absensi' },
};

export const numberText = (value: number): string => value.toLocaleString('id-ID');
export const percentText = (rate: number | null): string => (rate === null ? '—' : `${rate.toLocaleString('id-ID', { maximumFractionDigits: 1 })}%`);

/** "a", "a dan b", "a, b, dan c". */
export function joinWords(words: string[]): string {
    if (words.length < 3) return words.join(' dan ');
    return `${words.slice(0, -1).join(', ')}, dan ${words.at(-1)}`;
}

const DATE_PARTS: Intl.DateTimeFormatOptions = { timeZone: 'Asia/Jakarta' };
const atMidnight = (date: string): Date => new Date(`${date}T00:00:00+07:00`);

export const longDay = (date: string): string => new Intl.DateTimeFormat('id-ID', { ...DATE_PARTS, weekday: 'long', day: 'numeric', month: 'long' }).format(atMidnight(date)).replace(',', '');
export const shortDay = (date: string): string => new Intl.DateTimeFormat('id-ID', { ...DATE_PARTS, day: 'numeric', month: 'short' }).format(atMidnight(date));

/** "2 Januari pukul 09.11". */
export function deadlineText(value: string): string {
    const date = new Date(value);
    const day = new Intl.DateTimeFormat('id-ID', { ...DATE_PARTS, day: 'numeric', month: 'long' }).format(date);
    const time = new Intl.DateTimeFormat('id-ID', { ...DATE_PARTS, hour: '2-digit', minute: '2-digit', hour12: false }).format(date).replace(':', '.');
    return `${day} pukul ${time}`;
}

const WORK: Record<WorkState, { kind: string; deadline: string; action: string }> = {
    exam_running: { kind: 'Ujian sedang berjalan', deadline: 'selesai', action: 'Lanjutkan' },
    exam_open: { kind: 'Ujian', deadline: 'ditutup', action: 'Buka ujian' },
    exam_upcoming: { kind: 'Ujian', deadline: 'dibuka', action: 'Lihat' },
    assignment_open: { kind: 'Tugas', deadline: 'dikumpulkan paling lambat', action: 'Kerjakan' },
    assignment_late: { kind: 'Tugas terlambat', deadline: 'tenggat', action: 'Kumpulkan' },
    assignment_revision: { kind: 'Tugas perlu direvisi', deadline: 'dikumpulkan paling lambat', action: 'Revisi' },
};

export const workAction = (work: StudentWork): string => WORK[work.state].action;
export const isUrgentWork = (work: StudentWork): boolean => ['exam_running', 'assignment_late', 'assignment_revision'].includes(work.state);

export function workDetail(work: StudentWork): string {
    const { kind, deadline } = WORK[work.state];
    const label = work.subject_name ? `${kind} ${work.subject_name}` : kind;
    return work.deadline ? `${label}, ${deadline} ${deadlineText(work.deadline)}` : `${label}, tanpa tenggat`;
}

export function studentSentence(overview: StudentOverview): string {
    if (!overview.class_name) return 'Kamu belum masuk ke kelas pada semester ini.';
    const doable = overview.work.filter((work) => work.state !== 'exam_upcoming');
    const exams = doable.filter((work) => work.state.startsWith('exam')).length;
    const tasks = doable.length - exams;
    const parts = [exams ? `${exams} ujian` : '', tasks ? `${tasks} tugas` : ''].filter(Boolean);
    return `Kelas ${overview.class_name}. ${parts.length ? `Ada ${joinWords(parts)} yang bisa dikerjakan.` : 'Tidak ada tugas atau ujian yang menunggu.'}`;
}

export const isOverCapacity = (item: ClassReadiness): boolean => item.capacity > 0 && item.students > item.capacity;
export const isClassReady = (item: ClassReadiness): boolean => !isOverCapacity(item) && item.students > 0 && item.homeroom_name !== null
    && item.subjects > 0 && item.scheduled >= item.subjects;
