<script setup lang="ts">
import { useShowMore } from '@/composables/useShowMore';
import RowActionButton from '@/components/RowActionButton.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import TablePagination from '@/components/TablePagination.vue';
import AppButton from '@/components/AppButton.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { computed, reactive, ref } from 'vue';

import ProgressTable from './ProgressTable.vue';
import type { ProgressRow, StudentProgressGroup } from './progressTypes';

const props = defineProps<{
    active_term?: { name: string } | null;
    rows: ProgressRow[];
    student_groups?: StudentProgressGroup[];
    classes: { id: number; name: string }[];
    subjects: { id: number; name: string }[];
    pagination: { links: { url: string | null; label: string; active: boolean }[]; from: number | null; to: number | null; total: number };
    student_pagination: { links: { url: string | null; label: string; active: boolean }[]; from: number | null; to: number | null; total: number };
    summary: {
        students: number;
        materials_read: number;
        materials_total: number;
        assignments_submitted: number;
        assignments_total: number;
        late: number;
        revisions: number;
        average_score: number | null;
        complete_rows?: number;
        attention_rows?: number;
        incomplete_rows?: number;
    };
    filters: { class: string; subject: string; search: string; status?: string; sort?: string };
    is_student: boolean;
    can_manage_lms?: boolean;
    personal_attendance?: { present: number; sick: number; permitted: number; absent: number; total: number; percentage: number } | null;
}>();

const resultPage = computed(() => props.is_student ? props.pagination : props.student_pagination);
const defaultSort = props.is_student ? 'student_asc' : 'attention_desc';

const filterForm = reactive({
    class: props.filters.class ?? '',
    subject: props.filters.subject ?? '',
    search: props.filters.search ?? '',
    status: props.filters.status ?? '',
    sort: props.filters.sort ?? defaultSort,
});

const totals = computed(() => props.summary);

const ratio = (done: number, total: number): number =>
    total > 0 ? Math.min(100, Math.round((done / total) * 100)) : 0;

const overallCompletion = (row: ProgressRow): number => {
    if (typeof row.completion_percentage === 'number') {
        return row.completion_percentage;
    }
    const total = row.materials_total + row.assignments_total;
    const done = row.materials_read + row.assignments_submitted;
    return total > 0 ? Math.min(100, Math.round((done / total) * 100)) : 100;
};

const rowStatusMeta = (row: ProgressRow): { label: string; status: string } => {
    const totalActivities = row.materials_total + row.assignments_total;
    if (totalActivities === 0) {
        return { label: 'Belum Ada Aktivitas', status: 'inactive' };
    }
    if (row.revision_count > 0) {
        return { label: `${row.revision_count} Perlu Revisi`, status: 'needs_revision' };
    }
    if (row.late_count > 0) {
        return { label: `${row.late_count} Terlambat`, status: 'warning' };
    }
    const pct = overallCompletion(row);
    if (pct >= 100) {
        return { label: 'Tuntas', status: 'completed' };
    }
    if (pct < 50) {
        return { label: 'Perlu Perhatian', status: 'warning' };
    }
    return { label: 'Sedang Berjalan', status: 'in_progress' };
};

const scoreStatus = (score: number | null): string => {
    if (score === null) return 'inactive';
    if (score >= 80) return 'completed';
    if (score >= 65) return 'warning';
    return 'failed';
};

const barTone = (pct: number): string => {
    if (pct >= 80) return 'bar-fill--emerald';
    if (pct >= 50) return 'bar-fill--amber';
    return 'bar-fill--rose';
};

const hasActiveFilter = computed(() =>
    Boolean(
        filterForm.search.trim() ||
        filterForm.class ||
        filterForm.subject ||
        filterForm.status ||
        (filterForm.sort && filterForm.sort !== defaultSort),
    ),
);

const applyFilters = () => {
    router.get(
        props.is_student ? '/siswa/progress' : '/pembelajaran/progress',
        {
            class: filterForm.class || undefined,
            subject: filterForm.subject || undefined,
            search: filterForm.search.trim() || undefined,
            status: filterForm.status || undefined,
            sort: filterForm.sort && filterForm.sort !== defaultSort ? filterForm.sort : undefined,
        },
        { preserveState: true, preserveScroll: true, replace: true },
    );
};

const selectStatusPill = (status: string) => {
    filterForm.status = filterForm.status === status ? '' : status;
    applyFilters();
};

const clearFilters = () => {
    filterForm.class = '';
    filterForm.subject = '';
    filterForm.search = '';
    filterForm.status = '';
    filterForm.sort = defaultSort;
    applyFilters();
};

const rowList = useShowMore(() => props.rows);
</script>

