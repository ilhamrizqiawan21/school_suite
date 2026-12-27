export interface AdmissionApplication {
    id: number;
    registration_no: string;
    name: string;
    period_name?: string | null;
    track_name?: string | null;
    status: string;
    revision_notes?: string | null;
    is_result_released: boolean;
    announcement_date?: string | null;
    re_registration_range?: string | null;
    selection_rank?: number | null;
    can_re_register: boolean;
    re_registration_submitted: boolean;
    requirements: { id: number; label: string; is_required: boolean }[];
    documents: { id: number; requirement_id: number | null; original_name: string; status: string; notes?: string | null }[];
    details: { previous_school: string; parent_name: string; parent_phone: string; address: string };
}
