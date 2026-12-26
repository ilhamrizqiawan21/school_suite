<script setup lang="ts">
import { requestConfirmation } from '@/composables/useActionConfirmation';
import { useConfirmedDialogClose } from '@/composables/useUnsavedDialog';
import AppButton from '@/components/AppButton.vue';
import TeacherTable from './TeacherTable.vue';
import StateFeedback from '@/components/StateFeedback.vue';
import TablePagination from '@/components/TablePagination.vue';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import AppLayout from '../../../layouts/AppLayout.vue';
import type { Teacher, SharedProps } from '../../../types';

const props = defineProps<{
    teachers: {
        data: Teacher[];
        links: Array<{ url: string | null; label: string; active: boolean }>;
        total: number;
    };
    can_manage: boolean;
    can_link_accounts: boolean;
    account_candidates: Array<{
        id: number;
        name: string;
        email?: string | null;
        role?: string | null;
        role_label?: string | null;
        linked_teacher_id?: number | null;
    }>;
    stats: { total: number; active: number; inactive: number };
    retirement_stats: { upcoming: number; reached: number; missing: number };
    employment_statuses: string[];
    teaching_term?: string | null;
    no_account_count: number;
    filters: {
        search?: string;
        employment_status?: string;
        is_active?: string;
        retirement?: string;
        account?: string;
        without_assignment?: boolean;
    };
}>();

const page = usePage<SharedProps>();
const temporaryCredential = computed(() => page.props.temporary_credential);
const hideTemporaryCredential = ref(false);
const activeFilter = ref(props.filters.is_active ?? (props.filters.account || props.filters.retirement ? '' : '1'));
const editingId = ref<number | null>(null);
const employmentOptions = [...new Set(['PNS', 'PPPK', 'GTT', ...props.employment_statuses])];
const search = ref(props.filters.search || '');
const selectedStatus = ref(props.filters.employment_status || '');
const selectedRetirement = ref(props.filters.retirement || '');
const accountFilter = ref(props.filters.account || '');
const withoutAssignment = ref(props.filters.without_assignment ?? false);
const loadingList = ref(false);
const listError = ref(false);
const hasFilters = computed(() => Boolean(search.value || selectedStatus.value || selectedRetirement.value || accountFilter.value || withoutAssignment.value || activeFilter.value !== '1'));
const selectedTab = computed(() => accountFilter.value ? 'account' : selectedRetirement.value === 'upcoming' ? 'upcoming' : activeFilter.value === '0' ? 'inactive' : activeFilter.value === '1' && !selectedRetirement.value ? 'active' : '');
const filterTabs = computed(() => [
    { key: 'active', label: 'Aktif', count: props.stats.active },
    { key: 'inactive', label: 'Nonaktif', count: props.stats.inactive },
    { key: 'upcoming', label: 'Mendekati pensiun', count: props.retirement_stats.upcoming },
    { key: 'account', label: 'Tanpa akun', count: props.no_account_count },
]);

function selectTab(key: string) {
    activeFilter.value = key === 'inactive' ? '0' : key === 'account' ? '' : '1';
    selectedRetirement.value = key === 'upcoming' ? 'upcoming' : '';
    accountFilter.value = key === 'account' ? 'none' : '';
    applyFilters();
}

const showAddModal = ref(false);
const showImportModal = ref(false);
const activeOverlay = computed(() => showAddModal.value || showImportModal.value);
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
const handleOverlayKeydown = (event: KeyboardEvent) => {
    if (!activeOverlay.value) return;
    if (event.key === 'Escape') {
        if (showAddModal.value) void requestCloseForm();
        else showImportModal.value = false;
    }
    if (event.key !== 'Tab' || !overlayRoot.value) return;
    const focusable = Array.from(overlayRoot.value.querySelectorAll<HTMLElement>('button:not([disabled]), input:not([disabled]), select:not([disabled]), a[href]'));
    const first = focusable[0];
    const last = focusable.at(-1);
    if (first && last && ((event.shiftKey && document.activeElement === first) || (!event.shiftKey && document.activeElement === last))) {
        event.preventDefault();
        (event.shiftKey ? last : first).focus();
    }
};
onMounted(() => document.addEventListener('keydown', handleOverlayKeydown));
onBeforeUnmount(() => document.removeEventListener('keydown', handleOverlayKeydown));

