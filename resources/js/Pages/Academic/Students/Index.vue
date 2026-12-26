<script setup lang="ts">
import { requestConfirmation } from '@/composables/useActionConfirmation';
import { useConfirmedDialogClose } from '@/composables/useUnsavedDialog';
import AppButton from '@/components/AppButton.vue';
import FormField from '@/components/FormField.vue';
import StateFeedback from '@/components/StateFeedback.vue';
import TablePagination from '@/components/TablePagination.vue';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import AppLayout from '../../../layouts/AppLayout.vue';
import type { SharedProps, Student } from '../../../types';
import StudentTable from './StudentTable.vue';
import type { StudentGroup } from './types';

interface ClassItem {
    id: number;
    name: string;
    grade_level: number;
}

interface TermItem {
    id: number;
    name: string;
    academic_year_id: number;
}

const props = defineProps<{
    students: {
        data: Student[];
        links: Array<{ url: string | null; label: string; active: boolean }>;
        total: number;
    };
    filters: {
        search?: string;
        status?: string;
        class_group_id?: string;
    };
    classes: ClassItem[];
    active_term?: TermItem | null;
    can_manage: boolean;
    can_view_ledger: boolean;
    groups: StudentGroup[];
    stats: { total: number; active: number; unassigned: number; exited: number; graduated: number };
}>();

const page = usePage<SharedProps>();
const temporaryCredential = computed(() => page.props.temporary_credential);
const hideTemporaryCredential = ref(false);

const search = ref(props.filters.search || '');
const selectedStatus = ref(props.filters.status || '');
const selectedClass = ref(props.filters.class_group_id || '');

const showAddModal = ref(false);
const showImportModal = ref(false);
const showEditModal = ref(false);
const editingStudent = ref<Student | null>(null);
const activeOverlay = computed(() => showEditModal.value || showImportModal.value || showAddModal.value);
const overlayRoot = ref<HTMLElement | null>(null);
let overlayTrigger: HTMLElement | null = null;
watch(activeOverlay, async (open) => {
    if (open) {
        overlayTrigger = document.activeElement instanceof HTMLElement ? document.activeElement : null;
        await nextTick();
        overlayRoot.value?.querySelector<HTMLElement>('input:not([type="hidden"]), select, button')?.focus();
    } else {
        await nextTick();
        overlayTrigger?.focus();
        overlayTrigger = null;
    }
});
const closeOverlayOnEscape = (event: KeyboardEvent) => {
    if (!activeOverlay.value) return;
    if (event.key === 'Tab' && overlayRoot.value) {
        const focusable = Array.from(overlayRoot.value.querySelectorAll<HTMLElement>('button:not([disabled]), input:not([disabled]), select:not([disabled]), a[href]'));
        const first = focusable[0];
        const last = focusable.at(-1);
        if (first && last && ((event.shiftKey && document.activeElement === first) || (!event.shiftKey && document.activeElement === last))) {
            event.preventDefault();
            (event.shiftKey ? last : first).focus();
        }
    }
    if (event.key === 'Escape') {
        if (showEditModal.value) closeEdit();
        else if (showImportModal.value) showImportModal.value = false;
        else void requestCloseAdd();
    }
};
onMounted(() => {
    document.addEventListener('keydown', closeOverlayOnEscape);
    // Beranda operator membuka formulir langsung lewat ?aksi=tambah atau ?aksi=impor.
    const url = new URL(window.location.href);
    const action = url.searchParams.get('aksi');
    if (!action) return;
    if (props.can_manage) {
        showAddModal.value = action === 'tambah';
        showImportModal.value = action === 'impor';
    }
    url.searchParams.delete('aksi');
    window.history.replaceState(window.history.state, '', url);
});
onBeforeUnmount(() => document.removeEventListener('keydown', closeOverlayOnEscape));
const applyFilters = () => {
    router.get(
        '/akademik/siswa',
        {
            search: search.value || undefined,
            status: selectedStatus.value || undefined,
            class_group_id: selectedClass.value || undefined,
        },
        { preserveState: true, preserveScroll: true, replace: true }
    );
};

