export interface Requirement { id: number; code: string; label: string; is_required: boolean }
export interface Criterion { id: number; code: string; label: string; weight: number; max_score: number }
export interface Track { id: number; code: string; name: string; quota: number; is_active?: boolean; requirements: Requirement[]; criteria: Criterion[] }
export interface Period { id: number; name: string; academic_year: string; level: string | null; status: string; registration_start?: string | null; registration_end?: string | null; verification_start?: string | null; verification_end?: string | null; selection_start?: string | null; selection_end?: string | null; announcement_at?: string | null; re_registration_start?: string | null; re_registration_end?: string | null; tracks: Track[] }
export interface Document { id: number; original_name: string; status: string; requirement?: Requirement }
export interface ApplicantScore { id: number; criterion_id: number; score: number | string; notes?: string | null; criterion?: Criterion }
export interface Applicant { id: number; period_id?: number | null; track_id?: number | null; registration_no: string; name: string; nisn: string | null; gender: 'L' | 'P'; birth_date: string | null; parent_name: string | null; parent_phone: string | null; previous_school: string | null; status: string; notes: string | null; created_at?: string | null; track?: Track; selection_result?: { total_score: number; rank: number | null; decision: string | null }; documents: Document[]; scores?: ApplicantScore[]; re_registration?: { status: string; student_id: number | null } }
export interface CommitteeMember { id: number; name: string; email: string; assigned_at: string }
export interface Teacher { id: number; name: string; email: string }
export interface StatusOption { value: string; label: string }

export interface AdmissionsProps {
    section: string;
    periods: Period[];
    selected_period_id: number | null;
    tracks: Track[];
    applicants: Applicant[];
    committee: CommitteeMember[];
    available_teachers: Teacher[];
    can_manage_committee: boolean;
    can_manage_applicants: boolean;
    statuses: StatusOption[];
    summary: { periods: number; applicants: number; accepted: number; re_registered: number };
}

const phaseActions: Record<string, { path: string; label: string; deadline?: keyof Period }> = {
    draft: { path: '/spmb/pengaturan', label: 'Periksa kesiapan' },
    registration_open: { path: '/spmb/pendaftar', label: 'Buka daftar pendaftar', deadline: 'registration_end' },
    verification: { path: '/spmb/berkas', label: 'Periksa berkas', deadline: 'verification_end' },
    selection: { path: '/spmb/seleksi', label: 'Lanjutkan seleksi', deadline: 'selection_end' },
    announcement: { path: '/spmb/pengumuman', label: 'Buka pengumuman', deadline: 'announcement_at' },
    re_registration: { path: '/spmb/daftar-ulang', label: 'Periksa daftar ulang', deadline: 're_registration_end' },
};

export function phaseAction(period: Period) {
    const action = phaseActions[period.status] ?? { path: '/spmb/laporan', label: 'Lihat laporan' };
    const value = action.deadline ? period[action.deadline] : null;
    return { ...action, date: typeof value === 'string' ? value : null };
}

const jakartaDate = new Intl.DateTimeFormat('en-CA', { timeZone: 'Asia/Jakarta', dateStyle: 'short' });
const dayMs = 86_400_000;

export function phaseDeadlineText(date: string | null, now = new Date()) {
    if (!date) return 'Jadwal tahap belum diatur';
    const deadline = Date.parse(date);
    if (!Number.isFinite(deadline)) return 'Jadwal tahap belum diatur';

    const days = Math.round((deadline - Date.parse(jakartaDate.format(now))) / dayMs);
    if (days < 0) return 'Tanggal tahap telah lewat';
    if (days === 0) return 'Sesuai jadwal hari ini';
    return `${days} hari lagi`;
}

export function isAccepted(applicant: Pick<Applicant, 'status'>) {
    return applicant.status === 'accepted' || applicant.status === 're_registered';
}

type ApplicantDocuments = Pick<Applicant, 'documents'>;
type RankedApplicant = Pick<Applicant, 'id' | 'track_id' | 'selection_result'>;

export function requiredDocumentIssues(applicant: ApplicantDocuments, requirements: Requirement[]) {
    const byRequirement = new Map<number, Document[]>();
    for (const document of applicant.documents) {
        const id = document.requirement?.id;
        if (id === undefined) continue;
        const items = byRequirement.get(id) ?? [];
        items.push(document);
        byRequirement.set(id, items);
    }
    return requirements.filter((requirement) => requirement.is_required).flatMap((requirement) => {
        const documents = byRequirement.get(requirement.id) ?? [];
        if (documents.some((document) => document.status === 'valid')) return [];
        if (!documents.length) return [`${requirement.label} belum diunggah`];
        if (documents.some((document) => document.status === 'pending')) return [];
        return [`${requirement.label} perlu perbaikan`];
    });
}

export function ranksByTrack(applicants: RankedApplicant[]) {
    const ranked = applicants
        .filter((applicant) => applicant.track_id != null && applicant.selection_result?.rank != null)
        .sort((left, right) => (left.selection_result?.rank ?? 0) - (right.selection_result?.rank ?? 0));
    const trackSizes = new Map<number, number>();
    const ranks = new Map<number, number>();
    for (const applicant of ranked) {
        if (applicant.track_id == null) continue;
        const rank = (trackSizes.get(applicant.track_id) ?? 0) + 1;
        trackSizes.set(applicant.track_id, rank);
        ranks.set(applicant.id, rank);
    }
    return ranks;
}
