<script setup lang="ts">
import DateText from '@/components/DateText.vue';
import AppButton from '@/components/AppButton.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import { useAdmissions } from './useAdmissions';
import { toRefs } from 'vue';
defineProps<{ showCreate: boolean }>();
const {
    props,
    selectedApplicant, trackRanks, closeApplicantDrawer, documentStatusLabel, applicantDocumentSummary,
    selectionDecisionLabel, applicantForm, applicantTracks, changeApplicantPeriod,
    editingApplicant, editApplicantForm, editApplicantTracks, changeEditApplicantPeriod,
    openEditApplicantModal, submitEditApplicant, canDeleteApplicant, deleteApplicant,
    documentForm, scoreForm, decisionForm, applySuggestedDecision,
    addApplicant, uploadDocument, verifyDocument, saveScore,
    finalizeApplicant, updateApplicant, requestApplicantEditClose, showApplicantEditor,
    requestApplicantEditorClose,
} = useAdmissions();
const { periods, tracks, can_manage_applicants, statuses } = toRefs(props);
</script>

<template>
<Teleport to="body"><div v-if="showCreate && showApplicantEditor && can_manage_applicants" class="admin-form-overlay spmb-teleport" role="dialog" aria-modal="true" aria-label="Tambah pendaftar" @click.self="requestApplicantEditorClose" @keydown.esc.stop.prevent="requestApplicantEditorClose"><div class="admin-form-dialog"><header class="admin-form-header"><h2>Tambah pendaftar</h2><AppButton type="button" icon="close" icon-only aria-label="Tutup tambah pendaftar" title="Tutup formulir" :disabled="applicantForm.processing" @click="requestApplicantEditorClose" /></header>
<form id="applicant-create-form" class="panel admissions-panel admissions-form applicant-create-form" @submit.prevent="addApplicant">
        <div class="form-section-intro">
            <span class="section-overline">Data baru</span>
            <h3>Tambah pendaftar</h3>
            <p>Lengkapi identitas dasar calon siswa, lalu simpan untuk masuk ke alur verifikasi berkas.</p>
        </div>
        <label>Periode<select v-model="applicantForm.period_id" required @change="changeApplicantPeriod"><option value="">Pilih periode</option><option v-for="period in periods" :key="period.id" :value="period.id">{{ period.name }}</option></select></label>
        <label>Jalur<select v-model="applicantForm.track_id" required><option value="">Pilih jalur</option><option v-for="track in applicantTracks.length ? applicantTracks : tracks" :key="track.id" :value="track.id">{{ track.name }}</option></select></label>
        <label>Nama calon siswa<input v-model="applicantForm.name" required /></label>
        <label>NISN<input v-model="applicantForm.nisn" inputmode="numeric" /></label>
        <label>Jenis kelamin<select v-model="applicantForm.gender"><option value="L">Laki-laki</option><option value="P">Perempuan</option></select></label>
        <label>Tanggal lahir<input v-model="applicantForm.birth_date" type="date" /></label>
        <label>Nama orang tua/wali<input v-model="applicantForm.parent_name" /></label>
        <label>Kontak orang tua<input v-model="applicantForm.parent_phone" /></label>
        <label>Asal sekolah<input v-model="applicantForm.previous_school" /></label>
        <label class="admissions-form-wide">Catatan<textarea v-model="applicantForm.notes" rows="2" /></label>
        <div class="admissions-form-actions admissions-form-wide"><AppButton variant="primary" class="primary-button" type="submit">Simpan pendaftar</AppButton></div>
    </form>
