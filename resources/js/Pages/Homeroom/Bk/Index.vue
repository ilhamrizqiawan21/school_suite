<script setup lang="ts">
import { toDateInputValue } from '@/lib/format';
import { appUrl } from '@/lib/appUrl';
import RowActionButton from '@/components/RowActionButton.vue';
import DateText from '@/components/DateText.vue';
import { useConfirmedDialogClose } from '@/composables/useUnsavedDialog';
import AppButton from '@/components/AppButton.vue';
import QrScanPanel from '@/components/QrScanPanel.vue';
import { vTableCards } from '@/lib/tableCards';
import FormField from '@/components/FormField.vue';
import StateFeedback from '@/components/StateFeedback.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

interface BkCaseItem {
    id: number;
    student_id: number;
    student_name: string;
    student_nis: string;
    class_name: string;
    incident_date: string;
    incident_time?: string | null;
    location?: string | null;
    category: string;
    title: string;
    description: string;
    penalty_points: number;
    follow_up_action?: string | null;
    evidence_document_ids: number[];
    status: string;
    is_bk_confidential: boolean;
}

interface StudentOption {
    student_id: number;
    nis: string;
    name: string;
    class_group_name?: string | null;
}

const props = defineProps<{
    cases: BkCaseItem[];
    students: StudentOption[];
    categories: { value: string; label: string }[];
    filters: { search: string; category: string; status: string };
}>();

const searchFilter = ref(props.filters.search || '');
const categoryFilter = ref(props.filters.category || '');
const statusFilter = ref(props.filters.status || '');

const studentLookup = ref('');
const studentOptions = ref<StudentOption[]>(props.students.slice(0, 20));
const studentLookupLoading = ref(false);
const editingCase = ref<BkCaseItem | null>(null);


const blankCase = () => ({
    student_id: '' as string | number,
    incident_date: toDateInputValue(),
    incident_time: new Date().toTimeString().slice(0, 5),
    location: '',
    category: props.categories[0]?.value ?? 'kedisiplinan',
    title: '',
    description: '',
    penalty_points: 5,
    follow_up_action: '',
    status: 'reported',
    evidence_files: [] as File[],
});
const caseForm = useForm(blankCase());
const lookupMessage = ref('');

const exportUrl = computed(() => {
    const params = new URLSearchParams();
    if (searchFilter.value) params.set('search', searchFilter.value);
    if (categoryFilter.value) params.set('category', categoryFilter.value);
    if (statusFilter.value) params.set('status', statusFilter.value);
    const qs = params.toString();
    return qs ? `/bk/kasus/ekspor?${qs}` : '/bk/kasus/ekspor';
});

const applyFilters = () => {
    router.get(
        '/bk/kasus',
        {
            search: searchFilter.value || undefined,
            category: categoryFilter.value || undefined,
            status: statusFilter.value || undefined,
        },
        { preserveState: true, replace: true },
    );
};

const lookupResultMessage = (count: number): string => {
    if (count === 0) return 'Siswa tidak ditemukan. Periksa kartu atau cari dengan nama atau NIS.';
    return count === 1 ? '' : `${count} siswa cocok. Pilih salah satu.`;
};

const searchStudentByCodeOrName = async (queryOverride?: string) => {
    const query = (queryOverride ?? studentLookup.value).trim();
    studentLookupLoading.value = true;
    try {
        const res = await fetch(appUrl(`/bk/kasus/cari-siswa?q=${encodeURIComponent(query)}`), {
            headers: { Accept: 'application/json' },
        });
        if (res.ok) {
            const payload = await res.json();
            studentOptions.value = payload.students ?? [];
            caseForm.student_id = studentOptions.value.length === 1 ? studentOptions.value[0].student_id : '';
            lookupMessage.value = lookupResultMessage(studentOptions.value.length);
        } else {
            lookupMessage.value = 'Pencarian siswa gagal. Coba lagi.';
        }
    } catch {
        lookupMessage.value = 'Pencarian siswa gagal. Periksa koneksi, lalu coba lagi.';
    } finally {
        studentLookupLoading.value = false;
    }
};

const handleEvidenceChange = (event: Event) => {
    const target = event.target as HTMLInputElement;
    caseForm.evidence_files = target.files ? Array.from(target.files) : [];
};

const fillForm = (values: ReturnType<typeof blankCase>) => {
    caseForm.defaults(values);
    caseForm.reset();
    caseForm.clearErrors();
    lookupMessage.value = '';
};

const closeEditor = () => {
    showBkCaseEditor.value = false;
    editingCase.value = null;
    studentLookup.value = '';
    studentOptions.value = props.students.slice(0, 20);
    fillForm(blankCase());
};