const statusTabs = computed(() => [
    { value: '', label: 'Semua', count: props.stats.total },
    { value: 'active', label: 'Aktif', count: props.stats.active },
    { value: 'unassigned', label: 'Belum ada rombel', count: props.stats.unassigned },
    { value: 'exited', label: 'Keluar atau pindah', count: props.stats.exited },
    { value: 'graduated', label: 'Lulus', count: props.stats.graduated },
]);
const hasFilters = computed(() => Boolean(props.filters.search || props.filters.status || props.filters.class_group_id));

// "Belum ada rombel" dan pilihan rombel saling meniadakan, jadi yang terakhir dipilih yang berlaku.
const selectStatus = (status: string) => {
    selectedStatus.value = status;
    if (status === 'unassigned') selectedClass.value = '';
    applyFilters();
};
const selectClass = () => {
    if (selectedClass.value && selectedStatus.value === 'unassigned') selectedStatus.value = '';
    applyFilters();
};

const resetFilters = () => {
    search.value = '';
    selectedStatus.value = '';
    selectedClass.value = '';
    applyFilters();
};

const form = useForm({
    nis: '',
    nisn: '',
    name: '',
    gender: 'L',
    birth_place: '',
    birth_date: '',
    religion: 'Islam',
    address: '',
    parent_phone: '',
    parent_name: '',
    class_group_id: '',
    term_id: props.active_term?.id ? String(props.active_term.id) : '',
});

const requestCloseAdd = useConfirmedDialogClose(form, () => {
    showAddModal.value = false;
    form.reset();
    form.clearErrors();
});

const submitAdd = () => {
    form.post('/akademik/siswa', {
        onSuccess: () => {
            showAddModal.value = false;
            form.reset();
        },
    });
};

const editForm = useForm({
    nis: '',
    nisn: '',
    name: '',
    gender: 'L',
    birth_place: '',
    birth_date: '',
    religion: 'Islam',
    address: '',
    parent_phone: '',
    parent_name: '',
    status: 'active',
});

const openEdit = (student: Student) => {
    editingStudent.value = student;
    editForm.clearErrors();
    editForm.nis = student.nis;
    editForm.nisn = student.nisn || '';
    editForm.name = student.name;
    editForm.gender = student.gender;
    editForm.birth_place = student.birth_place || '';
    editForm.birth_date = student.birth_date ? student.birth_date.slice(0, 10) : '';
    editForm.religion = student.religion || 'Islam';
    editForm.address = student.address || '';
    editForm.parent_phone = student.parent_phone || '';
    editForm.parent_name = student.parent_name || '';
    editForm.status = student.status;
    editForm.defaults();
    showEditModal.value = true;
};

const closeEdit = async (saved = false) => {
    if (!saved && editForm.isDirty && !await requestConfirmation('Perubahan belum disimpan. Tutup formulir dan buang perubahan?')) return;
    showEditModal.value = false;
    editingStudent.value = null;
    editForm.reset();
    editForm.clearErrors();
};

const submitEdit = () => {
    if (!editingStudent.value) return;

    editForm.put(`/akademik/siswa/${editingStudent.value.id}`, {
        preserveScroll: true,
        onSuccess: () => closeEdit(true),
    });
};

const importForm = useForm({
    csv_file: null as File | null,
    enroll_class_group_id: '',
    enroll_term_id: props.active_term?.id ? String(props.active_term.id) : '',
});

const handleFileUpload = (e: Event) => {
    const target = e.target as HTMLInputElement;
    if (target.files && target.files[0]) {
        importForm.csv_file = target.files[0];
    }
};

const submitImport = () => {
    importForm.post('/akademik/siswa/import/preview', {
        onSuccess: () => {
            showImportModal.value = false;
            importForm.reset();
        },
    });
};

const exportExcelUrl = () => {
    const params = new URLSearchParams({
        search: search.value,
        status: selectedStatus.value,
        class_group_id: selectedClass.value,
    });
    return `/akademik/siswa/export/excel?${params.toString()}`;
};

