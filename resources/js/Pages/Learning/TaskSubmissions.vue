<script setup lang="ts">
import MetricSummaryCard from '@/components/MetricSummaryCard.vue';
import AppButton from '@/components/AppButton.vue';
import StateFeedback from '@/components/StateFeedback.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import AppLayout from '../../layouts/AppLayout.vue';

interface FileItem { id: number; name: string; url: string }
interface SubmissionRow {
    id?: number;
    student: { name?: string | null; nis?: string | null };
    status: string;
    review_status?: string | null;
    submitted_at?: string | null;
    content?: string | null;
    score?: number | string | null;
    feedback?: string | null;
    files: FileItem[];
    grade_url?: string | null;
}

const props = defineProps<{
    assignment: { id: number; title: string; subject?: string | null; class_group?: string | null; due_at?: string | null; max_score: number };
    submissions: SubmissionRow[];
    back_url: string;
    assignment_url: string;
}>();

const selected = ref<SubmissionRow | null>(null);
const detailDialog = ref<HTMLElement | null>(null);
let detailTrigger: HTMLElement | null = null;
watch(selected, async (row) => {
    if (row) {
        detailTrigger = document.activeElement instanceof HTMLElement ? document.activeElement : null;
        await nextTick();
        detailDialog.value?.querySelector<HTMLElement>('button, input, select, textarea')?.focus();
    } else {
        await nextTick();
        detailTrigger?.focus();
        detailTrigger = null;
    }
});
const handleDetailKeydown = (event: KeyboardEvent) => {
    if (!selected.value) return;
    if (event.key === 'Escape') { selected.value = null; return; }
    if (event.key !== 'Tab' || !detailDialog.value) return;
    const focusable = Array.from(detailDialog.value.querySelectorAll<HTMLElement>('button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), a[href]'));
    const first = focusable[0];
    const last = focusable.at(-1);
    if (first && last && ((event.shiftKey && document.activeElement === first) || (!event.shiftKey && document.activeElement === last))) {
        event.preventDefault();
        (event.shiftKey ? last : first).focus();
    }
};
onMounted(() => document.addEventListener('keydown', handleDetailKeydown));
onBeforeUnmount(() => document.removeEventListener('keydown', handleDetailKeydown));
const search = ref('');
const statusFilter = ref('all');
const gradeForm = useForm({ score: null as number | null, feedback: '', review_status: 'approved' as 'approved' | 'needs_revision' });

const filteredSubmissions = computed(() => props.submissions.filter((row) => {
    const query = search.value.toLowerCase();
    const matchesSearch = !query || `${row.student.name ?? ''} ${row.student.nis ?? ''} ${row.content ?? ''}`.toLowerCase().includes(query);
    const matchesStatus = statusFilter.value === 'all'
        || (statusFilter.value === 'not_submitted' && row.status === 'not_submitted')
        || (statusFilter.value === 'needs_revision' && row.review_status === 'needs_revision')
        || (statusFilter.value === 'graded' && (row.review_status === 'approved' || row.status === 'graded'))
        || (statusFilter.value === 'submitted' && row.status !== 'not_submitted' && row.review_status !== 'needs_revision' && row.review_status !== 'approved' && row.status !== 'graded');
    return matchesSearch && matchesStatus;
}));
const studentsCount = computed(() => props.submissions.length);
const submittedCount = computed(() => props.submissions.filter((row) => row.status !== 'not_submitted').length);
const gradedCount = computed(() => props.submissions.filter((row) => row.review_status === 'approved' || row.status === 'graded').length);
const needsGradingCount = computed(() => props.submissions.filter((row) => row.status !== 'not_submitted' && row.review_status !== 'approved' && row.status !== 'graded').length);
const notSubmittedCount = computed(() => props.submissions.filter((row) => row.status === 'not_submitted').length);
const openDetail = (row: SubmissionRow) => {
    selected.value = row;
    gradeForm.score = row.score === null || row.score === undefined ? null : Number(row.score);
    gradeForm.feedback = row.feedback ?? '';
    gradeForm.review_status = row.review_status === 'needs_revision' ? 'needs_revision' : 'approved';
};
const exportCsv = () => {
    const header = ['Siswa', 'NIS', 'Status', 'Tanggal kumpul', 'Nilai'];
    const rows = filteredSubmissions.value.map((row) => [row.student.name ?? '', row.student.nis ?? '', statusLabel(row), row.submitted_at ?? '', row.score ?? '']);
    const csv = [header, ...rows].map((line) => line.map((value) => `"${String(value).replaceAll('"', '""')}"`).join(',')).join('\n');
    const blob = new Blob([csv], { type: 'text/csv;charset=utf-8' });
    const url = URL.createObjectURL(blob);
    const link = document.createElement('a');
    link.href = url;
    link.download = `pengumpulan-${props.assignment.title.toLowerCase().replace(/[^a-z0-9]+/g, '-')}.csv`;
    link.click();
    URL.revokeObjectURL(url);
};
const printPage = () => window.print();
const submitGrade = () => {
    if (!selected.value?.grade_url) return;
    gradeForm.post(selected.value.grade_url, { preserveScroll: true, onSuccess: () => { selected.value = null; gradeForm.reset(); } });
};
const statusLabel = (row: SubmissionRow) => {
    if (row.status === 'not_submitted') return 'Belum mengumpulkan';
    if (row.review_status === 'needs_revision') return 'Perlu perbaikan';
    if (row.review_status === 'approved' || row.status === 'graded') return 'Dinilai';
    if (row.status === 'late') return 'Terlambat';
    return 'Terkirim';
};
const formatDate = (value?: string | null) => value ? new Intl.DateTimeFormat('id-ID', { dateStyle: 'medium', timeStyle: 'short' }).format(new Date(value)) : '-';
</script>

