<script setup lang="ts">
import DateText from '@/components/DateText.vue';
import RowActionButton from '@/components/RowActionButton.vue';
import TablePagination from '@/components/TablePagination.vue';
import AppButton from '@/components/AppButton.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import { vTableCards } from '@/lib/tableCards';
import { useAdmissions } from './useAdmissions';
import { toRefs } from 'vue';
const {
    props,
    selectedPeriod, activeDecisionTab, openApplicantDrawer, applicantDocumentSummary,
    selectionSearch, selectionTrackFilter, selectionDecisionFilter, selectionSummary,
    filteredSelectionApplicants, hasSelectionFilters, selectionDecisionLabel, resetSelectionFilters,
    announcementSearch, announcementTrackFilter, announcementDecisionFilter, announcementSummary,
    filteredAnnouncementApplicants, hasAnnouncementFilters, resetAnnouncementFilters, reRegistrationSearch,
    reRegistrationStatusFilter, reRegistrationStatusKey, reRegistrationStatusLabel, reRegistrationSummary,
    filteredReRegistrationApplicants, hasReRegistrationFilters, resetReRegistrationFilters, decisionPageSize,
    selectionPage, announcementPage, reRegistrationPage, selectionGroups, trackRanks,
    paginatedAnnouncementApplicants, paginatedReRegistrationApplicants, reRegistrationForm, suggestNis,
    rankPeriod, confirmReRegistration,
} = useAdmissions();
const { tracks, can_manage_committee, can_manage_applicants } = toRefs(props);
</script>