<template>
    <Head title="Progress Belajar" />
    <AppLayout title="Progress Belajar">
        <div class="view space-y-5 learning-progress-page" :class="{ 'student-progress-page': is_student }">
            <!-- Header Hero -->
            <section class="page-heading">
                <div class="progress-hero__copy">
                    <h1>{{ is_student ? 'Progress Belajar Saya' : 'Progress Belajar Siswa' }}</h1>
                    <p>
                        {{
                            is_student
                                ? 'Pantau kehadiran, ketuntasan materi yang dipelajari, pengumpulan tugas, dan capaian nilai per mata pelajaran.'
                                : 'Pantau keterbacaan materi, ketuntasan pengumpulan tugas, keterlambatan, revisi, serta capaian nilai siswa secara terukur.'
                        }}
                    </p>
                </div>

                <div class="progress-hero__actions">
                    <Link
                        v-if="can_manage_lms ?? is_student"
                        class="secondary-button progress-back-link ui-button ui-button--secondary ui-button--md"
                        :href="is_student ? '/siswa/materi' : '/pembelajaran'"
                    >
                        {{ is_student ? 'Buka Materi & Tugas' : 'Ruang Pembelajaran' }}
                    </Link>
                </div>
            </section>

            <section v-if="is_student && personal_attendance" class="panel personal-attendance" aria-label="Rincian kehadiran saya">
                <div class="personal-attendance__lead">
                    <span>Rincian Kehadiran Semester Ini</span>
                    <strong>{{ personal_attendance.percentage }}%</strong>
                </div>
                <div class="personal-attendance__chips">
                    <span class="att-chip att-chip--present">Hadir: <b>{{ personal_attendance.present }}</b></span>
                    <span class="att-chip att-chip--sick">Sakit: <b>{{ personal_attendance.sick }}</b></span>
                    <span class="att-chip att-chip--permitted">Izin: <b>{{ personal_attendance.permitted }}</b></span>
                    <span class="att-chip att-chip--absent">Alpa: <b>{{ personal_attendance.absent }}</b></span>
                </div>
            </section>

            <!-- Main Control & Data Panel -->
            <section class="panel progress-panel">
                <!-- Filter & Quick Control Bar -->
                <div class="progress-controls-wrapper">
                    <!-- Quick Status Filter Pills -->
                    <div class="status-pills-bar" role="group" aria-label="Filter cepat status belajar">
                        <button
                            type="button"
                            class="status-pill"
                            :class="{ 'is-active': filterForm.status === '' }"
                            @click="selectStatusPill('')"
                        >
                            <span>Semua Status</span>
                        </button>
                        <button
                            type="button"
                            class="status-pill status-pill--rose"
                            :class="{ 'is-active': filterForm.status === 'attention' }"
                            @click="selectStatusPill('attention')"
                        >
                            <span class="status-dot status-dot--rose" />
                            <span>Perlu Perhatian</span>
                            <b v-if="totals.attention_rows !== undefined">{{ totals.attention_rows }}</b>
                        </button>
                        <button
                            v-if="!is_student || totals.revisions > 0"
                            type="button"
                            class="status-pill status-pill--amber"
                            :class="{ 'is-active': filterForm.status === 'revision' }"
                            @click="selectStatusPill('revision')"
                        >
                            <span>Perlu Revisi</span>
                            <b>{{ totals.revisions }}</b>
                        </button>
                        <button
                            v-if="!is_student || totals.late > 0"
                            type="button"
                            class="status-pill status-pill--amber"
                            :class="{ 'is-active': filterForm.status === 'late' }"
                            @click="selectStatusPill('late')"
                        >
                            <span>Terlambat</span>
                            <b>{{ totals.late }}</b>
                        </button>
                        <button
                            type="button"
                            class="status-pill status-pill--slate"
                            :class="{ 'is-active': filterForm.status === 'incomplete' }"
                            @click="selectStatusPill('incomplete')"
                        >
                            <span>Belum Tuntas</span>
                            <b v-if="totals.incomplete_rows !== undefined">{{ totals.incomplete_rows }}</b>
                        </button>
                        <button
                            type="button"
                            class="status-pill status-pill--emerald"
                            :class="{ 'is-active': filterForm.status === 'complete' }"
                            @click="selectStatusPill('complete')"
                        >
                            <span class="status-dot status-dot--emerald" />
                            <span>Tuntas 100%</span>
                            <b v-if="totals.complete_rows !== undefined">{{ totals.complete_rows }}</b>
                        </button>

                        <span class="progress-result-count">
                            Menampilkan {{ resultPage.from ?? 0 }}–{{ resultPage.to ?? 0 }} dari {{ resultPage.total }} {{ is_student ? 'mata pelajaran' : 'siswa' }}
                        </span>
                    </div>

                    <!-- Search, Dropdowns & Sort Form -->
                    <form class="toolbar progress-toolbar" @submit.prevent="applyFilters">
                        <label class="progress-search search-control-shell">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="7" /><path d="m20 20-4-4" /></svg>
                            <span class="sr-only">{{ is_student ? 'Cari mata pelajaran' : 'Cari siswa atau mata pelajaran' }}</span>
                            <input
                                v-model="filterForm.search"
                                type="search"
                                :placeholder="is_student ? 'Cari mata pelajaran…' : 'Cari nama siswa, NIS, kelas, atau mata pelajaran…'"
                            />
                        </label>

                        <label v-if="!is_student" class="progress-class-filter">
                            <span class="sr-only">Filter kelas</span>
                            <select v-model="filterForm.class" @change="applyFilters">
                                <option value="">Semua kelas</option>
                                <option v-for="classGroup in classes" :key="classGroup.id" :value="String(classGroup.id)">
                                    Kelas {{ classGroup.name }}
                                </option>
                            </select>
                        </label>

                        <label class="progress-subject-filter">
                            <span class="sr-only">Filter mata pelajaran</span>
                            <select v-model="filterForm.subject" @change="applyFilters">
                                <option value="">Semua mata pelajaran</option>
                                <option v-for="subject in subjects" :key="subject.id" :value="String(subject.id)">
                                    {{ subject.name }}
                                </option>
                            </select>
                        </label>

                        <label class="progress-sort-filter">
                            <span class="sr-only">Urutkan berdasarkan</span>
                            <select v-model="filterForm.sort" @change="applyFilters">
                                <option value="student_asc">{{ is_student ? 'Urut: Mata Pelajaran (A–Z)' : 'Urut: Nama Siswa (A–Z)' }}</option>
                                <option value="attention_desc">Urut: Prioritas Pendampingan</option>
                                <option value="completion_asc">Urut: Progres Terendah</option>
                                <option value="completion_desc">Urut: Progres Tertinggi</option>
                                <option value="score_desc">Urut: Nilai Tertinggi</option>
                                <option value="score_asc">Urut: Nilai Terendah</option>
                            </select>
                        </label>

                        <AppButton variant="primary" class="primary-button progress-apply" type="submit">Terapkan</AppButton>
                        <AppButton variant="secondary" v-if="hasActiveFilter" class="secondary-button progress-reset" type="button" @click="clearFilters">
                            Reset
                        </AppButton>
                    </form>
                </div>

                <!-- Empty States -->
                <div v-if="!active_term" class="progress-empty" role="status">
                    <strong>Belum ada semester aktif</strong>
                    <p>Progress akan tampil setelah admin mengaktifkan semester pada Pengaturan Akademik.</p>
                </div>

                <template v-else>
                    <div v-if="!(is_student ? rows.length : student_groups?.length) && !hasActiveFilter" class="progress-empty" role="status">
                        <strong>{{ is_student ? 'Belum ada aktivitas belajar' : 'Belum ada progress untuk periode ini' }}</strong>
                        <p>
                            {{
                                is_student
                                    ? 'Materi dan tugas akan muncul di sini setelah guru menerbitkannya untuk kelasmu.'
                                    : 'Progress siswa akan muncul setelah materi atau tugas diterbitkan pada semester aktif.'
                            }}
                        </p>
                    </div>

                    <div v-else-if="!(is_student ? rows.length : student_groups?.length)" class="progress-empty" role="status">
                        <strong>Tidak ada hasil yang cocok</strong>
                        <p>Ubah filter status, kelas, mata pelajaran, atau kata kunci pencarian Anda.</p>
                        <AppButton variant="secondary" type="button" class="secondary-button" @click="clearFilters">Tampilkan Semua Data</AppButton>
                    </div>

                    <!-- MODE 1: TABEL ANALITIK -->
                    <template v-else-if="is_student">
                        <div class="table-wrap table-scroll progress-desktop-table" tabindex="0" role="region" aria-label="Rekap progres belajar">
                            <table class="app-table">
                                <thead>
                                    <tr>
                                        <th scope="col">{{ is_student ? 'Mata Pelajaran' : 'Siswa' }}</th>
                                        <th v-if="!is_student" scope="col">Kelas &amp; Mapel</th>
                                        <th scope="col">Materi Dipelajari</th>
                                        <th scope="col">Tugas Dikumpulkan</th>
                                        <th scope="col">Status &amp; Tindak Lanjut</th>
                                        <th scope="col" class="th-score">Rerata Nilai</th>
                                        <th v-if="can_manage_lms ?? is_student" scope="col" class="th-action">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr
                                        v-for="row in rows"
                                        :key="row.row_key"
                                        :class="{ 'row-needs-attention': row.needs_attention }"
                                    >
                                        <!-- Kolom 1: Identitas Siswa / Mapel -->
                                        <td>
                                            <div v-if="is_student" class="identity-cell">
                                                <strong>{{ row.subject_name }}</strong>
                                                <small>Kelas {{ row.class_name }}</small>
                                            </div>
                                            <div v-else class="identity-cell">
                                                <strong>{{ row.student_name }}</strong>
                                                <small>NIS {{ row.nis }}</small>
                                            </div>
                                        </td>

                                        <!-- Kolom 2: Kelas & Mapel (Non-Siswa) -->
                                        <td v-if="!is_student">
                                            <div class="class-subject-cell">
                                                <span class="class-chip">{{ row.class_name }}</span>
                                                <strong class="subject-title">{{ row.subject_name }}</strong>
                                            </div>
                                        </td>

                                        <!-- Kolom 3: Bar Progres Materi -->
                                        <td>
                                            <div class="metric-bar-cell">
                                                <div class="metric-bar-cell__head">
                                                    <strong>{{ row.materials_read }} / {{ row.materials_total }}</strong>
                                                    <span v-if="row.materials_total > 0">{{ ratio(row.materials_read, row.materials_total) }}%</span>
                                                </div>
                                                <div v-if="row.materials_total > 0" class="metric-bar-track" aria-hidden="true">
                                                    <span
                                                        class="metric-bar-fill"
                                                        :class="barTone(ratio(row.materials_read, row.materials_total))"
                                                        :style="{ width: `${ratio(row.materials_read, row.materials_total)}%` }"
                                                    />
                                                </div>
                                                <small>{{ row.materials_total ? `${ratio(row.materials_read, row.materials_total)}% selesai` : 'Belum ada materi terbit' }}</small>
                                            </div>
                                        </td>

                                        <!-- Kolom 4: Bar Progres Tugas -->
                                        <td>
                                            <div class="metric-bar-cell">
                                                <div class="metric-bar-cell__head">
                                                    <strong>{{ row.assignments_submitted }} / {{ row.assignments_total }}</strong>
                                                    <span v-if="row.assignments_total > 0">{{ ratio(row.assignments_submitted, row.assignments_total) }}%</span>
                                                </div>
                                                <div v-if="row.assignments_total > 0" class="metric-bar-track" aria-hidden="true">
                                                    <span
                                                        class="metric-bar-fill"
                                                        :class="barTone(ratio(row.assignments_submitted, row.assignments_total))"
                                                        :style="{ width: `${ratio(row.assignments_submitted, row.assignments_total)}%` }"
                                                    />
                                                </div>
                                                <small>{{ row.assignments_total ? `${ratio(row.assignments_submitted, row.assignments_total)}% terkumpul` : 'Belum ada tugas terbit' }}</small>
                                            </div>
                                        </td>

                                        <!-- Kolom 5: Status & Indikator Terlambat/Revisi -->
                                        <td>
                                            <div class="status-badges-cell">
                                                <StatusBadge :status="rowStatusMeta(row).status" :label="rowStatusMeta(row).label" />
                                                <div v-if="row.late_count > 0 || row.revision_count > 0" class="attention-subbadges">
                                                    <span v-if="row.late_count > 0" class="sub-chip sub-chip--amber" :class="{ 'progress-attention': row.late_count > 0 }">
                                                        {{ row.late_count }} terlambat
                                                    </span>
                                                    <span v-if="row.revision_count > 0" class="sub-chip sub-chip--rose" :class="{ 'progress-attention': row.revision_count > 0 }">
                                                        {{ row.revision_count }} revisi
                                                    </span>
                                                </div>
                                            </div>
                                        </td>

                                        <!-- Kolom 6: Rerata Nilai -->
                                        <td class="td-score">
                                            <StatusBadge :status="scoreStatus(row.average_score)" :label="row.average_score === null ? '—' : `${row.average_score}%`" />
                                            <small v-if="row.graded_count > 0" class="graded-note">{{ row.graded_count }} dinilai</small>
                                        </td>

                                        <!-- Kolom 7: Pintasan Kontrol / Aksi -->
                                        <td v-if="can_manage_lms ?? is_student" class="td-action">
                                            <div class="row-actions">
                                                <RowActionButton action="view" label="Buka materi pelajaran"
                                                    :href="
                                                        is_student
                                                            ? `/siswa/materi?subject=${row.subject_id}`
                                                            : `/pembelajaran/materi?class=${row.class_group_id ?? ''}&subject=${row.subject_id}`
                                                    "
                                                />
                                                <RowActionButton action="view" label="Buka tugas pelajaran"
                                                    :href="
                                                        is_student
                                                            ? `/siswa/tugas?subject=${row.subject_id}`
                                                            : `/pembelajaran/tugas?class=${row.class_group_id ?? ''}&subject=${row.subject_id}`
                                                    "
                                                />
                                            </div>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <!-- Kartu Responsif Mobile -->
                        <div class="progress-mobile-cards">
                            <article
                                v-for="row in rowList.shown"
                                :key="row.row_key"
                                class="progress-row-card"
                                :class="{ 'progress-row-card--attention': row.needs_attention }"
                            >
                                <div class="progress-row-heading">
                                    <div>
                                        <strong>{{ is_student ? row.subject_name : row.student_name }}</strong>
                                        <small>{{ is_student ? `Kelas ${row.class_name}` : `${row.nis} · Kelas ${row.class_name} · ${row.subject_name}` }}</small>
                                    </div>
                                    <StatusBadge :status="scoreStatus(row.average_score)" :label="row.average_score === null ? '—' : `${row.average_score}%`" />
                                </div>

                                <div class="progress-row-metrics">
                                    <div>
                                        <span>Materi dipelajari</span>
                                        <strong>{{ row.materials_read }} / {{ row.materials_total }} ({{ ratio(row.materials_read, row.materials_total) }}%)</strong>
                                        <div v-if="row.materials_total > 0" class="metric-bar-track">
                                            <span
                                                class="metric-bar-fill"
                                                :class="barTone(ratio(row.materials_read, row.materials_total))"
                                                :style="{ width: `${ratio(row.materials_read, row.materials_total)}%` }"
                                            />
                                        </div>
                                    </div>
                                    <div>
                                        <span>Tugas dikumpulkan</span>
                                        <strong>{{ row.assignments_submitted }} / {{ row.assignments_total }} ({{ ratio(row.assignments_submitted, row.assignments_total) }}%)</strong>
                                        <div v-if="row.assignments_total > 0" class="metric-bar-track">
                                            <span
                                                class="metric-bar-fill"
                                                :class="barTone(ratio(row.assignments_submitted, row.assignments_total))"
                                                :style="{ width: `${ratio(row.assignments_submitted, row.assignments_total)}%` }"
                                            />
                                        </div>
                                    </div>
                                    <div v-if="!is_student || row.late_count > 0">
                                        <span>Terlambat</span>
                                        <strong :class="{ 'progress-attention': row.late_count > 0 }">{{ row.late_count }}</strong>
                                    </div>
                                    <div v-if="!is_student || row.revision_count > 0">
                                        <span>Perlu revisi</span>
                                        <strong :class="{ 'progress-attention': row.revision_count > 0 }">{{ row.revision_count }}</strong>
                                    </div>
                                </div>

                                <div v-if="can_manage_lms ?? is_student" class="progress-row-card__footer">
                                    <StatusBadge :status="rowStatusMeta(row).status" :label="rowStatusMeta(row).label" />
                                    <div class="row-actions">
                                        <RowActionButton action="view" label="Buka materi pelajaran"
                                            :href="is_student ? `/siswa/materi?subject=${row.subject_id}` : `/pembelajaran/materi?class=${row.class_group_id ?? ''}&subject=${row.subject_id}`"
                                        />
                                        <RowActionButton action="view" label="Buka tugas pelajaran"
                                            :href="is_student ? `/siswa/tugas?subject=${row.subject_id}` : `/pembelajaran/tugas?class=${row.class_group_id ?? ''}&subject=${row.subject_id}`"
                                        />
                                    </div>
                                </div>
                            </article>
                            <AppButton v-if="rowList.remaining" type="button" variant="secondary" class="show-more" @click="rowList.showMore()">Tampilkan lagi ({{ rowList.remaining }} baris)</AppButton>
                        </div>
                    </template>

                    <ProgressTable v-else :students="student_groups ?? []" />
                </template>

                <TablePagination :links="resultPage.links" :total="resultPage.total" />
            </section>
        </div>
    </AppLayout>