const exportPdfUrl = () => {
    const params = new URLSearchParams({
        search: search.value,
        status: selectedStatus.value,
        class_group_id: selectedClass.value,
    });
    return `/akademik/siswa/export/pdf?${params.toString()}`;
};

const resetPassword = async (student: Student) => {
    if (!student.user_id || !['default', 'changed'].includes(student.account_status ?? '') || !await requestConfirmation(`Buat sandi sementara baru untuk ${student.name}? Sandi akan ditampilkan setelah reset. Sampaikan secara pribadi kepada siswa.`)) return;

    router.post(`/akademik/siswa/${student.id}/reset-password`, {}, { preserveScroll: true });
};

const deleteStudent = async (student: Student) => {
    if (!await requestConfirmation(`Hapus data siswa ${student.name}? Hanya siswa tanpa riwayat akademik yang dapat dihapus. Akun pengguna tidak ikut dihapus. Tindakan ini tidak dapat dibatalkan.`)) return;

    router.delete(`/akademik/siswa/${student.id}`, { preserveScroll: true });
};
</script>

<template>
    <AppLayout title="Data Siswa">
        <Head title="Data Siswa" />

        <div class="view student-page space-y-5">
            <!-- Header bar -->
            <div class="page-heading compact-heading">
                <div>
                    <h1 class="student-page-title">Data siswa</h1>
                    <p class="student-page-summary">Buku induk siswa, dikelompokkan menurut rombel semester aktif.</p>
                </div>
                <div class="student-header-actions">
                    <AppButton variant="primary" icon="plus" v-if="can_manage" type="button" mobile-icon-only class="student-action-button student-action-add" aria-label="Tambah siswa" title="Tambah siswa" @click="showAddModal = true">

                        <span>Tambah siswa</span>
                    </AppButton>
                    <AppButton variant="secondary"
                        v-if="can_manage"
                        type="button"
                        @click="showImportModal = true"
                        mobile-icon-only class="student-action-button student-action-import"
                        aria-label="Impor siswa"
                        title="Impor siswa"
                    ><template #icon><svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12" />
                        </svg></template>

                        <span>Impor siswa</span>
                    </AppButton>
                    <AppButton variant="secondary" icon="excel" as="a" :href="exportExcelUrl()" mobile-icon-only class="student-action-button student-action-export student-action-file file-action-button file-action-button--excel" aria-label="Ekspor Excel" title="Ekspor Excel">

                        <span>Ekspor Excel</span>
                    </AppButton>
                    <AppButton variant="secondary" icon="pdf" as="a" :href="exportPdfUrl()" mobile-icon-only class="student-action-button student-action-export student-action-file file-action-button file-action-button--pdf" aria-label="Ekspor PDF" title="Ekspor PDF">

                        <span>Ekspor PDF</span>
                    </AppButton>
                </div>
            </div>

            <div v-if="temporaryCredential && !hideTemporaryCredential" class="student-notice student-notice-warning" role="alert">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <strong>Sandi sementara untuk {{ temporaryCredential.subject }}</strong>
                        <p class="mt-1 text-sm">Tampilan ini hanya muncul sekali selama 5 menit. Sampaikan melalui kanal aman, lalu tutup panel ini.</p>
                        <code class="mt-3 inline-block rounded bg-[var(--surface)] px-3 py-2 text-base font-semibold ">{{ temporaryCredential.password }}</code>
                    </div>
                    <AppButton variant="ghost" icon-only icon="close" type="button" class="underline" @click="hideTemporaryCredential = true">Tutup</AppButton>
                </div>
            </div>
            <div v-if="page.props.errors?.student" class="student-notice student-notice-error" role="alert">{{ page.props.errors.student }}</div>

            <section class="student-sheet" aria-label="Daftar siswa">
                <div class="student-tabs" role="group" aria-label="Saring menurut status">
                    <button v-for="tab in statusTabs" :key="tab.value" type="button" :aria-pressed="selectedStatus === tab.value" @click="selectStatus(tab.value)">
                        {{ tab.label }} <b>{{ tab.count }}</b>
                    </button>
                </div>

                <form class="student-filters" role="search" @submit.prevent="applyFilters">
                    <input v-model="search" type="search" placeholder="Nama, NIS, atau NISN" aria-label="Cari nama, NIS, atau NISN lalu tekan Enter" enterkeyhint="search" />
                    <select v-model="selectedClass" aria-label="Rombel" @change="selectClass">
                        <option value="">Semua rombel</option>
                        <option v-for="cls in classes" :key="cls.id" :value="String(cls.id)">{{ cls.name }}</option>
                    </select>
                    <AppButton v-if="hasFilters" variant="secondary" type="button" @click="resetFilters">Reset</AppButton>
                </form>

                <StudentTable
                    v-if="students.data.length"
                    :students="students.data"
                    :groups="groups"
                    :can-manage="can_manage"
                    :can-view-ledger="can_view_ledger"
                    :searching="Boolean(filters.search)"
                    @edit="openEdit"
                    @reset-password="resetPassword"
                    @remove="deleteStudent"
                />
                <StateFeedback
                    v-else
                    :state="hasFilters ? 'filtered-empty' : 'empty'"
                    :title="hasFilters ? 'Tidak ada data siswa yang cocok' : 'Belum ada data siswa'"
                    :description="hasFilters ? 'Tidak ada data siswa yang sesuai dengan pencarian atau filter saat ini.' : 'Belum ada data siswa yang terdaftar di sekolah ini.'"
                    :action-label="hasFilters ? 'Reset filter' : (can_manage ? 'Tambah siswa' : undefined)"
                    @action="hasFilters ? resetFilters() : (showAddModal = true)"
                />

                <TablePagination :links="students.links" :summary="`Total ${students.total} siswa`" />
            </section>
        </div>

        <!-- Modal Tambah Siswa -->
        <div v-if="showAddModal" ref="overlayRoot" role="dialog" aria-modal="true" aria-labelledby="student-add-title" class="student-overlay">
            <div class="student-drawer space-y-4">
                <div class="student-drawer-header flex items-center justify-between border-b pb-3">
                    <h3 id="student-add-title" class="text-lg font-semibold text-[var(--ink)]">Tambah siswa</h3>
                    <AppButton variant="ghost" icon-only icon="close" type="button" @click="requestCloseAdd" class="modal-close-button" aria-label="Tutup formulir tambah siswa">Tutup</AppButton>
                </div>

                <form @submit.prevent="submitAdd" novalidate class="space-y-4">
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <FormField id="student-add-nis" label="NIS" required :error="form.errors.nis" v-slot="{ inputId, describedBy, invalid }">
                            <input :id="inputId" v-model="form.nis" type="text" required :aria-invalid="invalid" :aria-describedby="describedBy" />
                        </FormField>
                        <FormField id="student-add-nisn" label="NISN" :error="form.errors.nisn" v-slot="{ inputId, describedBy, invalid }">
                            <input :id="inputId" v-model="form.nisn" type="text" :aria-invalid="invalid" :aria-describedby="describedBy" />
                        </FormField>
                    </div>

                    <FormField id="student-add-name" label="Nama Lengkap" required :error="form.errors.name" v-slot="{ inputId, describedBy, invalid }">
                        <input :id="inputId" v-model="form.name" type="text" required :aria-invalid="invalid" :aria-describedby="describedBy" />
                    </FormField>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <FormField id="student-add-gender" label="Jenis Kelamin" required :error="form.errors.gender" v-slot="{ inputId, describedBy, invalid }">
                            <select :id="inputId" v-model="form.gender" :aria-invalid="invalid" :aria-describedby="describedBy">
                                <option value="L">Laki-laki (L)</option>
                                <option value="P">Perempuan (P)</option>
                            </select>
                        </FormField>
                        <FormField id="student-add-class" label="Daftarkan ke Rombel" :required="Boolean(active_term)" :error="form.errors.class_group_id" v-slot="{ inputId, describedBy, invalid }">
                            <select :id="inputId" v-model="form.class_group_id" :aria-invalid="invalid" :aria-describedby="describedBy">
                                <option value="">(Belum Ditempatkan)</option>
                                <option v-for="c in classes" :key="c.id" :value="String(c.id)">Kelas {{ c.name }}</option>
                            </select>
                        </FormField>
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <FormField id="student-add-birth-place" label="Tempat lahir" :error="form.errors.birth_place" v-slot="{ inputId, describedBy, invalid }">
                            <input :id="inputId" v-model="form.birth_place" type="text" :aria-invalid="invalid" :aria-describedby="describedBy" />
                        </FormField>
                        <FormField id="student-add-birth-date" label="Tanggal lahir" :error="form.errors.birth_date" v-slot="{ inputId, describedBy, invalid }">
                            <input :id="inputId" v-model="form.birth_date" type="date" :aria-invalid="invalid" :aria-describedby="describedBy" />
                        </FormField>
                    </div>
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <FormField id="student-add-religion" label="Agama" :error="form.errors.religion" v-slot="{ inputId, describedBy, invalid }">
                            <input :id="inputId" v-model="form.religion" type="text" :aria-invalid="invalid" :aria-describedby="describedBy" />
                        </FormField>
                        <FormField id="student-add-address" label="Alamat" :error="form.errors.address" v-slot="{ inputId, describedBy, invalid }">
                            <input :id="inputId" v-model="form.address" type="text" :aria-invalid="invalid" :aria-describedby="describedBy" />
                        </FormField>
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <FormField id="student-add-parent" label="Nama Wali / Orang Tua" :error="form.errors.parent_name" v-slot="{ inputId, describedBy, invalid }">
                            <input :id="inputId" v-model="form.parent_name" type="text" :aria-invalid="invalid" :aria-describedby="describedBy" />
                        </FormField>
                        <FormField id="student-add-phone" label="No. HP Orang Tua" :error="form.errors.parent_phone" v-slot="{ inputId, describedBy, invalid }">
                            <input :id="inputId" v-model="form.parent_phone" type="text" :aria-invalid="invalid" :aria-describedby="describedBy" />
                        </FormField>
                    </div>

                    <div class="student-drawer-footer flex justify-end gap-2 pt-3 border-t">
                        <AppButton variant="secondary" type="button" @click="requestCloseAdd" >
                            Batal
                        </AppButton>
                        <AppButton variant="primary" :loading="form.processing" type="submit" :disabled="form.processing" class="primary-button">
                            Simpan siswa
                        </AppButton>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal Edit Siswa -->
        <div v-if="showEditModal" ref="overlayRoot" role="dialog" aria-modal="true" aria-labelledby="student-edit-title" class="student-overlay">
            <div class="student-drawer space-y-4">
                <div class="student-drawer-header flex items-center justify-between border-b pb-3">
                    <div>
                        <h3 id="student-edit-title" class="text-lg font-semibold text-[var(--ink)]">Edit data siswa</h3>
                        <p v-if="editingStudent" class="student-edit-context">{{ editingStudent.name }} · NIS {{ editingStudent.nis }}</p>
                    </div>
                    <AppButton variant="ghost" icon-only icon="close" type="button" @click="closeEdit()" class="modal-close-button" aria-label="Tutup formulir edit siswa">Tutup</AppButton>
                </div>

                <form @submit.prevent="submitEdit" novalidate class="space-y-4">
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <FormField id="student-edit-nis" label="NIS" required :error="editForm.errors.nis" v-slot="{ inputId, describedBy, invalid }">
                            <input :id="inputId" v-model="editForm.nis" type="text" required :aria-invalid="invalid" :aria-describedby="describedBy" />
                        </FormField>
                        <FormField id="student-edit-nisn" label="NISN" :error="editForm.errors.nisn" v-slot="{ inputId, describedBy, invalid }">
                            <input :id="inputId" v-model="editForm.nisn" type="text" :aria-invalid="invalid" :aria-describedby="describedBy" />
                        </FormField>
                    </div>
                    <FormField id="student-edit-name" label="Nama lengkap" required :error="editForm.errors.name" v-slot="{ inputId, describedBy, invalid }">
                        <input :id="inputId" v-model="editForm.name" type="text" required :aria-invalid="invalid" :aria-describedby="describedBy" />
                    </FormField>
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <FormField id="student-edit-gender" label="Gender" :error="editForm.errors.gender" v-slot="{ inputId, describedBy, invalid }">
                            <select :id="inputId" v-model="editForm.gender" :aria-invalid="invalid" :aria-describedby="describedBy">
                                <option value="L">Laki-laki</option>
                                <option value="P">Perempuan</option>
                            </select>
                        </FormField>
                        <FormField id="student-edit-status" label="Status" :error="editForm.errors.status" v-slot="{ inputId, describedBy, invalid }">
                            <select :id="inputId" v-model="editForm.status" :aria-invalid="invalid" :aria-describedby="describedBy">
                                <option value="active">Aktif</option>
                                <option value="graduated">Lulus</option>
                                <option value="transferred">Pindah</option>
                                <option value="dropped_out">Keluar</option>
                            </select>
                        </FormField>
                    </div>
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <FormField id="student-edit-birth-place" label="Tempat lahir" :error="editForm.errors.birth_place" v-slot="{ inputId, describedBy, invalid }">
                            <input :id="inputId" v-model="editForm.birth_place" type="text" :aria-invalid="invalid" :aria-describedby="describedBy" />
                        </FormField>
                        <FormField id="student-edit-birth-date" label="Tanggal lahir" :error="editForm.errors.birth_date" v-slot="{ inputId, describedBy, invalid }">
                            <input :id="inputId" v-model="editForm.birth_date" type="date" :aria-invalid="invalid" :aria-describedby="describedBy" />
                        </FormField>
                    </div>
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <FormField id="student-edit-religion" label="Agama" :error="editForm.errors.religion" v-slot="{ inputId, describedBy, invalid }">
                            <input :id="inputId" v-model="editForm.religion" type="text" :aria-invalid="invalid" :aria-describedby="describedBy" />
                        </FormField>
                        <FormField id="student-edit-address" label="Alamat" :error="editForm.errors.address" v-slot="{ inputId, describedBy, invalid }">
                            <input :id="inputId" v-model="editForm.address" type="text" :aria-invalid="invalid" :aria-describedby="describedBy" />
                        </FormField>
                    </div>
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <FormField id="student-edit-parent-name" label="Nama wali / orang tua" :error="editForm.errors.parent_name" v-slot="{ inputId, describedBy, invalid }">
                            <input :id="inputId" v-model="editForm.parent_name" type="text" :aria-invalid="invalid" :aria-describedby="describedBy" />
                        </FormField>
                        <FormField id="student-edit-parent-phone" label="No. HP orang tua" :error="editForm.errors.parent_phone" v-slot="{ inputId, describedBy, invalid }">
                            <input :id="inputId" v-model="editForm.parent_phone" type="text" :aria-invalid="invalid" :aria-describedby="describedBy" />
                        </FormField>
                    </div>
                    <div class="student-drawer-footer flex justify-end gap-2 border-t pt-4">
                        <span v-if="editForm.isDirty" class="student-unsaved-note">Perubahan belum disimpan</span>
                        <AppButton variant="secondary" type="button" @click="closeEdit()" >Batal</AppButton>
                        <AppButton variant="primary" :loading="editForm.processing" type="submit" :disabled="editForm.processing" class="primary-button !text-white disabled:cursor-not-allowed">Simpan perubahan</AppButton>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal Impor siswa -->
        <div v-if="showImportModal" ref="overlayRoot" role="dialog" aria-modal="true" aria-labelledby="student-import-title" class="student-overlay">
            <div class="student-drawer space-y-4">
                <div class="student-drawer-header flex items-center justify-between border-b pb-3">
                    <h3 id="student-import-title" class="text-lg font-bold text-[var(--ink)]">Impor Massal Siswa</h3>
                    <AppButton variant="ghost" icon-only icon="close" type="button" @click="showImportModal = false" class="modal-close-button" aria-label="Tutup formulir impor siswa">✕</AppButton>
                </div>

                <div class="p-3 bg-indigo-50 border border-indigo-100 rounded-lg text-meta text-indigo-800 space-y-1">
                    <div class="font-semibold">Terima CSV School Suite dan ekspor siswa eMadrasah (CSV/XLSX).</div>
                    <p>Kolom Kelas harus cocok dengan satu kelas tujuan yang dipilih. Impor tidak membuat kelas atau akun pengguna.</p>
                    <p>NIK dan kolom yang tidak didukung akan ditandai di preview dan tidak disimpan.</p>
                    <code class="block font-mono text-meta text-indigo-900">NIS, NISN, NIK, Nama Lengkap, Kelas, L/P, Tempat Lahir, Tanggal Lahir, Agama, Alamat, Nama Orang Tua, No. HP, Status</code>
                    <div class="flex flex-wrap gap-3 pt-2"><AppButton icon="excel" keep-label as="a" href="/akademik/siswa/template?format=xlsx" class="font-medium text-indigo-600 underline">Unduh template Excel</AppButton><AppButton icon="excel" keep-label as="a" href="/akademik/siswa/template" class="font-medium text-indigo-600 underline">Template CSV</AppButton></div>
                </div>

                <form @submit.prevent="submitImport" class="space-y-4">
                    <div>
                        <label for="student-import-file" class="block text-meta font-semibold text-[var(--ink-soft)] mb-1">Pilih Berkas CSV atau XLSX (maks. 5 MB) *</label>
                        <input id="student-import-file" type="file" accept=".csv,.txt,.xlsx" @change="handleFileUpload" required class="w-full text-sm border rounded-lg p-2" />
                        <p class="mt-1 text-meta text-[var(--ink-soft)]">Maksimal 1.000 siswa per berkas. Periksa data melalui preview sebelum menyimpan.</p>
                        <div v-if="importForm.errors.csv_file" class="text-meta text-red-600 mt-1 font-medium">{{ importForm.errors.csv_file }}</div>
                    </div>

                    <div>
                        <label for="student-import-class" class="block text-meta font-semibold text-[var(--ink-soft)] mb-1">Kelas tujuan (wajib jika kolom Kelas terisi)</label>
                        <select id="student-import-class" v-model="importForm.enroll_class_group_id" class="w-full px-3 py-2 text-sm border rounded-lg bg-[var(--surface)]">
                            <option value="">(Hanya simpan data siswa, jangan tempatkan ke rombel)</option>
                            <option v-for="c in classes" :key="c.id" :value="String(c.id)">Kelas {{ c.name }}</option>
                        </select>
                    </div>

                    <div class="student-drawer-footer flex justify-end gap-2 pt-3 border-t">
                        <AppButton variant="secondary" type="button" @click="showImportModal = false" >
                            Batal
                        </AppButton>
                        <AppButton variant="primary" :loading="importForm.processing" type="submit" :disabled="importForm.processing" class="primary-button">
                            Lanjut ke preview
                        </AppButton>
                    </div>
                </form>
            </div>
        </div>
    </AppLayout>
