<script setup lang="ts">
import MetricSummaryCard from '@/components/MetricSummaryCard.vue';
import { useConfirmedDialogClose } from '@/composables/useUnsavedDialog';
import { requestConfirmation } from '@/composables/useActionConfirmation';
import AppButton from '@/components/AppButton.vue';
import { Head, useForm, usePage } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import AppLayout from '@/layouts/AppLayout.vue';
import type { SharedProps } from '@/types';

interface TermItem { id: number; name: string; start_date?: string; is_active?: boolean; academic_year?: { id: number; name: string } }
interface ClassItem { id: number; name: string; grade_level: number; academic_year_id: number }
interface EnrollmentItem { id: number; student?: { id: number; nis: string; name: string; status: string }; class_group?: { id: number; name: string } }
interface LifecycleEvent { id: number; action: string; effective_date: string; notes?: string | null; student?: { nis: string; name: string }; source_enrollment?: { class_group?: { name: string } }; target_enrollment?: { class_group?: { name: string } } }

const props = defineProps<{ terms: TermItem[]; activeTerm?: TermItem | null; classes: ClassItem[]; enrollments: EnrollmentItem[]; events: LifecycleEvent[]; can_manage: boolean }>();
const page = usePage<SharedProps>();
const message = computed(() => page.props.flash?.message);
const localDate = () => { const date = new Date(); const offset = date.getTimezoneOffset() * 60000; return new Date(date.getTime() - offset).toISOString().slice(0, 10); };
const form = useForm({ enrollment_id: '', action: 'promoted', target_term_id: '', target_class_group_id: '', effective_date: localDate(), notes: '' });
const historySearch = ref('');
const historyAction = ref('');
const actionLabels: Record<string, string> = { promoted: 'Naik kelas', retained: 'Tinggal kelas', graduated: 'Lulus', withdrawn: 'Keluar' };
const actionDescriptions: Record<string, string> = { promoted: 'Membuat enrollment baru pada tingkat yang lebih tinggi.', retained: 'Membuat enrollment baru pada tingkat yang sama.', graduated: 'Menutup enrollment aktif dan mengubah status siswa menjadi lulus.', withdrawn: 'Menutup enrollment aktif dan mengubah status siswa menjadi keluar.' };
const requiresTarget = computed(() => ['promoted', 'retained'].includes(form.action));
const selectedEnrollment = computed(() => props.enrollments.find((item) => String(item.id) === String(form.enrollment_id)));
const selectedTargetTerm = computed(() => props.terms.find((term) => String(term.id) === String(form.target_term_id)));
const targetTerms = computed(() => {
    const activeStart = props.activeTerm?.start_date ? Date.parse(props.activeTerm.start_date) : null;
    return props.terms.filter((term) => {
        if (term.id === props.activeTerm?.id) return false;
        if (activeStart === null || !term.start_date) return true;
        return Date.parse(term.start_date) > activeStart;
    });
});
const targetClasses = computed(() => selectedTargetTerm.value ? props.classes.filter((item) => item.academic_year_id === selectedTargetTerm.value?.academic_year?.id) : []);
const currentActionDescription = computed(() => actionDescriptions[form.action] ?? 'Pilih keputusan untuk melanjutkan.');
const filteredEvents = computed(() => {
    const query = historySearch.value.trim().toLowerCase();
    return props.events.filter((event) => {
        const matchesAction = !historyAction.value || event.action === historyAction.value;
        const searchable = `${event.student?.name ?? ''} ${event.student?.nis ?? ''} ${event.notes ?? ''}`.toLowerCase();
        return matchesAction && (!query || searchable.includes(query));
    });
});
watch(() => form.action, (action) => { if (!['promoted', 'retained'].includes(action)) { form.target_term_id = ''; form.target_class_group_id = ''; } });
watch(() => form.target_term_id, () => { if (!targetClasses.value.some((item) => String(item.id) === String(form.target_class_group_id))) form.target_class_group_id = ''; });
const submit = async () => {
    if (['graduated', 'withdrawn'].includes(form.action) && !await requestConfirmation(`Konfirmasi keputusan “${actionLabels[form.action]}” untuk siswa ini? Status siswa akan diperbarui.`)) return;
    form.post('/akademik/siklus-siswa', { preserveScroll: true, onSuccess: () => form.reset('enrollment_id', 'target_term_id', 'target_class_group_id', 'notes') });
};
const formatDate = (value: string) => new Date(value).toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' });

