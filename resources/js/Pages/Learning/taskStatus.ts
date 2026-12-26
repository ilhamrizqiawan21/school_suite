export function studentTaskStatus(dueAt?: string | null, submission?: { review_status?: string | null; status?: string | null } | null) {
    if (submission?.review_status === 'needs_revision') {
        return { status: 'needs_revision', label: 'Perlu diperbaiki', tone: 'danger' };
    }
    if (submission?.review_status === 'approved' || submission?.status === 'graded') {
        return { status: 'completed', label: 'Dinilai', tone: 'success' };
    }
    if (submission) {
        return { status: 'submitted', label: 'Sudah dikumpulkan', tone: 'success' };
    }
    if (dueAt && new Date(dueAt).getTime() < Date.now()) {
        return { status: 'overdue', label: 'Terlambat', tone: 'danger' };
    }
    return { status: 'pending', label: 'Belum dikumpulkan', tone: 'warning' };
}
