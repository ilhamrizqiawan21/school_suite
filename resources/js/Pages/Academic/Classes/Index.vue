<script setup lang="ts">
import { requestConfirmation } from '@/composables/useActionConfirmation';
import { useConfirmedDialogClose } from '@/composables/useUnsavedDialog';
import AppButton from '@/components/AppButton.vue';
import ClassTable from './ClassTable.vue';
import StateFeedback from '@/components/StateFeedback.vue';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import AppLayout from '../../../layouts/AppLayout.vue';
import type { ClassGroup, Teacher, SharedProps } from '../../../types';

interface AcademicYearItem {
    id: number;
    name: string;
    start_date: string;
    end_date: string;
    is_active: boolean;
}

const props = defineProps<{
    academic_years: AcademicYearItem[];
    active_year?: AcademicYearItem | null;
    classes: ClassGroup[];
    teachers: Teacher[];
    can_manage: boolean;
    terms: Array<{ id: number; name: string; is_active: boolean }>;
    active_term?: { id: number; name: string; is_active: boolean } | null;
}>();

const page = usePage<SharedProps>();
const search = ref('');
const grade = ref('');
const selectedTerm = ref(props.active_term?.id ? String(props.active_term.id) : '');
const editingId = ref<number | null>(null);
const condition = ref('');
const periodLoading = ref(false);
const periodError = ref(false);
const visibleClasses = computed(() => {
    const query = search.value.trim().toLocaleLowerCase('id');
    return props.classes.filter(group =>
        (!grade.value || group.grade_level === Number(grade.value))
        && (!query || [group.name, group.homeroom_teacher?.name].some(value => value?.toLocaleLowerCase('id').includes(query)))
        && (condition.value !== 'unassigned' || !group.homeroom_teacher_id)
        && (condition.value !== 'over' || (group.enrollments_count ?? 0) > group.capacity),
    );
});
const hasFilters = computed(() => Boolean(search.value || grade.value || condition.value));
const resetFilters = () => { search.value = ''; grade.value = ''; condition.value = ''; };
const selectedYear = ref(props.active_year?.id ? String(props.active_year.id) : '');

const showAddClassModal = ref(false);
const showAssignHomeroomModal = ref(false);
const selectedClassForHomeroom = ref<ClassGroup | null>(null);
const eligibleHomeroomTeachers = computed(() => props.teachers.filter(teacher => !props.classes.some(group =>
    group.id !== selectedClassForHomeroom.value?.id && group.homeroom_teacher_id === teacher.id,
)));
const activeOverlay = computed(() => showAddClassModal.value || showAssignHomeroomModal.value);
const overlayRoot = ref<HTMLElement | null>(null);
let overlayTrigger: HTMLElement | null = null;
watch(activeOverlay, async (open) => {
    if (open) {
        overlayTrigger = document.activeElement instanceof HTMLElement ? document.activeElement : null;
        await nextTick();
        overlayRoot.value?.querySelector<HTMLElement>('input, select, button')?.focus();
    } else {
        await nextTick();
        overlayTrigger?.focus();
        overlayTrigger = null;
    }
});
const handleOverlayKeydown = (event: KeyboardEvent) => {
    if (!activeOverlay.value) return;
    if (event.key === 'Escape') {
        if (showAddClassModal.value) void requestCloseClassForm();
        else showAssignHomeroomModal.value = false;
    }
    if (event.key !== 'Tab' || !overlayRoot.value) return;
    const focusable = Array.from(overlayRoot.value.querySelectorAll<HTMLElement>('button:not([disabled]), input:not([disabled]), select:not([disabled])'));
    const first = focusable[0];
    const last = focusable.at(-1);
    if (first && last && ((event.shiftKey && document.activeElement === first) || (!event.shiftKey && document.activeElement === last))) {
        event.preventDefault();
        (event.shiftKey ? last : first).focus();
    }
};
onMounted(() => document.addEventListener('keydown', handleOverlayKeydown));
onBeforeUnmount(() => document.removeEventListener('keydown', handleOverlayKeydown));