const showLifecycleEditor = ref(false);
const requestLifecycleEditorClose = useConfirmedDialogClose(form, () => { showLifecycleEditor.value = false; form.reset(); form.clearErrors(); });
watch(() => form.wasSuccessful, (success) => { if (success) form.defaults(); });
</script>

<template>
    <AppLayout title="Siklus Siswa">
        <Head title="Siklus Siswa" />
        <div class="lifecycle-page space-y-6">
            <div v-if="message" class="lifecycle-success" role="status">{{ message }}</div>
            <section class="lifecycle-hero panel">
                <div><p class="lifecycle-kicker">Administrasi akademik</p><h1>Siklus Siswa</h1></div>
                <div class="lifecycle-period"><span>Periode aktif</span><strong>{{ activeTerm?.academic_year?.name ?? 'Belum diatur' }}</strong><small>{{ activeTerm?.name ?? 'Tidak ada semester aktif' }}</small></div>
            </section>

            <section  class="ss-summary-grid ss-summary-grid--3" aria-label="Ringkasan siklus siswa">
                    <MetricSummaryCard label="Siswa aktif" :value="enrollments.length" note="Siap diproses pada periode aktif" tone="blue" icon="M16 21v-2a4 4 0 00-4-4H6a4 4 0 00-4 4v2m6-10a4 4 0 100-8 4 4 0 000 8z" />
                    <MetricSummaryCard label="Riwayat keputusan" :value="events.length" note="Peristiwa terakhir yang tercatat" tone="violet" icon="M3 12a9 9 0 109-9 9.7 9.7 0 00-6.7 2.7L3 8M3 3v5h5M12 7v5l4 2" />
                    <MetricSummaryCard label="Periode akademik" :value="terms.length" note="Term tersedia sebagai tujuan" tone="green" icon="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                </section>

            <section v-if="can_manage" class="lifecycle-workspace">
                <AppButton variant="primary" type="button" @click="showLifecycleEditor = true">Perbarui status akademik siswa</AppButton>
<Teleport to="body"><div v-if="showLifecycleEditor" class="admin-form-overlay" role="dialog" aria-modal="true" aria-label="Perbarui status akademik siswa" @click.self="requestLifecycleEditorClose" @keydown.esc.stop.prevent="requestLifecycleEditorClose"><div class="admin-form-dialog"><header class="admin-form-header"><h2>Perbarui status akademik siswa</h2><AppButton type="button" icon="close" icon-only aria-label="Tutup perbarui status akademik siswa" title="Tutup formulir" :disabled="form.processing" @click="requestLifecycleEditorClose" /></header>
<form class="lifecycle-form panel" @submit.prevent="submit">
                    <div class="lifecycle-section-heading"><div><p class="lifecycle-kicker">Langkah 01</p><p>Pilih siswa aktif lalu tentukan keputusan akademiknya.</p></div><span class="lifecycle-form-status">{{ form.processing ? 'Menyimpan…' : 'Siap diproses' }}</span></div>
                    <div class="lifecycle-fields">
                        <label class="lifecycle-field lifecycle-field-wide"><span>Siswa aktif <b>*</b></span><select v-model="form.enrollment_id" required><option value="">{{ enrollments.length ? 'Pilih siswa dan rombel saat ini' : 'Tidak ada siswa aktif pada periode ini' }}</option><option v-for="enrollment in enrollments" :key="enrollment.id" :value="String(enrollment.id)">{{ enrollment.student?.nis }} — {{ enrollment.student?.name }} · {{ enrollment.class_group?.name ?? 'Tanpa rombel' }}</option></select><small v-if="form.errors.enrollment_id" class="lifecycle-error">{{ form.errors.enrollment_id }}</small></label>
                        <div v-if="!enrollments.length" class="lifecycle-empty-guidance lifecycle-field-wide" role="status">Belum ada enrollment aktif pada periode ini. Tambahkan enrollment siswa terlebih dahulu di menu Data Siswa sebelum memproses siklus.</div>
                        <label class="lifecycle-field"><span>Keputusan <b>*</b></span><select v-model="form.action" required><option value="promoted">Naik kelas</option><option value="retained">Tinggal kelas</option><option value="graduated">Lulus</option><option value="withdrawn">Keluar</option></select></label>
                        <label class="lifecycle-field"><span>Tanggal efektif <b>*</b></span><input v-model="form.effective_date" type="date" required /><small v-if="form.errors.effective_date" class="lifecycle-error">{{ form.errors.effective_date }}</small></label>
                        <template v-if="requiresTarget">
                            <label class="lifecycle-field"><span>Periode tujuan <b>*</b></span><select v-model="form.target_term_id" required><option value="">Pilih periode tujuan</option><option v-for="term in targetTerms" :key="term.id" :value="String(term.id)">{{ term.academic_year?.name }} · {{ term.name }}</option></select><small v-if="form.errors.target_term_id" class="lifecycle-error">{{ form.errors.target_term_id }}</small></label>
                            <label class="lifecycle-field"><span>Kelas tujuan <b>*</b></span><select v-model="form.target_class_group_id" required :disabled="!form.target_term_id"><option value="">{{ form.target_term_id ? 'Pilih kelas tujuan' : 'Pilih periode dahulu' }}</option><option v-for="classItem in targetClasses" :key="classItem.id" :value="String(classItem.id)">{{ classItem.name }} · tingkat {{ classItem.grade_level }}</option></select><small v-if="form.errors.target_class_group_id" class="lifecycle-error">{{ form.errors.target_class_group_id }}</small></label>
                        </template>
                        <div v-if="selectedEnrollment" class="lifecycle-selection lifecycle-field-wide"><span class="lifecycle-selection-icon">{{ selectedEnrollment.student?.name?.slice(0, 1).toUpperCase() }}</span><div><strong>{{ selectedEnrollment.student?.name }}</strong><small>{{ selectedEnrollment.student?.nis }} · {{ selectedEnrollment.class_group?.name ?? 'Tanpa rombel' }}</small></div><span class="lifecycle-selection-action">{{ actionLabels[form.action] }}</span></div>
                        <label class="lifecycle-field lifecycle-field-wide"><span>Catatan keputusan <em>opsional</em></span><textarea v-model="form.notes" rows="3" maxlength="500" placeholder="Tambahkan alasan atau catatan untuk arsip sekolah…" /><small class="lifecycle-hint">{{ form.notes.length }}/500 karakter</small></label>
                    </div>
                    <div class="lifecycle-form-footer"><p v-if="form.errors.action" class="lifecycle-error">{{ form.errors.action }}</p><p v-else class="lifecycle-action-hint">{{ currentActionDescription }}</p><AppButton variant="primary" type="submit" class="primary-button lifecycle-submit !text-white" :disabled="form.processing || !activeTerm || !enrollments.length"><template #icon><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14m-6-6 6 6-6 6" /></svg></template>Proses keputusan</AppButton></div>
                </form>