</template>

<style scoped>
.compact-hero {
    align-items: center;
    justify-content: space-between;
    gap: 1rem;
}

.progress-hero__eyebrow-row {
    display: flex;
    align-items: center;
    gap: 0.55rem;
    flex-wrap: wrap;
    margin-bottom: 0.2rem;
}

.term-pill {
    display: inline-flex;
    align-items: center;
    padding: 0.18rem 0.6rem;
    font-size: var(--type-meta);
    font-weight: var(--weight-bold);
    color: var(--primary);
    background: color-mix(in srgb, var(--primary) 12%, var(--surface));
    border: 1px solid color-mix(in srgb, var(--primary) 26%, var(--line));
    border-radius: 999px;
}

.progress-hero__actions {
    display: flex;
    align-items: center;
    gap: 0.65rem;
    flex-wrap: wrap;
}

.view-mode-switch {
    display: inline-flex;
    align-items: center;
    padding: 0.22rem;
    background: color-mix(in srgb, var(--surface-muted, var(--surface)) 75%, var(--line));
    border: 1px solid var(--line-strong);
    border-radius: 8px;
    gap: 0.2rem;
}

.view-mode-btn.is-active {
    color: var(--primary);
    background: var(--surface);
}

/* KPI Summary Cards */
.grade-summary {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 0.85rem;
    margin: 0;
}

