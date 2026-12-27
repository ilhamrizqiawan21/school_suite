export interface RequiredDocument { key: string; label: string; required: boolean }

export interface PtspService {
    id: number;
    name: string;
    category: string;
    description?: string | null;
    requirements: string[];
    required_documents: RequiredDocument[];
    estimated_duration: string;
    service_hours?: string | null;
    is_active: boolean;
}

export interface PtspRequest {
    id: number;
    ptsp_service_id: number;
    ticket_code?: string | null;
    service_snapshot: Partial<Pick<PtspService, 'name' | 'requirements' | 'required_documents' | 'estimated_duration' | 'service_hours' | 'description'>>;
    applicant_type: string;
    applicant_name: string;
    applicant_phone?: string | null;
    applicant_email?: string | null;
    applicant_organization?: string | null;
    purpose: string;
    notes?: string | null;
    attachment_document_ids: { requirement_key: string; document_id: number; original_name: string }[];
    status: string;
    revision_note?: string | null;
    updated_at?: string | null;
}

export interface PtspApplicant { applicant_type: string; full_name: string; phone?: string | null; email?: string | null; organization_name?: string | null }