</div></div></Teleport>

                <aside class="lifecycle-guide panel"><div class="lifecycle-section-heading"><div><p class="lifecycle-kicker">Panduan</p><h2>Bagaimana proses ini bekerja?</h2></div></div><div class="lifecycle-guide-list"><article><span class="lifecycle-guide-number">01</span><div><strong>Naik / tinggal kelas</strong><p>Enrollment baru dibuat pada periode dan kelas tujuan. Histori lama tetap tersimpan.</p></div></article><article><span class="lifecycle-guide-number">02</span><div><strong>Lulus / keluar</strong><p>Enrollment aktif ditutup dan status siswa diperbarui otomatis.</p></div></article><article><span class="lifecycle-guide-number">03</span><div><strong>Audit tercatat</strong><p>Setiap keputusan masuk ke audit log dan riwayat siklus sekolah.</p></div></article></div><div class="lifecycle-warning"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 9v4m0 4h.01M10.3 4.7 2.8 18a2 2 0 001.75 3h14.9a2 2 0 001.75-3L13.7 4.7a2 2 0 00-3.4 0z" /></svg><span>Pastikan keputusan dan tanggal efektif sudah benar sebelum disimpan.</span></div></aside>
            </section>

            <section class="lifecycle-history panel">
                <div class="lifecycle-history-heading"><div><p class="lifecycle-kicker">Arsip keputusan</p><h2>Riwayat siklus siswa</h2><p>Telusuri seluruh riwayat keputusan sekolah.</p></div><span class="lifecycle-history-count">{{ filteredEvents.length }} dari {{ events.length }}</span></div>
                <div class="lifecycle-history-toolbar"><label class="lifecycle-search search-control-shell"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7" /><path d="m20 20-4-4" /></svg><span class="sr-only">Cari riwayat</span><input v-model="historySearch" type="search" placeholder="Cari nama, NIS, atau catatan…" /></label><select v-model="historyAction" aria-label="Filter keputusan"><option value="">Semua keputusan</option><option v-for="(label, value) in actionLabels" :key="value" :value="value">{{ label }}</option></select></div>
                <div class="lifecycle-table-wrap table-scroll" tabindex="0" role="region" aria-label="Riwayat siklus siswa"><table class="app-table lifecycle-table"><thead><tr><th scope="col">Tanggal efektif</th><th scope="col">Siswa</th><th scope="col">Keputusan</th><th scope="col">Perpindahan</th><th scope="col">Catatan</th></tr></thead><tbody><tr v-for="event in filteredEvents" :key="event.id"><td class="lifecycle-date">{{ formatDate(event.effective_date) }}</td><td><strong>{{ event.student?.name ?? 'Siswa tidak ditemukan' }}</strong><small>{{ event.student?.nis ?? '—' }}</small></td><td><span class="lifecycle-action-badge" :class="`lifecycle-action-${event.action}`">{{ actionLabels[event.action] ?? event.action }}</span></td><td class="lifecycle-transfer"><span>{{ event.source_enrollment?.class_group?.name ?? '—' }}</span><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14m-6-6 6 6-6 6" /></svg><span>{{ event.target_enrollment?.class_group?.name ?? (event.action === 'graduated' ? 'Lulus' : event.action === 'withdrawn' ? 'Keluar' : '—') }}</span></td><td class="lifecycle-note">{{ event.notes || '—' }}</td></tr><tr v-if="!filteredEvents.length"><td colspan="5" class="lifecycle-empty">{{ events.length ? 'Tidak ada riwayat yang cocok dengan filter.' : 'Belum ada keputusan siklus siswa yang tercatat.' }}</td></tr></tbody></table></div>
            </section>
        </div>
    </AppLayout>
