<script setup lang="ts">
import AppButton from '@/components/AppButton.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import { useAdmissions } from './useAdmissions';
import { toRefs } from 'vue';
const {
    props,
    selectedPeriod, activeSettingsTab, periodReadiness, periodStatusLabels,
    readinessTasks, memberInitials, periodForm, minPeriodDate,
    trackForm, requirementForm, criterionForm, showPeriodForm,
    showTrackForm, selectedTrackId, selectedTrack, committeeForm,
    addPeriod, addTrack, addRequirement, addCriterion,
    assignTeacher, openPeriod, removeMember, requestPeriodClose,
    showTrackEditor, requestTrackEditorClose, showRequirementEditor, requestRequirementEditorClose,
    showCriterionEditor, requestCriterionEditorClose, showCommitteeEditor, requestCommitteeEditorClose,
} = useAdmissions();
const { periods, selected_period_id, tracks, committee, available_teachers, can_manage_committee } = toRefs(props);
</script>

<template>
    <section v-if="selectedPeriod" class="panel admissions-panel setup-checklist-panel" aria-label="Kesiapan pembukaan periode">
        <div class="setup-checklist-header">
            <div>
                <h2>Kesiapan pembukaan periode</h2>
            </div>
            <div class="setup-checklist-actions">
                <StatusBadge :status="selectedPeriod.status" :label="periodStatusLabels[selectedPeriod.status] ?? selectedPeriod.status" />
                <AppButton variant="primary" v-if="can_manage_committee && selectedPeriod.status === 'draft'" class="primary-button" type="button" :disabled="!periodReadiness.canOpen" @click="openPeriod(selectedPeriod)">
                    Buka pendaftaran
                </AppButton>
            </div>
        </div>
        <div v-if="readinessTasks.length" class="setup-checklist-grid">
            <button v-for="task in readinessTasks" :key="task.label" type="button" class="setup-check-item" @click="activeSettingsTab = task.tab">
                <span class="check-icon" aria-hidden="true">!</span>
                <span><strong>{{ task.label }}</strong><small>{{ task.hint }}</small></span>
            </button>
        </div>
        <p v-else class="setup-complete">Persiapan periode lengkap.</p>
    </section>

    <div class="spmb-subnav-bar">
        <nav class="spmb-workspace-tabs" aria-label="Bagian Pengaturan SPMB">
            <button type="button" class="ui-tab-button spmb-tab-btn" :class="{ 'is-active': activeSettingsTab === 'periods' }" @click="activeSettingsTab = 'periods'">
                1. Periode & Juknis ({{ periods.length }})
            </button>
            <button type="button" class="ui-tab-button spmb-tab-btn" :class="{ 'is-active': activeSettingsTab === 'tracks' }" @click="activeSettingsTab = 'tracks'">
                2. Jalur, Kuota, Berkas & Kriteria ({{ tracks.length }})
            </button>
            <button type="button" class="ui-tab-button spmb-tab-btn" :class="{ 'is-active': activeSettingsTab === 'committee' }" @click="activeSettingsTab = 'committee'">
                3. Panitia & Jadwal ({{ committee.length }})
            </button>
        </nav>
    </div>

    <!-- SUB-TAB 4A: PERIODE & JUKNIS -->
    <section v-if="activeSettingsTab === 'periods'" class="panel admissions-panel settings-section-panel">
        <div class="settings-panel-head">
            <div>
                <h2 class="settings-panel-title">Periode &amp; Juknis</h2>
                <p class="settings-panel-subtitle">Kelola siklus penerimaan per tahun ajaran dan jenjang.</p>
            </div>
            <AppButton v-if="can_manage_committee" variant="primary" icon="plus" type="button" @click="showPeriodForm = true">
                Tambah periode
            </AppButton>
        </div>

        <div class="settings-period-list">
            <div v-for="period in periods" :key="period.id" class="period-row">
                <div><strong>{{ period.name }}</strong><span>{{ period.academic_year }} · {{ period.level || 'Semua jenjang' }} · {{ period.tracks.length }} jalur</span></div>
                <AppButton variant="secondary" v-if="can_manage_committee && period.status === 'draft'" class="secondary-button" type="button" @click="openPeriod(period)">Buka pendaftaran</AppButton>
                <StatusBadge :status="period.status" :label="periodStatusLabels[period.status] ?? period.status" />
            </div>
        </div>
    </section>

    <!-- SUB-TAB 4B: JALUR, KUOTA, BERKAS & KRITERIA -->
    <section v-if="activeSettingsTab === 'tracks'" class="panel admissions-panel settings-section-panel">
        <div class="settings-panel-head">
            <div>
                <h2 class="settings-panel-title">Jalur, Kuota, Berkas &amp; Kriteria</h2>
                <p class="settings-panel-subtitle">Pilih satu jalur untuk mengatur syarat berkas dan kriteria penilaiannya.</p>
            </div>
            <AppButton v-if="can_manage_committee && selected_period_id" :variant="showTrackForm ? 'secondary' : 'primary'" type="button" @click="showTrackForm = !showTrackForm">
                {{ showTrackForm ? 'Tutup form' : '+ Tambah jalur' }}
            </AppButton>
        </div>

        <AppButton v-if="showTrackForm && can_manage_committee && selected_period_id" variant="primary" type="button" @click="showTrackEditor = true">Tambah jalur penerimaan</AppButton>
