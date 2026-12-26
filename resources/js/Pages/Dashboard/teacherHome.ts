export type TeacherAttendanceStatus = 'present' | 'permitted' | 'sick' | 'absent';

export interface WeekLesson {
    key: string;
    class_name: string | null;
    subject_name: string | null;
    start_time: string;
    end_time: string;
    room: string | null;
    session_id: number | null;
    meeting_number: number | null;
    recorded: number;
    total: number;
    url: string;
}

export interface WeekDay {
    date: string;
    is_today: boolean;
    lessons: WeekLesson[];
}

export type TodoKey = 'attendance' | 'journals' | 'reviews' | 'scores' | 'conflicts';

export interface TodoItem {
    key: TodoKey;
    count: number;
    detail: string;
    url: string;
}

export interface TeacherOverview {
    date: string;
    teacher_id: number | null;
    has_teacher_profile: boolean;
    has_active_term: boolean;
    term_notice: { state: 'ended' | 'upcoming'; date: string } | null;
    can_record_attendance: boolean;
    attendance_status: TeacherAttendanceStatus | null;
    attendance_recorded_at: string | null;
    week: WeekDay[];
    todos: TodoItem[];
}

export interface HomeroomOverview {
    class_name: string;
    attendance_percentage: number | null;
    students: Array<{ id: number; roll_number: number | null; name: string; needs_attention: boolean; attention_reason: string }>;
}

export const isLessonDone = (lesson: WeekLesson): boolean => lesson.session_id !== null && lesson.recorded >= lesson.total;

export function lessonProgress(lesson: WeekLesson): string {
    if (lesson.session_id === null) return 'Pertemuan belum dibuka.';
    const meeting = lesson.meeting_number ? `Pertemuan ${lesson.meeting_number}. ` : '';
    if (lesson.total === 0) return `${meeting}Belum ada siswa di kelas ini.`;
    if (lesson.recorded === 0) return `${meeting}Presensi belum diisi.`;
    if (lesson.recorded < lesson.total) return `${meeting}Presensi baru ${lesson.recorded} dari ${lesson.total} siswa.`;
    return `${meeting}Presensi ${lesson.total} siswa lengkap.`;
}

export function lessonAction(lesson: WeekLesson): string {
    if (lesson.session_id === null) return 'Buka pertemuan';
    if (isLessonDone(lesson)) return 'Lihat presensi';
    return lesson.recorded > 0 ? 'Lanjutkan presensi' : 'Isi presensi';
}

export function weekSentence(week: WeekDay[], homeroomClass?: string): string {
    const lessons = week.flatMap((day) => day.lessons);
    const subjects = [...new Set(lessons.map((lesson) => lesson.subject_name).filter(Boolean))];
    const homeroom = homeroomClass ? `satu kelas binaan, ${homeroomClass}` : '';
    if (!lessons.length) return homeroom ? `Tidak ada jam mengajar, ${homeroom}.` : 'Tidak ada jam mengajar.';

    const teaching = subjects.length === 1 ? `${lessons.length} pertemuan ${subjects[0]}` : `${lessons.length} pertemuan`;
    return homeroom ? `${teaching} dan ${homeroom}.` : `${teaching}.`;
}