.kpi-card {
    display: grid;
    align-content: space-between;
    gap: 0.35rem;
    min-width: 0;
    padding: 1rem 1.1rem;
    text-align: left !important;
    color: var(--ink);
    background: var(--surface);
    border: 1px solid var(--line);
    border-top: 3px solid #3157a4;
    border-radius: 8px;
}

.kpi-card:nth-child(2) {
    border-top-color: #7952a3;
}

.kpi-card:nth-child(3) {
    border-top-color: #138a62;
}

.kpi-card:nth-child(4) {
    border-top-color: #168782;
}

.kpi-card.score-summary-red {
    border-top-color: #b42318;
}

.kpi-card__top {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 0.5rem;
}

.kpi-card__top > span:first-child:not(.kpi-badge) {
    color: var(--ink-faint);
    font-size: var(--type-meta);
    font-weight: var(--weight-semibold);
}

.kpi-card > strong {
    overflow-wrap: anywhere;
    color: var(--ink);
    font-size: 1.5rem;
    line-height: 1.2;
    letter-spacing: -0.03em;
}

.kpi-inline-unit {
    display: inline !important;
    font-size: var(--type-sm);
    font-weight: var(--weight-semibold);
    color: var(--ink-soft);
}

.kpi-inline-score {
    display: inline !important;
    font-size: var(--type-sm) !important;
    color: var(--ink);
}