function changePeriod(termId?: string) {
    periodError.value = false;
    router.get('/akademik/kelas', { academic_year_id: selectedYear.value, term_id: termId || undefined }, {
        preserveScroll: true,
        onStart: () => { periodLoading.value = true; },
        onFinish: () => { periodLoading.value = false; },
        onError: () => { periodError.value = true; },
        onHttpException: () => { periodError.value = true; return false; },
        onNetworkError: () => { periodError.value = true; return false; },
    });
}
const changeYear = () => { selectedTerm.value = ''; changePeriod(); };
const changeTerm = () => changePeriod(selectedTerm.value);
const openAdd = () => { editingId.value = null; classForm.defaults(blankClass); classForm.reset(); classForm.clearErrors(); showAddClassModal.value = true; };
const openEdit = (cls: ClassGroup) => {
    editingId.value = cls.id;
    classForm.clearErrors();
    classForm.name = cls.name;
    classForm.grade_level = cls.grade_level;
    classForm.capacity = cls.capacity;
    classForm.defaults();
    showAddClassModal.value = true;
};
const deleteClass = async (cls: ClassGroup) => {
    if (!await requestConfirmation(`Hapus rombel ${cls.name}? Rombel dengan wali kelas, penugasan, atau riwayat akademik tidak dapat dihapus.`)) return;
    router.delete(`/akademik/kelas/${cls.id}`, { preserveScroll: true });
};

const classForm = useForm({
    academic_year_id: props.active_year?.id ? String(props.active_year.id) : '',
    grade_level: 7,
    name: '',
    homeroom_teacher_id: '',
    capacity: 32,
});

const blankClass = classForm.data();
const requestCloseClassForm = useConfirmedDialogClose(classForm, () => {
    showAddClassModal.value = false;
    classForm.reset();
    classForm.clearErrors();
});

const submitAddClass = () => {
    classForm.academic_year_id = selectedYear.value;
    const options = {
        preserveScroll: true,
        onSuccess: () => { showAddClassModal.value = false; classForm.reset('name', 'homeroom_teacher_id'); },
    };
    if (editingId.value) classForm.put(`/akademik/kelas/${editingId.value}`, options);
    else classForm.post('/akademik/kelas', options);
};

const homeroomForm = useForm({
    teacher_id: '',
});

const openHomeroomModal = (cls: ClassGroup) => {
    selectedClassForHomeroom.value = cls;
    homeroomForm.clearErrors();
    homeroomForm.teacher_id = cls.homeroom_teacher_id ? String(cls.homeroom_teacher_id) : '';
    showAssignHomeroomModal.value = true;
};

const submitAssignHomeroom = () => {
    if (!selectedClassForHomeroom.value || homeroomForm.processing) return;

    homeroomForm.post(`/akademik/kelas/${selectedClassForHomeroom.value.id}/wali-kelas`, {
        preserveScroll: true,
        onSuccess: () => {
            showAssignHomeroomModal.value = false;
        },
    });
};
</script>

