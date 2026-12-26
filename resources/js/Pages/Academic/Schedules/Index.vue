<script setup lang="ts">
import { requestConfirmation } from '@/composables/useActionConfirmation';
import { useConfirmedDialogClose } from '@/composables/useUnsavedDialog';
import AppButton from '@/components/AppButton.vue';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import type { SharedProps } from '../../../types';
import RowActionButton from '@/components/RowActionButton.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import AppLayout from '../../../layouts/AppLayout.vue';
import RosterTable from './RosterTable.vue';
import type { ClassItem, ScheduleConflict, ScheduleItem, SubjectItem, TeacherItem } from './types';
import { conflictLabels } from './conflicts';

interface TermItem {
    id: number;
    name: string;
    is_active?: boolean;
    academic_year?: { name: string };
}

const props = defineProps<{
    active_term?: TermItem | null;
    terms: TermItem[];
    classes: ClassItem[];
    teachers: TeacherItem[];
    subjects: SubjectItem[];
    schedules: ScheduleItem[];
    conflicts: ScheduleConflict[];
    filters: {
        class_group_id?: string;
        teacher_id?: string;
    };
    draft_count: number;
    can_manage: boolean;
    is_student: boolean;
}>();

const page = usePage<SharedProps>();
const selectedTerm = ref(props.active_term?.id ? String(props.active_term.id) : '');
const editingId = ref<number | null>(null);
const selectedClass = ref(props.filters.class_group_id ? String(props.filters.class_group_id) : '');
const selectedTeacher = ref(props.filters.teacher_id ? String(props.filters.teacher_id) : '');
const searchQuery = ref('');
const selectedDay = ref<number | 'all'>('all');
const statusFilter = ref<'all' | 'published' | 'draft'>('all');
const viewMode = ref<'roster' | 'table'>('roster');
const highlightConflicts = ref(false);
const showFilters = ref(false);
const showAddModal = ref(false);
const overlayRoot = ref<HTMLElement | null>(null);
let overlayTrigger: HTMLElement | null = null;