const startCreate = () => {
    closeEditor();
    showBkCaseEditor.value = true;
};

const startEdit = (item: BkCaseItem) => {
    editingCase.value = item;
    fillForm({
        student_id: item.student_id,
        incident_date: item.incident_date,
        incident_time: item.incident_time ?? '',
        location: item.location ?? '',
        // Kasus dari wali kelas memakai kategori bebas yang tidak ada di pilihan BK.
        category: props.categories.some((option) => option.value === item.category) ? item.category : '',
        title: item.title,
        description: item.description,
        penalty_points: item.penalty_points,
        follow_up_action: item.follow_up_action ?? '',
        status: item.status,
        evidence_files: [],
    });
    showBkCaseEditor.value = true;
};

const submitCase = () => {
    const editing = editingCase.value;
    caseForm
        .transform((data) => (editing ? { ...data, _method: 'PUT' } : data))
        .post(editing ? `/bk/kasus/${editing.id}` : '/bk/kasus', {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: closeEditor,
        });
};

const categoryLabel = (value: string): string =>
    props.categories.find((c) => c.value === value)?.label ?? value;



const showBkCaseEditor = ref(false);
const showScanner = ref(false);
const openFromScan = async (value: string) => {
    showScanner.value = false;
    startCreate();
    studentLookup.value = value;
    await searchStudentByCodeOrName();
};
const requestBkCaseEditorClose = useConfirmedDialogClose(caseForm, closeEditor);
</script>

<template>
    <AppLayout title="Kasus BK">
        <Head title="Kasus BK" />
        <div class="space-y-6">
            <header class="page-heading">
                <div>
                    <h1>Kasus BK</h1>
                    <p>Catatan rahasia. Hanya Guru BK dan admin yang dapat melihatnya.</p>
                </div>
                <div class="page-actions flex flex-wrap items-center gap-2">
                    <AppButton icon="excel" keep-label as="a" :href="exportUrl">Ekspor</AppButton>
                    <AppButton type="button" @click="showScanner = true">Pindai kartu</AppButton>
                    <AppButton variant="primary" type="button" @click="startCreate">+ Catat kasus</AppButton>
                </div>
            </header>