<template>
    <AppLayout title="Rombongan Belajar & Penugasan Wali Kelas">
        <Head title="Rombongan Belajar" />

        <div class="view class-page space-y-5">
            <div class="page-heading compact-heading">
                <div>
                    <h1 class="class-page-title">Rombel</h1>
                </div>

                <div class="class-heading-controls flex flex-wrap items-center gap-3">
                    <AppButton variant="primary" icon="plus" v-if="can_manage" type="button" class="class-action-button class-action-add" :disabled="!selectedYear" @click="openAdd">Tambah rombel</AppButton>
                </div>
            </div>

            <div v-if="academic_years.length" class="flex flex-wrap items-center gap-3">
                    <div class="flex items-center gap-2">
                        <label for="class-year-select" class="class-heading-label text-meta font-semibold">Tahun Ajaran:</label>
                        <select
                            id="class-year-select"
                            aria-label="Tahun ajaran"
                            v-model="selectedYear" :disabled="periodLoading"
                            @change="changeYear"
                            class="class-heading-select"
                        >
                            <option v-for="y in academic_years" :key="y.id" :value="String(y.id)">
                                {{ y.name }} {{ y.is_active ? '(Aktif)' : '' }}
                            </option>
                        </select>
                    </div>
                    <select v-if="terms.length" v-model="selectedTerm" :disabled="periodLoading" aria-label="Semester" class="class-heading-select" @change="changeTerm"><option v-for="term in terms" :key="term.id" :value="String(term.id)">{{ term.name }}{{ term.is_active ? ' (Aktif)' : '' }}</option></select>
            </div>
            <div v-if="page.props.flash?.message" class="panel p-4" role="status">{{ page.props.flash.message }}</div>
            <div v-if="page.props.errors?.class_group" class="panel p-4 text-red-700" role="alert">{{ page.props.errors.class_group }}</div>
            <p v-if="!active_year" class="panel p-4">Belum ada tahun ajaran. Atur tahun ajaran melalui Pengaturan Akademik terlebih dahulu.</p>
            <p v-else-if="!active_term" class="panel p-4">Tahun ajaran ini belum memiliki semester.</p>
            <div v-if="active_year" class="panel">
                <div class="flex flex-wrap items-center gap-3 p-4">
                    <label class="class-search-field search-control-shell">
                        <input v-model="search" aria-label="Cari rombel atau wali kelas" placeholder="Cari rombel atau wali kelas" type="search" />
                    </label>
                    <select v-model="grade" aria-label="Filter tingkat" class="class-heading-select">
                        <option value="">Semua tingkat</option>
                        <option v-for="level in [...new Set(classes.map(group => group.grade_level))]" :key="level" :value="String(level)">Tingkat {{ level }}</option>
                    </select>
                    <select v-model="condition" aria-label="Kondisi rombel" class="class-heading-select">
                        <option value="">Semua rombel</option>
                        <option value="unassigned">Tanpa wali kelas</option>
                        <option v-if="active_term" value="over">Melebihi kapasitas</option>
                    </select>
                    <AppButton v-if="hasFilters" variant="ghost" type="button" @click="resetFilters">Atur ulang filter</AppButton>
                </div>
                <StateFeedback v-if="periodError" state="error" title="Rombel gagal dimuat" @retry="changeTerm" />
                <StateFeedback v-else-if="periodLoading" state="loading" title="Memuat rombel" />
                <template v-else-if="visibleClasses.length">
                    <ClassTable :classes="visibleClasses" :can-manage="can_manage" :has-term="Boolean(active_term)"
                        @homeroom="openHomeroomModal" @edit="openEdit" @remove="deleteClass" />
                    <p class="class-filter-count px-4 py-3" role="status">{{ visibleClasses.length }} dari {{ classes.length }} rombel ditampilkan</p>
                </template>
                <StateFeedback v-else :state="hasFilters ? 'filtered-empty' : 'empty'"
                    :title="hasFilters ? 'Tidak ada rombel yang cocok' : 'Belum ada rombel'"
                    :action-label="hasFilters ? 'Atur ulang filter' : can_manage ? 'Tambah rombel' : undefined"
                    @action="hasFilters ? resetFilters() : openAdd()" />
            </div>
        </div>

        <!-- Modal Tambah Rombel -->
        <div v-if="can_manage && showAddClassModal" ref="overlayRoot" role="dialog" aria-modal="true" aria-labelledby="class-form-title" class="class-overlay">
            <div class="class-drawer space-y-4">
                <div class="flex items-center justify-between border-b pb-3">
                    <h3 id="class-form-title" class="text-lg font-bold text-[var(--ink)]">{{ editingId ? 'Ubah Rombongan Belajar' : 'Tambah Rombongan Belajar' }}</h3>
                    <AppButton variant="ghost" type="button" @click="requestCloseClassForm" class="class-close" aria-label="Tutup formulir rombel">✕</AppButton>
                </div>

                <form @submit.prevent="submitAddClass" class="space-y-3">
                    <div>
                        <label for="class-grade" class="block text-meta font-semibold text-[var(--ink-soft)] mb-1">Tingkat kelas *</label>
                        <select id="class-grade" v-model="classForm.grade_level" class="w-full px-3 py-2 text-sm border rounded-lg bg-[var(--surface)]">
                            <option v-for="level in 12" :key="level" :value="level">Kelas {{ level }}</option>
                        </select>
                    </div>

                    <div>
                        <label for="class-name" class="block text-meta font-semibold text-[var(--ink-soft)] mb-1">Nama rombel *</label>
                        <input id="class-name" v-model="classForm.name" type="text" placeholder="7A, 8B, X MIPA 1" required class="w-full px-3 py-2 text-sm border rounded-lg" />
                        <div v-if="classForm.errors.name" class="text-meta text-red-600 mt-1">{{ classForm.errors.name }}</div>
                    </div>

                    <div>
                        <label for="class-capacity" class="block text-meta font-semibold text-[var(--ink-soft)] mb-1">Kapasitas maksimal siswa</label>
                        <input id="class-capacity" v-model="classForm.capacity" type="number" min="1" max="60" required class="w-full px-3 py-2 text-sm border rounded-lg" />
                    </div>

                    <div v-if="!editingId">
                        <label for="class-homeroom" class="block text-meta font-semibold text-[var(--ink-soft)] mb-1">Wali kelas (opsional)</label>
                        <select id="class-homeroom" v-model="classForm.homeroom_teacher_id" class="w-full px-3 py-2 text-sm border rounded-lg bg-[var(--surface)]">
                            <option value="">(Belum ditetapkan)</option>
                            <option v-for="t in teachers" :key="t.id" :value="String(t.id)">{{ t.name }} ({{ t.nip || 'Non-NIP' }})</option>
                        </select>
                        <div v-if="classForm.errors.homeroom_teacher_id" class="text-meta text-red-600 mt-1">{{ classForm.errors.homeroom_teacher_id }}</div>
                    </div>

                    <ul v-if="Object.keys(classForm.errors).length" role="alert" class="text-sm text-red-700"><li v-for="(error, field) in classForm.errors" :key="field">{{ error }}</li></ul>
                    <p v-if="editingId" class="text-meta text-[var(--ink-soft)]">Tahun ajaran tetap. Tingkat kelas dengan siswa atau penugasan tidak dapat diubah.</p>
                    <div class="flex justify-end gap-2 pt-3 border-t">
                        <AppButton variant="secondary" type="button" @click="requestCloseClassForm" >
                            Batal
                        </AppButton>
                        <AppButton variant="primary" :loading="classForm.processing" type="submit" :disabled="classForm.processing" >
                            {{ classForm.processing ? 'Menyimpan…' : 'Simpan Rombel' }}
                        </AppButton>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal Tetapkan Wali Kelas -->
        <div v-if="can_manage && showAssignHomeroomModal && selectedClassForHomeroom" ref="overlayRoot" role="dialog" aria-modal="true" aria-labelledby="homeroom-form-title" class="class-overlay">
            <div class="class-drawer space-y-4">
                <div class="flex items-center justify-between border-b pb-3">
                    <h3 id="homeroom-form-title" class="text-lg font-bold text-[var(--ink)]">{{ selectedClassForHomeroom.homeroom_teacher_id ? 'Ubah' : 'Tetapkan' }} wali kelas {{ selectedClassForHomeroom.name }}</h3>
                    <AppButton variant="ghost" type="button" @click="showAssignHomeroomModal = false" class="class-close" aria-label="Tutup formulir wali kelas">✕</AppButton>
                </div>

                <form @submit.prevent="submitAssignHomeroom" class="space-y-4">
                    <div>
                        <label for="class-homeroom-teacher" class="block text-meta font-semibold text-[var(--ink-soft)] mb-1">Pilih guru sebagai wali kelas</label>
                        <select id="class-homeroom-teacher" v-model="homeroomForm.teacher_id" class="w-full px-3 py-2 text-sm border rounded-lg bg-[var(--surface)]">
                            <option value="">Tanpa wali kelas / lepaskan penetapan</option>
                            <option v-for="t in eligibleHomeroomTeachers" :key="t.id" :value="String(t.id)">{{ t.name }} ({{ t.nip || 'Non-NIP' }})</option>
                        </select>
                        <div v-if="homeroomForm.errors.teacher_id" class="text-meta text-red-600 mt-1">{{ homeroomForm.errors.teacher_id }}</div>
                    </div>

                    <div class="flex justify-end gap-2 pt-3 border-t">
                        <AppButton variant="secondary" type="button" @click="showAssignHomeroomModal = false" >
                            Batal
                        </AppButton>
                        <AppButton variant="primary" :loading="homeroomForm.processing" type="submit" :disabled="homeroomForm.processing" >
                            {{ homeroomForm.processing ? 'Menyimpan…' : 'Simpan Penetapan' }}
                        </AppButton>
                    </div>
                </form>
            </div>
        </div>
    </AppLayout>