watch(showAddModal, async (open) => {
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
    if (!showAddModal.value || event.key !== 'Tab' || !overlayRoot.value) return;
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

const days = [
    { id: 1, name: 'Senin' },
    { id: 2, name: 'Selasa' },
    { id: 3, name: 'Rabu' },
    { id: 4, name: 'Kamis' },
    { id: 5, name: 'Jumat' },
    { id: 6, name: 'Sabtu' },
    { id: 7, name: 'Minggu' },
];

const dayNameMap: Record<number, string> = {
    1: 'Senin',
    2: 'Selasa',
    3: 'Rabu',
    4: 'Kamis',
    5: 'Jumat',
    6: 'Sabtu',
    7: 'Minggu',
};

const formatTime = (timeStr: string) => timeStr.substring(0, 5);

const filteredSchedules = computed(() => {
    const q = searchQuery.value.trim().toLocaleLowerCase('id-ID');
    return props.schedules.filter((slot) => {
        if (selectedDay.value !== 'all' && slot.day_of_week !== selectedDay.value) {
            return false;
        }
        if (statusFilter.value !== 'all' && slot.status !== statusFilter.value) {
            return false;
        }
        if (q) {
            const haystack = [
                slot.subject?.name,
                slot.subject?.code,
                slot.teacher?.name,
                slot.class_group?.name ? `kelas ${slot.class_group.name}` : '',
                slot.room ?? '',
                dayNameMap[slot.day_of_week] ?? '',
            ].join(' ').toLocaleLowerCase('id-ID');
            if (!haystack.includes(q)) return false;
        }
        return true;
    });
});

const publishedCount = computed(() => filteredSchedules.value.filter(slot => slot.status === 'published').length);
const filteredDraftCount = computed(() => filteredSchedules.value.filter(slot => slot.status === 'draft').length);
const uniqueClassCount = computed(() => new Set(filteredSchedules.value.map(slot => slot.class_group_id)).size);
const conflictLabelById = computed(() => conflictLabels(props.conflicts));

const rosterDays = computed(() => {
    if (selectedDay.value !== 'all') return days.filter(day => day.id === selectedDay.value);
    return days.filter(day => day.id <= 6 || props.schedules.some(slot => slot.day_of_week === 7));
});
// Saringan ini bisa menyembunyikan sesi, jadi sel kosong belum tentu benar-benar kosong.
const isNarrowed = computed(() => Boolean(searchQuery.value.trim() || statusFilter.value !== 'all' || props.filters.teacher_id));
const rosterClasses = computed(() => {
    const listed = props.filters.class_group_id
        ? props.classes.filter(item => item.id === Number(props.filters.class_group_id))
        : [...props.classes].sort((a, b) => a.grade_level - b.grade_level || a.name.localeCompare(b.name, 'id'));
    if (!isNarrowed.value) return listed;
    const shown = new Set(filteredSchedules.value.map(slot => slot.class_group_id));
    return listed.filter(item => shown.has(item.id));
});
const showSchedules = computed(() => filteredSchedules.value.length > 0
    || (props.can_manage && !isNarrowed.value && viewMode.value === 'roster' && rosterClasses.value.length > 0));

const summary = computed(() => {
    if (props.is_student) return [props.classes[0] ? `Kelas ${props.classes[0].name}` : 'Belum ada kelas aktif', props.active_term?.name].filter(Boolean).join(', ') + '.';
    const published = `${publishedCount.value} sesi terbit untuk ${uniqueClassCount.value} rombel.`;
    return `${published} ${filteredDraftCount.value ? `${filteredDraftCount.value} draf belum terbit.` : 'Tidak ada draf.'}`;
});
const conflictSummary = computed(() => {
    const names: Record<string, string> = { teacher: 'guru', room: 'ruang', class: 'rombel' };
    const kinds = Object.keys(names).filter(type => props.conflicts.some(item => (item.types as string[]).includes(type))).map(type => names[type]);
    return `Ada ${kinds.join(', ').replace(/, ([^,]+)$/, ' dan $1')} yang dipakai dua sesi pada waktu bersamaan.`;
});

const hasActiveLocalFilters = computed(() => Boolean(
    searchQuery.value.trim() ||
    selectedDay.value !== 'all' ||
    statusFilter.value !== 'all' ||
    (!props.is_student && (selectedClass.value || selectedTeacher.value))
));

const applyFilters = () => {
    router.get(
        '/akademik/jadwal',
        {
            term_id: selectedTerm.value || undefined,
            class_group_id: selectedClass.value || undefined,
            teacher_id: selectedTeacher.value || undefined,
        },
        { preserveState: true, preserveScroll: true }
    );
};

const form = useForm({
    term_id: props.active_term?.id ? String(props.active_term.id) : '',
    class_group_id: '',
    subject_id: '',
    teacher_id: '',
    day_of_week: 1,
    start_time: '07:30',
    end_time: '09:00',
    room: '',
});

const blankSlot = form.data();
const requestCloseForm = useConfirmedDialogClose(form, () => {
    showAddModal.value = false;
    form.reset();
    form.clearErrors();
});

const openAdd = (defaultDay?: number, classId?: number) => {
    editingId.value = null;
    form.defaults(blankSlot);
    form.reset();
    form.clearErrors();
    form.term_id = selectedTerm.value;
    if (defaultDay) {
        form.day_of_week = defaultDay;
    } else if (selectedDay.value !== 'all') {
        form.day_of_week = selectedDay.value;
    }
    if (classId) {
        form.class_group_id = String(classId);
    } else if (selectedClass.value) {
        form.class_group_id = selectedClass.value;
    }
    if (selectedTeacher.value) {
        form.teacher_id = selectedTeacher.value;
    }
    form.defaults();
    showAddModal.value = true;
};

const openEdit = (slot: ScheduleItem) => {
    editingId.value = slot.id;
    form.clearErrors();
    form.term_id = String(slot.term_id);
    form.class_group_id = String(slot.class_group_id);
    form.subject_id = String(slot.subject_id);
    form.teacher_id = String(slot.teacher_id);
    form.day_of_week = slot.day_of_week;
    form.start_time = slot.start_time.substring(0, 5);
    form.end_time = slot.end_time.substring(0, 5);
    form.room = slot.room ?? '';
    form.defaults();
    showAddModal.value = true;
};

const submitAdd = () => {
    const options = { preserveScroll: true, onSuccess: () => { showAddModal.value = false; } };
    if (editingId.value) form.put(`/akademik/jadwal/${editingId.value}`, options);
    else form.post('/akademik/jadwal', options);
};

const resetFilters = () => {
    searchQuery.value = '';
    selectedDay.value = 'all';
    statusFilter.value = 'all';
    if (!props.is_student && (selectedClass.value || selectedTeacher.value)) {
        selectedClass.value = '';
        selectedTeacher.value = '';
        applyFilters();
    }
};

const changeTerm = () => router.get('/akademik/jadwal', { term_id: selectedTerm.value });

const exportPdfUrl = computed(() => {
    const params = new URLSearchParams();
    if (selectedTerm.value) params.set('term_id', selectedTerm.value);
    if (selectedClass.value) params.set('class_group_id', selectedClass.value);
    if (selectedTeacher.value) params.set('teacher_id', selectedTeacher.value);
    if (selectedDay.value !== 'all') params.set('day_of_week', String(selectedDay.value));
    if (statusFilter.value !== 'all') params.set('status', statusFilter.value);
    if (searchQuery.value.trim()) params.set('search', searchQuery.value.trim());
    const qs = params.toString();
    return qs ? `/akademik/jadwal/export/pdf?${qs}` : '/akademik/jadwal/export/pdf';
});

const publishAll = async () => {
    if (!props.active_term) return;
    if (await requestConfirmation(`Terbitkan ${props.draft_count} jadwal draf untuk seluruh kelas pada semester ini? Filter kelas/guru tidak membatasi penerbitan.`)) {
        router.post('/akademik/jadwal/terbitkan', {
            term_id: props.active_term.id,
        });
    }
};

const deleteSchedule = async (id: number) => {
    if (await requestConfirmation('Hapus slot jadwal ini? Jadwal yang sudah dipakai untuk pertemuan atau guru pengganti tidak dapat dihapus.')) {
        router.delete(`/akademik/jadwal/${id}`, { preserveScroll: true, onSuccess: () => { showAddModal.value = false; } });
    }
};
</script>

<template>
    <AppLayout title="Jadwal Pelajaran">
        <Head title="Jadwal Pelajaran" />

        <div class="view space-y-5 schedule-page">
            <!-- Header Halaman -->
            <div class="page-heading compact-heading">
                <div>
                    <h1 class="schedule-page-title">Jadwal pelajaran</h1>
                    <p class="schedule-page-summary">{{ summary }}</p>
                </div>

                <div class="schedule-heading-actions">
                    <div class="schedule-view-toggle" role="group" aria-label="Mode tampilan jadwal">
                        <button
                            type="button"
                            class="ui-tab-button schedule-view-btn"
                            :class="{ 'is-active': viewMode === 'roster' }"
                            :aria-pressed="viewMode === 'roster'"
                            @click="viewMode = 'roster'"
                        >
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                                <rect x="3" y="4" width="5" height="16" rx="1.5" stroke-width="1.8" />
                                <rect x="10" y="4" width="5" height="16" rx="1.5" stroke-width="1.8" />
                                <rect x="17" y="4" width="4" height="16" rx="1.5" stroke-width="1.8" />
                            </svg>
                            <span>Roster</span>
                        </button>
                        <button
                            type="button"
                            class="ui-tab-button schedule-view-btn"
                            :class="{ 'is-active': viewMode === 'table' }"
                            :aria-pressed="viewMode === 'table'"
                            @click="viewMode = 'table'"
                        >
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M4 6h16M4 12h16M4 18h16" />
                            </svg>
                            <span>Daftar</span>
                        </button>
                    </div>

                    <AppButton variant="secondary" icon="pdf" as="a"
                        v-if="active_term"
                        :href="exportPdfUrl"
                        class="file-action-button file-action-button--pdf schedule-export-pdf"
                        aria-label="Ekspor Jadwal ke PDF"
                        title="Unduh jadwal pelajaran dalam format PDF"
                    >
                        <span>Ekspor PDF</span>
                    </AppButton>

                    <AppButton variant="secondary"
                        v-if="can_manage && draft_count > 0"
                        type="button"
                        @click="publishAll"
                        class="schedule-action-button schedule-action-publish"
                    >
                        Terbitkan {{ draft_count }} draf
                    </AppButton>
                    <AppButton variant="primary" icon="plus"
                        v-if="can_manage"
                        type="button"
                        :disabled="!active_term"
                        @click="openAdd()"
                        class="schedule-action-button schedule-action-add"
                    >
                        Tambah sesi
                    </AppButton>
                </div>
            </div>

            <!-- Notifikasi & Peringatan -->
            <div v-if="page.props.errors?.schedule || page.props.errors?.term_id" class="panel p-4 text-red-700 schedule-alert schedule-alert--error" role="alert">
                {{ page.props.errors.schedule ?? page.props.errors.term_id }}
            </div>
            <p v-if="!active_term" class="panel p-4">
                Belum ada semester aktif atau terpilih. Atur periode akademik untuk menyusun jadwal.
            </p>

            <section v-if="active_term" class="panel schedule-sheet" aria-label="Jadwal mingguan">
                <div v-if="conflicts.length" class="schedule-conflict-alert">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 9v4m0 4h.01M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z" /></svg>
                    <p><strong>{{ conflicts.length }} bentrokan di semester ini.</strong> {{ conflictSummary }}</p>
                    <button type="button" :aria-pressed="highlightConflicts" @click="highlightConflicts = !highlightConflicts">Sorot yang bentrok</button>
                </div>

                <button type="button" class="schedule-filter-toggle" aria-controls="schedule-filters" :aria-expanded="showFilters" @click="showFilters = !showFilters">
                    {{ showFilters ? 'Tutup filter' : hasActiveLocalFilters ? 'Filter aktif' : 'Filter dan cari' }}
                </button>
                <div id="schedule-filters" class="schedule-filters" :class="{ 'is-open': showFilters }">
                    <label v-if="!is_student" class="filter-term">
                        <span>Semester</span>
                        <select v-model="selectedTerm" :disabled="!terms.length" @change="changeTerm">
                            <option v-for="term in terms" :key="term.id" :value="String(term.id)">{{ term.academic_year?.name }}, {{ term.name }}</option>
                        </select>
                    </label>
                    <label v-if="!is_student">
                        <span>Rombel</span>
                        <select v-model="selectedClass" @change="applyFilters">
                            <option value="">Semua rombel</option>
                            <option v-for="c in classes" :key="c.id" :value="String(c.id)">{{ c.name }}</option>
                        </select>
                    </label>
                    <label v-if="!is_student">
                        <span>Guru</span>
                        <select v-model="selectedTeacher" @change="applyFilters">
                            <option value="">Semua guru</option>
                            <option v-for="t in teachers" :key="t.id" :value="String(t.id)">{{ t.name }}</option>
                        </select>
                    </label>
                    <label>
                        <span>Hari</span>
                        <select v-model="selectedDay">
                            <option value="all">Semua hari</option>
                            <option v-for="d in days" :key="d.id" :value="d.id">{{ d.name }}</option>
                        </select>
                    </label>
                    <label v-if="!is_student">
                        <span>Status</span>
                        <select v-model="statusFilter">
                            <option value="all">Semua status</option>
                            <option value="published">Terbit</option>
                            <option value="draft">Draf</option>
                        </select>
                    </label>
                    <label class="filter-search">
                        <span>Cari</span>
                        <input v-model="searchQuery" type="search" placeholder="Mapel, guru, atau ruang" />
                    </label>
                    <AppButton v-if="hasActiveLocalFilters" variant="secondary" type="button" @click="resetFilters">Reset filter</AppButton>
                </div>

            <template v-if="showSchedules">
                <RosterTable
                    v-if="viewMode === 'roster'"
                    :days="rosterDays"
                    :classes="rosterClasses"
                    :schedules="filteredSchedules"
                    :conflict-labels="conflictLabelById"
                    :highlight-conflicts="highlightConflicts && conflicts.length > 0"
                    :can-manage="can_manage"
                    :can-add="can_manage && !isNarrowed"
                    :mark-today="Boolean(active_term.is_active)"
                    @edit="openEdit"
                    @add="(day, classId) => openAdd(day, classId)"
                />

                <!-- Tampilan 2: Tabel Terstruktur (Table View) -->
                <div v-else class="schedule-table-card">
                    <div class="overflow-x-auto table-scroll" tabindex="0" role="region" aria-label="Tabel jadwal pelajaran">
                        <table class="app-table schedule-table w-full text-left border-collapse text-sm">
                            <thead>
                                <tr>
                                    <th scope="col">Hari</th>
                                    <th scope="col">Jam</th>
                                    <th scope="col">Mata Pelajaran</th>
                                    <th scope="col">Rombel</th>
                                    <th scope="col">Guru Pengajar</th>
                                    <th scope="col">Ruang / Lab</th>
                                    <th scope="col">Status</th>
                                    <th v-if="can_manage" scope="col" class="text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="s in filteredSchedules" :key="s.id" :class="{ 'is-dimmed': highlightConflicts && conflicts.length && !conflictLabelById[s.id] }">
                                    <td class="font-semibold text-[var(--ink)] whitespace-nowrap">
                                        {{ dayNameMap[s.day_of_week] ?? `Hari ${s.day_of_week}` }}
                                    </td>
                                    <td class="whitespace-nowrap">
                                        <span class="schedule-time-badge">
                                            {{ formatTime(s.start_time) }} – {{ formatTime(s.end_time) }}
                                        </span>
                                    </td>
                                    <td>
                                        <div class="font-bold text-[var(--ink)]">{{ s.subject.name }}</div>
                                        <div class="text-meta text-[var(--ink-soft)] font-mono">{{ s.subject.code }}</div>
                                    </td>
                                    <td class="whitespace-nowrap">
                                        {{ s.class_group.name }}
                                    </td>
                                    <td>
                                        <span class="text-[var(--ink-soft)] font-medium">{{ s.teacher.name }}</span>
                                    </td>
                                    <td class="whitespace-nowrap">
                                        <span v-if="s.room" class="schedule-room">{{ s.room }}</span>
                                        <span v-else class="text-meta text-[var(--ink-soft)]">—</span>
                                    </td>
                                    <td class="whitespace-nowrap">
                                        <StatusBadge :status="s.status" size="sm" />
                                        <span v-if="conflictLabelById[s.id]" class="schedule-row-conflict"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 9v4m0 4h.01M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z" /></svg>{{ conflictLabelById[s.id] }}</span>
                                    </td>
                                    <td v-if="can_manage" class="text-right whitespace-nowrap">
                                        <div class="inline-flex items-center justify-end gap-1.5">
                                            <RowActionButton
                                                action="edit"
                                                label="Ubah"
                                                :aria-label="`Ubah jadwal ${s.subject.name} ${s.start_time}`"
                                                @click="openEdit(s)"
                                            />
                                            <RowActionButton
                                                action="delete"
                                                label="Hapus"
                                                :aria-label="`Hapus jadwal ${s.subject.name} ${s.start_time}`"
                                                @click="deleteSchedule(s.id)"
                                            />
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </template>

            <!-- Kosong karena filter lokal -->
            <div v-else-if="schedules.length && !filteredSchedules.length" class="schedule-no-results">
                <strong>Tidak ada sesi yang cocok dengan filter</strong>
                <span>Ubah kata kunci pencarian, pilihan hari, atau status untuk menampilkan jadwal kembali.</span>
                <div>
                    <AppButton variant="secondary" type="button" class="secondary-button mt-2" @click="resetFilters">
                        Tampilkan semua sesi
                    </AppButton>
                </div>
            </div>

            <!-- Kosong sama sekali -->
            <div v-else class="schedule-no-results">
                <strong>{{ is_student ? 'Belum ada jadwal terbit untuk kelasmu' : 'Belum ada jadwal pelajaran' }}</strong>
                <span>{{ is_student ? 'Jadwal yang sudah diterbitkan sekolah akan muncul di sini.' : 'Tambahkan slot jadwal atau ubah filter untuk melihat jadwal.' }}</span>
            </div>
            </section>
        </div>

        <!-- Modal Tambah / Ubah Slot Jadwal -->
        <div
            v-if="can_manage && showAddModal"
            ref="overlayRoot"
            role="dialog"
            aria-modal="true"
            aria-labelledby="schedule-form-title"
            class="schedule-overlay"
            @keydown.esc="requestCloseForm"
            @click.self="requestCloseForm"
        >
            <div class="schedule-drawer space-y-4">
                <div class="flex items-center justify-between border-b pb-3">
                    <div>
                        <p class="text-meta font-bold text-[var(--ink-soft)]">
                            {{ active_term?.academic_year?.name }} · {{ active_term?.name }}
                        </p>
                        <h3 id="schedule-form-title" class="text-lg font-bold text-[var(--ink)]">
                            {{ editingId ? 'Ubah sesi' : 'Tambah sesi' }}
                        </h3>
                    </div>
                    <AppButton variant="ghost"
                        type="button"
                        @click="requestCloseForm"
                        class="schedule-close"
                        aria-label="Tutup formulir jadwal"
                    >
                        ✕
                    </AppButton>
                </div>

                <ul v-if="Object.keys(form.errors).length" role="alert" class="schedule-form-errors">
                    <li v-for="(error, field) in form.errors" :key="field">{{ error }}</li>
                </ul>
                <p v-if="editingId && conflictLabelById[editingId]" class="schedule-form-conflict"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 9v4m0 4h.01M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z" /></svg>{{ conflictLabelById[editingId] }}</p>
                <p v-if="editingId" class="schedule-form-notice">
                    Perubahan disimpan sebagai draf dan perlu diterbitkan kembali. Jadwal dengan riwayat pertemuan atau guru pengganti tidak dapat diubah.
                </p>

                <form @submit.prevent="submitAdd" class="space-y-4">
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label for="schedule-day" class="block text-meta font-semibold text-[var(--ink-soft)] mb-1">Hari *</label>
                            <select id="schedule-day" v-model="form.day_of_week" class="w-full px-3 py-2 text-sm border rounded-lg bg-[var(--surface)]">
                                <option v-for="d in days" :key="d.id" :value="d.id">{{ d.name }}</option>
                            </select>
                        </div>
                        <div>
                            <label for="schedule-class" class="block text-meta font-semibold text-[var(--ink-soft)] mb-1">Rombel (kelas) *</label>
                            <select id="schedule-class" v-model="form.class_group_id" required class="w-full px-3 py-2 text-sm border rounded-lg bg-[var(--surface)]">
                                <option value="">Pilih rombel...</option>
                                <option v-for="c in classes" :key="c.id" :value="String(c.id)">Kelas {{ c.name }}</option>
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label for="schedule-subject" class="block text-meta font-semibold text-[var(--ink-soft)] mb-1">Mata pelajaran *</label>
                            <select id="schedule-subject" v-model="form.subject_id" required class="w-full px-3 py-2 text-sm border rounded-lg bg-[var(--surface)]">
                                <option value="">Pilih mapel...</option>
                                <option v-for="s in subjects" :key="s.id" :value="String(s.id)">{{ s.name }} ({{ s.code }})</option>
                            </select>
                        </div>
                        <div>
                            <label for="schedule-teacher" class="block text-meta font-semibold text-[var(--ink-soft)] mb-1">Guru pengajar *</label>
                            <select id="schedule-teacher" v-model="form.teacher_id" required class="w-full px-3 py-2 text-sm border rounded-lg bg-[var(--surface)]">
                                <option value="">Pilih guru...</option>
                                <option v-for="t in teachers" :key="t.id" :value="String(t.id)">{{ t.name }}</option>
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-3 gap-3">
                        <div>
                            <label for="schedule-start" class="block text-meta font-semibold text-[var(--ink-soft)] mb-1">Mulai *</label>
                            <input id="schedule-start" v-model="form.start_time" type="time" required class="w-full px-3 py-2 text-sm border rounded-lg" />
                        </div>
                        <div>
                            <label for="schedule-end" class="block text-meta font-semibold text-[var(--ink-soft)] mb-1">Selesai *</label>
                            <input id="schedule-end" v-model="form.end_time" type="time" required class="w-full px-3 py-2 text-sm border rounded-lg" />
                        </div>
                        <div>
                            <label for="schedule-room" class="block text-meta font-semibold text-[var(--ink-soft)] mb-1">Ruang / lab</label>
                            <input id="schedule-room" v-model="form.room" type="text" placeholder="Lab IPA" class="w-full px-3 py-2 text-sm border rounded-lg" />
                        </div>
                    </div>

                    <div class="flex justify-end gap-2 pt-3 border-t">
                        <AppButton v-if="editingId" variant="danger" keep-label icon="delete" type="button" class="schedule-form-delete" @click="deleteSchedule(editingId)">Hapus</AppButton>
                        <AppButton variant="secondary" type="button" @click="requestCloseForm" >
                            Batal
                        </AppButton>
                        <AppButton variant="primary" :loading="form.processing" type="submit" :disabled="form.processing" >
                            {{ form.processing ? 'Menyimpan…' : 'Simpan Jadwal' }}
                        </AppButton>
                    </div>
                </form>
            </div>
        </div>
    </AppLayout>
</template>

<style scoped>
/* Overlay & Drawer */
.schedule-overlay { position: fixed; inset: 0; z-index: 80; display: grid; place-items: center; padding: 1rem; background: rgb(19 32 51 / 45%); backdrop-filter: blur(3px); }
.schedule-drawer { width: min(580px, 100%); max-height: min(90dvh, 860px); height: auto; padding: clamp(18px, 3vw, 28px); overflow-y: auto; overscroll-behavior: contain; border: 1px solid var(--line); border-radius: 8px; background: var(--surface); color: var(--ink); box-shadow: 0 24px 80px rgb(15 23 42 / 25%); }
.schedule-drawer input, .schedule-drawer select { max-width: 100%; color: var(--ink); background: var(--surface); border-color: var(--line-strong); }
.schedule-drawer .text-slate-900, .schedule-drawer .text-slate-700 { color: var(--ink); }
.schedule-drawer .text-slate-600, .schedule-drawer .text-slate-500, .schedule-drawer .text-slate-400 { color: var(--ink-soft); }
.schedule-drawer button:focus-visible, .schedule-drawer input:focus-visible, .schedule-drawer select:focus-visible { outline: 3px solid var(--primary); outline-offset: 2px; }
.schedule-close { flex: 0 0 auto; }
.schedule-form-delete { margin-right: auto; }
.schedule-form-conflict { display: flex; align-items: center; gap: 8px; margin: 0 0 16px; color: var(--destructive); font-size: var(--type-sm); font-weight: var(--weight-medium); }
.schedule-form-errors { margin: 0 0 16px; padding: .75rem 1rem; list-style: disc inside; border-radius: 8px; border: 1px solid color-mix(in srgb, var(--red) 30%, var(--line)); background: var(--red-soft); color: var(--red); font-size: var(--type-sm); font-weight: var(--weight-semibold); }
.schedule-form-notice { margin: 0 0 16px; padding: .65rem .85rem; border-radius: 8px; border: 1px solid color-mix(in srgb, var(--gold) 30%, var(--line)); background: var(--gold-soft); color: var(--ink-soft); font-size: var(--type-meta); line-height: 1.45; }

/* Page Header & Actions */
.schedule-page { min-width: 0; }
.schedule-page :deep(.page-heading) { display: grid; grid-template-columns: minmax(0, 1fr) auto; gap: 1.25rem; align-items: center; }
.schedule-page :deep(.page-heading > div:first-child) { min-width: 0; }
.schedule-page-title { margin: 0; color: var(--ink); font-size: var(--type-2xl); font-weight: var(--weight-semibold); letter-spacing: -.01em; line-height: 1.333; }
.schedule-page-summary { max-width: 65ch; margin: .4rem 0 0; color: var(--ink-soft); font-size: var(--type-sm); line-height: 1.55; }
.schedule-heading-actions { display: flex; align-items: center; justify-content: flex-end; gap: .55rem; flex-wrap: wrap; }

/* View Mode Switcher */
.schedule-view-toggle { display: inline-flex; align-items: center; padding: 3px; border: 1px solid var(--line-strong); border-radius: 8px; background: var(--surface-subtle); }
.schedule-view-btn { display: inline-flex; border: 0; background: transparent; color: var(--ink-soft); transition: background-color .16s ease, color .16s ease, box-shadow .16s ease; }
.schedule-view-btn svg { width: 15px; flex: 0 0 15px; }
.schedule-view-btn:hover { color: var(--ink); }
.schedule-view-btn.is-active { background: var(--surface); color: var(--primary); box-shadow: var(--shadow-sm); }

/* Lembar jadwal */
.schedule-sheet { overflow: hidden; padding: 0; }
.schedule-conflict-alert { display: flex; flex-wrap: wrap; align-items: center; gap: 8px 12px; padding: 10px 16px; color: var(--ink); background: var(--destructive-soft); border-bottom: 1px solid var(--line); font-size: var(--type-sm); }
.schedule-conflict-alert p { flex: 1 1 240px; margin: 0; }
.schedule-conflict-alert strong { font-weight: var(--weight-semibold); }
.schedule-conflict-alert button { min-height: 36px; padding: 0 12px; color: var(--ink); background: var(--surface); border: 1px solid var(--line-strong); border-radius: var(--radius-sm); font-size: var(--type-sm); font-weight: var(--weight-medium); cursor: pointer; }
.schedule-conflict-alert button[aria-pressed='true'] { color: var(--surface); background: var(--destructive); border-color: var(--destructive); }
.schedule-conflict-alert button:focus-visible, .schedule-filters :is(select, input):focus-visible { outline: 2px solid var(--primary); outline-offset: 1px; }
.schedule-conflict-alert > svg, .schedule-row-conflict svg, .schedule-form-conflict svg { width: 16px; height: 16px; flex: 0 0 16px; color: var(--destructive); }
.schedule-filter-toggle { display: none; }
.schedule-filters { display: flex; flex-wrap: wrap; align-items: end; gap: 12px; padding: 12px 16px; border-bottom: 1px solid var(--line); }
.schedule-filters label { display: grid; gap: 4px; min-width: 0; color: var(--ink-soft); font-size: var(--type-meta); }
.schedule-filters :is(select, input) { width: 100%; height: 36px; min-height: 36px; padding-block: 0; padding-left: 10px; color: var(--ink); background-color: var(--surface); border: 1px solid var(--line-strong); border-radius: var(--radius-sm); font-size: var(--type-sm); }
.schedule-filters select { max-width: 220px; padding-right: 32px; text-overflow: ellipsis; }
.schedule-filters .filter-search { flex: 1 1 180px; max-width: 300px; }

/* Table View */
.schedule-time-badge { font-variant-numeric: tabular-nums; }
.schedule-row-conflict { display: flex; align-items: center; gap: 4px; margin-top: 4px; color: var(--destructive); font-size: var(--type-meta); font-weight: var(--weight-medium); }
.schedule-table .is-dimmed { opacity: .35; }

/* Empty All State */
.schedule-no-results { display: grid; gap: .35rem; padding: 2.25rem 1.5rem; color: var(--ink-soft); text-align: center; }
.schedule-no-results strong { color: var(--ink); font-size: var(--type-md); }
.schedule-no-results span { font-size: var(--type-sm); line-height: 1.5; }

/* Responsive Breakpoints */
@media (max-width: 1180px) {
    .schedule-page :deep(.page-heading) { grid-template-columns: minmax(0, 1fr); }
    .schedule-heading-actions { justify-content: flex-start; }
}

@media (max-width: 720px) {
    .schedule-heading-actions { width: 100%; }
    .schedule-view-toggle { width: 100%; display: grid; grid-template-columns: 1fr 1fr; }
    .schedule-action-button { flex: 1 1 auto; }
    .schedule-filter-toggle { display: block; width: 100%; min-height: 44px; color: var(--ink); background: var(--surface); border: 0; border-bottom: 1px solid var(--line); font-size: var(--type-sm); font-weight: var(--weight-medium); cursor: pointer; }
    .schedule-filter-toggle:focus-visible { outline: 2px solid var(--primary); outline-offset: -2px; }
    .schedule-filters { display: none; grid-template-columns: minmax(0, 1fr) minmax(0, 1fr); }
    .schedule-filters.is-open { display: grid; }
    .schedule-filters .filter-term, .schedule-filters .filter-search { grid-column: 1 / -1; max-width: none; }
    .schedule-filters select { max-width: none; }
    .schedule-filters :is(select, input), .schedule-conflict-alert button { height: 44px; min-height: 44px; }
    .schedule-conflict-alert button { width: 100%; }
}

@media (max-width: 600px) {
    .schedule-overlay { padding: .75rem; }
    .schedule-drawer { max-height: 92dvh; border-radius: 8px; }
    .schedule-drawer .grid-cols-2, .schedule-drawer .grid-cols-3 { grid-template-columns: 1fr; }
}
</style>