</template>

<style scoped>
.lifecycle-page { max-width: 1320px; margin: 0 auto; }
.lifecycle-success { padding: .8rem 1rem; color: var(--green); background: var(--green-soft); border: 1px solid color-mix(in srgb, var(--green) 24%, var(--line)); border-radius: 8px; font-size: var(--type-meta); font-weight: var(--weight-bold); }
.lifecycle-empty-guidance { padding: .75rem .85rem; color: var(--ink-soft); background: var(--surface-subtle); border: 1px solid var(--line); border-radius: 8px; font-size: var(--type-meta); line-height: 1.5; }
.lifecycle-hero { display: flex; align-items: flex-end; justify-content: space-between; gap: 1.5rem; padding: 1.55rem 1.7rem; overflow: hidden; background: linear-gradient(135deg, var(--surface) 0%, var(--primary-soft) 180%); }
.lifecycle-kicker { margin: 0; color: var(--primary); font-size: var(--type-meta); font-weight: var(--weight-bold); }
.lifecycle-hero h1 { margin: .35rem 0 .4rem; color: var(--ink); font-size: var(--type-3xl); font-weight: var(--weight-bold); letter-spacing: -.045em; }
.lifecycle-hero-copy { max-width: 650px; margin: 0; color: var(--ink-soft); font-size: var(--type-sm); line-height: 1.65; }
.lifecycle-period { min-width: 185px; padding: .8rem 1rem; color: var(--ink); background: color-mix(in srgb, var(--surface) 72%, transparent); border: 1px solid var(--line); border-radius: 8px; }
.lifecycle-period span, .lifecycle-period strong, .lifecycle-period small { display: block; }.lifecycle-period span { color: var(--ink-faint); font-size: var(--type-meta); font-weight: var(--weight-bold); }.lifecycle-period strong { margin-top: .25rem; font-size: var(--type-md); }.lifecycle-period small { margin-top: .1rem; color: var(--ink-soft); font-size: var(--type-meta); }
.lifecycle-workspace { display: grid; grid-template-columns: minmax(0, 1.55fr) minmax(280px, .75fr); gap: 1rem; align-items: start; }.lifecycle-form, .lifecycle-guide, .lifecycle-history { padding: 1.25rem; }.lifecycle-section-heading { display: flex; align-items: flex-start; justify-content: space-between; gap: 1rem; margin-bottom: 1.1rem; }.lifecycle-section-heading h2, .lifecycle-history-heading h2 { margin: .25rem 0 .25rem; color: var(--ink); font-size: 1rem; font-weight: var(--weight-bold); letter-spacing: -.02em; }.lifecycle-section-heading p:not(.lifecycle-kicker), .lifecycle-history-heading p:not(.lifecycle-kicker) { margin: 0; color: var(--ink-faint); font-size: var(--type-meta); }.lifecycle-form-status, .lifecycle-history-count { display: inline-flex; align-items: center; min-height: 25px; padding: .25rem .55rem; color: var(--green); background: var(--green-soft); border-radius: 999px; font-size: var(--type-meta); font-weight: var(--weight-bold); white-space: nowrap; }
.lifecycle-fields { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: .85rem; }.lifecycle-field { display: grid; gap: .35rem; min-width: 0; color: var(--ink-soft); font-size: var(--type-meta); font-weight: var(--weight-bold); }.lifecycle-field-wide { grid-column: 1 / -1; }.lifecycle-field b { color: var(--red); }.lifecycle-field em { color: var(--ink-faint); font-size: var(--type-meta); font-style: normal; font-weight: var(--weight-medium); }.lifecycle-field input, .lifecycle-field select, .lifecycle-field textarea, .lifecycle-history-toolbar select { width: 100%; min-height: 40px; padding: .62rem .72rem; color: var(--ink); background: var(--surface); border: 1px solid var(--line-strong); border-radius: 8px; outline: 0; font-size: var(--type-control); font-weight: var(--weight-medium); transition: border-color .16s ease, box-shadow .16s ease; }.lifecycle-field textarea { min-height: 84px; resize: vertical; }.lifecycle-field input:focus, .lifecycle-field select:focus, .lifecycle-field textarea:focus, .lifecycle-history-toolbar select:focus { border-color: var(--primary); box-shadow: 0 0 0 3px color-mix(in srgb, var(--primary) 18%, transparent); }.lifecycle-field select:disabled { cursor: not-allowed; opacity: .58; }.lifecycle-hint { color: var(--ink-faint); font-size: var(--type-meta); font-weight: var(--weight-medium); text-align: right; }.lifecycle-error { margin: 0; color: var(--red); font-size: var(--type-meta); font-weight: var(--weight-semibold); }
.lifecycle-selection { display: flex; align-items: center; gap: .7rem; padding: .7rem .8rem; color: var(--ink); background: var(--surface-subtle); border: 1px solid var(--line); border-radius: 8px; }.lifecycle-selection-icon { display: grid; width: 34px; height: 34px; flex: 0 0 auto; place-items: center; color: var(--primary-strong); background: var(--primary-soft); border-radius: 8px; font-size: .75rem; font-weight: var(--weight-bold); }.lifecycle-selection strong, .lifecycle-selection small { display: block; }.lifecycle-selection strong { font-size: var(--type-control); }.lifecycle-selection small { margin-top: .1rem; color: var(--ink-faint); font-size: var(--type-control); }.lifecycle-selection-action { margin-left: auto; color: var(--primary); font-size: var(--type-control); font-weight: var(--weight-bold); }.lifecycle-form-footer { display: flex; align-items: center; justify-content: space-between; gap: 1rem; margin-top: 1.1rem; padding-top: 1rem; border-top: 1px solid var(--line); }.lifecycle-action-hint { max-width: 480px; margin: 0; color: var(--ink-faint); font-size: var(--type-meta); line-height: 1.5; }.lifecycle-submit svg { fill: none; stroke: currentColor; stroke-linecap: round; stroke-linejoin: round; }
.lifecycle-guide { background: var(--surface-subtle); }.lifecycle-guide-list { display: grid; gap: 1rem; }.lifecycle-guide-list article { display: grid; grid-template-columns: 30px 1fr; gap: .7rem; align-items: start; }.lifecycle-guide-number { display: grid; width: 28px; height: 28px; place-items: center; color: var(--primary); background: var(--primary-soft); border-radius: 8px; font-size: var(--type-meta); font-weight: var(--weight-bold); }.lifecycle-guide-list strong { color: var(--ink); font-size: var(--type-meta); }.lifecycle-guide-list p { margin: .2rem 0 0; color: var(--ink-faint); font-size: var(--type-meta); line-height: 1.55; }.lifecycle-warning { display: flex; align-items: flex-start; gap: .55rem; margin-top: 1.25rem; padding: .7rem; color: var(--gold); background: var(--gold-soft); border: 1px solid color-mix(in srgb, var(--gold) 22%, var(--line)); border-radius: 8px; font-size: var(--type-meta); line-height: 1.5; }.lifecycle-warning svg { width: 15px; height: 15px; flex: 0 0 auto; fill: none; stroke: currentColor; stroke-linecap: round; stroke-linejoin: round; stroke-width: 1.8; }
.lifecycle-history { padding: 0; overflow: hidden; }.lifecycle-history-heading { display: flex; align-items: flex-start; justify-content: space-between; gap: 1rem; padding: 1.25rem 1.3rem 1rem; }.lifecycle-history-toolbar { display: flex; gap: .65rem; padding: 0 1.3rem 1rem; border-bottom: 1px solid var(--line); }.lifecycle-history-toolbar select { width: 180px; min-height: 38px; }.lifecycle-search { display: flex; align-items: center; gap: .45rem; flex: 1; min-height: 38px; padding: 0 .7rem; color: var(--ink-faint); background: var(--surface-subtle); border: 1px solid var(--line); border-radius: 8px; }.lifecycle-search svg { width: 16px; height: 16px; flex: 0 0 auto; fill: none; stroke: currentColor; stroke-linecap: round; stroke-linejoin: round; stroke-width: 1.8; }.lifecycle-search input { width: 100%; color: var(--ink); background: transparent; border: 0; outline: 0; font-size: var(--type-control); }.lifecycle-search input::placeholder { color: var(--ink-faint); }
.lifecycle-table-wrap { overflow-x: auto; }.lifecycle-table { width: 100%; min-width: 780px; border-collapse: collapse; color: var(--ink-soft); font-size: var(--type-meta); }.lifecycle-table th { padding: .75rem 1.1rem; color: var(--ink-faint); background: var(--surface-subtle); border-bottom: 1px solid var(--line); font-size: var(--type-meta); font-weight: var(--weight-bold); text-align: left; white-space: nowrap; }.lifecycle-table td { padding: .85rem 1.1rem; border-bottom: 1px solid var(--line); vertical-align: middle; }.lifecycle-table tbody tr { transition: background-color .16s ease; }.lifecycle-table tbody tr:hover { background: color-mix(in srgb, var(--primary-soft) 42%, var(--surface)); }.lifecycle-table td strong, .lifecycle-table td small { display: block; }.lifecycle-table td strong { color: var(--ink); font-size: var(--type-meta); }.lifecycle-table td small { margin-top: .15rem; color: var(--ink-faint); font-size: var(--type-meta); }.lifecycle-date { color: var(--ink-soft); white-space: nowrap; }.lifecycle-action-badge { display: inline-flex; align-items: center; padding: .28rem .55rem; border-radius: 999px; font-size: var(--type-meta); font-weight: var(--weight-bold); white-space: nowrap; }.lifecycle-action-promoted { color: var(--primary); background: var(--primary-soft); }.lifecycle-action-retained { color: var(--gold); background: var(--gold-soft); }.lifecycle-action-graduated { color: var(--green); background: var(--green-soft); }.lifecycle-action-withdrawn { color: var(--red); background: var(--red-soft); }.lifecycle-transfer { display: flex; align-items: center; gap: .45rem; color: var(--ink-soft); white-space: nowrap; }.lifecycle-transfer svg { width: 14px; height: 14px; flex: 0 0 auto; fill: none; stroke: var(--ink-faint); stroke-linecap: round; stroke-linejoin: round; stroke-width: 1.8; }.lifecycle-note { max-width: 240px; overflow: hidden; color: var(--ink-faint); text-overflow: ellipsis; white-space: nowrap; }.lifecycle-empty { padding: 3rem 1rem !important; color: var(--ink-faint); text-align: center; }
@media (max-width: 900px) { .lifecycle-workspace { grid-template-columns: 1fr; } .lifecycle-guide { order: -1; } }
@media (max-width: 640px) { .lifecycle-hero { align-items: stretch; flex-direction: column; padding: 1.2rem; }.lifecycle-period { min-width: 0; }.lifecycle-stats { grid-template-columns: 1fr; gap: .65rem; }.lifecycle-fields { grid-template-columns: 1fr; }.lifecycle-field-wide { grid-column: auto; }.lifecycle-form, .lifecycle-guide { padding: 1rem; }.lifecycle-form-footer, .lifecycle-history-toolbar { align-items: stretch; flex-direction: column; }.lifecycle-submit { width: 100%; }.lifecycle-history-toolbar select { width: 100%; }.lifecycle-history-heading { padding: 1rem; }.lifecycle-history-toolbar { padding: 0 1rem 1rem; } }
/* Center date and decision status in the history table; keep student and notes readable. */
.lifecycle-table th:nth-child(1), .lifecycle-table td:nth-child(1), .lifecycle-table th:nth-child(3), .lifecycle-table td:nth-child(3) { text-align: center; }
.lifecycle-table td:nth-child(3) .lifecycle-action-badge { margin-inline: auto; }
</style>