<Teleport to="body"><div v-if="showScanner" class="admin-form-overlay" role="dialog" aria-modal="true" aria-label="Pindai kartu pelajar" @click.self="showScanner = false" @keydown.esc.stop.prevent="showScanner = false"><div class="admin-form-dialog scan-dialog"><header class="admin-form-header"><h2>Pindai kartu pelajar</h2><AppButton type="button" icon="close" icon-only aria-label="Tutup pemindai" @click="showScanner = false" /></header>
<QrScanPanel @detected="openFromScan" />
</div></div></Teleport>
<Teleport to="body"><div v-if="showBkCaseEditor" class="admin-form-overlay" role="dialog" aria-modal="true" :aria-label="editingCase ? 'Perbarui kasus BK' : 'Catat kasus BK'" @click.self="requestBkCaseEditorClose" @keydown.esc.stop.prevent="requestBkCaseEditorClose"><div class="admin-form-dialog"><header class="admin-form-header"><h2>{{ editingCase ? 'Perbarui kasus BK' : 'Catat kasus BK' }}</h2><AppButton type="button" icon="close" icon-only aria-label="Tutup formulir kasus BK" title="Tutup formulir" :disabled="caseForm.processing" @click="requestBkCaseEditorClose" /></header>
<form @submit.prevent="submitCase" class="rounded-lg border border-[var(--line)] bg-[var(--surface)] p-5 space-y-4">
                <p v-if="editingCase" class="text-sm text-[var(--ink-soft)]">{{ editingCase.student_name }} · {{ editingCase.student_nis }}</p>
                <div v-if="!editingCase" class="grid gap-3 md:grid-cols-3">
                    <div class="md:col-span-2">
                        <FormField id="bk-student-lookup" label="Cari Siswa (Nama, NIS, atau Token Kartu QR)">
                            <div class="flex gap-2">
                                <input
                                    id="bk-student-lookup"
                                    v-model="studentLookup"
                                    type="text"
                                    placeholder="Ketik nama/NIS atau scan token QR kartu siswa"
                                    class="w-full rounded-lg border border-[var(--line)] px-3 py-2 text-sm"
                                    @keydown.enter.prevent="searchStudentByCodeOrName()"
                                />
                                <AppButton type="button" variant="secondary" :disabled="studentLookupLoading" @click="searchStudentByCodeOrName()">
                                    {{ studentLookupLoading ? 'Mencari...' : 'Cari' }}
                                </AppButton>
                            </div>
                            <p v-if="lookupMessage" role="status" class="mt-1 text-meta text-[var(--ink-soft)]">{{ lookupMessage }}</p>
                        </FormField>
                    </div>
                    <FormField id="bk-student-id" label="Siswa Terpilih" :error="caseForm.errors.student_id" required>
                        <select required id="bk-student-id" v-model="caseForm.student_id" class="w-full rounded-lg border border-[var(--line)] px-3 py-2 text-sm">
                            <option value="" disabled>Pilih siswa</option>
                            <option v-for="student in studentOptions" :key="student.student_id" :value="student.student_id">
                                {{ student.name }} ({{ student.nis }}){{ student.class_group_name ? ` — ${student.class_group_name}` : '' }}
                            </option>
                        </select>
                    </FormField>
                </div>

                <div class="grid gap-3 md:grid-cols-4">
                    <FormField id="bk-incident-date" label="Tanggal Kejadian" :error="caseForm.errors.incident_date" required>
                        <input id="bk-incident-date" v-model="caseForm.incident_date" type="date" class="w-full rounded-lg border border-[var(--line)] px-3 py-2 text-sm" />
                    </FormField>
                    <FormField id="bk-incident-time" label="Waktu Kejadian" :error="caseForm.errors.incident_time">
                        <input id="bk-incident-time" v-model="caseForm.incident_time" type="time" class="w-full rounded-lg border border-[var(--line)] px-3 py-2 text-sm" />
                    </FormField>
                    <FormField id="bk-location" label="Lokasi Kejadian" :error="caseForm.errors.location">
                        <input id="bk-location" v-model="caseForm.location" type="text" placeholder="Halaman Belakang" class="w-full rounded-lg border border-[var(--line)] px-3 py-2 text-sm" />
                    </FormField>
                    <FormField id="bk-category" label="Kategori Pelanggaran" :error="caseForm.errors.category" required>
                        <select id="bk-category" v-model="caseForm.category" required class="w-full rounded-lg border border-[var(--line)] px-3 py-2 text-sm">
                            <option value="" disabled>Pilih kategori</option>
                            <option v-for="cat in categories" :key="cat.value" :value="cat.value">{{ cat.label }}</option>
                        </select>
                    </FormField>
                </div>

                <div class="grid gap-3 md:grid-cols-4">
                    <div class="md:col-span-2">
                        <FormField id="bk-title" label="Judul / Ringkasan Kasus" :error="caseForm.errors.title" required>
                            <input id="bk-title" v-model="caseForm.title" type="text" placeholder="Ringkasan pelanggaran atau temuan" class="w-full rounded-lg border border-[var(--line)] px-3 py-2 text-sm" />
                        </FormField>
                    </div>
                    <FormField id="bk-penalty-points" label="Poin Pelanggaran" :error="caseForm.errors.penalty_points">
                        <input id="bk-penalty-points" v-model.number="caseForm.penalty_points" type="number" min="0" max="200" class="w-full rounded-lg border border-[var(--line)] px-3 py-2 text-sm" />
                    </FormField>
                    <FormField id="bk-status" label="Status Penanganan" :error="caseForm.errors.status">
                        <select id="bk-status" v-model="caseForm.status" class="w-full rounded-lg border border-[var(--line)] px-3 py-2 text-sm">
                            <option value="reported">Dilaporkan</option>
                            <option value="investigating">Dalam Penyelidikan</option>
                            <option value="resolved">Selesai / Dibina</option>
                        </select>
                    </FormField>
                </div>

                <div class="grid gap-3 md:grid-cols-2">
                    <FormField id="bk-description" label="Kronologi / Uraian Kasus" :error="caseForm.errors.description" required>
                        <textarea id="bk-description" v-model="caseForm.description" rows="3" class="w-full rounded-lg border border-[var(--line)] px-3 py-2 text-sm" />
                    </FormField>
                    <FormField id="bk-follow-up" label="Tindak Lanjut & Pembinaan" :error="caseForm.errors.follow_up_action">
                        <textarea id="bk-follow-up" v-model="caseForm.follow_up_action" rows="3" class="w-full rounded-lg border border-[var(--line)] px-3 py-2 text-sm" />
                    </FormField>
                </div>

                <FormField id="bk-evidence-files" label="Unggah Eviden Rahasia (Foto / PDF, Maks 3 Berkas)" :error="caseForm.errors.evidence_files">
                    <input id="bk-evidence-files" type="file" multiple accept=".jpg,.jpeg,.png,.pdf" class="text-sm" @change="handleEvidenceChange" />
                </FormField>

                <div class="flex flex-wrap gap-2">
                    <AppButton type="submit" :disabled="caseForm.processing">
                        {{ caseForm.processing ? 'Menyimpan...' : editingCase ? 'Simpan Perubahan Kasus' : 'Simpan Kasus BK' }}
                    </AppButton>
                    <AppButton v-if="editingCase" type="button" variant="secondary" :disabled="caseForm.processing" @click="requestBkCaseEditorClose">
                        Batal
                    </AppButton>
                </div>
            </form>