const filterParams = () => ({
    search: search.value.trim(),
    is_active: activeFilter.value,
    employment_status: selectedStatus.value,
    retirement: selectedRetirement.value,
    account: accountFilter.value,
    without_assignment: withoutAssignment.value ? '1' : '',
});
const applyFilters = () => {
    listError.value = false;
    router.get('/akademik/guru', filterParams(), {
        preserveState: true,
        preserveScroll: true,
        replace: true,
        onStart: () => { loadingList.value = true; },
        onFinish: () => { loadingList.value = false; },
        onError: () => { listError.value = true; },
        onHttpException: () => { listError.value = true; return false; },
        onNetworkError: () => { listError.value = true; return false; },
    });
};

const form = useForm({
    nip: '',
    name: '',
    gender: 'L',
    phone: '',
    email: '',
    birth_date: '',
    employment_status: 'PNS',
    is_active: true,
    user_id: null as number | null,
});

const blankTeacher = form.data();
const requestCloseForm = useConfirmedDialogClose(form, () => {
    showAddModal.value = false;
    form.reset();
    form.clearErrors();
});
const openAdd = () => {
    editingId.value = null;
    form.defaults(blankTeacher);
    form.reset();
    form.clearErrors();
    showAddModal.value = true;
};
const openEdit = (teacher: Teacher) => {
    editingId.value = teacher.id;
    form.clearErrors();
    form.nip = teacher.nip ?? '';
    form.name = teacher.name;
    form.gender = teacher.gender;
    form.phone = teacher.phone ?? '';
    form.email = teacher.email ?? '';
    form.birth_date = teacher.birth_date ? teacher.birth_date.slice(0, 10) : '';
    form.employment_status = teacher.employment_status ?? '';
    form.is_active = teacher.is_active;
    form.user_id = teacher.user_id ?? null;
    form.defaults();
    showAddModal.value = true;
};
const submitAdd = () => {
    const options = { preserveScroll: true, onSuccess: () => { showAddModal.value = false; form.reset(); } };
    if (editingId.value) form.put(`/akademik/guru/${editingId.value}`, options);
    else form.post('/akademik/guru', options);
};
const resetFilters = () => {
    search.value = '';
    selectedStatus.value = '';
    activeFilter.value = '1';
    selectedRetirement.value = '';
    accountFilter.value = '';
    withoutAssignment.value = false;
    applyFilters();
};
const exportUrl = () => '/akademik/guru/export/excel?' + new URLSearchParams(filterParams());
const resetPassword = async (teacher: Teacher) => {
    if (!['default', 'changed'].includes(teacher.account_status ?? '') || !await requestConfirmation(`Buat sandi sementara baru untuk ${teacher.name}? Sampaikan sandi secara pribadi kepada guru.`)) return;
    router.post(`/akademik/guru/${teacher.id}/reset-password`, {}, { preserveScroll: true });
};
const deleteTeacher = async (teacher: Teacher) => {
    if (!await requestConfirmation(`Hapus data guru ${teacher.name}? Penghapusan ditolak jika ada penugasan atau riwayat akademik. Akun pengguna tetap tersedia.`)) return;
    router.delete(`/akademik/guru/${teacher.id}`, { preserveScroll: true });
};

const importForm = useForm({
    csv_file: null as File | null,
});

const handleFileUpload = (e: Event) => {
    const target = e.target as HTMLInputElement;
    if (target.files && target.files[0]) {
        importForm.csv_file = target.files[0];
    }
};

const submitImport = () => {
    importForm.post('/akademik/guru/import/preview', {
        onSuccess: () => {
            showImportModal.value = false;
            importForm.reset();
        },
    });
};
</script>