</div></div></Teleport>
<!-- 360° APPLICANT SLIDE-OVER DRAWER -->
<div v-if="selectedApplicant" class="applicant-drawer-overlay" role="dialog" aria-modal="true" :aria-label="`Detail pendaftar ${selectedApplicant.name}`" @click.self="closeApplicantDrawer" @keydown.esc.stop.prevent="closeApplicantDrawer">
    <aside class="applicant-drawer">
        <header class="applicant-drawer-header">
            <div>
                <span class="admissions-registration">{{ selectedApplicant.registration_no }}</span>
                <h2>{{ selectedApplicant.name }}</h2>
                <p>{{ selectedApplicant.track?.name || 'Belum memilih jalur' }} · NISN {{ selectedApplicant.nisn || '—' }}</p>
            </div>
            <AppButton variant="ghost" icon-only icon="close" type="button" class="secondary-button btn-compact" aria-label="Tutup panel detail" @click="closeApplicantDrawer">Tutup ×</AppButton>
        </header>

        <div class="applicant-drawer-body">
            <!-- 1. Identitas & Status -->
            <section class="drawer-section">
                <div class="drawer-section-head">
                    <h3>Identitas & Status Pendaftar</h3>
                    <div v-if="can_manage_applicants" class="intake-action-group">
                        <AppButton variant="secondary" icon-only icon="edit"
                            type="button"
                            class="icon-action-btn is-edit"
                            :title="`Edit data ${selectedApplicant.name}`"
                            :aria-label="`Edit pendaftar ${selectedApplicant.name}`"
                            @click="openEditApplicantModal(selectedApplicant)"
                        >

                        </AppButton>
                        <AppButton variant="danger" icon-only icon="delete"
                            type="button"
                            class="icon-action-btn is-delete"
                            :disabled="!canDeleteApplicant(selectedApplicant)"
                            :title="canDeleteApplicant(selectedApplicant) ? `Hapus ${selectedApplicant.name}` : 'Pendaftar sudah daftar ulang tidak dapat dihapus'"
                            :aria-label="`Hapus pendaftar ${selectedApplicant.name}`"
                            @click="deleteApplicant(selectedApplicant)"
                        >

                        </AppButton>
                    </div>
                </div>
                <dl class="drawer-meta-grid">
                    <div><dt>Tanggal Daftar</dt><dd><DateText :value="selectedApplicant.created_at" /></dd></div>
                    <div><dt>Jenis Kelamin</dt><dd>{{ selectedApplicant.gender === 'L' ? 'Laki-laki' : 'Perempuan' }}</dd></div>
                    <div><dt>Tanggal Lahir</dt><dd><DateText :value="selectedApplicant.birth_date" /></dd></div>
                    <div><dt>Asal Sekolah</dt><dd>{{ selectedApplicant.previous_school || '—' }}</dd></div>
                    <div><dt>Orang Tua / Wali</dt><dd>{{ selectedApplicant.parent_name || '—' }} ({{ selectedApplicant.parent_phone || '—' }})</dd></div>
                </dl>
                <form v-if="can_manage_applicants" class="admissions-status-form drawer-status-form" @submit.prevent="updateApplicant(selectedApplicant, $event)">
                    <label>Status alur<select name="status" :value="selectedApplicant.status"><option v-for="status in statuses" :key="status.value" :value="status.value">{{ status.label }}</option></select></label>
                    <label>Catatan panitia<textarea name="notes" rows="2">{{ selectedApplicant.notes }}</textarea></label>
                    <AppButton variant="primary" class="primary-button" type="submit">Perbarui status</AppButton>
                </form>
            </section>

            <!-- 2. Berkas & Verifikasi -->
            <section class="drawer-section">
                <div class="drawer-section-head">
                    <h3>Kelengkapan & Verifikasi Berkas</h3>
                    <StatusBadge :status="applicantDocumentSummary(selectedApplicant).status" :label="applicantDocumentSummary(selectedApplicant).label" />
                </div>
                <div v-if="selectedApplicant.documents.length" class="document-list">
                    <div v-for="document in selectedApplicant.documents" :key="document.id" class="document-row drawer-document-row">
                        <div class="document-main"><span class="document-mark" aria-hidden="true">▤</span><div><strong>{{ document.requirement?.label || document.original_name }}</strong><small>{{ document.original_name }}</small></div></div>
                        <StatusBadge :status="document.status" :label="documentStatusLabel(document.status)" />
                        <div class="drawer-doc-actions">
                            <AppButton variant="secondary" as="a" :href="`/spmb/berkas/${document.id}/unduh`" class="secondary-button btn-compact">Unduh</AppButton>
                            <template v-if="can_manage_applicants">
                                <AppButton variant="secondary" class="secondary-button btn-compact" type="button" @click="verifyDocument(document, 'valid')">Valid</AppButton>
                                <AppButton variant="secondary" class="secondary-button btn-compact revision-button" type="button" @click="verifyDocument(document, 'needs_revision')">Revisi</AppButton>
                            </template>
                        </div>
                    </div>
                </div>
                <p v-else class="empty-state">Belum ada berkas yang diunggah untuk pendaftar ini.</p>

                <form v-if="can_manage_applicants && selectedApplicant.track" class="upload-form drawer-upload-form" @submit.prevent="uploadDocument(selectedApplicant)">
                    <select v-model="documentForm(selectedApplicant).requirement_id">
                        <option value="">Berkas umum</option>
                        <option v-for="requirement in selectedApplicant.track.requirements" :key="requirement.id" :value="requirement.id">{{ requirement.label }}</option>
                    </select>
                    <input type="file" accept=".pdf,.jpg,.jpeg,.png" @change="documentForm(selectedApplicant).file = ($event.target as HTMLInputElement).files?.[0] || null" required />
                    <AppButton variant="primary" class="secondary-button" type="submit">Unggah berkas</AppButton>
                </form>
            </section>

            <!-- 3. Ringkasan Seleksi -->
            <section class="drawer-section">
                <div class="drawer-section-head">
                    <h3>Posisi Seleksi & Nilai</h3>
                    <StatusBadge :status="selectedApplicant.selection_result?.decision || 'pending'" :label="`Peringkat jalur ${trackRanks.get(selectedApplicant.id) ?? '—'} · ${selectionDecisionLabel(selectedApplicant.selection_result?.decision)}`" />
                </div>
                <div v-if="can_manage_applicants && selectedApplicant.track?.criteria?.length" class="selection-criteria drawer-criteria">
                    <div v-for="criterion in selectedApplicant.track.criteria" :key="criterion.id" class="selection-criterion">
                        <div><strong>{{ criterion.label }}</strong><small>Maks. {{ criterion.max_score }} poin</small></div>
                        <div class="selection-score-action">
                            <input v-model="scoreForm(selectedApplicant, criterion).score" type="number" min="0" :max="criterion.max_score" :aria-label="`Nilai ${criterion.label} untuk ${selectedApplicant.name}`" />
                            <AppButton variant="secondary" class="secondary-button" type="button" @click="saveScore(selectedApplicant, criterion)">Simpan</AppButton>
                        </div>
                    </div>
                </div>
                <p v-else-if="!selectedApplicant.track?.criteria?.length" class="selection-empty-note">Kriteria penilaian belum diatur untuk jalur ini.</p>
                <form v-if="can_manage_applicants" class="selection-decision-form" @submit.prevent="finalizeApplicant(selectedApplicant)">
                    <div class="selection-decision-heading">
                        <div>
                            <strong>Keputusan akhir</strong>
                            <span>Total skor: {{ Number(selectedApplicant.selection_result?.total_score || 0).toFixed(2) }}</span>
                        </div>
                        <AppButton variant="secondary" v-if="trackRanks.has(selectedApplicant.id) && selectedApplicant.track?.quota" type="button" class="filter-reset-button" @click="applySuggestedDecision(selectedApplicant)">Isi sesuai kuota</AppButton>
                    </div>
                    <div class="selection-decision-fields">
                        <label>Keputusan<select v-model="decisionForm(selectedApplicant).decision"><option value="accepted">Diterima</option><option value="waitlisted">Cadangan</option><option value="rejected">Tidak diterima</option></select></label>
                        <label class="selection-reason-field">Alasan keputusan<input v-model="decisionForm(selectedApplicant).override_reason" placeholder="Tuliskan alasan atau catatan keputusan" required /></label>
                        <AppButton variant="primary" class="primary-button" type="submit">Simpan keputusan</AppButton>
                    </div>
                </form>
            </section>
        </div>
    </aside>
