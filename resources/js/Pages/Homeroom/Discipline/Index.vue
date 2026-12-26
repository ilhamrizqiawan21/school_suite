<script setup lang="ts">
import { toDateInputValue } from '@/lib/format';
import { vTableCards } from '@/lib/tableCards';
import AppButton from '@/components/AppButton.vue';
import DateText from '@/components/DateText.vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
import AppLayout from '../../../layouts/AppLayout.vue';

interface ClassItem {
    id: number;
    name: string;
}

interface StudentItem {
    id: number;
    name: string;
    nis: string;
}

interface TermItem {
    id: number;
    name: string;
}

interface IncidentItem {
    id: number;
    student_id: number;
    title: string;
    description: string;
    category: string;
    penalty_points: number;
    follow_up_action?: string | null;
    incident_date: string;
    recorded_by_user?: { name: string };
}

interface AchievementItem {
    id: number;
    student_id: number;
    title: string;
    achievement_type: string;
    level: string;
    rank: string;
    event_date: string;
    organizer?: string | null;
}

interface AssistanceItem {
    id: number;
    student_id: number;
    date: string;
    type: string;
    summary: string;
    agreed_solution?: string | null;
    facilitator?: { name: string };
}

interface DispensationItem {
    id: number;
    student_id: number;
    start_date: string;
    end_date: string;
    type: string;
    title: string;
    reason: string;
    status: string;
    notes?: string | null;
    submitted_by_user?: { name: string };
}

const props = defineProps<{
    classes: ClassItem[];
    students: StudentItem[];
    incidents: { data: IncidentItem[]; total: number };
    achievements: { data: AchievementItem[]; total: number };
    assistances: { data: AssistanceItem[]; total: number };
    dispensations?: { data: DispensationItem[]; total: number };
    active_term?: TermItem | null;
    filters: {
        class_group_id?: string;
    };
}>();

const activeTab = ref<'incidents' | 'achievements' | 'assistances' | 'dispensations'>('incidents');
const selectedClass = ref(props.filters.class_group_id || '');

const showIncidentModal = ref(false);
const showAchievementModal = ref(false);
const showAssistanceModal = ref(false);
const showDispensationModal = ref(false);

const applyFilters = () => {
    router.get(
        '/wali-kelas/kedisiplinan',
        { class_group_id: selectedClass.value || undefined },
        { preserveState: true }
    );
};

const incidentForm = useForm({
    student_id: '',
    term_id: props.active_term?.id ? String(props.active_term.id) : '',
    class_group_id: selectedClass.value || '',
    incident_date: toDateInputValue(),
    title: '',
    description: '',
    category: 'Keterlambatan',
    penalty_points: 5,
    follow_up_action: '',
});

const submitIncident = () => {
    incidentForm.class_group_id = selectedClass.value;
    incidentForm.post('/wali-kelas/kedisiplinan/insiden', {
        onSuccess: () => {
            showIncidentModal.value = false;
            incidentForm.reset('title', 'description', 'follow_up_action');
        },
    });
};

const achievementForm = useForm({
    student_id: '',
    term_id: props.active_term?.id ? String(props.active_term.id) : '',
    title: '',
    achievement_type: 'academic',
    level: 'city',
    rank: 'Juara 1',
    event_date: toDateInputValue(),
    organizer: '',
    notes: '',
});

const submitAchievement = () => {
    achievementForm.post('/wali-kelas/kedisiplinan/prestasi', {
        onSuccess: () => {
            showAchievementModal.value = false;
            achievementForm.reset('title', 'organizer', 'notes');
        },
    });
};

const assistanceForm = useForm({
    student_id: '',
    term_id: props.active_term?.id ? String(props.active_term.id) : '',
    date: toDateInputValue(),
    type: 'counseling',
    summary: '',
    agreed_solution: '',
    access_level: 'confidential',
});

const submitAssistance = () => {
    assistanceForm.post('/wali-kelas/kedisiplinan/bantuan', {
        onSuccess: () => {
            showAssistanceModal.value = false;
            assistanceForm.reset('summary', 'agreed_solution');
        },
    });
};

const dispensationForm = useForm({
    student_id: '',
    term_id: props.active_term?.id ? String(props.active_term.id) : '',
    start_date: toDateInputValue(),
    end_date: toDateInputValue(),
    type: 'sick',
    title: '',
    reason: '',
    notes: '',
});