.kpi-card > small {
    display: block;
    margin-top: 0.1rem;
    color: var(--ink-soft);
    font-size: var(--type-meta);
}

.kpi-badge {
    display: inline-flex;
    align-items: center;
    padding: 0.15rem 0.5rem;
    border-radius: 999px;
    font-size: var(--type-meta);
    font-weight: var(--weight-semibold);
    white-space: nowrap;
}

.kpi-badge--blue {
    color: var(--blue);
    background: var(--blue-soft);
}

.kpi-badge--purple {
    color: var(--violet);
    background: var(--violet-soft);
}

.kpi-badge--emerald {
    color: var(--green);
    background: var(--green-soft);
}

.kpi-badge--rose {
    color: var(--red);
    background: var(--red-soft);
}

.kpi-badge--slate {
    color: var(--ink-soft);
    background: color-mix(in srgb, var(--ink-faint) 14%, transparent);
}

.mini-progress-track {
    width: 100%;
    height: 6px;
    background: color-mix(in srgb, var(--line-strong) 55%, transparent);
    border-radius: 999px;
    overflow: hidden;
}

.mini-progress-fill {
    display: block;
    height: 100%;
    border-radius: 999px;
    transition: width 0.25s ease;
}

/* Personal Attendance (Student) */
.personal-attendance {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 1rem;
    flex-wrap: wrap;
    padding: 1rem 1.25rem;
    color: var(--ink);
    background: var(--surface);
    border-color: color-mix(in srgb, var(--green) 26%, var(--line));
}

