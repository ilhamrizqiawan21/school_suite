import { appUrl } from '@/lib/appUrl';
import { useForm } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, ref, watch } from 'vue';

export interface StudentOption {
    student_id: number;
    name: string;
    class_group_name?: string | null;
}

export interface PermitRow {
    id: number;
    student_name: string;
    class_name: string;
    ticket_code?: string | null;
    type_label: string;
    title: string;
    reason: string;
    start_date: string;
    end_date: string;
    status: string;
    status_label: string;
    decision_note?: string | null;
    attachment_document_id?: number | null;
}

export interface PermitKind { value: string; type: string; label: string }

export interface StudentPermitProps {
    students: StudentOption[];
    today: string;
    localHour: string;
}

export type PublicPermit = Pick<PermitRow, 'ticket_code' | 'type_label' | 'start_date' | 'end_date' | 'status' | 'status_label'>;

/** Logika formulir izin siswa, dipakai bersama oleh tampilan bawaan dan tema portal. */
export function useStudentPermit(props: StudentPermitProps, permitKinds: PermitKind[], onSubmitted: () => void) {
    const revisingPermit = ref<PermitRow | null>(null);
    const studentNisn = ref('');
    const studentName = ref('');
    const studentKey = () => `${studentNisn.value.trim()}|${studentName.value.trim()}`;
    const studentLookupMessage = ref('');
    const selectedStudent = ref<StudentOption | null>(null);
    /** Semua izin yang tercatat; activePermits hanya yang masih mengikat tanggalnya. */
    const recordedPermits = ref<PublicPermit[]>([]);
    const activePermits = computed(() => recordedPermits.value.filter((permit) => ['pending', 'needs_revision', 'approved'].includes(permit.status)));
    const lookupBusy = ref(false);
    const statusQuery = ref('');
    const statusName = ref('');
    const statusBusy = ref(false);
    const statusMessage = ref('');
    const statusResults = ref<PublicPermit[]>([]);
    const tokenVerified = ref(false);
    const tokenMessage = ref('');
    const tokenBusy = ref(false);
    const homeroomContact = ref<{ name: string; whatsapp_url: string | null } | null>(null);
    const permitKind = ref('sick');
    const otherKind = ref('');
    async function permitRequest(path: string, payload: Record<string, string>) {
        const response = await fetch(appUrl(`/layanan/izin-siswa/${path}`), {
            method: 'POST', credentials: 'same-origin',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content ?? '' },
            body: JSON.stringify(payload),
        });
        const data = await response.json();
        if (!response.ok) throw new Error(Object.values(data.errors ?? {}).flat()[0] as string || data.message || 'Permintaan gagal. Silakan coba kembali.');
        return data;
    }
    const selectStudent = async () => {
        if (lookupBusy.value) return;
        lookupBusy.value = true;
        studentLookupMessage.value = '';
        const key = studentKey();
        try {
            const data = await permitRequest('cari-siswa', { nisn: studentNisn.value.trim(), name: studentName.value.trim() });
            if (key !== studentKey()) return;
            selectedStudent.value = data.student;
            homeroomContact.value = data.homeroom_contact;
            form.student_id = data.student.student_id;
            recordedPermits.value = data.permits;
        } catch (error) { studentLookupMessage.value = error instanceof Error ? error.message : 'Gagal memuat data siswa.'; }
        finally { lookupBusy.value = false; }
    };
    const lookupStatus = async () => {
        if (statusBusy.value) return;
        statusBusy.value = true;
        statusMessage.value = '';
        statusResults.value = [];
        try {
            const data = await permitRequest('cek-status', { query: statusQuery.value.trim(), name: statusName.value.trim() });
            statusResults.value = data.permits;
            if (!data.permits.length) statusMessage.value = 'Data permohonan izin tidak ditemukan.';
        } catch (error) { statusMessage.value = error instanceof Error ? error.message : 'Gagal memuat status pengajuan.'; }
        finally { statusBusy.value = false; }
    };
    const verifyToken = async () => {
        tokenBusy.value = true;
        tokenMessage.value = '';
        try {
            await permitRequest('cek-token', { token: form.one_time_token });
            tokenVerified.value = true;
            tokenMessage.value = 'Token valid. Formulir berhasil dibuka.';
        } catch (error) { tokenMessage.value = error instanceof Error ? error.message : 'Token tidak valid.'; }
        finally { tokenBusy.value = false; }
    };

    const contactHomeroom = () => {
        if (homeroomContact.value?.whatsapp_url) window.open(homeroomContact.value.whatsapp_url, '_blank', 'noopener,noreferrer');
        else tokenMessage.value = selectedStudent.value ? 'Nomor WhatsApp wali kelas belum tersedia. Silakan hubungi Guru Piket.' : 'Klik tombol Cek Siswa terlebih dahulu.';
    };

    const form = useForm({
        student_nisn: '',
        student_name: '',
        student_id: (props.students[0]?.student_id ?? '') as string | number,
        one_time_token: '',
        type: 'sick',
        start_date: props.today,
        end_date: props.today,
        title: '',
        reason: '',
        contact_name: '',
        contact_phone: '',
        contact_relationship: 'father',
        signature_data: '',
        attachment: null as File | null,
        idempotency_key: `izin-${Date.now()}-${Math.random().toString(36).slice(2, 8)}`,
    });
    const durationDays = computed(() => Math.max(0, Math.round((Date.parse(form.end_date) - Date.parse(form.start_date)) / 86400000) + 1));
    const requiresToken = computed(() => form.start_date <= props.today && props.localHour >= '08:00' && props.localHour < '22:00');
    const requiresEvidence = computed(() => ['sick', 'medical'].includes(permitKind.value) && durationDays.value >= 3);
    const datesConflict = computed(() => activePermits.value.some((permit) => permit.start_date <= form.end_date && permit.end_date >= form.start_date));
    watch([studentNisn, studentName], () => { selectedStudent.value = null; form.student_id = ''; recordedPermits.value = []; tokenVerified.value = false; studentLookupMessage.value = ''; });
    watch(() => form.one_time_token, () => { tokenVerified.value = false; tokenMessage.value = ''; });
    const attachmentPreview = ref('');
    const attachmentInput = ref<HTMLInputElement | null>(null);
    const clearAttachment = () => {
        if (attachmentPreview.value) URL.revokeObjectURL(attachmentPreview.value);
        attachmentPreview.value = '';
        form.attachment = null;
        if (attachmentInput.value) attachmentInput.value.value = '';
    };
    const pickAttachment = async (event: Event) => {
        const file = (event.target as HTMLInputElement).files?.[0];
        clearAttachment();
        if (!file) return;
        form.clearErrors('attachment');
        if (!['image/jpeg', 'image/png', 'application/pdf'].includes(file.type)) { form.setError('attachment', 'Format yang didukung: JPG, PNG, JPEG, PDF.'); return; }
        let upload = file;
        if (file.type.startsWith('image/')) {
            try {
                const bitmap = await createImageBitmap(file);
                const scale = Math.min(1, 1600 / Math.max(bitmap.width, bitmap.height));
                const canvas = document.createElement('canvas');
                canvas.width = Math.round(bitmap.width * scale); canvas.height = Math.round(bitmap.height * scale);
                canvas.getContext('2d')?.drawImage(bitmap, 0, 0, canvas.width, canvas.height);
                bitmap.close();
                const blob = await new Promise<Blob | null>((resolve) => canvas.toBlob(resolve, 'image/jpeg', .85));
                if (blob && blob.size < file.size) upload = new File([blob], file.name.replace(/\.[^.]+$/, '.jpg'), { type: 'image/jpeg' });
            } catch { /* Preserve the original file when browser image decoding is unavailable. */ }
        }
        if (upload.size > 5 * 1024 * 1024) { form.setError('attachment', 'Ukuran file maksimal 5 MB.'); return; }
        form.attachment = upload;
        if (upload.type.startsWith('image/')) attachmentPreview.value = URL.createObjectURL(upload);
    };
    onBeforeUnmount(() => { if (attachmentPreview.value) URL.revokeObjectURL(attachmentPreview.value); });

    const signatureCanvas = ref<HTMLCanvasElement | null>(null);
    let drawingSignature = false;
    const signaturePoint = (event: PointerEvent) => {
        const rect = signatureCanvas.value!.getBoundingClientRect();
        return [(event.clientX - rect.left) * 600 / rect.width, (event.clientY - rect.top) * 180 / rect.height] as const;
    };
    const startSignature = (event: PointerEvent) => {
        const canvas = signatureCanvas.value;
        const context = canvas?.getContext('2d');
        if (!canvas || !context) return;
        canvas.setPointerCapture(event.pointerId);
        context.lineWidth = 2;
        context.lineCap = 'round';
        context.strokeStyle = getComputedStyle(document.documentElement).getPropertyValue('--ink').trim() || 'CanvasText';
        context.beginPath();
        context.moveTo(...signaturePoint(event));
        drawingSignature = true;
    };
    const moveSignature = (event: PointerEvent) => {
        if (!drawingSignature) return;
        const context = signatureCanvas.value?.getContext('2d');
        context?.lineTo(...signaturePoint(event));
        context?.stroke();
    };
    const finishSignature = () => {
        if (!drawingSignature) return;
        drawingSignature = false;
        form.signature_data = signatureCanvas.value?.toDataURL('image/png') ?? '';
    };
    const clearSignature = () => {
        drawingSignature = false;
        signatureCanvas.value?.getContext('2d')?.clearRect(0, 0, 600, 180);
        form.signature_data = '';
    };

    const revisionForm = useForm({
        start_date: '',
        end_date: '',
        title: '',
        reason: '',
        attachment: null as File | null,
    });

    const openRevision = (row: PermitRow) => {
        revisingPermit.value = row;
        revisionForm.start_date = row.start_date;
        revisionForm.end_date = row.end_date;
        revisionForm.title = row.title;
        revisionForm.reason = row.reason;
    };

    const submitPermit = () => {
        form.student_nisn = studentNisn.value.trim();
        form.student_name = studentName.value.trim();
        const kind = permitKinds.find((item) => item.value === permitKind.value)!;
        form.type = kind.type;
        form.title = permitKind.value === 'other' ? otherKind.value.trim() : kind.label;
        if (!selectedStudent.value) { form.setError('student_nisn', 'Silakan klik Cek Siswa terlebih dahulu.'); return; }
        if (!form.signature_data) {
            form.setError('signature_data', 'Silakan bubuhkan tanda tangan.');
            return;
        }
        form.post('/layanan/izin-siswa', {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                form.one_time_token = '';
                form.idempotency_key = `izin-${Date.now()}-${Math.random().toString(36).slice(2, 8)}`;
                tokenVerified.value = false;
                onSubmitted();
            },
        });
    };

    const submitRevision = () => {
        if (!revisingPermit.value) return;
        revisionForm.post(`/layanan/izin-siswa/${revisingPermit.value.id}/perbaiki`, {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                revisingPermit.value = null;
            },
        });
    };

    return {
        revisingPermit,
        studentNisn,
        studentName,
        studentLookupMessage,
        selectedStudent,
        recordedPermits,
        activePermits,
        lookupBusy,
        statusQuery,
        statusName,
        statusBusy,
        statusMessage,
        statusResults,
        tokenVerified,
        tokenMessage,
        tokenBusy,
        homeroomContact,
        permitKind,
        otherKind,
        selectStudent,
        lookupStatus,
        verifyToken,
        contactHomeroom,
        form,
        durationDays,
        requiresToken,
        requiresEvidence,
        datesConflict,
        attachmentPreview,
        attachmentInput,
        clearAttachment,
        pickAttachment,
        signatureCanvas,
        startSignature,
        moveSignature,
        finishSignature,
        clearSignature,
        revisionForm,
        openRevision,
        submitPermit,
        submitRevision,
    };
}