<template>
    <AppLayout title="Data Guru & Tenaga Kependidikan">
        <Head title="Data Guru" />

        <div class="view teacher-page space-y-5">
            <div class="page-heading compact-heading">
                <div>
                    <h1 class="teacher-page-title">Data guru</h1>
                    <p v-if="teaching_term">Penugasan mengajar · {{ teaching_term }}</p>

                </div>
                <div class="teacher-header-actions">
                    <AppButton variant="primary" icon="plus" v-if="can_manage" type="button" class="teacher-action-button teacher-action-add" @click="openAdd">

                        Tambah guru
                    </AppButton>
                    <AppButton variant="secondary" v-if="can_manage" type="button" @click="showImportModal = true" class="teacher-action-button teacher-action-import"><template #icon><svg class="w-4 h-4 text-[var(--ink-soft)]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12" />
                        </svg></template>

                        Impor data
                    </AppButton>
                    <AppButton variant="secondary" icon="excel" as="a" :href="exportUrl()" class="teacher-action-button teacher-action-excel" aria-label="Ekspor Excel" title="Ekspor Excel"><span>Ekspor Excel</span></AppButton>
                    <AppButton variant="secondary" as="a" v-if="can_manage" href="/akademik/guru/template?format=xlsx" class="teacher-action-button">Unduh template</AppButton>
                </div>
            </div>

            <div v-if="page.props.flash?.message" class="panel p-4" role="status">{{ page.props.flash.message }}</div>
            <div v-if="temporaryCredential && !hideTemporaryCredential" class="panel border-amber-200 bg-amber-50 p-4 text-amber-950" role="alert">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <strong>Sandi sementara untuk {{ temporaryCredential.subject }}</strong>
                        <p class="mt-1 text-sm">Tampilan ini hanya muncul sekali selama 5 menit. Sampaikan melalui kanal aman, lalu tutup panel ini.</p>
                        <code class="mt-3 inline-block rounded bg-[var(--surface)] px-3 py-2 text-base font-semibold ">{{ temporaryCredential.password }}</code>
                    </div>
                    <AppButton variant="ghost" icon-only icon="close" type="button" class="underline" @click="hideTemporaryCredential = true">Tutup</AppButton>
                </div>
            </div>
            <div v-if="page.props.errors?.teacher" class="panel p-4 text-red-700" role="alert">{{ page.props.errors.teacher }}</div>
            <div class="panel">
                <div class="flex flex-wrap items-center gap-2 p-4" role="group" aria-label="Filter guru">
                    <AppButton v-for="tab in filterTabs" :key="tab.key" :variant="selectedTab === tab.key ? 'primary' : 'secondary'"
                        type="button" :aria-pressed="selectedTab === tab.key" :disabled="loadingList" @click="selectTab(tab.key)">
                        {{ tab.label }} <span v-if="tab.count">{{ tab.count }}</span>
                    </AppButton>
                </div>
                <form class="toolbar teacher-filterbar p-4" @submit.prevent="applyFilters">
                    <label class="table-search search-control-shell">
                        <input v-model="search" maxlength="150" type="search" aria-label="Cari nama, NIP, atau email" placeholder="Cari nama, NIP, atau email" />
                    </label>
                    <label v-if="teaching_term" class="flex min-h-11 items-center gap-2">
                        <input v-model="withoutAssignment" type="checkbox" @change="applyFilters" /> Tanpa penugasan
                    </label>
                    <select v-model="selectedStatus" aria-label="Status kepegawaian" class="teacher-filter-select" @change="applyFilters">
                        <option value="">Semua status kepegawaian</option>
                        <option v-for="status in employmentOptions" :key="status" :value="status">{{ status }}</option>
                    </select>
                    <AppButton variant="secondary" type="submit" :loading="loadingList">Cari</AppButton>
                    <AppButton v-if="hasFilters" variant="ghost" type="button" :disabled="loadingList" @click="resetFilters">Atur ulang filter</AppButton>
                </form>
                <StateFeedback v-if="listError" state="error" title="Data guru gagal dimuat" @retry="applyFilters" />
                <StateFeedback v-else-if="loadingList" state="loading" title="Memuat data guru" />
                <TeacherTable v-else-if="teachers.data.length" :teachers="teachers.data" :can-manage="can_manage" :has-term="Boolean(teaching_term)"
                    @edit="openEdit" @reset="resetPassword" @remove="deleteTeacher" />
                <StateFeedback v-else :state="hasFilters || stats.total ? 'filtered-empty' : 'empty'"
                    :title="hasFilters || stats.total ? 'Tidak ada guru yang cocok' : 'Belum ada data guru'"
                    :action-label="hasFilters ? 'Atur ulang filter' : !stats.total && can_manage ? 'Tambah guru' : undefined"
                    @action="hasFilters ? resetFilters() : openAdd()" />
                <TablePagination v-if="!loadingList && !listError && teachers.data.length" :links="teachers.links" :summary="`Total ${teachers.total} guru`" />
            </div>
        </div>

        <!-- Modal Tambah Guru -->
        <div v-if="can_manage && showAddModal" ref="overlayRoot" role="dialog" aria-modal="true" aria-labelledby="teacher-form-title" class="teacher-overlay">
            <div class="teacher-drawer space-y-4">
                <div class="flex items-center justify-between border-b pb-3">
                    <h3 id="teacher-form-title" class="text-lg font-bold text-[var(--ink)]">{{ editingId ? 'Ubah Data Guru' : 'Tambah Guru Baru' }}</h3>
                    <AppButton variant="ghost" type="button" @click="requestCloseForm" class="teacher-close" aria-label="Tutup formulir guru">✕</AppButton>
                </div>

                <form @submit.prevent="submitAdd" class="space-y-3">
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label for="teacher-form-nip" class="block text-meta font-semibold text-[var(--ink-soft)] mb-1">NIP</label>
                            <input id="teacher-form-nip" v-model="form.nip" type="text" class="w-full px-3 py-2 text-sm border rounded-lg" />
                            <div v-if="form.errors.nip" class="text-meta text-red-600 mt-1">{{ form.errors.nip }}</div>
                        </div>
                        <div>
                            <label for="teacher-form-gender" class="block text-meta font-semibold text-[var(--ink-soft)] mb-1">Jenis kelamin *</label>
                            <select id="teacher-form-gender" v-model="form.gender" class="w-full px-3 py-2 text-sm border rounded-lg bg-[var(--surface)]">
                                <option value="L">Laki-laki (L)</option>
                                <option value="P">Perempuan (P)</option>
                            </select>
                        </div>
                    </div>

                    <div>
                        <label for="teacher-form-name" class="block text-meta font-semibold text-[var(--ink-soft)] mb-1">Nama lengkap & gelar *</label>
                        <input id="teacher-form-name" v-model="form.name" type="text" required class="w-full px-3 py-2 text-sm border rounded-lg" />
                        <div v-if="form.errors.name" class="text-meta text-red-600 mt-1">{{ form.errors.name }}</div>
                    </div>

                    <div>
                        <label for="teacher-form-birth-date" class="block text-meta font-semibold text-[var(--ink-soft)] mb-1">Tanggal lahir</label>
                        <input id="teacher-form-birth-date" v-model="form.birth_date" type="date" class="w-full px-3 py-2 text-sm border rounded-lg" />
                        <p class="mt-1 text-meta text-[var(--ink-soft)]">Tanggal pensiun dihitung pada ulang tahun ke-60.</p>
                        <div v-if="form.errors.birth_date" class="text-meta text-red-600 mt-1">{{ form.errors.birth_date }}</div>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label for="teacher-form-email" class="block text-meta font-semibold text-[var(--ink-soft)] mb-1">Email</label>
                            <input id="teacher-form-email" v-model="form.email" type="email" class="w-full px-3 py-2 text-sm border rounded-lg" />
                        </div>
                        <div>
                            <label for="teacher-form-phone" class="block text-meta font-semibold text-[var(--ink-soft)] mb-1">No. HP / WhatsApp</label>
                            <input id="teacher-form-phone" v-model="form.phone" type="text" class="w-full px-3 py-2 text-sm border rounded-lg" />
                        </div>
                    </div>

                    <div>
                        <label for="teacher-form-employment" class="block text-meta font-semibold text-[var(--ink-soft)] mb-1">Status kepegawaian</label>
                        <select id="teacher-form-employment" v-model="form.employment_status" class="w-full px-3 py-2 text-sm border rounded-lg bg-[var(--surface)]">
                            <option value="">Belum diisi</option>
                            <option v-for="status in employmentOptions" :key="status" :value="status">{{ status }}</option>
                        </select>
                    </div>

                    <label class="flex items-center gap-2 text-sm"><input v-model="form.is_active" type="checkbox" /> Data guru aktif</label>
                    <div v-if="can_link_accounts" class="space-y-1">
                        <label for="teacher-form-account" class="block text-meta font-semibold text-[var(--ink-soft)]">Akun login (opsional)</label>
                        <select id="teacher-form-account" v-model="form.user_id" class="w-full px-3 py-2 text-sm border rounded-lg bg-[var(--surface)]">
                            <option :value="null">Tidak ditautkan</option>
                            <option
                                v-for="account in account_candidates"
                                :key="account.id"
                                :value="account.id"
                                :disabled="Boolean(account.linked_teacher_id && account.linked_teacher_id !== editingId)"
                            >
                                {{ account.name }} · {{ account.role_label || account.role }}{{ account.linked_teacher_id && account.linked_teacher_id !== editingId ? ' · sudah ditautkan' : '' }}
                            </option>
                        </select>
                        <p class="text-meta text-[var(--ink-soft)]">Staf TU/operator yang ditautkan tetap mempertahankan akses TU dan memperoleh akses guru.</p>
                        <div v-if="form.errors.user_id" class="text-meta text-red-600 mt-1">{{ form.errors.user_id }}</div>
                    </div>
                    <p v-else class="text-meta text-[var(--ink-soft)]">Status ini berlaku untuk data guru. Penautan akun login hanya dapat dilakukan admin.</p>
                    <ul v-if="Object.keys(form.errors).length" class="text-sm text-red-700" role="alert"><li v-for="(error, field) in form.errors" :key="field">{{ error }}</li></ul>
                    <div class="flex justify-end gap-2 pt-3 border-t">
                        <AppButton variant="secondary" type="button" @click="requestCloseForm" >
                            Batal
                        </AppButton>
                        <AppButton variant="primary" :loading="form.processing" type="submit" :disabled="form.processing" >
                            Simpan Data
                        </AppButton>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal Impor Excel / CSV Guru -->
        <div v-if="can_manage && showImportModal" ref="overlayRoot" role="dialog" aria-modal="true" aria-labelledby="teacher-import-title" class="teacher-overlay">
            <div class="teacher-drawer space-y-4">
                <div class="flex items-center justify-between border-b pb-3">
                    <h3 id="teacher-import-title" class="text-lg font-bold text-[var(--ink)]">Impor Massal Pendidik</h3>
                    <AppButton variant="ghost" type="button" @click="showImportModal = false" class="teacher-close" aria-label="Tutup formulir impor guru">✕</AppButton>
                </div>

                <div class="p-3 bg-indigo-50 border border-indigo-100 rounded-lg text-meta text-indigo-800 space-y-1">
                    <div class="font-semibold">Format Kolom Header:</div>
                    <code class="block font-mono text-meta text-indigo-900">nip,name,gender,birth_date,phone,email,employment_status</code>
                    <p>Maksimal 5 MB dan 1.000 guru per berkas. Data diperiksa sebelum disimpan. Impor tidak membuat akun login.</p>
                    <AppButton icon="excel" keep-label as="a" href="/akademik/guru/template?format=xlsx" class="inline-block mt-2 font-medium text-indigo-600 underline">Template Excel</AppButton>
                    <AppButton icon="excel" keep-label as="a" href="/akademik/guru/template" class="inline-block mt-2 font-medium text-indigo-600 underline">Unduh Berkas Template CSV</AppButton>
                </div>

                <form @submit.prevent="submitImport" class="space-y-4">
                    <div>
                        <label for="teacher-import-file" class="block text-meta font-semibold text-[var(--ink-soft)] mb-1">Pilih berkas Excel / CSV *</label>
                        <input id="teacher-import-file" type="file" accept=".csv,.txt,.xlsx" @change="handleFileUpload" required class="w-full text-sm border rounded-lg p-2" />
                        <div v-if="importForm.errors.csv_file" class="text-meta text-red-600 mt-1 font-medium">{{ importForm.errors.csv_file }}</div>
                    </div>

                    <div class="flex justify-end gap-2 pt-3 border-t">
                        <AppButton variant="secondary" type="button" @click="showImportModal = false" >
                            Batal
                        </AppButton>
                        <AppButton variant="primary" :loading="importForm.processing" type="submit" :disabled="importForm.processing" >
                            Lanjut ke preview
                        </AppButton>
                    </div>
                </form>
            </div>
        </div>
    </AppLayout>