</template>

<style scoped>
.student-notice { padding: .85rem 1rem; border-radius: var(--radius-sm); font-size: var(--type-sm); overflow-wrap: anywhere; }
.student-overlay { position: fixed; inset: 0; z-index: 80; display: grid; place-items: center; padding: 1rem; background: rgb(19 32 51 / 45%); backdrop-filter: blur(3px); }
.student-drawer { width: min(640px, 100%); max-height: min(90dvh, 880px); height: auto; padding: clamp(18px, 3vw, 28px); overflow-y: auto; overscroll-behavior: contain; border: 1px solid var(--line); border-radius: 8px; background: var(--surface); color: var(--ink); box-shadow: 0 24px 80px rgb(15 23 42 / 25%); }
.student-drawer-header { position: sticky; top: calc(-1 * clamp(18px, 3vw, 28px)); z-index: 2; margin-top: calc(-1 * clamp(18px, 3vw, 28px)); padding-top: clamp(18px, 3vw, 28px); background: var(--surface); border-color: var(--line); }
.student-drawer-footer { position: sticky; bottom: calc(-1 * clamp(18px, 3vw, 28px)); z-index: 2; margin-bottom: calc(-1 * clamp(18px, 3vw, 28px)); padding-bottom: clamp(18px, 3vw, 28px); background: var(--surface); border-color: var(--line); }
.student-unsaved-note { align-self: center; margin-right: auto; color: var(--ink-soft); font-size: var(--type-meta); }
.student-drawer :deep(label), .student-drawer :deep(code) { overflow-wrap: anywhere; }
.student-drawer :deep(input), .student-drawer :deep(select) { max-width: 100%; color: var(--ink); background: var(--surface); border-color: var(--line-strong); }
.student-drawer :deep(input:focus-visible), .student-drawer :deep(select:focus-visible), .student-drawer button:focus-visible { outline: 3px solid var(--primary); outline-offset: 2px; }
.student-drawer :deep(.text-slate-900), .student-drawer :deep(.text-slate-700) { color: var(--ink); }
.student-drawer :deep(.text-slate-600), .student-drawer :deep(.text-slate-500), .student-drawer :deep(.text-slate-400) { color: var(--ink-soft); }
@media (max-width: 600px) { .student-overlay { padding: .75rem; } .student-drawer { max-height: 92dvh; border-radius: 8px; } }
.student-notice-success { color: var(--green); background: var(--green-soft); }
.student-notice-error { color: var(--red); background: var(--red-soft); }
.student-edit-context { margin: .3rem 0 0; color: var(--ink-soft); font-size: var(--type-meta); }
.student-notice-warning { color: var(--ink); background: var(--warning-soft); }

