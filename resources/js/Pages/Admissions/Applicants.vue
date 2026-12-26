<script setup lang="ts">
import DateText from '@/components/DateText.vue';
import RowActionButton from '@/components/RowActionButton.vue';
import AppButton from '@/components/AppButton.vue';
import MetricSummaryCard from '@/components/MetricSummaryCard.vue';
import StateFeedback from '@/components/StateFeedback.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import { vTableCards } from '@/lib/tableCards';
import { useAdmissions } from './useAdmissions';
import { toRefs } from 'vue';
const {
    props,
    activeIntakeTab, openApplicantDrawer, applicantSearch, applicantStatusFilter,
    applicantTrackFilter, statusReport, filteredApplicants, hasApplicantFilters,
    resetApplicantFilters, applicantStatusLabel, documentSearch, documentStatusFilter,
    documentSummary, filteredDocumentApplicants, hasDocumentFilters, applicantDocumentSummary,
    resetDocumentFilters, documentIssues, openEditApplicantModal, canDeleteApplicant, deleteApplicant,
    showApplicantEditor,
} = useAdmissions();
const { tracks, applicants, can_manage_applicants } = toRefs(props);
</script>

<template>
    <div class="spmb-subnav-bar">
        <nav class="spmb-workspace-tabs" aria-label="Mode tampilan pendaftar dan verifikasi">
            <button type="button" class="ui-tab-button spmb-tab-btn" :class="{ 'is-active': activeIntakeTab === 'all' }" @click="activeIntakeTab = 'all'">
                Pendaftar ({{ applicants.length }})
            </button>
            <button type="button" class="ui-tab-button spmb-tab-btn" :class="{ 'is-active': activeIntakeTab === 'documents' }" @click="activeIntakeTab = 'documents'">
                Verifikasi Berkas ({{ documentSummary.pending + documentSummary.needsRevision }} berkas perlu dicek)
            </button>
        </nav>
        <AppButton variant="primary" v-if="can_manage_applicants" class="primary-button" type="button" aria-haspopup="dialog" @click="showApplicantEditor = true">+ Tambah pendaftar</AppButton>
    </div>



    <!-- SUB-TAB 2A: DAFTAR PENDAFTAR TERPADU -->
    <section v-if="activeIntakeTab === 'all'" class="panel admissions-panel applicants-panel">
        <nav class="spmb-workspace-tabs applicant-status-tabs" aria-label="Filter status pendaftar">
            <button type="button" class="ui-tab-button spmb-tab-btn" :class="{ 'is-active': !applicantStatusFilter }" :aria-pressed="!applicantStatusFilter" @click="applicantStatusFilter = ''">Semua ({{ applicants.length }})</button>
            <button v-for="status in statusReport" :key="status.value" type="button" class="ui-tab-button spmb-tab-btn" :class="{ 'is-active': applicantStatusFilter === status.value }" :aria-pressed="applicantStatusFilter === status.value" @click="applicantStatusFilter = status.value">{{ status.label }} ({{ status.count }})</button>
        </nav>

        <div class="applicant-list-panel">
            <div class="applicant-list-heading">
                <div><h3>Daftar pendaftar</h3><p>{{ filteredApplicants.length }} dari {{ applicants.length }} pendaftar</p></div>
                <span v-if="hasApplicantFilters" class="filter-result-label">Filter aktif</span>
            </div>
            <div class="applicant-filters">
                <label class="applicant-search-field"><span>Cari pendaftar</span><input v-model="applicantSearch" class="search-control" type="search" placeholder="Nama, nomor pendaftaran, NISN, asal sekolah..." /></label>
                <label><span>Jalur</span><select v-model="applicantTrackFilter"><option value="">Semua jalur</option><option v-for="track in tracks" :key="track.id" :value="String(track.id)">{{ track.name }}</option></select></label>
                <AppButton variant="secondary" v-if="hasApplicantFilters" class="filter-reset-button" type="button" @click="resetApplicantFilters">Reset filter</AppButton>
            </div>

            <div v-if="filteredApplicants.length" class="intake-table-wrap table-scroll" tabindex="0" role="region" aria-label="Tabel daftar pendaftar">
                <table v-table-cards class="app-table intake-table">
                    <thead>
                        <tr>
                            <th scope="col" class="col-no">No</th>
                            <th scope="col">Nama Pendaftar</th>
                            <th scope="col">Tanggal Daftar</th>
                            <th scope="col">Jalur</th>
                            <th scope="col" class="is-status">Status</th>
                            <th scope="col">Kelengkapan berkas</th>
                            <th scope="col" class="col-actions is-actions">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="(applicant, index) in filteredApplicants" :key="applicant.id">
                            <td class="card-hidden col-no">{{ index + 1 }}</td>
                            <td class="card-title">
                                <div class="intake-applicant-cell">
                                    <strong>{{ applicant.name }}</strong>
                                    <small>{{ applicant.registration_no }}<template v-if="applicant.nisn"> · NISN {{ applicant.nisn }}</template><template v-if="applicant.previous_school"> · {{ applicant.previous_school }}</template></small>
                                </div>
                            </td>
                            <td class="col-date"><DateText :value="applicant.created_at" /></td>
                            <td class="text-center whitespace-nowrap">{{ applicant.track?.name || '—' }}</td>
                            <td class="is-status">
                                <StatusBadge
                                    :status="applicant.status === 'accepted' || applicant.status === 're_registered' ? 'approved' : applicant.status === 'rejected' ? 'rejected' : applicant.status === 'needs_revision' || applicant.status === 'waitlisted' ? 'warning' : applicant.status === 'verified' ? 'active' : 'submitted'"
                                    :label="applicantStatusLabel(applicant.status)"
                                    :title="`${applicantDocumentSummary(applicant).label} (${applicant.documents.length})`"
                                />
                            </td>
                                <td>
                                    <ul v-if="documentIssues.get(applicant.id)?.length" class="document-issue-list">
                                        <li v-for="issue in documentIssues.get(applicant.id)" :key="issue">{{ issue }}</li>
                                    </ul>
                                    <span v-else>{{ applicantDocumentSummary(applicant).label }}</span>
                                </td>
                            <td class="col-actions is-actions">
                                <div class="row-actions-group">
                                    <RowActionButton action="view"
                                        :label="`Lihat detail ${applicant.name}`"
                                        @click="openApplicantDrawer(applicant)"
                                    />
                                    <template v-if="can_manage_applicants">
                                        <RowActionButton action="edit"
                                            :title="`Edit data ${applicant.name}`"
                                            :label="`Edit pendaftar ${applicant.name}`"
                                            @click="openEditApplicantModal(applicant)"
                                        />
                                        <RowActionButton action="delete"
                                            :disabled="!canDeleteApplicant(applicant)"
                                            :title="canDeleteApplicant(applicant) ? `Hapus ${applicant.name}` : 'Pendaftar sudah daftar ulang tidak dapat dihapus'"
                                            :label="`Hapus pendaftar ${applicant.name}`"
                                            @click="deleteApplicant(applicant)"
                                        />
                                    </template>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <StateFeedback
                v-else
                :state="hasApplicantFilters ? 'filtered-empty' : 'empty'"
                :title="hasApplicantFilters ? 'Tidak ada pendaftar yang cocok' : 'Belum ada pendaftar'"
                :description="hasApplicantFilters ? 'Tidak ada pendaftar yang sesuai dengan filter saat ini.' : 'Belum ada pendaftar pada periode ini.'"
                :action-label="hasApplicantFilters ? 'Reset filter' : undefined"
                @action="resetApplicantFilters"
            />
        </div>
    </section>

    <!-- SUB-TAB 2B: ANTREAN VERIFIKASI BERKAS -->
    <section v-if="activeIntakeTab === 'documents'" class="panel admissions-panel documents-panel">
        <div class="documents-page-heading"><div class="table-title"><div><h2>Verifikasi berkas</h2><p>Periksa kelengkapan dokumen setiap pendaftar melalui panel detail.</p></div></div></div>
        <div class="ss-summary-grid" aria-label="Ringkasan verifikasi">
            <MetricSummaryCard label="Pendaftar" :value="documentSummary.applicants" note="Dalam periode ini" tone="blue" icon="M16 21v-2a4 4 0 00-4-4H6a4 4 0 00-4 4v2m6-10a4 4 0 100-8 4 4 0 000 8z" />
            <MetricSummaryCard label="Total berkas" :value="documentSummary.total" note="Dokumen yang diunggah" tone="slate" icon="M14 3H7a2 2 0 00-2 2v14a2 2 0 002 2h10a2 2 0 002-2V8l-5-5zM14 3v5h5M9 13h6M9 17h6" />
            <MetricSummaryCard label="Valid" :value="documentSummary.valid" note="Sudah terverifikasi" tone="green" icon="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
            <MetricSummaryCard
                label="Berkas perlu dicek"
                :value="documentSummary.pending + documentSummary.needsRevision"
                :note="`${documentSummary.needsRevision} berkas perlu perbaikan`"
                tone="amber"
                icon="M12 9v4m0 4h.01M10.3 3.9L1.8 18a2 2 0 001.7 3h17a2 2 0 001.7-3L13.7 3.9a2 2 0 00-3.4 0z"
            />
        </div>
        <div class="document-list-panel">
            <div class="document-list-heading"><div><h3>Daftar berkas</h3><p>{{ filteredDocumentApplicants.length }} dari {{ applicants.length }} pendaftar ditampilkan · Klik "Detail" untuk memeriksa atau mengunggah berkas</p></div><span v-if="hasDocumentFilters" class="filter-result-label">Filter aktif</span></div>
            <div class="document-filters">
                <label class="document-search-field"><span>Cari pendaftar</span><input v-model="documentSearch" class="search-control" type="search" placeholder="Nama atau nomor pendaftaran..." /></label>
                <label><span>Status berkas</span><select v-model="documentStatusFilter"><option value="">Semua status</option><option value="pending">Menunggu verifikasi</option><option value="valid">Valid</option><option value="needs_revision">Perlu perbaikan</option></select></label>
                <AppButton variant="secondary" v-if="hasDocumentFilters" class="filter-reset-button" type="button" @click="resetDocumentFilters">Reset filter</AppButton>
            </div>

            <div v-if="filteredDocumentApplicants.length" class="intake-table-wrap table-scroll" tabindex="0" role="region" aria-label="Tabel verifikasi berkas pendaftar">
                <table v-table-cards class="intake-table">
                    <thead>
                        <tr>
                            <th scope="col" class="col-no">No</th>
                            <th scope="col">Nama Pendaftar</th>
                            <th scope="col">Tanggal Daftar</th>
                            <th scope="col">Ringkasan Berkas</th>
                            <th scope="col" class="col-actions">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="(applicant, index) in filteredDocumentApplicants" :key="applicant.id">
                            <td class="card-hidden col-no">{{ index + 1 }}</td>
                            <td class="card-title">
                                <div class="intake-applicant-cell">
                                    <strong>{{ applicant.name }}</strong>
                                    <small>{{ applicant.registration_no }} · {{ applicant.track?.name || 'Belum memilih jalur' }}</small>
                                </div>
                            </td>
                            <td class="col-date"><DateText :value="applicant.created_at" /></td>
                            <td>
                                <div class="applicant-badge-cluster">
                                    <StatusBadge :status="applicantDocumentSummary(applicant).status" :label="applicantDocumentSummary(applicant).label" />
                                    <span class="meta-chip">{{ applicant.documents.filter((d) => d.status === 'valid').length }}/{{ applicant.documents.length }} berkas valid</span>
                                </div>
                            </td>
                            <td class="is-actions col-actions">
                                <div class="intake-action-group">
                                    <RowActionButton action="view" label="Detail" @click="openApplicantDrawer(applicant)" />
                                    <template v-if="can_manage_applicants">
                                        <RowActionButton action="edit"
                                            :title="`Edit data ${applicant.name}`"
                                            :label="`Edit pendaftar ${applicant.name}`"
                                            @click="openEditApplicantModal(applicant)"
                                        />
                                        <RowActionButton action="delete"
                                            :disabled="!canDeleteApplicant(applicant)"
                                            :title="canDeleteApplicant(applicant) ? `Hapus ${applicant.name}` : 'Pendaftar sudah daftar ulang tidak dapat dihapus'"
                                            :label="`Hapus pendaftar ${applicant.name}`"
                                            @click="deleteApplicant(applicant)"
                                        />
                                    </template>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <StateFeedback
                v-else
                :state="hasDocumentFilters ? 'filtered-empty' : 'empty'"
                :title="hasDocumentFilters ? 'Tidak ada pendaftar yang cocok' : 'Belum ada berkas untuk diverifikasi'"
                :description="hasDocumentFilters ? 'Tidak ada pendaftar yang sesuai dengan filter berkas saat ini.' : 'Belum ada pendaftar yang perlu diverifikasi pada periode ini.'"
                :action-label="hasDocumentFilters ? 'Reset filter' : undefined"
                @action="resetDocumentFilters"
            />
        </div>
    </section>
</template>