.personal-attendance__lead span {
    display: block;
    color: var(--ink-soft);
    font-size: var(--type-meta);
}

.personal-attendance__lead strong {
    color: var(--green);
    font-size: 1.5rem;
}

.personal-attendance__chips {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    flex-wrap: wrap;
}

.att-chip {
    padding: 0.3rem 0.65rem;
    border-radius: 999px;
    font-size: var(--type-meta);
    background: var(--surface);
    border: 1px solid var(--line);
}

/* Controls & Status Pills */
.progress-panel {
    overflow: hidden;
}

.progress-controls-wrapper {
    display: grid;
    gap: 0.75rem;
    padding: 1rem 1.15rem;
    border-bottom: 1px solid var(--line);
    background: color-mix(in srgb, var(--surface) 92%, var(--line));
}

.status-pills-bar {
    display: flex;
    align-items: center;
    gap: 0.45rem;
    flex-wrap: wrap;
}

.status-pill {
    display: inline-flex;
    align-items: center;
    gap: 0.38rem;
    padding: 0.36rem 0.72rem;
    font-size: var(--type-meta);
    font-weight: var(--weight-semibold);
    color: var(--ink-soft);
    background: var(--surface);
    border: 1px solid var(--line-strong);
    border-radius: 999px;
    cursor: pointer;
    transition: all 0.15s ease;
}

.status-pill:hover {
    border-color: var(--primary);
    color: var(--ink);
}

.status-pill.is-active {
    color: #fff;
    background: var(--primary-action);
    border-color: var(--primary-action);
}

.status-pill b {
    padding: 0.05rem 0.38rem;
    font-size: var(--type-meta);
    border-radius: 999px;
    background: color-mix(in srgb, currentColor 14%, transparent);
}

.status-pill.is-active b {
    color: #fff;
    background: rgba(255, 255, 255, 0.22);
}

.status-dot {
    width: 7px;
    height: 7px;
    border-radius: 999px;
}

.status-dot--rose {
    background: #e11d48;
}

.status-dot--emerald {
    background: #10b981;
}

.progress-result-count {
    margin-left: auto;
    color: var(--ink-faint);
    font-size: var(--type-meta);
    font-weight: var(--weight-semibold);
    white-space: nowrap;
}