</template>

<style scoped>
.teacher-overlay { position: fixed; inset: 0; z-index: 80; display: grid; place-items: center; padding: 1rem; background: rgb(19 32 51 / 45%); backdrop-filter: blur(3px); }
.teacher-drawer { width: min(640px, 100%); max-height: min(90dvh, 880px); height: auto; padding: clamp(18px, 3vw, 28px); overflow-y: auto; overscroll-behavior: contain; border: 1px solid var(--line); border-radius: 8px; background: var(--surface); color: var(--ink); box-shadow: 0 24px 80px rgb(15 23 42 / 25%); }
.teacher-drawer input:not([type="checkbox"]), .teacher-drawer select { max-width: 100%; color: var(--ink); background: var(--surface); border-color: var(--line-strong); }
.teacher-drawer .text-slate-900, .teacher-drawer .text-slate-700 { color: var(--ink); }
.teacher-drawer .text-slate-600, .teacher-drawer .text-slate-500, .teacher-drawer .text-slate-400 { color: var(--ink-soft); }
.teacher-drawer button:focus-visible, .teacher-drawer input:focus-visible, .teacher-drawer select:focus-visible { outline: 3px solid var(--primary); outline-offset: 2px; }
.teacher-close { flex: 0 0 auto; }
.teacher-page { min-width: 0; }
.teacher-page-kicker { margin: 0 0 .3rem; color: var(--primary); font-size: var(--type-meta); font-weight: var(--weight-bold); }
.teacher-page-title { margin: 0; color: var(--ink); font-size: var(--type-2xl); font-weight: var(--weight-semibold); letter-spacing: -.01em; line-height: 1.333; }
.teacher-page-summary { max-width: 620px; margin: .45rem 0 0; color: var(--ink-soft); font-size: var(--type-md); line-height: 1.55; }
.teacher-header-actions { display: flex; align-items: center; justify-content: flex-end; gap: .5rem; flex-wrap: wrap; }
.teacher-stat { display: grid; gap: .3rem; min-width: 0; padding: 1rem 1.2rem; border-top: 3px solid transparent; }
.teacher-stat span { color: var(--ink-soft); font-size: var(--type-sm); font-weight: var(--weight-semibold); }
.teacher-stat strong { color: var(--ink); font-size: var(--type-2xl); font-weight: var(--weight-bold); line-height: 1.1; }
.teacher-stat small { color: var(--ink-faint); font-size: var(--type-meta); line-height: 1.4; }
.teacher-stat-total { border-top-color: #3269bc; background: color-mix(in srgb, #3269bc 7%, var(--surface)); }
.teacher-stat-active { border-top-color: #3d9b78; background: color-mix(in srgb, #3d9b78 7%, var(--surface)); }
.teacher-stat-inactive { border-top-color: #ad7c2b; background: color-mix(in srgb, #ad7c2b 7%, var(--surface)); }
.teacher-retirement-summary { display: grid; grid-template-columns: 1.4fr 1fr 1fr; gap: 1px; overflow: hidden; border: 1px solid var(--line); border-radius: var(--radius); background: var(--line); }
.teacher-retirement-summary > div { display: grid; gap: .2rem; padding: .78rem 1rem; background: var(--surface); }
.teacher-retirement-summary span { color: var(--ink-soft); font-size: var(--type-meta); }
.teacher-retirement-summary strong { color: var(--ink); font-size: 1.125rem; line-height: 1.1; }
.teacher-retirement-summary strong.is-warning { color: var(--gold); }
.teacher-filterbar { gap: .75rem; }
.teacher-filterbar :deep(.table-search) { flex: 1 1 280px; min-width: 230px; }
.teacher-filter-select { min-height: 44px; flex: 1 1 160px; min-width: 150px; padding: .65rem .75rem; border: 1px solid var(--line-strong); border-radius: 8px; background: var(--surface); color: var(--ink); font-size: var(--type-control); }
.teacher-row-actions { margin-top: .55rem; }
@media (max-width: 720px) {
    .teacher-header-actions { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); width: 100%; }
    .teacher-action-add { grid-column: 1 / -1; }
    .teacher-action-button { width: 100%; }
    .teacher-retirement-summary { grid-template-columns: 1fr 1fr; }
    .teacher-retirement-summary > div:first-child { grid-column: 1 / -1; }
    .teacher-filterbar { align-items: stretch; }
    .teacher-filterbar :deep(.table-search) { min-width: 0; }
    .teacher-filter-select { width: 100%; min-width: 0; }
}
@media (max-width: 640px) {
    .teacher-page :deep(.page-heading) { align-items: stretch; flex-direction: column; gap: 1rem; }
}
@media (max-width: 600px) { .teacher-overlay { padding: .75rem; }.teacher-drawer { max-height: 92dvh; border-radius: 8px; }.teacher-drawer .grid-cols-2 { grid-template-columns: 1fr; } }
/* Center employment, homeroom, account status, and action columns. */
</style>