.student-page-title { margin: 0; color: var(--ink); font-size: var(--type-2xl); font-weight: var(--weight-semibold); line-height: 1.333; }
.student-page-summary { margin: 4px 0 0; color: var(--ink-soft); font-size: var(--type-sm); }
.student-header-actions { display: flex; flex-wrap: wrap; align-items: center; justify-content: flex-end; gap: 8px; }
.modal-close-button { flex: 0 0 auto; }

/* overflow: clip menjaga sudut lembar tanpa mematikan kepala tabel yang melekat. */
.student-sheet { overflow: clip; background: var(--surface); border: 1px solid var(--line); border-radius: var(--radius-md); }
.student-tabs { display: flex; gap: 4px; padding: 0 12px; overflow-x: auto; border-bottom: 1px solid var(--line); }
.student-tabs button { flex: none; min-height: 44px; padding: 10px 10px 8px; color: var(--ink-soft); background: none; border: 0; border-bottom: 2px solid transparent; font-size: var(--type-sm); font-weight: var(--weight-medium); white-space: nowrap; cursor: pointer; }
.student-tabs button:hover { background: var(--surface-subtle); }
.student-tabs b { margin-left: 4px; color: var(--ink); font-weight: var(--weight-bold); font-variant-numeric: tabular-nums; }
.student-tabs [aria-pressed='true'] { color: var(--ink); border-color: var(--primary); }
.student-tabs button:focus-visible { outline: 2px solid var(--primary); outline-offset: -2px; }
.student-filters { display: flex; flex-wrap: wrap; gap: 8px; padding: 10px 16px; border-bottom: 1px solid var(--line); }
.student-filters :is(input, select) { height: 36px; min-height: 36px; padding: 0 10px; color: var(--ink); background-color: var(--surface); border: 1px solid var(--line-strong); border-radius: var(--radius-sm); font-size: var(--type-sm); }
.student-filters input { flex: 0 1 300px; min-width: 0; }
.student-filters select { padding-right: 34px; }
.student-filters :is(input, select):focus-visible { outline: 2px solid var(--primary); outline-offset: 1px; }

@media (max-width: 720px) {
    .student-header-actions { justify-content: flex-start; width: 100%; }
    .student-action-add { order: 4; margin-left: auto; }
    .student-action-import { order: 3; }
    .student-filters { --control-height-sm: 44px; }
    .student-filters input { flex: 1 0 100%; }
    .student-filters select { flex: 1 1 0; }
    .student-filters :is(input, select) { height: 44px; min-height: 44px; font-size: var(--type-md); }
    .student-sheet :deep(.ss-page-btn) { min-width: 44px; height: 44px; }
}
</style>