.progress-toolbar {
    display: flex;
    align-items: center;
    gap: 0.6rem;
    flex-wrap: wrap;
    padding: 0;
}

.progress-search {
    min-width: 220px;
    flex: 1;
}

.progress-toolbar input,
.progress-toolbar select {
    width: 100%;
    min-height: 38px;
    padding: 0.5rem 0.75rem;
    color: var(--ink);
    background: var(--surface);
    border: 1px solid var(--line-strong);
    border-radius: 8px;
    font-size: var(--type-control);
}

.progress-toolbar input::placeholder {
    color: var(--ink-faint);
}

.progress-class-filter {
    width: min(175px, 100%);
}

.progress-subject-filter {
    width: min(210px, 100%);
}

.progress-sort-filter {
    width: min(220px, 100%);
}

/* Table Analytic View */
.table-wrap {
    overflow-x: auto;
}

.progress-desktop-table .app-table {
    width: 100%;
    min-width: 860px;
}

.progress-desktop-table .app-table tr.row-needs-attention {
    background: color-mix(in srgb, #f43f5e 4%, var(--surface));
}

.identity-cell strong {
    display: block;
    color: var(--ink);
    font-size: var(--type-sm);
}

.identity-cell small {
    display: block;
    margin-top: 0.15rem;
    color: var(--ink-faint);
    font-size: var(--type-meta);
}

.class-subject-cell {
    display: grid;
    gap: 0.22rem;
    justify-items: start;
}

.class-chip {
    display: inline-flex;
    align-items: center;
    padding: 0.12rem 0.48rem;
    font-size: var(--type-meta);
    font-weight: var(--weight-bold);
    color: var(--primary);
    background: color-mix(in srgb, var(--primary) 11%, transparent);
    border-radius: 0.38rem;
}

.subject-title {
    font-size: var(--type-sm);
    color: var(--ink);
}

.metric-bar-cell {
    display: grid;
    gap: 0.26rem;
    min-width: 135px;
}

.metric-bar-cell__head {
    display: flex;
    align-items: baseline;
    justify-content: space-between;
    gap: 0.4rem;
}

.metric-bar-cell__head strong {
    font-size: var(--type-sm);
    color: var(--ink);
}

.metric-bar-cell__head span {
    font-size: var(--type-meta);
    font-weight: var(--weight-bold);
    color: var(--ink-soft);
}

.metric-bar-track {
    width: 100%;
    height: 6px;
    background: color-mix(in srgb, var(--line-strong) 60%, transparent);
    border-radius: 999px;
    overflow: hidden;
}

.metric-bar-fill {
    display: block;
    height: 100%;
    border-radius: 999px;
    transition: width 0.25s ease;
}

.bar-fill--emerald {
    background: #10b981;
}

.bar-fill--amber {
    background: #f59e0b;
}

.bar-fill--rose {
    background: #e11d48;
}

.metric-bar-cell small {
    color: var(--ink-faint);
    font-size: var(--type-meta);
}

/* Status & Score Badges */
.status-badges-cell {
    display: grid;
    gap: 0.3rem;
    justify-items: start;
}

.attention-subbadges {
    display: flex;
    gap: 0.3rem;
    flex-wrap: wrap;
}

.sub-chip {
    font-size: var(--type-meta);
    font-weight: var(--weight-bold);
    padding: 0.1rem 0.42rem;
    border-radius: 0.35rem;
}

.sub-chip--amber {
    color: var(--gold);
    background: var(--gold-soft);
}

.sub-chip--rose {
    color: var(--red);
    background: var(--red-soft);
}

.progress-attention {
    color: var(--red);
    font-weight: var(--weight-bold);
}

.th-score,
.td-score {
    text-align: center;
}

.graded-note {
    display: block;
    margin-top: 0.18rem;
    font-size: var(--type-meta);
    color: var(--ink-faint);
}

.th-action,
.td-action {
    text-align: right;
    white-space: nowrap;
}

.row-actions {
    display: inline-flex;
    align-items: center;
    gap: 0.35rem;
}

/* Mode 2: Kartu Ringkas per Siswa */
.student-groups-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(340px, 1fr));
    gap: 1rem;
    padding: 1.15rem;
}

.student-group-card {
    display: grid;
    align-content: start;
    gap: 0.85rem;
    padding: 1.05rem;
    background: var(--surface);
    border: 1px solid var(--line);
    border-left: 4px solid var(--primary);
    border-radius: 8px;
}

.student-group-card--attention {
    border-left-color: #e11d48;
}

.student-group-card__header {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 0.75rem;
    padding-bottom: 0.7rem;
    border-bottom: 1px solid var(--line);
}

.student-group-card__title-row {
    display: flex;
    align-items: center;
    gap: 0.45rem;
    flex-wrap: wrap;
}

.student-group-card__title-row strong {
    font-size: var(--type-md);
    color: var(--ink);
}