</div>

<!-- EDIT APPLICANT MODAL -->
<div v-if="editingApplicant" class="applicant-modal-overlay" role="dialog" aria-modal="true" :aria-label="`Edit data pendaftar ${editingApplicant.name}`" @click.self="requestApplicantEditClose" @keydown.esc.stop.prevent="requestApplicantEditClose">
    <section class="applicant-modal panel admissions-panel">
        <header class="applicant-modal-header">
            <div>
                <span class="admissions-registration">{{ editingApplicant.registration_no }}</span>
                <h2>Edit Data Pendaftar</h2>
                <p>Perbarui identitas calon siswa, jalur pendaftaran, atau status verifikasi.</p>
            </div>
            <AppButton variant="ghost" icon-only icon="close" type="button" class="secondary-button btn-compact" aria-label="Tutup form edit" @click="requestApplicantEditClose">Tutup ×</AppButton>
        </header>
        <form class="admissions-form applicant-edit-form" @submit.prevent="submitEditApplicant">
            <label>Periode<select v-model="editApplicantForm.period_id" required @change="changeEditApplicantPeriod"><option value="">Pilih periode</option><option v-for="period in periods" :key="period.id" :value="String(period.id)">{{ period.name }}</option></select></label>
            <label>Jalur<select v-model="editApplicantForm.track_id" required><option value="">Pilih jalur</option><option v-for="track in editApplicantTracks.length ? editApplicantTracks : tracks" :key="track.id" :value="String(track.id)">{{ track.name }}</option></select></label>
            <label>Status alur<select v-model="editApplicantForm.status"><option v-for="status in statuses" :key="status.value" :value="status.value">{{ status.label }}</option></select></label>
            <label>Nama calon siswa<input v-model="editApplicantForm.name" required /></label>
            <label>NISN<input v-model="editApplicantForm.nisn" inputmode="numeric" /></label>
            <label>Jenis kelamin<select v-model="editApplicantForm.gender"><option value="L">Laki-laki</option><option value="P">Perempuan</option></select></label>
            <label>Tanggal lahir<input v-model="editApplicantForm.birth_date" type="date" /></label>
            <label>Nama orang tua/wali<input v-model="editApplicantForm.parent_name" /></label>
            <label>Kontak orang tua<input v-model="editApplicantForm.parent_phone" /></label>
            <label class="admissions-form-wide">Asal sekolah<input v-model="editApplicantForm.previous_school" /></label>
            <label class="admissions-form-wide">Catatan verifikasi<textarea v-model="editApplicantForm.notes" rows="2" /></label>
            <div class="admissions-form-actions admissions-form-wide">
                <AppButton variant="secondary" type="button" class="secondary-button" @click="requestApplicantEditClose">Batal</AppButton>
                <AppButton variant="primary" :loading="editApplicantForm.processing" type="submit" class="primary-button" :disabled="editApplicantForm.processing">Simpan perubahan</AppButton>
            </div>
        </form>
    </section>
</div>
</template>
