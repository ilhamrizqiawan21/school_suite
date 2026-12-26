import { router, useForm } from '@inertiajs/vue3';
import { computed, inject, provide, ref, watch, type InjectionKey } from 'vue';
import { useConfirmedDialogClose } from '@/composables/useUnsavedDialog';
import { isAccepted, ranksByTrack, requiredDocumentIssues } from './admissions';
import type { AdmissionsProps, Applicant, CommitteeMember, Criterion, Document, Period } from './admissions';

const admissionsKey: InjectionKey<ReturnType<typeof createAdmissionsState>> = Symbol('admissions');

export function provideAdmissions(props: AdmissionsProps) {
    const state = createAdmissionsState(props);
    provide(admissionsKey, state);
    return state;
}

export function useAdmissions() {
    const state = inject(admissionsKey);
    if (!state) throw new Error('Konteks SPMB tidak tersedia.');
    return state;
}

function createAdmissionsState(props: AdmissionsProps) {
    const selectedPeriod = computed(() => props.periods.find((period) => period.id === props.selected_period_id) ?? null);
    const workspaceMode = computed<'overview' | 'intake' | 'decision' | 'settings'>(() => {
        if (props.section === 'dashboard' || props.section === 'reports') return 'overview';
        if (props.section === 'applicants' || props.section === 'documents') return 'intake';
        if (props.section === 'selection' || props.section === 'announcement' || props.section === 're-registration') return 'decision';
        return 'settings';
    });
    const activeOverviewTab = ref<'summary' | 'reports'>(props.section === 'reports' ? 'reports' : 'summary');
    const activeIntakeTab = ref<'all' | 'documents'>(props.section === 'documents' ? 'documents' : 'all');
    const activeDecisionTab = ref<'selection' | 'announcement' | 're-registration'>(
        props.section === 'announcement' ? 'announcement' : (props.section === 're-registration' ? 're-registration' : 'selection'),
    );
    const activeSettingsTab = ref<'periods' | 'tracks' | 'committee'>(
        props.section === 'tracks' ? 'tracks' : (props.section === 'committee' ? 'committee' : 'periods'),
    );
    const selectedApplicantId = ref<number | null>(null);
    const selectedApplicant = computed(() => props.applicants.find((applicant) => applicant.id === selectedApplicantId.value) ?? null);
    function openApplicantDrawer(applicant: Applicant) {
        selectedApplicantId.value = applicant.id;
    }
    function closeApplicantDrawer() {
        selectedApplicantId.value = null;
    }

    watch(() => props.section, (nextSection) => {
        if (nextSection === 'reports') activeOverviewTab.value = 'reports';
        else if (nextSection === 'dashboard') activeOverviewTab.value = 'summary';
        else if (nextSection === 'documents') activeIntakeTab.value = 'documents';
        else if (nextSection === 'applicants') activeIntakeTab.value = 'all';
        else if (nextSection === 'announcement') activeDecisionTab.value = 'announcement';
        else if (nextSection === 're-registration') activeDecisionTab.value = 're-registration';
        else if (nextSection === 'selection') activeDecisionTab.value = 'selection';
        else if (nextSection === 'tracks') activeSettingsTab.value = 'tracks';
        else if (nextSection === 'committee') activeSettingsTab.value = 'committee';
        else if (nextSection === 'periods' || nextSection === 'settings') activeSettingsTab.value = 'periods';
    });

    const activeTracks = computed(() => props.tracks.filter((track) => track.is_active !== false));
    const periodReadiness = computed(() => {
        const tracks = activeTracks.value;
        const hasQuota = tracks.length > 0 && tracks.every((track) => track.quota >= 1);
        const missingRequirements = tracks.filter((track) => !track.requirements.length);
        const missingCriteria = tracks.filter((track) => !track.criteria.length);
        return { hasQuota, missingRequirements, missingCriteria, canOpen: hasQuota && !missingRequirements.length && !missingCriteria.length };
    });
    const readinessTasks = computed(() => {
        const { hasQuota, missingRequirements, missingCriteria } = periodReadiness.value;
        const tasks: { label: string; hint: string; tab: 'periods' | 'tracks' | 'committee' }[] = [];
        if (!selectedPeriod.value?.registration_start || !selectedPeriod.value.registration_end) {
            tasks.push({ label: 'Jadwal pendaftaran', hint: 'Lengkapi tanggal mulai dan selesai', tab: 'periods' });
        }
        if (!hasQuota) tasks.push({ label: 'Jalur & kuota', hint: 'Siapkan jalur aktif dengan kuota minimal satu', tab: 'tracks' });
        if (missingRequirements.length) tasks.push({ label: 'Syarat berkas', hint: missingRequirements.map((track) => track.name).join(', '), tab: 'tracks' });
        if (missingCriteria.length) tasks.push({ label: 'Kriteria seleksi', hint: missingCriteria.map((track) => track.name).join(', '), tab: 'tracks' });
        if (!props.committee.length) tasks.push({ label: 'Tim panitia', hint: 'Tugaskan anggota panitia', tab: 'committee' });
        return tasks;
    });

    const sectionTitle = computed(() => ({
        dashboard: 'Dashboard & Laporan',
        reports: 'Dashboard & Laporan',
        applicants: 'Pendaftar & Verifikasi',
        documents: 'Pendaftar & Verifikasi',
        selection: 'Seleksi & Daftar Ulang',
        announcement: 'Seleksi & Daftar Ulang',
        're-registration': 'Seleksi & Daftar Ulang',
        settings: 'Pengaturan',
        periods: 'Pengaturan',
        tracks: 'Pengaturan',
        committee: 'Pengaturan',
    } as Record<string, string>)[props.section] ?? 'SPMB');
    const overviewApplicants = computed(() => props.applicants);
    const periodStatusLabels: Record<string, string> = {
        draft: 'Persiapan', registration_open: 'Pendaftaran dibuka', verification: 'Verifikasi berkas',
        selection: 'Seleksi', announcement: 'Pengumuman', re_registration: 'Daftar ulang',
        completed: 'Selesai', archived: 'Diarsipkan',
    };
    const phaseSteps = [
        { status: 'draft', label: 'Persiapan' }, { status: 'registration_open', label: 'Pendaftaran' },
        { status: 'verification', label: 'Verifikasi' }, { status: 'selection', label: 'Seleksi' },
        { status: 'announcement', label: 'Pengumuman' }, { status: 're_registration', label: 'Daftar ulang' },
    ];
    const currentPhaseIndex = computed(() => {
        const status = selectedPeriod.value?.status;
        if (status === 'completed') return phaseSteps.length;
        if (status === 'archived') return -1;
        return phaseSteps.findIndex((step) => step.status === status);
    });
    const overviewCounts = computed(() => {
        const applicants = overviewApplicants.value;
        return {
            applicants: applicants.length,
            accepted: applicants.filter(isAccepted).length,
            waitlisted: applicants.filter((applicant) => applicant.status === 'waitlisted').length,
            reRegistered: applicants.filter((applicant) => applicant.status === 're_registered').length,
            documents: applicants.filter((applicant) => applicant.status === 'registered' || applicant.status === 'needs_revision').length,
            decisions: applicants.filter((applicant) => applicant.status === 'selection_review').length,
            reRegistration: applicants.filter((applicant) => applicant.status === 'accepted' && applicant.re_registration?.status !== 'confirmed').length,
        };
    });
    const trackOverview = computed(() => (selectedPeriod.value?.tracks ?? []).map((track) => {
        const trackApplicants = overviewApplicants.value.filter((applicant) => applicant.track?.id === track.id);
        const accepted = trackApplicants.filter(isAccepted).length;
        return { ...track, applicants: trackApplicants.length, accepted, fillRate: track.quota > 0 ? Math.min(100, Math.round((accepted / track.quota) * 100)) : 0 };
    }));
    const statusReport = computed(() => props.statuses.map((status) => ({
        ...status,
        label: status.value === 'accepted' ? 'Diterima, belum daftar ulang' : status.label,
        count: props.applicants.filter((applicant) => applicant.status === status.value).length,
    })));
    const applicantSearch = ref('');
    const applicantStatusFilter = ref('');
    const applicantTrackFilter = ref('');
    const documentIssues = computed(() => {
        const requirements = new Map(props.tracks.map((track) => [track.id, track.requirements]));
        return new Map(props.applicants.map((applicant) => [
            applicant.id,
            requiredDocumentIssues(applicant, requirements.get(applicant.track_id ?? -1) ?? []),
        ]));
    });
    const filteredApplicants = computed(() => {
        const search = applicantSearch.value.trim().toLowerCase();

        return props.applicants.filter((applicant) => {
            const searchable = [applicant.registration_no, applicant.name, applicant.nisn, applicant.parent_name, applicant.previous_school]
                .filter(Boolean)
                .join(' ')
                .toLowerCase();
            const matchesSearch = !search || searchable.includes(search);
            const matchesStatus = !applicantStatusFilter.value || applicant.status === applicantStatusFilter.value;
            const matchesTrack = !applicantTrackFilter.value || String(applicant.track?.id ?? '') === applicantTrackFilter.value;

            return matchesSearch && matchesStatus && matchesTrack;
        });
    });
    const hasApplicantFilters = computed(() => Boolean(applicantSearch.value || applicantStatusFilter.value || applicantTrackFilter.value));
    function resetApplicantFilters() {
        applicantSearch.value = '';
        applicantStatusFilter.value = '';
        applicantTrackFilter.value = '';
    }
    const totalQuota = computed(() => props.tracks.reduce((total, track) => total + track.quota, 0));
    const periodStatusLabel = computed(() => selectedPeriod.value ? (periodStatusLabels[selectedPeriod.value.status] ?? selectedPeriod.value.status) : 'Belum ada periode');
    const workflowStatusLabels: Record<string, string> = {
        pending: 'Menunggu verifikasi', valid: 'Valid', needs_revision: 'Perlu perbaikan', confirmed: 'Selesai',
        accepted: 'Diterima', waitlisted: 'Cadangan', rejected: 'Tidak diterima',
    };
    const applicantStatusLabel = (value: string) => props.statuses.find((status) => status.value === value)?.label ?? workflowStatusLabels[value] ?? value;
    const documentStatusLabel = (value: string) => workflowStatusLabels[value] ?? value;
    const documentSearch = ref('');
    const documentStatusFilter = ref('');
    const documentSummary = computed(() => {
        const documents = props.applicants.flatMap((applicant) => applicant.documents);

        return {
            applicants: props.applicants.length,
            total: documents.length,
            valid: documents.filter((document) => document.status === 'valid').length,
            pending: documents.filter((document) => document.status === 'pending').length,
            needsRevision: documents.filter((document) => document.status === 'needs_revision').length,
        };
    });
    const filteredDocumentApplicants = computed(() => {
        const search = documentSearch.value.trim().toLowerCase();

        return props.applicants.filter((applicant) => {
            const searchable = [applicant.registration_no, applicant.name, applicant.nisn, applicant.previous_school]
                .filter(Boolean)
                .join(' ')
                .toLowerCase();
            const matchesSearch = !search || searchable.includes(search);
            const matchesStatus = !documentStatusFilter.value || applicant.documents.some((document) => document.status === documentStatusFilter.value);

            return matchesSearch && matchesStatus;
        });
    });
    const hasDocumentFilters = computed(() => Boolean(documentSearch.value || documentStatusFilter.value));
    const applicantDocumentSummary = (applicant: Applicant) => {
        const documents = applicant.documents;
        if (!documents.length) return { label: 'Belum ada berkas', status: 'empty', className: 'document-summary-empty' };
        if (documents.some((document) => document.status === 'needs_revision')) return { label: 'Perlu perbaikan', status: 'needs_revision', className: 'document-summary-revision' };
        if (documents.every((document) => document.status === 'valid')) return { label: 'Lengkap & valid', status: 'complete', className: 'document-summary-valid' };
        return { label: 'Menunggu verifikasi', status: 'pending', className: 'document-summary-pending' };
    };
    function resetDocumentFilters() {
        documentSearch.value = '';
        documentStatusFilter.value = '';
    }
    const trackRanks = computed(() => ranksByTrack(props.applicants));
    const selectionSearch = ref('');
    const selectionTrackFilter = ref('');
    const selectionDecisionFilter = ref('');
    const selectionSummary = computed(() => ({
        applicants: props.applicants.length,
        ranked: props.applicants.filter((applicant) => applicant.selection_result?.rank !== null && applicant.selection_result?.rank !== undefined).length,
        evaluated: props.applicants.filter((applicant) => (applicant.selection_result?.total_score ?? 0) > 0).length,
        decided: props.applicants.filter((applicant) => Boolean(applicant.selection_result?.decision)).length,
    }));
    const filteredSelectionApplicants = computed(() => {
        const search = selectionSearch.value.trim().toLowerCase();

        return props.applicants
            .filter((applicant) => {
                const searchable = [applicant.registration_no, applicant.name, applicant.nisn, applicant.previous_school]
                    .filter(Boolean)
                    .join(' ')
                    .toLowerCase();
                const decision = applicant.selection_result?.decision ?? 'pending';

                return (!search || searchable.includes(search))
                    && (!selectionTrackFilter.value || String(applicant.track?.id ?? '') === selectionTrackFilter.value)
                    && (!selectionDecisionFilter.value || decision === selectionDecisionFilter.value);
            })
            .sort((first, second) => {
                const byTrack = (first.track_id ?? Number.MAX_SAFE_INTEGER) - (second.track_id ?? Number.MAX_SAFE_INTEGER);
                return byTrack || (trackRanks.value.get(first.id) ?? Number.MAX_SAFE_INTEGER) - (trackRanks.value.get(second.id) ?? Number.MAX_SAFE_INTEGER);
            });
    });
    const hasSelectionFilters = computed(() => Boolean(selectionSearch.value || selectionTrackFilter.value || selectionDecisionFilter.value));
    const selectionDecisionLabel = (value?: string | null) => value ? (workflowStatusLabels[value] ?? value) : 'Belum diputuskan';
    function resetSelectionFilters() {
        selectionSearch.value = '';
        selectionTrackFilter.value = '';
        selectionDecisionFilter.value = '';
    }
    const announcementSearch = ref('');
    const announcementTrackFilter = ref('');
    const announcementDecisionFilter = ref('');
    const announcementSummary = computed(() => ({
        accepted: props.applicants.filter((applicant) => applicant.selection_result?.decision === 'accepted').length,
        waitlisted: props.applicants.filter((applicant) => applicant.selection_result?.decision === 'waitlisted').length,
        rejected: props.applicants.filter((applicant) => applicant.selection_result?.decision === 'rejected').length,
        pending: props.applicants.filter((applicant) => !applicant.selection_result?.decision).length,
    }));
    const filteredAnnouncementApplicants = computed(() => {
        const search = announcementSearch.value.trim().toLowerCase();

        return props.applicants
            .filter((applicant) => {
                const searchable = [applicant.registration_no, applicant.name, applicant.nisn, applicant.previous_school]
                    .filter(Boolean)
                    .join(' ')
                    .toLowerCase();
                const decision = applicant.selection_result?.decision ?? 'pending';

                return (!search || searchable.includes(search))
                    && (!announcementTrackFilter.value || String(applicant.track?.id ?? '') === announcementTrackFilter.value)
                    && (!announcementDecisionFilter.value || decision === announcementDecisionFilter.value);
            })
            .sort((first, second) => (first.selection_result?.rank ?? Number.MAX_SAFE_INTEGER) - (second.selection_result?.rank ?? Number.MAX_SAFE_INTEGER));
    });
    const hasAnnouncementFilters = computed(() => Boolean(announcementSearch.value || announcementTrackFilter.value || announcementDecisionFilter.value));
    function resetAnnouncementFilters() {
        announcementSearch.value = '';
        announcementTrackFilter.value = '';
        announcementDecisionFilter.value = '';
    }
    const reRegistrationSearch = ref('');
    const reRegistrationStatusFilter = ref('');
    const reRegistrationApplicants = computed(() => props.applicants.filter(isAccepted));
    const reRegistrationStatusKey = (applicant: Applicant) => applicant.status === 're_registered' || Boolean(applicant.re_registration?.student_id) || applicant.re_registration?.status === 'confirmed' ? 'completed' : 'pending';
    const reRegistrationStatusLabel = (applicant: Applicant) => reRegistrationStatusKey(applicant) === 'completed' ? 'Selesai' : 'Menunggu konfirmasi';
    const reRegistrationSummary = computed(() => ({
        total: reRegistrationApplicants.value.length,
        completed: reRegistrationApplicants.value.filter((applicant) => reRegistrationStatusKey(applicant) === 'completed').length,
        pending: reRegistrationApplicants.value.filter((applicant) => reRegistrationStatusKey(applicant) === 'pending').length,
    }));
    const filteredReRegistrationApplicants = computed(() => {
        const search = reRegistrationSearch.value.trim().toLowerCase();

        return reRegistrationApplicants.value.filter((applicant) => {
            const searchable = [applicant.registration_no, applicant.name, applicant.nisn, applicant.parent_name, applicant.previous_school]
                .filter(Boolean)
                .join(' ')
                .toLowerCase();

            return (!search || searchable.includes(search))
                && (!reRegistrationStatusFilter.value || reRegistrationStatusKey(applicant) === reRegistrationStatusFilter.value);
        });
    });
    const hasReRegistrationFilters = computed(() => Boolean(reRegistrationSearch.value || reRegistrationStatusFilter.value));
    function resetReRegistrationFilters() {
        reRegistrationSearch.value = '';
        reRegistrationStatusFilter.value = '';
    }
    const decisionPageSize = ref(25);
    const selectionPage = ref(1);
    const announcementPage = ref(1);
    const reRegistrationPage = ref(1);
    const totalPagesFor = (total: number) => Math.max(1, Math.ceil(total / decisionPageSize.value));
    const paginateList = <T,>(items: T[], page: number) => {
        const safePage = Math.min(Math.max(1, page), totalPagesFor(items.length));
        const start = (safePage - 1) * decisionPageSize.value;
        return items.slice(start, start + decisionPageSize.value);
    };
    const selectionGroups = computed(() => {
        const groups = new Map<number | null, { id: number | null; name: string; quota: number; applicants: Applicant[] }>();
        for (const applicant of paginateList(filteredSelectionApplicants.value, selectionPage.value)) {
            const id = applicant.track_id ?? null;
            const group = groups.get(id) ?? { id, name: applicant.track?.name ?? 'Tanpa jalur', quota: applicant.track?.quota ?? 0, applicants: [] };
            group.applicants.push(applicant);
            groups.set(id, group);
        }
        return [...groups.values()];
    });
    const paginatedAnnouncementApplicants = computed(() => paginateList(filteredAnnouncementApplicants.value, announcementPage.value));
    const paginatedReRegistrationApplicants = computed(() => paginateList(filteredReRegistrationApplicants.value, reRegistrationPage.value));
    watch([selectionSearch, selectionTrackFilter, selectionDecisionFilter, decisionPageSize], () => { selectionPage.value = 1; });
    watch([announcementSearch, announcementTrackFilter, announcementDecisionFilter, decisionPageSize], () => { announcementPage.value = 1; });
    watch([reRegistrationSearch, reRegistrationStatusFilter, decisionPageSize], () => { reRegistrationPage.value = 1; });
    const memberInitials = (name: string) => name.split(/\s+/).filter(Boolean).slice(0, 2).map((part) => part[0]).join('').toUpperCase();
    function periodHref(path: string) {
        return props.selected_period_id ? `${path}?period_id=${props.selected_period_id}` : path;
    }
    function periodSectionPath() {
        const sections: Record<string, string> = {
            settings: 'pengaturan', periods: 'periode', tracks: 'jalur', committee: 'panitia', applicants: 'pendaftar',
            documents: 'berkas', selection: 'seleksi', announcement: 'pengumuman',
            're-registration': 'daftar-ulang', reports: 'laporan',
        };

        return sections[props.section] ? `/spmb/${sections[props.section]}` : '/spmb';
    }
    function changePeriod(event: Event) {
        const periodId = (event.target as HTMLSelectElement).value;
        router.get(periodSectionPath(), periodId ? { period_id: periodId } : {}, { preserveState: true, preserveScroll: true });
    }

    const periodForm = useForm({ name: '', academic_year: '', level: '', registration_start: '', registration_end: '', verification_start: '', verification_end: '', selection_start: '', selection_end: '', announcement_at: '', re_registration_start: '', re_registration_end: '', guideline_file: null as File | null });
    const minPeriodDate = (...dates: Array<string | null | undefined>): string | undefined => {
        const filled = dates.filter((d): d is string => Boolean(d));
        return filled.length ? filled[filled.length - 1] : undefined;
    };
    const trackForm = useForm({ period_id: props.selected_period_id ? String(props.selected_period_id) : '', code: '', name: '', quota: 1 });
    const requirementForm = useForm({ track_id: '', code: '', label: '', is_required: true });
    const criterionForm = useForm({ track_id: '', code: '', label: '', weight: 1, max_score: 100 });
    const showPeriodForm = ref(false);
    const showTrackForm = ref(false);
    const selectedTrackId = ref<number | null>(props.tracks[0]?.id ?? null);
    const selectedTrack = computed(() => props.tracks.find((track) => track.id === selectedTrackId.value) ?? props.tracks[0] ?? null);
    watch(selectedTrack, (track) => {
        const id = track ? String(track.id) : '';
        // Nilai awal bukan masukan pengguna: samakan default agar form tidak dianggap berubah.
        requirementForm.defaults({ track_id: id });
        requirementForm.track_id = id;
        criterionForm.defaults({ track_id: id });
        criterionForm.track_id = id;
    }, { immediate: true });
    const applicantForm = useForm({ period_id: props.selected_period_id ? String(props.selected_period_id) : '', track_id: '', name: '', nisn: '', gender: 'L' as 'L' | 'P', birth_date: '', parent_name: '', parent_phone: '', previous_school: '', notes: '' });
    const applicantTracks = computed(() => props.periods.find((period) => String(period.id) === applicantForm.period_id)?.tracks ?? []);
    function changeApplicantPeriod(event: Event) {
        applicantForm.period_id = (event.target as HTMLSelectElement).value;
        applicantForm.track_id = '';
    }
    const editingApplicant = ref<Applicant | null>(null);
    const editApplicantForm = useForm({
        period_id: '',
        track_id: '',
        name: '',
        nisn: '',
        gender: 'L' as 'L' | 'P',
        birth_date: '',
        parent_name: '',
        parent_phone: '',
        previous_school: '',
        status: 'registered',
        notes: '',
    });
    const editApplicantTracks = computed(() => props.periods.find((period) => String(period.id) === editApplicantForm.period_id)?.tracks ?? []);
    function changeEditApplicantPeriod(event: Event) {
        editApplicantForm.period_id = (event.target as HTMLSelectElement).value;
        editApplicantForm.track_id = '';
    }
    function openEditApplicantModal(applicant: Applicant) {
        editingApplicant.value = applicant;
        editApplicantForm.period_id = applicant.period_id ? String(applicant.period_id) : (props.selected_period_id ? String(props.selected_period_id) : '');
        editApplicantForm.track_id = applicant.track_id ? String(applicant.track_id) : (applicant.track?.id ? String(applicant.track.id) : '');
        editApplicantForm.name = applicant.name;
        editApplicantForm.nisn = applicant.nisn ?? '';
        editApplicantForm.gender = applicant.gender;
        editApplicantForm.birth_date = applicant.birth_date ? applicant.birth_date.slice(0, 10) : '';
        editApplicantForm.parent_name = applicant.parent_name ?? '';
        editApplicantForm.parent_phone = applicant.parent_phone ?? '';
        editApplicantForm.previous_school = applicant.previous_school ?? '';
        editApplicantForm.status = applicant.status;
        editApplicantForm.notes = applicant.notes ?? '';
        editApplicantForm.defaults();
        editApplicantForm.clearErrors();
    }
    function closeEditApplicantModal() {
        editingApplicant.value = null;
    }
    function submitEditApplicant() {
        if (!editingApplicant.value) return;
        editApplicantForm.put(`/spmb/pendaftar/${editingApplicant.value.id}`, {
            preserveScroll: true,
            onSuccess: () => {
                editingApplicant.value = null;
            },
        });
    }
    const confirmDialog = ref<{ title: string; message: string; onConfirm: () => void } | null>(null);
    const canDeleteApplicant = (applicant: Applicant) => applicant.status !== 're_registered' && applicant.re_registration?.status !== 'confirmed';
    function deleteApplicant(applicant: Applicant) {
        if (!canDeleteApplicant(applicant)) return;
        confirmDialog.value = {
            title: 'Hapus Data Pendaftar',
            message: `Hapus data pendaftar ${applicant.name} (${applicant.registration_no}) beserta berkasnya?`,
            onConfirm: () => {
                router.delete(`/spmb/pendaftar/${applicant.id}`, {
                    preserveScroll: true,
                    onSuccess: () => {
                        if (selectedApplicantId.value === applicant.id) {
                            selectedApplicantId.value = null;
                        }
                        confirmDialog.value = null;
                    },
                });
            },
        };
    }
    const committeeForm = useForm({ user_id: '' });
    const documentForms: Record<number, ReturnType<typeof useForm>> = {};
    const scoreForms: Record<string, ReturnType<typeof useForm>> = {};
    const decisionForms: Record<number, ReturnType<typeof useForm>> = {};
    const reRegistrationForms: Record<number, ReturnType<typeof useForm>> = {};

    function documentForm(applicant: Applicant) { return documentForms[applicant.id] ??= useForm({ requirement_id: '', file: null as File | null }); }
    function scoreForm(applicant: Applicant, criterion: Criterion) {
        const key = `${applicant.id}-${criterion.id}`;
        const existing = applicant.scores?.find((item) => Number(item.criterion_id) === Number(criterion.id));
        return scoreForms[key] ??= useForm({ criterion_id: String(criterion.id), score: existing ? String(existing.score) : '', notes: existing?.notes ?? '' });
    }
    function decisionForm(applicant: Applicant) { return decisionForms[applicant.id] ??= useForm({ decision: applicant.selection_result?.decision ?? 'accepted', override_reason: '' }); }
    function reRegistrationForm(applicant: Applicant) { return reRegistrationForms[applicant.id] ??= useForm({ nis: '' }); }
    function suggestNis(applicant: Applicant) {
        const yearPrefix = (selectedPeriod.value?.academic_year ?? String(new Date().getFullYear())).slice(0, 4).replace(/\D/g, '') || String(new Date().getFullYear());
        const rankOrId = applicant.selection_result?.rank ?? applicant.id;
        reRegistrationForm(applicant).nis = `${yearPrefix}${String(rankOrId).padStart(4, '0')}`;
    }
    function applySuggestedDecision(applicant: Applicant) {
        const quota = applicant.track?.quota ?? 0;
        const rank = trackRanks.value.get(applicant.id) ?? null;
        const form = decisionForm(applicant);
        if (rank !== null && quota > 0) {
            form.decision = rank <= quota ? 'accepted' : 'waitlisted';
            if (!form.override_reason) {
                form.override_reason = rank <= quota ? `Masuk kuota jalur (${rank}/${quota}).` : `Melebihi kuota jalur (${rank}/${quota}).`;
            }
        }
    }
    function addPeriod() { periodForm.post('/spmb/periode', { forceFormData: true, preserveScroll: true, onSuccess: () => { periodForm.reset(); showPeriodForm.value = false; } }); }
    function addTrack() { trackForm.post('/spmb/jalur', { preserveScroll: true, onSuccess: () => trackForm.reset('code', 'name') }); }
    function addRequirement() { requirementForm.post('/spmb/persyaratan', { preserveScroll: true, onSuccess: () => requirementForm.reset('code', 'label') }); }
    function addCriterion() { criterionForm.post('/spmb/kriteria', { preserveScroll: true, onSuccess: () => criterionForm.reset('code', 'label') }); }
    function addApplicant() { applicantForm.post('/spmb/pendaftar', { preserveScroll: true, onSuccess: () => { applicantForm.reset('name', 'nisn', 'birth_date', 'parent_name', 'parent_phone', 'previous_school', 'notes'); showApplicantEditor.value = false; } }); }
    function assignTeacher() { committeeForm.post('/spmb/panitia', { preserveScroll: true, onSuccess: () => committeeForm.reset() }); }
    function openPeriod(period: Period) { router.post(`/spmb/periode/${period.id}/status`, { status: 'registration_open' }, { preserveScroll: true }); }
    function rankPeriod() { if (props.selected_period_id) router.post(`/spmb/periode/${props.selected_period_id}/ranking`, {}, { preserveScroll: true }); }
    function uploadDocument(applicant: Applicant) { const form = documentForm(applicant); form.post(`/spmb/pendaftar/${applicant.id}/berkas`, { forceFormData: true, preserveScroll: true, onSuccess: () => form.reset() }); }
    function verifyDocument(document: Document, status: string) { router.put(`/spmb/berkas/${document.id}/verifikasi`, { status, notes: '' }, { preserveScroll: true }); }
    function saveScore(applicant: Applicant, criterion: Criterion) { scoreForm(applicant, criterion).post(`/spmb/pendaftar/${applicant.id}/nilai`, { preserveScroll: true }); }
    function finalizeApplicant(applicant: Applicant) { decisionForm(applicant).put(`/spmb/pendaftar/${applicant.id}/keputusan`, { preserveScroll: true }); }
    function confirmReRegistration(applicant: Applicant) { reRegistrationForm(applicant).post(`/spmb/pendaftar/${applicant.id}/daftar-ulang`, { preserveScroll: true }); }
    function updateApplicant(applicant: Applicant, event: Event) { const data = new FormData(event.target as HTMLFormElement); router.put(`/spmb/pendaftar/${applicant.id}`, { status: String(data.get('status')), notes: String(data.get('notes') ?? '') }, { preserveScroll: true }); }
    function removeMember(member: CommitteeMember) {
        confirmDialog.value = {
            title: 'Cabut Penugasan Panitia',
            message: `Cabut penugasan ${member.name} dari panitia SPMB?`,
            onConfirm: () => {
                router.delete(`/spmb/panitia/${member.id}`, {
                    preserveScroll: true,
                    onSuccess: () => {
                        confirmDialog.value = null;
                    },
                });
            },
        };
    }
    const requestApplicantEditClose = useConfirmedDialogClose(editApplicantForm, closeEditApplicantModal);
    const requestPeriodClose = useConfirmedDialogClose(periodForm, () => { showPeriodForm.value = false; periodForm.reset(); periodForm.clearErrors(); });

    const showApplicantEditor = ref(false);
    const requestApplicantEditorClose = useConfirmedDialogClose(applicantForm, () => { showApplicantEditor.value = false; applicantForm.reset(); applicantForm.clearErrors(); });
    watch(() => applicantForm.wasSuccessful, (success) => { if (success) applicantForm.defaults(); });

    const showTrackEditor = ref(false);
    const requestTrackEditorClose = useConfirmedDialogClose(trackForm, () => { showTrackEditor.value = false; trackForm.reset(); trackForm.clearErrors(); });
    watch(() => trackForm.wasSuccessful, (success) => { if (success) trackForm.defaults(); });

    const showRequirementEditor = ref(false);
    const requestRequirementEditorClose = useConfirmedDialogClose(requirementForm, () => { showRequirementEditor.value = false; requirementForm.reset(); requirementForm.clearErrors(); });
    watch(() => requirementForm.wasSuccessful, (success) => { if (success) requirementForm.defaults(); });

    const showCriterionEditor = ref(false);
    const requestCriterionEditorClose = useConfirmedDialogClose(criterionForm, () => { showCriterionEditor.value = false; criterionForm.reset(); criterionForm.clearErrors(); });
    watch(() => criterionForm.wasSuccessful, (success) => { if (success) criterionForm.defaults(); });

    const showCommitteeEditor = ref(false);
    const requestCommitteeEditorClose = useConfirmedDialogClose(committeeForm, () => { showCommitteeEditor.value = false; committeeForm.reset(); committeeForm.clearErrors(); });
    watch(() => committeeForm.wasSuccessful, (success) => { if (success) committeeForm.defaults(); });

    return {
        props,
        selectedPeriod, workspaceMode, activeOverviewTab, activeIntakeTab,
        activeDecisionTab, activeSettingsTab, selectedApplicant, openApplicantDrawer,
        closeApplicantDrawer, periodReadiness, sectionTitle, periodStatusLabels,
        phaseSteps, currentPhaseIndex, overviewCounts, trackOverview, readinessTasks,
        statusReport, applicantSearch, applicantStatusFilter, applicantTrackFilter,
        documentIssues, filteredApplicants, hasApplicantFilters, resetApplicantFilters,
        totalQuota, periodStatusLabel, applicantStatusLabel, documentStatusLabel,
        documentSearch, documentStatusFilter, documentSummary, filteredDocumentApplicants,
        hasDocumentFilters, applicantDocumentSummary, resetDocumentFilters, selectionSearch,
        selectionTrackFilter, selectionDecisionFilter, selectionSummary, filteredSelectionApplicants,
        hasSelectionFilters, selectionDecisionLabel, resetSelectionFilters, announcementSearch,
        announcementTrackFilter, announcementDecisionFilter, announcementSummary, filteredAnnouncementApplicants,
        hasAnnouncementFilters, resetAnnouncementFilters, reRegistrationSearch, reRegistrationStatusFilter,
        reRegistrationStatusKey, reRegistrationStatusLabel, reRegistrationSummary, filteredReRegistrationApplicants,
        hasReRegistrationFilters, resetReRegistrationFilters, decisionPageSize, selectionPage,
        announcementPage, reRegistrationPage, selectionGroups, trackRanks, paginatedAnnouncementApplicants,
        paginatedReRegistrationApplicants, memberInitials, periodHref, changePeriod,
        periodForm, minPeriodDate, trackForm, requirementForm,
        criterionForm, showPeriodForm, showTrackForm, selectedTrackId,
        selectedTrack, applicantForm, applicantTracks, changeApplicantPeriod,
        editingApplicant, editApplicantForm, editApplicantTracks, changeEditApplicantPeriod,
        openEditApplicantModal, submitEditApplicant, confirmDialog, canDeleteApplicant,
        deleteApplicant, committeeForm, documentForm, scoreForm,
        decisionForm, reRegistrationForm, suggestNis, applySuggestedDecision,
        addPeriod, addTrack, addRequirement, addCriterion,
        addApplicant, assignTeacher, openPeriod, rankPeriod,
        uploadDocument, verifyDocument, saveScore, finalizeApplicant,
        confirmReRegistration, updateApplicant, removeMember, requestApplicantEditClose,
        requestPeriodClose, showApplicantEditor, requestApplicantEditorClose, showTrackEditor,
        requestTrackEditorClose, showRequirementEditor, requestRequirementEditorClose, showCriterionEditor,
        requestCriterionEditorClose, showCommitteeEditor, requestCommitteeEditorClose,
    };
}