<Teleport to="body"><div v-if="showTrackEditor && (showTrackForm && can_manage_committee && selected_period_id)" class="admin-form-overlay spmb-teleport" role="dialog" aria-modal="true" aria-label="Tambah jalur penerimaan" @click.self="requestTrackEditorClose" @keydown.esc.stop.prevent="requestTrackEditorClose"><div class="admin-form-dialog"><header class="admin-form-header"><h2>Tambah jalur penerimaan</h2><AppButton type="button" icon="close" icon-only aria-label="Tutup tambah jalur penerimaan" title="Tutup formulir" :disabled="trackForm.processing" @click="requestTrackEditorClose" /></header>
<form v-if="showTrackForm && can_manage_committee && selected_period_id" class="settings-grouped-form" @submit.prevent="addTrack">
            <h3 class="settings-group-title">Tambah Jalur Baru</h3>
            <div class="admissions-form">
                <label>Jalur<select v-model="trackForm.code"><option value="">Pilih jalur</option><option value="DOMISILI">Domisili</option><option value="AFIRMASI">Afirmasi</option><option value="PRESTASI">Prestasi</option><option value="MUTASI">Mutasi</option></select></label>
                <label>Nama jalur<input v-model="trackForm.name" required placeholder="Jalur Prestasi" /></label>
                <label>Kuota<input v-model.number="trackForm.quota" type="number" min="1" required /></label>
            </div>
            <div class="admissions-form-actions"><AppButton variant="primary" icon="plus" class="primary-button" type="submit">Simpan jalur</AppButton></div>
        </form>
</div></div></Teleport>

        <div v-if="tracks.length" class="settings-tracks-split">
            <aside class="settings-track-list" aria-label="Daftar jalur pendaftaran">
                <button
                    v-for="track in tracks"
                    :key="track.id"
                    type="button"
                    class="settings-track-item"
                    :class="{ 'is-selected': selectedTrack?.id === track.id }"
                    @click="selectedTrackId = track.id"
                >
                    <strong>{{ track.name }}</strong>
                    <span>{{ track.code }} · Kuota {{ track.quota }}</span>
                    <small>{{ track.requirements.length }} berkas · {{ track.criteria.length }} kriteria</small>
                </button>
            </aside>

            <div v-if="selectedTrack" class="settings-track-detail">
                <div class="settings-track-detail-head">
                    <div>
                        <h3 class="settings-group-title">{{ selectedTrack.name }}</h3>
                        <p class="settings-panel-subtitle">Kode {{ selectedTrack.code }} · Kuota {{ selectedTrack.quota }} peserta</p>
                    </div>
                </div>

                <div class="settings-detail-block">
                    <h4 class="settings-block-title">Syarat Berkas ({{ selectedTrack.requirements.length }})</h4>
                    <div v-if="selectedTrack.requirements.length" class="track-meta-pills">
                        <span v-for="req in selectedTrack.requirements" :key="`req-${req.id}`" class="meta-chip">{{ req.code }} · {{ req.label }}</span>
                    </div>
                    <p v-else class="settings-empty-note">Belum ada syarat berkas untuk jalur ini.</p>
                    <AppButton v-if="can_manage_committee" variant="primary" type="button" @click="showRequirementEditor = true">Tambah persyaratan</AppButton>