<template>
    <div class="spmb-subnav-bar">
        <nav class="spmb-workspace-tabs" aria-label="Tahapan Seleksi dan Daftar Ulang">
            <button type="button" class="ui-tab-button spmb-tab-btn" :class="{ 'is-active': activeDecisionTab === 'selection' }" @click="activeDecisionTab = 'selection'">
                1. Penilaian & Ranking ({{ selectionSummary.evaluated }}/{{ selectionSummary.applicants }})
            </button>
            <button type="button" class="ui-tab-button spmb-tab-btn" :class="{ 'is-active': activeDecisionTab === 'announcement' }" @click="activeDecisionTab = 'announcement'">
                2. Pengumuman Kelulusan ({{ announcementSummary.accepted }} diterima)
            </button>
            <button type="button" class="ui-tab-button spmb-tab-btn" :class="{ 'is-active': activeDecisionTab === 're-registration' }" @click="activeDecisionTab = 're-registration'">
                3. Daftar Ulang Siswa ({{ reRegistrationSummary.completed }}/{{ reRegistrationSummary.total }})
            </button>
        </nav>
        <AppButton variant="primary" v-if="can_manage_committee && activeDecisionTab === 'selection'" class="primary-button" type="button" @click="rankPeriod">
            Hitung ranking
        </AppButton>
    </div>

    <!-- SUB-TAB 3A: SELEKSI & RANKING -->
    <section v-if="activeDecisionTab === 'selection'" class="panel admissions-panel selection-panel">
        <div class="decision-compact-head">
            <div>
                <h2>Seleksi & ranking</h2>
                <p>Peringkat dan batas kuota dihitung per jalur.</p>
            </div>
            <div class="decision-stat-pills" aria-label="Ringkasan progres seleksi">
                <span class="decision-stat-pill">Dinilai <strong>{{ selectionSummary.evaluated }}/{{ selectionSummary.applicants }}</strong></span>
                <span class="decision-stat-pill">Diranking <strong>{{ selectionSummary.ranked }}</strong></span>
                <span class="decision-stat-pill">Keputusan <strong>{{ selectionSummary.decided }}</strong></span>
            </div>
        </div>
        <div class="selection-list-panel">
            <div class="selection-filters">
                <label class="selection-search-field"><span>Cari kandidat</span><input v-model="selectionSearch" class="search-control" type="search" placeholder="Nama, nomor pendaftaran, NISN..." /></label>
                <label><span>Jalur</span><select v-model="selectionTrackFilter"><option value="">Semua jalur</option><option v-for="track in tracks" :key="track.id" :value="String(track.id)">{{ track.name }}</option></select></label>
                <label><span>Keputusan</span><select v-model="selectionDecisionFilter"><option value="">Semua keputusan</option><option value="pending">Belum diputuskan</option><option value="accepted">Diterima</option><option value="waitlisted">Cadangan</option><option value="rejected">Tidak diterima</option></select></label>
                <AppButton variant="secondary" v-if="hasSelectionFilters" class="filter-reset-button" type="button" @click="resetSelectionFilters">Reset filter</AppButton>
            </div>
            <div class="table-scroll" tabindex="0" role="region" aria-label="Tabel seleksi dan peringkat">
                <table v-table-cards class="admissions-compact-table">
                    <thead>
                        <tr>
                            <th scope="col">Peringkat jalur</th>
                            <th scope="col">Kandidat</th>
                            <th scope="col">Berkas</th>
                            <th scope="col">Skor</th>
                            <th scope="col">Keputusan</th>
                            <th scope="col" class="col-actions">Aksi</th>
                        </tr>
                    </thead>
                    <tbody v-for="group in selectionGroups" :key="group.id ?? 'tanpa-jalur'" :aria-label="group.name">
                        <tr class="selection-track-heading">
                            <th scope="rowgroup" colspan="6">{{ group.name }}<span v-if="group.quota"> · {{ group.quota }} kuota</span></th>
                        </tr>
                        <tr v-for="applicant in group.applicants" :key="applicant.id" :class="{ 'selection-quota-boundary': group.quota > 0 && trackRanks.get(applicant.id) === group.quota }">
                            <td>
                                <strong class="table-rank-badge">{{ trackRanks.get(applicant.id) ?? '—' }}</strong>
                                <small v-if="group.quota > 0 && trackRanks.get(applicant.id) === group.quota" class="selection-quota-label">Batas kuota</small>
                            </td>
                            <td class="card-title">
                                <div class="table-applicant-cell">
                                    <strong>{{ applicant.name }}</strong>
                                    <small>{{ applicant.registration_no }} · {{ applicant.previous_school || 'Asal sekolah —' }}</small>
                                </div>
                            </td>
                            <td><StatusBadge :status="applicantDocumentSummary(applicant).status" :label="applicantDocumentSummary(applicant).label" /></td>
                            <td><strong>{{ Number(applicant.selection_result?.total_score || 0).toFixed(2) }}</strong></td>
                            <td><StatusBadge :status="applicant.selection_result?.decision || 'pending'" :label="selectionDecisionLabel(applicant.selection_result?.decision)" /></td>
                            <td class="is-actions col-actions">
                                <RowActionButton action="view" :label="can_manage_applicants ? 'Nilai & Putuskan' : 'Detail'" @click="openApplicantDrawer(applicant)" />
                            </td>
                        </tr>
                    </tbody>
                    <tbody v-if="!filteredSelectionApplicants.length">
                        <tr>
                            <td colspan="6" class="table-empty-cell">{{ hasSelectionFilters ? 'Tidak ada kandidat yang cocok dengan filter ini.' : 'Belum ada data seleksi.' }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div class="decision-page-options">
                    <label class="page-size-select">
                        <span>Baris</span>
                        <select v-model.number="decisionPageSize">
                            <option :value="25">25</option>
                            <option :value="50">50</option>
                            <option :value="100">100</option>
                        </select>
                    </label>
                <TablePagination v-model:page="selectionPage" :total="filteredSelectionApplicants.length" :per-page="decisionPageSize" />
            </div>
        </div>
    </section>

    <!-- SUB-TAB 3B: PENGUMUMAN -->
    <section v-if="activeDecisionTab === 'announcement'" class="panel admissions-panel announcement-panel">
        <div class="decision-compact-head">
            <div>
                <h2>Pengumuman</h2>
                <p>Tanggal pengumuman: <strong><DateText :value="selectedPeriod?.announcement_at" fallback="Belum diatur" /></strong></p>
            </div>
            <div class="decision-stat-pills" aria-label="Ringkasan hasil seleksi">
                <span class="decision-stat-pill is-green">Diterima <strong>{{ announcementSummary.accepted }}</strong></span>
                <span class="decision-stat-pill is-amber">Cadangan <strong>{{ announcementSummary.waitlisted }}</strong></span>
                <span class="decision-stat-pill is-rose">Tidak diterima <strong>{{ announcementSummary.rejected }}</strong></span>
                <span class="decision-stat-pill">Menunggu <strong>{{ announcementSummary.pending }}</strong></span>
            </div>
        </div>
        <div class="announcement-list-panel">
            <div class="announcement-filters">
                <label class="announcement-search-field"><span>Cari pendaftar</span><input v-model="announcementSearch" class="search-control" type="search" placeholder="Nama, nomor pendaftaran, NISN..." /></label>
                <label><span>Jalur</span><select v-model="announcementTrackFilter"><option value="">Semua jalur</option><option v-for="track in tracks" :key="track.id" :value="String(track.id)">{{ track.name }}</option></select></label>
                <label><span>Hasil</span><select v-model="announcementDecisionFilter"><option value="">Semua hasil</option><option value="accepted">Diterima</option><option value="waitlisted">Cadangan</option><option value="rejected">Tidak diterima</option><option value="pending">Belum diputuskan</option></select></label>
                <AppButton variant="secondary" v-if="hasAnnouncementFilters" class="filter-reset-button" type="button" @click="resetAnnouncementFilters">Reset filter</AppButton>
            </div>
            <div class="table-scroll" tabindex="0" role="region" aria-label="Tabel pengumuman hasil seleksi">
                <table v-table-cards class="admissions-compact-table">
                    <thead>
                        <tr>
                            <th scope="col">Rank</th>
                            <th scope="col">Pendaftar</th>
                            <th scope="col">Asal Sekolah</th>
                            <th scope="col">Jalur</th>
                            <th scope="col">Skor</th>
                            <th scope="col">Hasil</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="applicant in paginatedAnnouncementApplicants" :key="applicant.id">
                            <td><strong class="table-rank-badge">#{{ applicant.selection_result?.rank || '—' }}</strong></td>
                            <td class="card-title">
                                <div class="table-applicant-cell">
                                    <strong>{{ applicant.name }}</strong>
                                    <small>{{ applicant.registration_no }}</small>
                                </div>
                            </td>
                            <td>{{ applicant.previous_school || '—' }}</td>
                            <td>{{ applicant.track?.name || '—' }}</td>
                            <td><strong>{{ Number(applicant.selection_result?.total_score || 0).toFixed(2) }}</strong></td>
                            <td><StatusBadge :status="applicant.selection_result?.decision || 'pending'" :label="selectionDecisionLabel(applicant.selection_result?.decision)" /></td>
                        </tr>
                        <tr v-if="!filteredAnnouncementApplicants.length">
                            <td colspan="6" class="table-empty-cell">{{ hasAnnouncementFilters ? 'Tidak ada hasil yang cocok dengan filter ini.' : 'Belum ada data pengumuman.' }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div class="decision-page-options">
                    <label class="page-size-select">
                        <span>Baris</span>
                        <select v-model.number="decisionPageSize">
                            <option :value="25">25</option>
                            <option :value="50">50</option>
                            <option :value="100">100</option>
                        </select>
                    </label>
                <TablePagination v-model:page="announcementPage" :total="filteredAnnouncementApplicants.length" :per-page="decisionPageSize" />
            </div>
        </div>
    </section>

    <!-- SUB-TAB 3C: DAFTAR ULANG -->
    <section v-if="activeDecisionTab === 're-registration'" class="panel admissions-panel re-registration-panel">
        <div class="decision-compact-head">
            <div>
                <h2>Daftar ulang</h2>
                <p>Periode: <strong><DateText :value="selectedPeriod?.re_registration_start" :end-value="selectedPeriod?.re_registration_end" :fallback="selectedPeriod ? 'Tanggal belum diatur' : 'Belum diatur'" /></strong></p>
            </div>
            <div class="decision-stat-pills" aria-label="Ringkasan daftar ulang">
                <span class="decision-stat-pill is-amber">Menunggu NIS <strong>{{ reRegistrationSummary.pending }}</strong></span>
                <span class="decision-stat-pill is-green">Selesai <strong>{{ reRegistrationSummary.completed }}</strong></span>
            </div>
        </div>
        <div class="re-registration-list-panel">
            <div class="re-registration-filters">
                <label class="re-registration-search-field"><span>Cari pendaftar</span><input v-model="reRegistrationSearch" class="search-control" type="search" placeholder="Nama, nomor pendaftaran, NISN..." /></label>
                <label><span>Status</span><select v-model="reRegistrationStatusFilter"><option value="">Semua status</option><option value="pending">Menunggu konfirmasi</option><option value="completed">Selesai</option></select></label>
                <AppButton variant="secondary" v-if="hasReRegistrationFilters" class="filter-reset-button" type="button" @click="resetReRegistrationFilters">Reset filter</AppButton>
            </div>
            <div class="table-scroll" tabindex="0" role="region" aria-label="Tabel daftar ulang siswa">
                <table v-table-cards class="admissions-compact-table">
                    <thead>
                        <tr>
                            <th scope="col">Calon Siswa</th>
                            <th scope="col">Jalur</th>
                            <th scope="col">Status</th>
                            <th scope="col">NIS / Data Siswa</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="applicant in paginatedReRegistrationApplicants" :key="applicant.id">
                            <td class="card-title">
                                <div class="table-applicant-cell">
                                    <strong>{{ applicant.name }}</strong>
                                    <small>{{ applicant.registration_no }} · {{ applicant.previous_school || 'Asal sekolah —' }}</small>
                                </div>
                            </td>
                            <td>{{ applicant.track?.name || '—' }}</td>
                            <td><StatusBadge :status="reRegistrationStatusKey(applicant)" :label="reRegistrationStatusLabel(applicant)" /></td>
                            <td>
                                <form v-if="can_manage_applicants && reRegistrationStatusKey(applicant) === 'pending'" class="inline-nis-form" @submit.prevent="confirmReRegistration(applicant)">
                                    <input v-model="reRegistrationForm(applicant).nis" inputmode="numeric" placeholder="NIS siswa" :aria-label="`NIS untuk ${applicant.name}`" required />
                                    <RowActionButton action="edit" label="Saran NIS" @click="suggestNis(applicant)" />
                                    <RowActionButton action="edit" label="Konfirmasi" type="submit" />
                                </form>
                                <span v-else class="table-muted">Data siswa #{{ applicant.re_registration?.student_id || '—' }}</span>
                            </td>
                        </tr>
                        <tr v-if="!filteredReRegistrationApplicants.length">
                            <td colspan="4" class="table-empty-cell">{{ hasReRegistrationFilters ? 'Tidak ada pendaftar yang cocok dengan filter ini.' : 'Belum ada pendaftar yang masuk tahap daftar ulang.' }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div class="decision-page-options">
                    <label class="page-size-select">
                        <span>Baris</span>
                        <select v-model.number="decisionPageSize">
                            <option :value="25">25</option>
                            <option :value="50">50</option>
                            <option :value="100">100</option>
                        </select>
                    </label>
                <TablePagination v-model:page="reRegistrationPage" :total="filteredReRegistrationApplicants.length" :per-page="decisionPageSize" />
            </div>
        </div>
    </section>
</template>