</div></div></Teleport>

            <div class="rounded-lg border border-[var(--line)] bg-[var(--surface)] p-4 sm:p-5 space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <h2 class="text-base font-semibold text-[var(--ink)]">Daftar Kasus BK</h2>
                    <div class="list-filters flex flex-wrap gap-2">
                        <input
                            v-model="searchFilter"
                            type="text"
                            placeholder="Cari nama/NIS/judul"
                            class="rounded-lg border border-[var(--line)] px-3 py-2 text-sm"
                            @keydown.enter.prevent="applyFilters"
                        />
                        <select v-model="categoryFilter" aria-label="Filter kategori" class="rounded-lg border border-[var(--line)] px-3 py-2 text-sm" @change="applyFilters">
                            <option value="">Semua Kategori</option>
                            <option v-for="cat in categories" :key="cat.value" :value="cat.value">{{ cat.label }}</option>
                        </select>
                        <select v-model="statusFilter" aria-label="Filter status" class="rounded-lg border border-[var(--line)] px-3 py-2 text-sm" @change="applyFilters">
                            <option value="">Semua Status</option>
                            <option value="reported">Dilaporkan</option>
                            <option value="investigating">Dalam Penyelidikan</option>
                            <option value="resolved">Selesai / Dibina</option>
                        </select>
                        <AppButton type="button" variant="secondary" @click="applyFilters">Terapkan</AppButton>
                    </div>
                </div>

                <StateFeedback
                    v-if="cases.length === 0"
                    state="empty"
                    title="Belum ada catatan kasus BK"
                    description="Catatan kasus BK bersifat rahasia dan hanya terlihat oleh Guru BK serta Admin."
                />

                <div v-else class="overflow-x-auto">
                    <table v-table-cards class="app-table">
                        <thead class="bg-[var(--surface-subtle)] text-center text-xs font-semibold text-[var(--ink-faint)]">
                            <tr>
                                <th class="px-3 py-2.5 text-center">Siswa</th>
                                <th>NIS</th>
                                <th>Kelas</th>
                                <th class="px-3 py-2.5 text-center">Kategori & Kasus</th>
                                <th class="px-3 py-2.5 text-center">Waktu & Lokasi</th>
                                <th class="px-3 py-2.5 text-center">Eviden & Poin</th>
                                <th class="px-3 py-2.5 text-center">Status</th>
                                <th class="px-3 py-2.5 text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="item in cases" :key="item.id">
                                <td class="card-title px-3 py-3">
                                    <span class="cell-text" :title="item.student_name">{{ item.student_name }}</span>
                                </td>
                                <td class="is-code">{{ item.student_nis || '—' }}</td>
                                <td class="is-code">{{ item.class_name || '—' }}</td>
                                <td class="px-3 py-3">
                                    <span class="cell-text" :title="`${categoryLabel(item.category)} · ${item.title} · ${item.description || '—'}`">{{ categoryLabel(item.category) }} · {{ item.title }} · {{ item.description || '—' }}</span>
                                </td>
                                <td class="is-date">
                                    <DateText :value="item.incident_date" /> {{ item.incident_time || '' }}<span v-if="item.location"> · {{ item.location }}</span>
                                </td>
                                <td class="is-code card-wide">
                                    {{ item.penalty_points }} poin
                                    <span v-if="item.evidence_document_ids.length">
                                        <a
                                            v-for="(docId, idx) in item.evidence_document_ids"
                                            :key="docId"
                                            :href="`/bk/kasus/${item.id}/eviden/${docId}`"
                                            class="text-indigo-700 underline"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                        >
                                            Eviden #{{ idx + 1 }}
                                        </a>
                                    </span>
                                </td>
                                <td class="is-status">
                                    <StatusBadge :status="item.status" size="sm" />
                                </td>
                                <td class="is-actions">
                                    <RowActionButton action="edit" label="Perbarui kasus BK" @click="startEdit(item)" />
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