<Teleport to="body"><div v-if="showRequirementEditor && (can_manage_committee)" class="admin-form-overlay spmb-teleport" role="dialog" aria-modal="true" aria-label="Tambah persyaratan" @click.self="requestRequirementEditorClose" @keydown.esc.stop.prevent="requestRequirementEditorClose"><div class="admin-form-dialog"><header class="admin-form-header"><h2>Tambah persyaratan</h2><AppButton type="button" icon="close" icon-only aria-label="Tutup tambah persyaratan" title="Tutup formulir" :disabled="requirementForm.processing" @click="requestRequirementEditorClose" /></header>
<form v-if="can_manage_committee" class="admissions-form compact-form settings-inline-add" @submit.prevent="addRequirement">
                        <label>Kode berkas<input v-model="requirementForm.code" required placeholder="KK" /></label>
                        <label>Nama berkas<input v-model="requirementForm.label" required placeholder="Kartu Keluarga" /></label>
                        <AppButton variant="secondary" icon="plus" class="secondary-button" type="submit">Tambah berkas</AppButton>
                    </form>
</div></div></Teleport>
                </div>

                <div class="settings-detail-block">
                    <h4 class="settings-block-title">Kriteria Penilaian ({{ selectedTrack.criteria.length }})</h4>
                    <div v-if="selectedTrack.criteria.length" class="track-meta-pills">
                        <span v-for="crit in selectedTrack.criteria" :key="`crit-${crit.id}`" class="meta-chip is-criterion">{{ crit.code }} · {{ crit.label }} (bobot {{ crit.weight }})</span>
                    </div>
                    <p v-else class="settings-empty-note">Belum ada kriteria penilaian untuk jalur ini.</p>
                    <AppButton v-if="can_manage_committee" variant="primary" type="button" @click="showCriterionEditor = true">Tambah kriteria seleksi</AppButton>
<Teleport to="body"><div v-if="showCriterionEditor && (can_manage_committee)" class="admin-form-overlay spmb-teleport" role="dialog" aria-modal="true" aria-label="Tambah kriteria seleksi" @click.self="requestCriterionEditorClose" @keydown.esc.stop.prevent="requestCriterionEditorClose"><div class="admin-form-dialog"><header class="admin-form-header"><h2>Tambah kriteria seleksi</h2><AppButton type="button" icon="close" icon-only aria-label="Tutup tambah kriteria seleksi" title="Tutup formulir" :disabled="criterionForm.processing" @click="requestCriterionEditorClose" /></header>
<form v-if="can_manage_committee" class="admissions-form compact-form settings-inline-add" @submit.prevent="addCriterion">
                        <label>Kode kriteria<input v-model="criterionForm.code" required placeholder="NILAI" /></label>
                        <label>Nama kriteria<input v-model="criterionForm.label" required placeholder="Nilai seleksi" /></label>
                        <label>Bobot<input v-model.number="criterionForm.weight" type="number" min="0.01" step="0.01" /></label>
                        <AppButton variant="secondary" icon="plus" class="secondary-button" type="submit">Tambah kriteria</AppButton>
                    </form>
