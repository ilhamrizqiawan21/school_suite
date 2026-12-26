export interface ProgressRow {
    row_key: string;
    enrollment_id: number;
    class_group_id?: number;
    subject_id: number;
    nis: string;
    student_name: string;
    class_name: string;
    subject_name: string;
    materials_read: number;
    materials_total: number;
    assignments_submitted: number;
    assignments_total: number;
    late_count: number;
    revision_count: number;
    graded_count: number;
    average_score: number | null;
    completion_percentage?: number;
    is_complete?: boolean;
    needs_attention?: boolean;
}

export interface StudentProgressGroup {
    enrollment_id: number;
    nis: string;
    student_name: string;
    class_name: string;
    class_group_id: number;
    subjects_count: number;
    materials_read: number;
    materials_total: number;
    assignments_submitted: number;
    assignments_total: number;
    late_count: number;
    revision_count: number;
    completion_percentage: number;
    average_score: number | null;
    needs_attention: boolean;
    subjects: ProgressRow[];
}