.student-group-card__identity small {
    display: block;
    margin-top: 0.2rem;
    color: var(--ink-faint);
    font-size: var(--type-meta);
}

.student-group-card__score {
    text-align: right;
}

.student-group-card__score small {
    display: block;
    margin-top: 0.15rem;
    font-size: var(--type-meta);
    color: var(--ink-faint);
}

.student-group-card__bars {
    display: grid;
    gap: 0.65rem;
}

.group-bar-item {
    display: grid;
    gap: 0.25rem;
}

.group-bar-item__label {
    display: flex;
    justify-content: space-between;
    font-size: var(--type-meta);
}

.group-bar-item__label span {
    color: var(--ink-soft);
}

.group-bar-item__label strong {
    color: var(--ink);
}

.student-group-card__counters {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 0.45rem;
}

.counter-box {
    padding: 0.45rem 0.5rem;
    background: color-mix(in srgb, var(--surface) 75%, var(--line));
    border: 1px solid var(--line);
    border-radius: 8px;
    text-align: center;
}

.counter-box span {
    display: block;
    font-size: var(--type-meta);
    color: var(--ink-faint);
}

.counter-box strong {
    display: block;
    margin-top: 0.1rem;
    font-size: var(--type-meta);
    color: var(--ink);
}

.counter-box--warn strong {
    color: var(--gold);
}

.counter-box--danger strong {
    color: var(--red);
}

.student-group-card__subjects {
    display: grid;
    gap: 0.45rem;
    padding-top: 0.55rem;
    border-top: 1px dashed var(--line);
}

.student-subject-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 0.5rem;
    padding: 0.45rem 0.6rem;
    background: color-mix(in srgb, var(--surface) 90%, var(--line));
    border: 1px solid var(--line);
    border-radius: 8px;
}

.student-subject-row__info strong {
    display: block;
    font-size: var(--type-meta);
    color: var(--ink);
}

.student-subject-row__info small {
    display: block;
    font-size: var(--type-meta);
    color: var(--ink-soft);
}

.text-rose {
    color: var(--red);
}

.text-amber {
    color: var(--gold);
}

.student-subject-row__right {
    display: flex;
    align-items: center;
    gap: 0.35rem;
}

/* Empty & Mobile Cards */
.progress-empty {
    display: grid;
    justify-items: center;
    gap: 0.45rem;
    padding: 3rem 1.2rem;
    text-align: center;
}

.progress-empty strong {
    color: var(--ink);
    font-size: var(--type-md);
}

.progress-empty p {
    max-width: 480px;
    margin: 0;
    color: var(--ink-soft);
    font-size: var(--type-meta);
    line-height: 1.55;
}

.progress-mobile-cards {
    display: none;
}

.progress-row-card {
    padding: 1rem;
    color: var(--ink);
    background: var(--surface);
    border: 1px solid var(--line);
    border-radius: 8px;
}

.progress-row-card--attention {
    border-left: 4px solid #e11d48;
}

.progress-row-heading {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 0.75rem;
    padding-bottom: 0.7rem;
    border-bottom: 1px solid var(--line);
}

.progress-row-heading strong,
.progress-row-heading small {
    display: block;
}

.progress-row-heading strong {
    font-size: var(--type-md);
}

.progress-row-heading small {
    margin-top: 0.2rem;
    color: var(--ink-faint);
    font-size: var(--type-meta);
    line-height: 1.4;
}

.progress-row-metrics {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 0.65rem;
    padding-top: 0.75rem;
}

.progress-row-metrics div {
    display: grid;
    gap: 0.2rem;
}

.progress-row-metrics span {
    color: var(--ink-faint);
    font-size: var(--type-meta);
}

.progress-row-metrics strong {
    color: var(--ink);
    font-size: var(--type-meta);
}

.progress-row-card__footer {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 0.5rem;
    margin-top: 0.75rem;
    padding-top: 0.65rem;
    border-top: 1px solid var(--line);
}

@media (max-width: 960px) {
    .grade-summary {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}

@media (max-width: 760px) {
    .compact-hero {
        align-items: flex-start;
        flex-direction: column;
    }

    .progress-toolbar {
        align-items: stretch;
        flex-direction: column;
    }

    .progress-search,
    .progress-class-filter,
    .progress-subject-filter,
    .progress-sort-filter {
        width: 100%;
        min-width: 0;
    }

    .progress-result-count {
        margin-left: 0;
        width: 100%;
    }

    .personal-attendance {
        align-items: flex-start;
        flex-direction: column;
    }

    .progress-desktop-table {
        display: none;
    }

    .progress-mobile-cards {
        display: grid;
        gap: 0.7rem;
        padding: 1rem;
    }

    .student-groups-grid {
        grid-template-columns: 1fr;
    }
}

@media (max-width: 480px) {
    .grade-summary {
        grid-template-columns: 1fr;
    }

    .student-group-card__counters {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}
</style>