</div></div></Teleport>
                </div>
            </div>
        </div>
        <p v-else class="empty-state">Belum ada jalur pada periode ini. Klik <strong>+ Tambah jalur</strong> untuk memulai.</p>
    </section>

    <!-- SUB-TAB 4C: PANITIA & JADWAL -->
    <template v-if="activeSettingsTab === 'committee'">
        <section class="panel admissions-panel committee-panel">
            <div class="table-title committee-heading"><div><span class="section-overline">Penugasan tim</span><h2>Panitia & jadwal</h2><p>Atur guru yang bertugas memverifikasi berkas dan menilai pendaftar pada periode ini.</p></div><span class="committee-count"><strong>{{ committee.length }}</strong> guru ditugaskan</span></div>
            <div class="committee-management">
                <AppButton v-if="can_manage_committee" variant="primary" type="button" @click="showCommitteeEditor = true">Tugaskan panitia</AppButton>
<Teleport to="body"><div v-if="showCommitteeEditor && (can_manage_committee)" class="admin-form-overlay spmb-teleport" role="dialog" aria-modal="true" aria-label="Tugaskan panitia" @click.self="requestCommitteeEditorClose" @keydown.esc.stop.prevent="requestCommitteeEditorClose"><div class="admin-form-dialog"><header class="admin-form-header"><h2>Tugaskan panitia</h2><AppButton type="button" icon="close" icon-only aria-label="Tutup tugaskan panitia" title="Tutup formulir" :disabled="committeeForm.processing" @click="requestCommitteeEditorClose" /></header>
<form v-if="can_manage_committee" class="admissions-assign-form" @submit.prevent="assignTeacher">
                    <label for="committee-teacher">Tambah anggota panitia<select id="committee-teacher" v-model="committeeForm.user_id" required><option value="">Pilih guru</option><option v-for="teacher in available_teachers" :key="teacher.id" :value="teacher.id">{{ teacher.name }} · {{ teacher.email }}</option></select></label>
                    <AppButton variant="primary" class="primary-button" type="submit">Tugaskan guru</AppButton>
                </form>
</div></div></Teleport>
                <div class="committee-guidance"><span class="guidance-mark" aria-hidden="true">✓</span><div><strong>Peran panitia</strong><p>Anggota yang ditugaskan dapat membantu proses verifikasi dan penilaian pendaftar.</p></div></div>
            </div>
            <div class="committee-list-heading"><div><h3>Panitia aktif</h3><p>Daftar guru yang saat ini menerima penugasan.</p></div><span>{{ committee.length }} anggota</span></div>
            <ul class="committee-list">
                <li v-for="member in committee" :key="member.id">
                    <div class="committee-member-identity"><span class="member-avatar" aria-hidden="true">{{ memberInitials(member.name) }}</span><span class="committee-member-copy"><strong>{{ member.name }}</strong><span>{{ member.email }}</span></span></div>
                    <div class="committee-member-actions"><span class="member-status">Aktif</span><AppButton variant="secondary" v-if="can_manage_committee" class="secondary-button" type="button" @click="removeMember(member)">Cabut</AppButton></div>
                </li>
                <li v-if="!committee.length" class="committee-empty"><span class="member-avatar" aria-hidden="true">＋</span><div><strong>Belum ada panitia</strong><span>Tugaskan guru untuk memulai proses penerimaan.</span></div></li>
            </ul>
        </section>
    </template>
