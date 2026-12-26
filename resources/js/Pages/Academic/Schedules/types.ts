export interface ClassItem {
    id: number;
    name: string;
    grade_level: number;
}

export interface TeacherItem {
    id: number;
    name: string;
}

export interface SubjectItem {
    id: number;
    name: string;
    code: string;
}

export interface ScheduleItem {
    id: number;
    term_id: number;
    class_group_id: number;
    subject_id: number;
    teacher_id: number;
    day_of_week: number;
    start_time: string;
    end_time: string;
    room?: string | null;
    status: 'draft' | 'published';
    class_group: ClassItem;
    subject: SubjectItem;
    teacher: TeacherItem;
}

export type ConflictType = 'teacher' | 'class' | 'room';

export interface ScheduleConflict {
    day_of_week: number;
    types: ConflictType[];
    sessions: { id: number; class_name: string; subject_name: string }[];
}