const submitDispensation = () => {
    dispensationForm.post('/wali-kelas/kedisiplinan/dispensasi', {
        onSuccess: () => {
            showDispensationModal.value = false;
            dispensationForm.reset('title', 'reason', 'notes');
        },
    });
};
</script>

<template>
    <AppLayout title="Kedisiplinan & Prestasi Siswa">
        <Head title="Kedisiplinan & Prestasi" />

        <div class="space-y-6 discipline-page">
            <!-- Header bar -->
            <header class="page-heading discipline-header">
                <div>
                    <h1>Kedisiplinan, Prestasi, & Dispensasi Siswa</h1>
                    <p>
                        Pencatatan insiden tata tertib, rekam prestasi kejuaraan, surat dispensasi/izin, dan tindak lanjut pendampingan siswa.
                    </p>
                </div>

                <div class="flex items-center gap-3">
                    <AppButton variant="primary"
                        v-if="activeTab === 'incidents'"
                        type="button"
                        @click="showIncidentModal = true"
                        class="transition"
                    >
                        + Catat Insiden
                    </AppButton>
                    <AppButton variant="primary"
                        v-if="activeTab === 'achievements'"
                        type="button"
                        @click="showAchievementModal = true"
                        class="transition"
                    >
                        + Catat Prestasi
                    </AppButton>
                    <AppButton variant="primary"
                        v-if="activeTab === 'assistances'"
                        type="button"
                        @click="showAssistanceModal = true"
                        class="transition"
                    >
                        + Catat Tindak Lanjut
                    </AppButton>
                    <AppButton variant="primary"
                        v-if="activeTab === 'dispensations'"
                        type="button"
                        @click="showDispensationModal = true"
                        class="transition"
                    >
                        + Catat Dispensasi / Izin
                    </AppButton>
                </div>
            </header>

            <!-- Tab Headers & Filter -->
            <div class="discipline-tabs flex flex-col sm:flex-row sm:items-center justify-between gap-4 border-b border-[var(--line)]">
                <div class="flex gap-4">
                    <AppButton variant="secondary"
                        type="button"
                        @click="activeTab = 'incidents'"
                        :class="activeTab === 'incidents' ? 'border-rose-600 text-rose-600 font-bold' : 'border-transparent text-slate-600 hover:text-slate-800'"
                        class="transition cursor-pointer"
                    >
                        Pelanggaran & Insiden ({{ incidents.total }})
                    </AppButton>
                    <AppButton variant="secondary"
                        type="button"
                        @click="activeTab = 'achievements'"
                        :class="activeTab === 'achievements' ? 'border-emerald-600 text-emerald-600 font-bold' : 'border-transparent text-slate-600 hover:text-slate-800'"
                        class="transition cursor-pointer"
                    >
                        Prestasi Siswa ({{ achievements.total }})
                    </AppButton>
                    <AppButton variant="secondary"
                        type="button"
                        @click="activeTab = 'assistances'"
                        :class="activeTab === 'assistances' ? 'border-indigo-600 text-indigo-600 font-bold' : 'border-transparent text-slate-600 hover:text-slate-800'"
                        class="transition cursor-pointer"
                    >
                        Tindak Lanjut & Konseling ({{ assistances.total }})
                    </AppButton>
                    <AppButton variant="secondary"
                        type="button"
                        @click="activeTab = 'dispensations'"
                        :class="activeTab === 'dispensations' ? 'border-amber-600 text-amber-800 font-bold' : 'border-transparent text-slate-600 hover:text-slate-800'"
                        class="transition cursor-pointer"
                    >
                        Dispensasi & Izin ({{ dispensations?.total || 0 }})
                    </AppButton>
                </div>

                <div class="pb-2">
                    <select
                        aria-label="Filter rombel"
                        v-model="selectedClass"
                        @change="applyFilters"
                        class="px-3 py-1.5 text-meta border border-[var(--line)] rounded-lg bg-[var(--surface)]"
                    >
                        <option value="">Semua Rombel</option>
                        <option v-for="c in classes" :key="c.id" :value="String(c.id)">Kelas {{ c.name }}</option>
                    </select>
                </div>
            </div>

            <!-- Content Tab 1: Insiden & Pelanggaran -->
            <div v-if="activeTab === 'incidents'" class="bg-[var(--surface)] rounded-lg border border-[var(--line)] shadow-xs overflow-x-auto" tabindex="0" role="region" aria-label="Data kedisiplinan">
                <table v-table-cards class="app-table cards-inset w-full text-left text-sm border-collapse">
                    <thead class="bg-[var(--surface-subtle)] border-b border-[var(--line)] text-meta font-semibold text-[var(--ink-soft)]">
                        <tr>
                            <th scope="col" class="px-4 py-3">Tanggal</th>
                            <th scope="col" class="px-4 py-3">Nama Siswa</th>
                            <th scope="col" class="px-4 py-3">Bentuk Pelanggaran</th>
                            <th scope="col" class="px-4 py-3">Kategori</th>
                            <th scope="col" class="px-4 py-3 text-center">Poin</th>
                            <th scope="col" class="px-4 py-3">Tindak Lanjut</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[var(--line)]">
                        <tr v-if="incidents.data.length === 0">
                            <td colspan="6" class="px-4 py-8 text-center text-[var(--ink-soft)]">Belum ada rekam catatan insiden/pelanggaran.</td>
                        </tr>
                        <tr v-for="inc in incidents.data" :key="inc.id" class="hover:bg-slate-50/50">
                            <td class="px-4 py-3 whitespace-nowrap text-meta text-[var(--ink-soft)]"><DateText :value="inc.incident_date" /></td>
                            <td class="card-title px-4 py-3 font-medium text-[var(--ink)]">
                                {{ students.find(s => s.id === inc.student_id)?.name || 'Siswa #' + inc.student_id }}
                            </td>
                            <td class="px-4 py-3">
                                <div class="font-bold text-[var(--ink)]">{{ inc.title }}</div>
                                <div class="text-meta text-[var(--ink-soft)] line-clamp-1">{{ inc.description }}</div>
                            </td>
                            <td class="px-4 py-3 text-meta text-[var(--ink-soft)]">{{ inc.category }}</td>
                            <td class="px-4 py-3 text-center">
                                <span class="px-2 py-0.5 text-meta font-bold bg-rose-50 text-rose-700 border border-rose-200 rounded-full">
                                    +{{ inc.penalty_points }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-meta text-[var(--ink-soft)]">{{ inc.follow_up_action || '—' }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Content Tab 2: Prestasi Siswa -->
            <div v-if="activeTab === 'achievements'" class="bg-[var(--surface)] rounded-lg border border-[var(--line)] shadow-xs overflow-x-auto" tabindex="0" role="region" aria-label="Data kedisiplinan">
                <table v-table-cards class="app-table cards-inset w-full text-left text-sm border-collapse">
                    <thead class="bg-[var(--surface-subtle)] border-b border-[var(--line)] text-meta font-semibold text-[var(--ink-soft)]">
                        <tr>
                            <th scope="col" class="px-4 py-3">Tanggal</th>
                            <th scope="col" class="px-4 py-3">Nama Siswa</th>
                            <th scope="col" class="px-4 py-3">Nama Prestasi / Kejuaraan</th>
                            <th scope="col" class="px-4 py-3">Bidang</th>
                            <th scope="col" class="px-4 py-3">Tingkat</th>
                            <th scope="col" class="px-4 py-3">Capaian / Peringkat</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[var(--line)]">
                        <tr v-if="achievements.data.length === 0">
                            <td colspan="6" class="px-4 py-8 text-center text-[var(--ink-soft)]">Belum ada rekam prestasi siswa tercatat.</td>
                        </tr>
                        <tr v-for="ach in achievements.data" :key="ach.id" class="hover:bg-slate-50/50">
                            <td class="px-4 py-3 whitespace-nowrap text-meta text-[var(--ink-soft)]"><DateText :value="ach.event_date" /></td>
                            <td class="card-title px-4 py-3 font-medium text-[var(--ink)]">
                                {{ students.find(s => s.id === ach.student_id)?.name || 'Siswa #' + ach.student_id }}
                            </td>
                            <td class="px-4 py-3 font-bold text-[var(--ink)]">{{ ach.title }}</td>
                            <td class="px-4 py-3 text-meta capitalize text-[var(--ink-soft)]">{{ ach.achievement_type }}</td>
                            <td class="px-4 py-3 text-meta capitalize text-[var(--ink-soft)]">{{ ach.level }}</td>
                            <td class="px-4 py-3">
                                <span class="px-2 py-0.5 text-meta font-bold bg-emerald-50 text-emerald-700 border border-emerald-200 rounded-full">
                                    {{ ach.rank }}
                                </span>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Content Tab 3: Tindak Lanjut & Konseling -->
            <div v-if="activeTab === 'assistances'" class="bg-[var(--surface)] rounded-lg border border-[var(--line)] shadow-xs overflow-x-auto" tabindex="0" role="region" aria-label="Data kedisiplinan">
                <table v-table-cards class="app-table cards-inset w-full text-left text-sm border-collapse">
                    <thead class="bg-[var(--surface-subtle)] border-b border-[var(--line)] text-meta font-semibold text-[var(--ink-soft)]">
                        <tr>
                            <th scope="col" class="px-4 py-3">Tanggal</th>
                            <th scope="col" class="px-4 py-3">Nama Siswa</th>
                            <th scope="col" class="px-4 py-3">Bentuk Layanan</th>
                            <th scope="col" class="px-4 py-3">Ringkasan Pembahasan</th>
                            <th scope="col" class="px-4 py-3">Solusi / Kesepakatan</th>
                            <th scope="col" class="px-4 py-3">Fasilitator</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[var(--line)]">
                        <tr v-if="assistances.data.length === 0">
                            <td colspan="6" class="px-4 py-8 text-center text-[var(--ink-soft)]">Belum ada catatan tindak lanjut / konseling.</td>
                        </tr>
                        <tr v-for="ast in assistances.data" :key="ast.id" class="hover:bg-slate-50/50">
                            <td class="px-4 py-3 whitespace-nowrap text-meta text-[var(--ink-soft)]"><DateText :value="ast.date" /></td>
                            <td class="card-title px-4 py-3 font-medium text-[var(--ink)]">
                                {{ students.find(s => s.id === ast.student_id)?.name || 'Siswa #' + ast.student_id }}
                            </td>
                            <td class="px-4 py-3 text-meta font-semibold capitalize text-indigo-700">{{ ast.type.replace('_', ' ') }}</td>
                            <td class="px-4 py-3 text-meta text-[var(--ink-soft)] max-w-xs">{{ ast.summary }}</td>
                            <td class="px-4 py-3 text-meta text-[var(--ink-soft)]">{{ ast.agreed_solution || '—' }}</td>
                            <td class="px-4 py-3 text-meta text-[var(--ink-soft)]">{{ ast.facilitator?.name || 'Petugas' }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Content Tab 4: Dispensasi & Surat Izin -->
            <div v-if="activeTab === 'dispensations'" class="bg-[var(--surface)] rounded-lg border border-[var(--line)] shadow-xs overflow-x-auto" tabindex="0" role="region" aria-label="Data kedisiplinan">
                <table v-table-cards class="app-table cards-inset w-full text-left text-sm border-collapse">
                    <thead class="bg-[var(--surface-subtle)] border-b border-[var(--line)] text-meta font-semibold text-[var(--ink-soft)]">
                        <tr>
                            <th scope="col" class="px-4 py-3">Periode Tanggal</th>
                            <th scope="col" class="px-4 py-3">Nama Siswa</th>
                            <th scope="col" class="px-4 py-3">Jenis Dispensasi</th>
                            <th scope="col" class="px-4 py-3">Keterangan / Alasan</th>
                            <th scope="col" class="px-4 py-3">Status</th>
                            <th scope="col" class="px-4 py-3">Dicatat Oleh</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[var(--line)]">
                        <tr v-if="!dispensations || dispensations.data.length === 0">
                            <td colspan="6" class="px-4 py-8 text-center text-[var(--ink-soft)]">Belum ada data surat dispensasi / izin tercatat.</td>
                        </tr>
                        <tr v-for="dsp in (dispensations?.data || [])" :key="dsp.id" class="hover:bg-slate-50/50">
                            <td class="px-4 py-3 whitespace-nowrap text-meta text-[var(--ink-soft)]">
                                <DateText :value="dsp.start_date" :end-value="dsp.start_date === dsp.end_date ? undefined : dsp.end_date" />
                            </td>
                            <td class="card-title px-4 py-3 font-medium text-[var(--ink)]">
                                {{ students.find(s => s.id === dsp.student_id)?.name || 'Siswa #' + dsp.student_id }}
                            </td>
                            <td class="px-4 py-3">
                                <span class="px-2 py-0.5 text-meta font-bold rounded-full capitalize"
                                    :class="dsp.type === 'sick' ? 'bg-amber-50 text-amber-700 border border-amber-200' : 'bg-blue-50 text-blue-700 border border-blue-200'">
                                    {{ dsp.type === 'sick' ? 'Surat Sakit' : (dsp.type === 'event' ? 'Dispensasi Lomba' : dsp.type) }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-meta text-[var(--ink-soft)] max-w-xs">
                                <div class="font-bold">{{ dsp.title }}</div>
                                <div class="text-[var(--ink-soft)]">{{ dsp.reason }}</div>
                            </td>
                            <td class="px-4 py-3 text-meta">
                                <span class="px-2 py-0.5 text-meta font-semibold rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200">
                                    {{ dsp.status }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-meta text-[var(--ink-soft)]">{{ dsp.submitted_by_user?.name || 'Wali Kelas' }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Modal Tambah Insiden -->
        <div v-if="showIncidentModal" class="discipline-modal fixed inset-0 bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4 z-50">
            <div class="discipline-dialog bg-[var(--surface)] rounded-lg max-w-lg w-full p-6 shadow-xl space-y-4">
                <div class="flex items-center justify-between border-b pb-3">
                    <h3 class="text-lg font-bold text-[var(--ink)]">Catat Insiden Pelanggaran Tata Tertib</h3>
                    <button type="button" @click="showIncidentModal = false" class="text-[var(--ink-soft)]">✕</button>
                </div>
                <form @submit.prevent="submitIncident" class="space-y-3">
                    <div>
                        <label for="incident-form-student-id" class="block text-meta font-semibold text-[var(--ink-soft)] mb-1">Peserta Didik *</label>
                        <select id="incident-form-student-id" v-model="incidentForm.student_id" required class="w-full px-3 py-2 text-sm border rounded-lg bg-[var(--surface)]">
                            <option value="">Pilih siswa...</option>
                            <option v-for="s in students" :key="s.id" :value="String(s.id)">{{ s.name }} (NIS: {{ s.nis }})</option>
                        </select>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label for="incident-form-incident-date" class="block text-meta font-semibold text-[var(--ink-soft)] mb-1">Tanggal *</label>
                            <input id="incident-form-incident-date" v-model="incidentForm.incident_date" type="date" required class="w-full px-3 py-2 text-sm border rounded-lg" />
                        </div>
                        <div>
                            <label for="incident-form-category" class="block text-meta font-semibold text-[var(--ink-soft)] mb-1">Kategori *</label>
                            <input id="incident-form-category" v-model="incidentForm.category" type="text" required class="w-full px-3 py-2 text-sm border rounded-lg" />
                        </div>
                    </div>
                    <div>
                        <label for="incident-form-title" class="block text-meta font-semibold text-[var(--ink-soft)] mb-1">Judul Insiden *</label>
                        <input id="incident-form-title" v-model="incidentForm.title" type="text" required class="w-full px-3 py-2 text-sm border rounded-lg" />
                    </div>
                    <div>
                        <label for="incident-form-description" class="block text-meta font-semibold text-[var(--ink-soft)] mb-1">Deskripsi Kejadian *</label>
                        <textarea id="incident-form-description" v-model="incidentForm.description" rows="3" required class="w-full px-3 py-2 text-sm border rounded-lg" />
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label for="incident-form-penalty-points" class="block text-meta font-semibold text-[var(--ink-soft)] mb-1">Poin Pelanggaran</label>
                            <input id="incident-form-penalty-points" v-model="incidentForm.penalty_points" type="number" min="0" max="100" class="w-full px-3 py-2 text-sm border rounded-lg" />
                        </div>
                        <div>
                            <label for="incident-form-follow-up-action" class="block text-meta font-semibold text-[var(--ink-soft)] mb-1">Tindak Lanjut Langsung</label>
                            <input id="incident-form-follow-up-action" v-model="incidentForm.follow_up_action" type="text" class="w-full px-3 py-2 text-sm border rounded-lg" />
                        </div>
                    </div>
                    <div class="flex justify-end gap-2 pt-3 border-t">
                        <AppButton variant="secondary" type="button" @click="showIncidentModal = false" >Batal</AppButton>
                        <AppButton variant="primary" :loading="incidentForm.processing" type="submit" :disabled="incidentForm.processing" >Simpan Insiden</AppButton>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal Tambah Prestasi -->
        <div v-if="showAchievementModal" class="discipline-modal fixed inset-0 bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4 z-50">
            <div class="discipline-dialog bg-[var(--surface)] rounded-lg max-w-lg w-full p-6 shadow-xl space-y-4">
                <div class="flex items-center justify-between border-b pb-3">
                    <h3 class="text-lg font-bold text-[var(--ink)]">Catat Prestasi & Capaian Siswa</h3>
                    <button type="button" @click="showAchievementModal = false" class="text-[var(--ink-soft)]">✕</button>
                </div>
                <form @submit.prevent="submitAchievement" class="space-y-3">
                    <div>
                        <label for="achievement-form-student-id" class="block text-meta font-semibold text-[var(--ink-soft)] mb-1">Peserta Didik *</label>
                        <select id="achievement-form-student-id" v-model="achievementForm.student_id" required class="w-full px-3 py-2 text-sm border rounded-lg bg-[var(--surface)]">
                            <option value="">Pilih siswa...</option>
                            <option v-for="s in students" :key="s.id" :value="String(s.id)">{{ s.name }} (NIS: {{ s.nis }})</option>
                        </select>
                    </div>
                    <div>
                        <label for="achievement-form-title" class="block text-meta font-semibold text-[var(--ink-soft)] mb-1">Nama Prestasi / Kejuaraan *</label>
                        <input id="achievement-form-title" v-model="achievementForm.title" type="text" required class="w-full px-3 py-2 text-sm border rounded-lg" />
                    </div>
                    <div class="grid grid-cols-3 gap-3">
                        <div>
                            <label for="achievement-form-achievement-type" class="block text-meta font-semibold text-[var(--ink-soft)] mb-1">Bidang *</label>
                            <select id="achievement-form-achievement-type" v-model="achievementForm.achievement_type" class="w-full px-3 py-2 text-sm border rounded-lg bg-[var(--surface)]">
                                <option value="academic">Akademik</option>
                                <option value="sports">Olahraga</option>
                                <option value="arts">Seni & Budaya</option>
                                <option value="religious">Keagamaan</option>
                                <option value="other">Lainnya</option>
                            </select>
                        </div>
                        <div>
                            <label for="achievement-form-level" class="block text-meta font-semibold text-[var(--ink-soft)] mb-1">Tingkat *</label>
                            <select id="achievement-form-level" v-model="achievementForm.level" class="w-full px-3 py-2 text-sm border rounded-lg bg-[var(--surface)]">
                                <option value="school">Sekolah</option>
                                <option value="district">Kecamatan</option>
                                <option value="city">Kota/Kabupaten</option>
                                <option value="province">Provinsi</option>
                                <option value="national">Nasional</option>
                                <option value="international">Internasional</option>
                            </select>
                        </div>
                        <div>
                            <label for="achievement-form-rank" class="block text-meta font-semibold text-[var(--ink-soft)] mb-1">Peringkat *</label>
                            <input id="achievement-form-rank" v-model="achievementForm.rank" type="text" required class="w-full px-3 py-2 text-sm border rounded-lg" />
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label for="achievement-form-event-date" class="block text-meta font-semibold text-[var(--ink-soft)] mb-1">Tanggal Event *</label>
                            <input id="achievement-form-event-date" v-model="achievementForm.event_date" type="date" required class="w-full px-3 py-2 text-sm border rounded-lg" />
                        </div>
                        <div>
                            <label for="achievement-form-organizer" class="block text-meta font-semibold text-[var(--ink-soft)] mb-1">Penyelenggara</label>
                            <input id="achievement-form-organizer" v-model="achievementForm.organizer" type="text" class="w-full px-3 py-2 text-sm border rounded-lg" />
                        </div>
                    </div>
                    <div class="flex justify-end gap-2 pt-3 border-t">
                        <AppButton variant="secondary" type="button" @click="showAchievementModal = false" >Batal</AppButton>
                        <AppButton variant="primary" :loading="achievementForm.processing" type="submit" :disabled="achievementForm.processing" >Simpan Prestasi</AppButton>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal Tambah Bantuan / Konseling -->
        <div v-if="showAssistanceModal" class="discipline-modal fixed inset-0 bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4 z-50">
            <div class="discipline-dialog bg-[var(--surface)] rounded-lg max-w-lg w-full p-6 shadow-xl space-y-4">
                <div class="flex items-center justify-between border-b pb-3">
                    <h3 class="text-lg font-bold text-[var(--ink)]">Catat Tindak Lanjut & Konseling</h3>
                    <button type="button" @click="showAssistanceModal = false" class="text-[var(--ink-soft)]">✕</button>
                </div>
                <form @submit.prevent="submitAssistance" class="space-y-3">
                    <div>
                        <label for="assistance-form-student-id" class="block text-meta font-semibold text-[var(--ink-soft)] mb-1">Peserta Didik *</label>
                        <select id="assistance-form-student-id" v-model="assistanceForm.student_id" required class="w-full px-3 py-2 text-sm border rounded-lg bg-[var(--surface)]">
                            <option value="">Pilih siswa...</option>
                            <option v-for="s in students" :key="s.id" :value="String(s.id)">{{ s.name }} (NIS: {{ s.nis }})</option>
                        </select>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label for="assistance-form-type" class="block text-meta font-semibold text-[var(--ink-soft)] mb-1">Bentuk Layanan *</label>
                            <select id="assistance-form-type" v-model="assistanceForm.type" class="w-full px-3 py-2 text-sm border rounded-lg bg-[var(--surface)]">
                                <option value="counseling">Konseling Individu</option>
                                <option value="home_visit">Kunjungan Rumah (Home Visit)</option>
                                <option value="parent_conference">Konferensi Orang Tua</option>
                                <option value="financial_aid">Bantuan Perlengkapan / Finansial</option>
                            </select>
                        </div>
                        <div>
                            <label for="assistance-form-access-level" class="block text-meta font-semibold text-[var(--ink-soft)] mb-1">Tingkat Akses</label>
                            <select id="assistance-form-access-level" v-model="assistanceForm.access_level" class="w-full px-3 py-2 text-sm border rounded-lg bg-[var(--surface)]">
                                <option value="confidential">🔒 Rahasia (Wali/BK Saja)</option>
                                <option value="internal">Internal Dewan Guru</option>
                            </select>
                        </div>
                    </div>
                    <div>
                        <label for="assistance-form-summary" class="block text-meta font-semibold text-[var(--ink-soft)] mb-1">Ringkasan Pembahasan *</label>
                        <textarea id="assistance-form-summary" v-model="assistanceForm.summary" rows="3" required class="w-full px-3 py-2 text-sm border rounded-lg" />
                    </div>
                    <div>
                        <label for="assistance-form-agreed-solution" class="block text-meta font-semibold text-[var(--ink-soft)] mb-1">Kesepakatan Solusi / Tindak Lanjut</label>
                        <input id="assistance-form-agreed-solution" v-model="assistanceForm.agreed_solution" type="text" class="w-full px-3 py-2 text-sm border rounded-lg" />
                    </div>
                    <div class="flex justify-end gap-2 pt-3 border-t">
                        <AppButton variant="secondary" type="button" @click="showAssistanceModal = false" >Batal</AppButton>
                        <AppButton variant="primary" :loading="assistanceForm.processing" type="submit" :disabled="assistanceForm.processing" >Simpan Tindak Lanjut</AppButton>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal Tambah Dispensasi / Surat Izin -->
        <div v-if="showDispensationModal" class="discipline-modal fixed inset-0 bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4 z-50">
            <div class="discipline-dialog bg-[var(--surface)] rounded-lg max-w-lg w-full p-6 shadow-xl space-y-4">
                <div class="flex items-center justify-between border-b pb-3">
                    <h3 class="text-lg font-bold text-[var(--ink)]">Catat Surat Dispensasi / Izin Siswa</h3>
                    <button type="button" @click="showDispensationModal = false" class="text-[var(--ink-soft)]">✕</button>
                </div>
                <form @submit.prevent="submitDispensation" class="space-y-3">
                    <div>
                        <label for="dispensation-form-student-id" class="block text-meta font-semibold text-[var(--ink-soft)] mb-1">Peserta Didik *</label>
                        <select id="dispensation-form-student-id" v-model="dispensationForm.student_id" required class="w-full px-3 py-2 text-sm border rounded-lg bg-[var(--surface)]">
                            <option value="">Pilih siswa...</option>
                            <option v-for="s in students" :key="s.id" :value="String(s.id)">{{ s.name }} (NIS: {{ s.nis }})</option>
                        </select>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label for="dispensation-form-start-date" class="block text-meta font-semibold text-[var(--ink-soft)] mb-1">Tanggal Mulai *</label>
                            <input id="dispensation-form-start-date" v-model="dispensationForm.start_date" type="date" required class="w-full px-3 py-2 text-sm border rounded-lg" />
                        </div>
                        <div>
                            <label for="dispensation-form-end-date" class="block text-meta font-semibold text-[var(--ink-soft)] mb-1">Tanggal Selesai *</label>
                            <input id="dispensation-form-end-date" v-model="dispensationForm.end_date" type="date" required class="w-full px-3 py-2 text-sm border rounded-lg" />
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label for="dispensation-form-type" class="block text-meta font-semibold text-[var(--ink-soft)] mb-1">Jenis Dispensasi *</label>
                            <select id="dispensation-form-type" v-model="dispensationForm.type" class="w-full px-3 py-2 text-sm border rounded-lg bg-[var(--surface)]">
                                <option value="sick">Surat Keterangan Dokter / Sakit</option>
                                <option value="event">Dispensasi Mengikuti Lomba / Kegiatan</option>
                                <option value="personal">Izin Kepentingan Keluarga</option>
                                <option value="other">Lainnya</option>
                            </select>
                        </div>
                        <div>
                            <label for="dispensation-form-title" class="block text-meta font-semibold text-[var(--ink-soft)] mb-1">Keterangan / Keperluan *</label>
                            <input id="dispensation-form-title" v-model="dispensationForm.title" type="text" placeholder="misal: Demam Berdarah / O2SN" required class="w-full px-3 py-2 text-sm border rounded-lg" />
                        </div>
                    </div>
                    <div>
                        <label for="dispensation-form-reason" class="block text-meta font-semibold text-[var(--ink-soft)] mb-1">Alasan Lengkap *</label>
                        <textarea id="dispensation-form-reason" v-model="dispensationForm.reason" rows="2" required class="w-full px-3 py-2 text-sm border rounded-lg" />
                    </div>
                    <div class="flex justify-end gap-2 pt-3 border-t">
                        <AppButton variant="secondary" type="button" @click="showDispensationModal = false" >Batal</AppButton>
                        <AppButton variant="primary" :loading="dispensationForm.processing" type="submit" :disabled="dispensationForm.processing" >Simpan Dispensasi</AppButton>
                    </div>
                </form>
            </div>
        </div>
    </AppLayout>
</template>

<style scoped>
.discipline-header button { min-height: 44px; background: var(--primary-action); }
.discipline-header button:hover { background: var(--primary-action-strong); }
.discipline-tabs { border-color: var(--line); }
.discipline-tabs > div:first-child { max-width: 100%; overflow-x: auto; }
.discipline-tabs button { min-height: 44px; white-space: nowrap; }
.discipline-tabs button.border-rose-600, .discipline-tabs button.border-emerald-600, .discipline-tabs button.border-indigo-600, .discipline-tabs button.border-amber-600 { border-color: var(--primary-action); color: var(--primary-strong); }
.discipline-tabs select { min-height: 44px; border-color: var(--line-strong); color: var(--ink); background: var(--surface); }
.discipline-page > [role='region'] { border-color: var(--line); background: var(--surface); }
.discipline-dialog { max-height: min(90vh, 900px); overflow-y: auto; border: 1px solid var(--line); background: var(--surface); }
.discipline-dialog h3 { color: var(--ink); }
.discipline-dialog label { color: var(--ink-soft); }
.discipline-dialog :is(input, select, textarea) { min-height: 44px; border-color: var(--line-strong); color: var(--ink); background: var(--surface); }
.discipline-dialog button { min-height: 44px; }
.discipline-dialog button[type='submit'] { background: var(--primary-action); }
.discipline-dialog button[type='submit']:hover { background: var(--primary-action-strong); }
.discipline-page :is(button, select, [role='region']):focus-visible, .discipline-dialog :is(button, input, select, textarea):focus-visible { outline: 3px solid color-mix(in srgb, var(--primary) 42%, transparent); outline-offset: 2px; }
@media (max-width: 640px) { .discipline-header button { width: 100%; } .discipline-tabs > div:first-child { width: 100%; } .discipline-tabs > div:last-child, .discipline-tabs select { width: 100%; } .discipline-dialog .grid { grid-template-columns: 1fr; } }
/* Center dates, point totals, rank badges, and status values in discipline tables. */
table th:first-child, table td:first-child, table th:nth-child(5), table td:nth-child(5) { text-align: center; }
table td:nth-child(5) > span, table td:nth-child(6) > span { margin-inline: auto; }
table td > span.rounded-full { display: inline-flex; justify-content: center; }
</style>