<!-- ADD PERIOD MODAL -->
<div v-if="showPeriodForm && can_manage_committee" class="applicant-modal-overlay" role="dialog" aria-modal="true" aria-label="Tambah periode dan juknis" @click.self="requestPeriodClose" @keydown.esc.stop.prevent="requestPeriodClose">
    <section class="applicant-modal panel admissions-panel">
        <header class="applicant-modal-header">
            <div>
                <h2 class="settings-panel-title">Tambah Periode &amp; Juknis</h2>
                <p class="settings-panel-subtitle">Atur identitas periode, jadwal tahapan, dan unggah dokumen juknis.</p>
            </div>
            <AppButton variant="ghost" icon-only icon="close" type="button" class="secondary-button btn-compact" aria-label="Tutup form periode" @click="requestPeriodClose">Tutup ×</AppButton>
        </header>
        <form class="settings-grouped-form" @submit.prevent="addPeriod">
            <div v-if="Object.keys(periodForm.errors).length" class="period-form-errors" role="alert">
                <strong>Gagal menyimpan periode:</strong>
                <ul>
                    <li v-for="(msg, field) in periodForm.errors" :key="field">{{ msg }}</li>
                </ul>
            </div>
            <div class="settings-form-group">
                <h3 class="settings-group-title">1. Identitas Periode</h3>
                <div class="admissions-form">
                    <label>Nama periode<input v-model="periodForm.name" required placeholder="SPMB 2027/2028" /></label>
                    <label>Tahun ajaran<input v-model="periodForm.academic_year" required placeholder="2027/2028" /></label>
                    <label>Jenjang<input v-model="periodForm.level" placeholder="SMP" /></label>
                </div>
            </div>
            <div class="settings-form-group">
                <h3 class="settings-group-title">2. Jadwal Tahapan</h3>
                <div class="period-schedule-pairs">
                    <div class="period-phase-pair">
                        <label>Mulai pendaftaran<input v-model="periodForm.registration_start" type="date" /></label>
                        <label>Akhir pendaftaran<input v-model="periodForm.registration_end" type="date" :min="minPeriodDate(periodForm.registration_start)" /></label>
                    </div>
                    <div class="period-phase-pair">
                        <label>Mulai verifikasi<input v-model="periodForm.verification_start" type="date" :min="minPeriodDate(periodForm.registration_start, periodForm.registration_end)" /></label>
                        <label>Akhir verifikasi<input v-model="periodForm.verification_end" type="date" :min="minPeriodDate(periodForm.registration_start, periodForm.registration_end, periodForm.verification_start)" /></label>
                    </div>
                    <div class="period-phase-pair">
                        <label>Mulai seleksi<input v-model="periodForm.selection_start" type="date" :min="minPeriodDate(periodForm.registration_start, periodForm.registration_end, periodForm.verification_start, periodForm.verification_end)" /></label>
                        <label>Akhir seleksi<input v-model="periodForm.selection_end" type="date" :min="minPeriodDate(periodForm.registration_start, periodForm.registration_end, periodForm.verification_start, periodForm.verification_end, periodForm.selection_start)" /></label>
                    </div>
                    <div class="period-phase-pair">
                        <label>Tanggal pengumuman<input v-model="periodForm.announcement_at" type="date" :min="minPeriodDate(periodForm.registration_start, periodForm.registration_end, periodForm.verification_start, periodForm.verification_end, periodForm.selection_start, periodForm.selection_end)" /></label>
                    </div>
                    <div class="period-phase-pair">
                        <label>Mulai daftar ulang<input v-model="periodForm.re_registration_start" type="date" :min="minPeriodDate(periodForm.registration_start, periodForm.registration_end, periodForm.verification_start, periodForm.verification_end, periodForm.selection_start, periodForm.selection_end, periodForm.announcement_at)" /></label>
                        <label>Akhir daftar ulang<input v-model="periodForm.re_registration_end" type="date" :min="minPeriodDate(periodForm.registration_start, periodForm.registration_end, periodForm.verification_start, periodForm.verification_end, periodForm.selection_start, periodForm.selection_end, periodForm.announcement_at, periodForm.re_registration_start)" /></label>
                    </div>
                </div>
            </div>
            <div class="settings-form-group">
                <h3 class="settings-group-title">3. Dokumen Juknis</h3>
                <div class="admissions-form">
                    <label class="admissions-form-wide">File juknis (PDF / Word)<input type="file" accept=".pdf,.doc,.docx" @change="periodForm.guideline_file = ($event.target as HTMLInputElement).files?.[0] || null" /></label>
                </div>
            </div>
            <div class="admissions-form-actions">
                <AppButton variant="secondary" type="button" class="secondary-button" @click="requestPeriodClose">Batal</AppButton>
                <AppButton variant="primary" icon="plus" :loading="periodForm.processing" class="primary-button" type="submit" :disabled="periodForm.processing">Simpan periode</AppButton>
            </div>
        </form>
    </section>
</div>
</template>