<template>
    <AppLayout title="Pengumpulan Tugas">
        <Head :title="`Pengumpulan · ${assignment.title}`" />
        <div class="view space-y-6 task-submissions-page">
            <header class="page-heading">
                <div><h1>{{ assignment.title }}</h1><p>Periksa jawaban, beri nilai, dan kirim umpan balik kepada siswa.</p></div>
                <div class="heading-actions"><Link class="secondary-button ui-button ui-button--secondary ui-button--md" :href="back_url">Kembali ke tugas</Link><Link class="primary-button ui-button ui-button--primary ui-button--md" :href="assignment_url">Detail tugas</Link></div>
            </header>
            <section class="ss-summary-grid ss-summary-grid--5" aria-label="Ringkasan pengumpulan">
                <MetricSummaryCard label="Siswa" :value="studentsCount" note="terdaftar di kelas" tone="blue" icon="M16 21v-2a4 4 0 00-4-4H6a4 4 0 00-4 4v2m6-10a4 4 0 100-8 4 4 0 000 8z" />
                <MetricSummaryCard label="Sudah kumpul" :value="submittedCount" note="jawaban diterima" tone="green" icon="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                <MetricSummaryCard label="Sudah dinilai" :value="gradedCount" note="nilai tersimpan" tone="violet" icon="M14 3H7a2 2 0 00-2 2v14a2 2 0 002 2h10a2 2 0 002-2V8l-5-5zM14 3v5h5M9 13h6M9 17h6" />
                <MetricSummaryCard label="Perlu dinilai" :value="needsGradingCount" note="menunggu pemeriksaan" tone="rose" icon="M12 9v4m0 4h.01M10.3 3.9L1.8 18a2 2 0 001.7 3h17a2 2 0 001.7-3L13.7 3.9a2 2 0 00-3.4 0z" />
                <MetricSummaryCard label="Belum kumpul" :value="notSubmittedCount" note="belum mengirim jawaban" tone="amber" icon="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
            </section>
            <section class="panel overflow-hidden">
                <div class="submission-toolbar">
                    <div><p class="eyebrow">Daftar pengumpulan</p><h2>Jawaban siswa</h2></div>
                    <div class="submission-tools"><label class="table-search search-control-shell"><span>⌕</span><input v-model="search" type="search" placeholder="Cari siswa" /></label><select v-model="statusFilter"><option value="all">Semua status</option><option value="submitted">Terkirim</option><option value="graded">Dinilai</option><option value="needs_revision">Perlu perbaikan</option><option value="not_submitted">Belum mengumpulkan</option></select><AppButton variant="secondary" icon="excel" class="file-action-button file-action-button--excel compact" type="button" title="Ekspor Excel" @click="exportCsv">Ekspor Excel</AppButton><AppButton variant="secondary" icon="pdf" class="file-action-button file-action-button--pdf compact" type="button" title="Cetak / Simpan PDF" @click="printPage">Cetak PDF</AppButton></div>
                </div>
                <div class="table-scroll" tabindex="0" role="region" aria-label="Tabel data">
                    <table class="app-table submission-table">
                        <thead><tr><th scope="col">Siswa</th><th scope="col">Status</th><th scope="col">Waktu</th><th scope="col">File / jawaban</th><th scope="col">Nilai</th><th scope="col">Aksi</th></tr></thead>
                        <tbody>
                            <tr v-for="row in filteredSubmissions" :key="row.id ?? row.student.nis ?? row.student.name ?? 'row'">
                                <td><strong>{{ row.student.name || '-' }}</strong><small>{{ row.student.nis || '-' }}</small></td>
                                <td><span class="status-pill" :class="`status-${row.status}`">{{ statusLabel(row) }}</span></td>
                                <td>{{ formatDate(row.submitted_at) }}</td>
                                <td>
                                    <div v-if="row.content" class="answer-preview">{{ row.content }}</div>
                                    <div v-if="row.files.length" class="file-list"><a v-for="file in row.files" :key="file.id" :href="file.url">{{ file.name }}</a></div>
                                    <span v-if="!row.content && !row.files.length">-</span>
                                </td>
                                <td>{{ row.score ?? '—' }}</td>
                                <td><AppButton variant="secondary" v-if="row.id" class="secondary-button compact" type="button" @click="openDetail(row)">{{ row.score === null || row.score === undefined ? 'Buka' : 'Ubah nilai' }}</AppButton></td>
                            </tr>
                            <tr v-if="filteredSubmissions.length === 0">
                                <td colspan="6" class="p-4">
                                    <StateFeedback
                                        :state="(search || statusFilter !== 'all') ? 'filtered-empty' : 'empty'"
                                        :title="(search || statusFilter !== 'all') ? 'Tidak ada pengumpulan yang cocok' : 'Belum ada pengumpulan'"
                                        :description="(search || statusFilter !== 'all') ? 'Tidak ada data yang sesuai dengan filter atau pencarian saat ini.' : 'Belum ada siswa yang mengumpulkan tugas ini.'"
                                        :action-label="(search || statusFilter !== 'all') ? 'Reset filter' : undefined"
                                        @action="search = ''; statusFilter = 'all'"
                                    />
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>

        <div v-if="selected" ref="detailDialog" class="modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="submission-detail-title" @click.self="selected = null" @keydown.esc.stop.prevent="selected = null">
            <form class="modal-card" @submit.prevent="submitGrade">
                <div class="modal-heading"><div><p class="eyebrow">Detail pengumpulan</p><h2 id="submission-detail-title">{{ selected.student.name }}</h2></div><AppButton variant="secondary" type="button" aria-label="Tutup detail pengumpulan" @click="selected = null">×</AppButton></div>
                <div class="submission-detail-meta"><span>Status: <strong>{{ statusLabel(selected) }}</strong></span><span>Tanggal kumpul: <strong>{{ formatDate(selected.submitted_at) }}</strong></span></div>
                <div v-if="selected.content" class="answer-box"><strong>Jawaban teks</strong><p>{{ selected.content }}</p></div>
                <div v-if="selected.files.length" class="file-list"><strong>Berkas jawaban</strong><a v-for="file in selected.files" :key="file.id" :href="file.url">{{ file.name }}</a></div>
                <p v-if="!selected.content && !selected.files.length" class="empty-state">Siswa belum melampirkan jawaban.</p>
                <label>Keputusan<select v-model="gradeForm.review_status"><option value="approved">Setujui & beri nilai</option><option value="needs_revision">Minta perbaikan</option></select></label>
                <label v-if="gradeForm.review_status === 'approved'">Nilai<input v-model.number="gradeForm.score" type="number" min="0" :max="assignment.max_score" required /></label>
                <label>Umpan balik<textarea v-model="gradeForm.feedback" rows="5" /></label>
                <div class="modal-actions"><AppButton variant="secondary" type="button" class="secondary-button" @click="selected = null">Batal</AppButton><AppButton variant="primary" :loading="gradeForm.processing" type="submit" class="primary-button" :disabled="gradeForm.processing">Simpan</AppButton></div>
            </form>
        </div>
    </AppLayout>