</template>

<style scoped>
.class-overlay { position: fixed; inset: 0; z-index: 80; display: grid; place-items: center; padding: 1rem; background: rgb(19 32 51 / 45%); backdrop-filter: blur(3px); }
.class-drawer { width: min(520px, 100%); max-height: min(90dvh, 860px); height: auto; padding: clamp(18px, 3vw, 28px); overflow-y: auto; overscroll-behavior: contain; border: 1px solid var(--line); border-radius: 8px; background: var(--surface); color: var(--ink); box-shadow: 0 24px 80px rgb(15 23 42 / 25%); }
.class-drawer input, .class-drawer select { max-width: 100%; color: var(--ink); background: var(--surface); border-color: var(--line-strong); }
.class-drawer .text-slate-900, .class-drawer .text-slate-700 { color: var(--ink); }
.class-drawer .text-slate-600, .class-drawer .text-slate-500, .class-drawer .text-slate-400 { color: var(--ink-soft); }
.class-drawer button:focus-visible, .class-drawer input:focus-visible, .class-drawer select:focus-visible { outline: 3px solid var(--primary); outline-offset: 2px; }
.class-close { flex: 0 0 auto; }
.class-page { min-width: 0; }
.class-page select { max-width: 100%; }
.class-page-kicker { margin: 0 0 .3rem; color: var(--primary); font-size: var(--type-meta); font-weight: var(--weight-bold); }
.class-page-title { margin: 0; color: var(--ink); font-size: var(--type-2xl); font-weight: var(--weight-semibold); letter-spacing: -.01em; line-height: 1.333; }
.class-page .page-heading { display: grid; grid-template-columns: minmax(0, 1fr) auto; gap: 1.25rem; }
.class-page .page-heading > div:first-child { min-width: 0; }
.class-page .page-heading h1 { max-width: 23ch; }
.class-heading-controls { justify-content: flex-end; }
.class-heading-label { color: var(--ink-soft); }
.class-heading-select { min-height: 42px; padding: .55rem .75rem; border: 1px solid var(--line-strong); border-radius: 8px; outline: 0; background: var(--surface); color: var(--ink); font-size: var(--type-control); font-weight: var(--weight-medium); }
.class-heading-select:focus { border-color: var(--primary); box-shadow: 0 0 0 3px color-mix(in srgb, var(--primary) 18%, transparent); }
.class-action-button svg { margin-right: .35rem; }
.class-filter-count { flex: 1 0 100%; margin: 0; color: var(--ink-faint); font-size: var(--type-meta); }
.class-homeroom-label { color: var(--ink-soft); }
.class-homeroom-value { color: var(--ink); }
.class-homeroom-empty { color: var(--gold); }
@media (max-width: 1200px) { .class-page .page-heading { grid-template-columns: minmax(0, 1fr); }.class-heading-controls { justify-content: flex-start; } }
@media (max-width: 600px) { .class-overlay { padding: .75rem; }.class-drawer { max-height: 92dvh; border-radius: 8px; } }
.class-search-field { flex: 1 1 14rem; min-width: 0; }
.class-heading-select { min-height: 44px; }
</style>