</template>

<style scoped>
.task-submissions-page { max-width: 1200px; margin: 0 auto; }
.page-heading, .heading-actions, .modal-heading, .modal-actions { display: flex; align-items: center; justify-content: space-between; gap: 1rem; }
.heading-actions, .modal-actions { flex-wrap: wrap; }
.submission-toolbar { display: flex; align-items: center; justify-content: space-between; gap: 1rem; padding: 1.15rem 1.25rem; border-bottom: 1px solid var(--line); }
.submission-toolbar h2 { margin: .15rem 0 0; color: var(--ink); font-size: 1.125rem; }
.submission-tools { display: flex; align-items: center; gap: .5rem; flex-wrap: wrap; justify-content: flex-end; }
.table-search { min-height: 36px; width: 190px; display: flex; align-items: center; gap: .45rem; padding: 0 .65rem; color: var(--ink-faint); background: var(--surface-subtle); border: 1px solid var(--line); border-radius: 8px; }
.table-search input { min-width: 0; width: 100%; color: var(--ink); background: transparent; border: 0; outline: 0; font-size: var(--type-control); }
.submission-tools select { min-height: 36px; color: var(--ink); background: var(--surface-subtle); border: 1px solid var(--line); border-radius: 8px; padding: 0 .55rem; font-size: var(--type-control); }
.table-scroll { overflow-x: auto; }
.submission-table { width: 100%; min-width: 820px; border-collapse: collapse; font-size: var(--type-sm); }
.submission-table th, .submission-table td { padding: .85rem 1rem; border-bottom: 1px solid var(--line); text-align: left; vertical-align: top; }
.submission-table th { background: var(--surface-subtle); color: var(--ink-faint); font-size: var(--type-meta); }
.submission-table td strong, .submission-table td small { display: block; }
.submission-table td { color: var(--ink-soft); border-bottom-color: var(--line); }
.submission-table td strong { color: var(--ink); }
.submission-table td small { margin-top: .2rem; color: var(--ink-faint); }
.status-pill { display: inline-flex; padding: .3rem .55rem; border-radius: 999px; background: var(--blue-soft); color: var(--blue); font-size: var(--type-meta); font-weight: var(--weight-semibold); }
.status-not_submitted { background: var(--gold-soft); color: var(--gold); }
.status-late { background: var(--red-soft); color: var(--red); }
.answer-preview { max-width: 260px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; color: var(--ink-soft); }
.file-list { display: grid; gap: .2rem; }
.file-list a { color: var(--primary); text-decoration: underline; }
.compact { min-height: 32px; padding: .45rem .7rem; font-size: var(--type-meta); }
.empty-state { padding: 2rem; text-align: center; color: var(--ink-faint); }
.submission-detail-meta { display: flex; flex-wrap: wrap; gap: .65rem; color: var(--ink-soft); font-size: var(--type-meta); }
.answer-box { padding: .8rem; border-radius: 8px; background: var(--surface-subtle); color: var(--ink-soft); }
.answer-box strong { display: block; color: var(--ink); font-size: var(--type-meta); }
.answer-box p { max-height: 240px; margin: .45rem 0 0; overflow: auto; white-space: pre-wrap; line-height: 1.6; }
.modal-backdrop { position: fixed; inset: 0; z-index: 80; display: grid; place-items: center; padding: 1rem; background: rgb(15 23 42 / .56); }
.modal-card { width: min(620px, 100%); max-height: 90vh; overflow: auto; display: grid; gap: 1rem; padding: 1.35rem; color: var(--ink); background: var(--surface); border: 1px solid var(--line); border-radius: 8px; box-shadow: 0 24px 80px rgb(0 0 0 / .3); }
.modal-heading h2 { margin: .2rem 0 0; color: var(--ink); font-size: 1rem; }
.modal-card label { display: grid; gap: .4rem; color: var(--ink-soft); font-size: var(--type-meta); font-weight: var(--weight-semibold); }
.modal-card input, .modal-card select, .modal-card textarea { width: 100%; color: var(--ink); background: var(--surface-subtle); border: 1px solid var(--line-strong); border-radius: 8px; padding: .65rem .75rem; font: inherit; }
@media (max-width: 980px) { .submission-stats { grid-template-columns: repeat(3, minmax(0, 1fr)); } .submission-toolbar { align-items: flex-start; flex-direction: column; } .submission-tools { width: 100%; justify-content: flex-start; } }
@media (max-width: 700px) { .page-heading { align-items: flex-start; flex-direction: column; } .submission-stats { grid-template-columns: 1fr 1fr; } .table-search { width: 100%; } }
/* Center status, time, score, and action columns in the submission table. */
.submission-table th:nth-child(2), .submission-table td:nth-child(2), .submission-table th:nth-child(3), .submission-table td:nth-child(3), .submission-table th:nth-child(5), .submission-table td:nth-child(5), .submission-table th:nth-child(6), .submission-table td:nth-child(6) { text-align: center; }
</style>
