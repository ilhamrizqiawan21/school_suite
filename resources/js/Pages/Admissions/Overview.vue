<script setup lang="ts">
import DateText from '@/components/DateText.vue';
import StateFeedback from '@/components/StateFeedback.vue';
import { Link } from '@inertiajs/vue3';
import { useAdmissions } from './useAdmissions';
import { phaseAction, phaseDeadlineText } from './admissions';
import { computed, toRefs } from 'vue';
const {
    props,
    selectedPeriod, activeOverviewTab, phaseSteps,
    currentPhaseIndex, overviewCounts, trackOverview, statusReport,
    totalQuota, periodStatusLabel, periodHref, changePeriod,
} = useAdmissions();
const { periods, selected_period_id, applicants, summary } = toRefs(props);
const currentAction = computed(() => selectedPeriod.value ? phaseAction(selectedPeriod.value) : null);
const deadlineText = computed(() => currentAction.value?.deadline ? phaseDeadlineText(currentAction.value.date) : null);
</script>

<template>
<section class="spmb-overview">
    <header class="spmb-overview-heading">
        <div>
            <h1>SPMB</h1>
        </div>
        <section class="overview-period-picker" aria-label="Pilih periode untuk ditinjau">
            <label for="overview-period">Periode aktif</label>
            <select id="overview-period" :value="selected_period_id ?? ''" @change="changePeriod">
                <option value="">Pilih periode</option>
                <option v-for="period in periods" :key="period.id" :value="period.id">{{ period.name }}</option>
            </select>
        </section>
    </header>

    <template v-if="selectedPeriod">
        <nav class="spmb-workspace-tabs" aria-label="Bagian ringkasan SPMB">
            <button type="button" class="ui-tab-button spmb-tab-btn" :aria-pressed="activeOverviewTab === 'summary'" :class="{ 'is-active': activeOverviewTab === 'summary' }" @click="activeOverviewTab = 'summary'">Ringkasan</button>
            <button type="button" class="ui-tab-button spmb-tab-btn" :aria-pressed="activeOverviewTab === 'reports'" :class="{ 'is-active': activeOverviewTab === 'reports' }" @click="activeOverviewTab = 'reports'">Rekapitulasi & Laporan</button>
        </nav>
        <section v-if="activeOverviewTab === 'summary' && currentAction" class="overview-period-banner" aria-labelledby="spmb-phase-title">
            <div>
                <p class="period-overline">{{ selectedPeriod.name }}</p>
                <h2 id="spmb-phase-title">{{ periodStatusLabel }}</h2>
                <p v-if="deadlineText" class="phase-deadline">
                    {{ deadlineText }}<template v-if="currentAction.date"> · <DateText :value="currentAction.date" /></template>
                </p>
            </div>
            <Link :href="periodHref(currentAction.path)" class="ui-button ui-button--primary ui-button--md">{{ currentAction.label }}</Link>
        </section>

        <template v-if="activeOverviewTab === 'summary'">
            <div class="overview-columns">
                <section class="overview-panel attention-panel">
                    <header class="overview-panel-heading"><div><h3>Antrean tindak lanjut</h3></div></header>
                    <Link :href="periodHref('/spmb/berkas')" class="attention-row"><span class="attention-marker marker-document" /><span><strong>Verifikasi berkas</strong><small>Status terdaftar atau perlu perbaikan</small></span><b>{{ overviewCounts.documents }} pendaftar</b></Link>
                    <Link :href="periodHref('/spmb/seleksi')" class="attention-row"><span class="attention-marker marker-selection" /><span><strong>Keputusan seleksi</strong><small>Pendaftar menunggu penilaian / keputusan akhir</small></span><b>{{ overviewCounts.decisions }} pendaftar</b></Link>
                    <Link :href="periodHref('/spmb/daftar-ulang')" class="attention-row"><span class="attention-marker marker-reregistration" /><span><strong>Daftar ulang</strong><small>Pendaftar diterima belum menyelesaikan daftar ulang</small></span><b>{{ overviewCounts.reRegistration }} pendaftar</b></Link>
                </section>
                <section class="overview-panel track-overview-panel">
                    <header class="overview-panel-heading"><div><h3>Peserta per jalur</h3><p>Pendaftar dan keterisian kuota penerimaan pada periode terpilih</p></div><Link :href="periodHref('/spmb/jalur')">Atur jalur & kuota</Link></header>
                    <div v-if="trackOverview.length" class="track-overview-list">
                        <article v-for="track in trackOverview" :key="track.id" class="track-overview-row">
                            <div class="track-overview-name"><strong>{{ track.name }}</strong><span>{{ track.applicants }} pendaftar</span></div>
                            <div class="quota-progress" role="progressbar" :aria-label="`Kuota terisi jalur ${track.name}`" :aria-valuenow="Math.min(track.accepted, track.quota)" :aria-valuetext="`${track.accepted} dari ${track.quota} kuota`" :aria-valuemin="0" :aria-valuemax="track.quota"><i :style="{ width: `${track.fillRate}%` }" /></div>
                            <span class="track-overview-quota">{{ track.accepted }} / {{ track.quota }} kuota</span>
                        </article>
                    </div>
                    <p v-else class="overview-empty-inline">Belum ada jalur untuk periode ini. Atur jalur dan kuota melalui menu Pengaturan.</p>
                </section>
            </div>

            <section class="overview-panel phase-panel">
                <header class="overview-panel-heading"><div><h3>Posisi tahapan</h3><p>Alur penerimaan periode ini</p></div></header>
                <ol class="phase-track" :class="{ 'phase-archived': selectedPeriod.status === 'archived' }">
                    <li v-for="(step, index) in phaseSteps" :key="step.status" :aria-current="currentPhaseIndex === index ? 'step' : undefined" :class="{ 'is-complete': currentPhaseIndex > index || selectedPeriod.status === 'completed', 'is-current': currentPhaseIndex === index }">
                        <i aria-hidden="true" /><span>{{ step.label }}</span>
                    </li>
                </ol>
                <dl class="period-date-list">
                    <div><dt>Pendaftaran</dt><dd><DateText :value="selectedPeriod.registration_start" :end-value="selectedPeriod.registration_end" fallback="Tanggal belum diatur" /></dd></div>
                    <div><dt>Verifikasi</dt><dd><DateText :value="selectedPeriod.verification_start" :end-value="selectedPeriod.verification_end" fallback="Tanggal belum diatur" /></dd></div>
                    <div><dt>Seleksi</dt><dd><DateText :value="selectedPeriod.selection_start" :end-value="selectedPeriod.selection_end" fallback="Tanggal belum diatur" /></dd></div>
                    <div><dt>Pengumuman</dt><dd><DateText :value="selectedPeriod.announcement_at" fallback="Tanggal belum diatur" /></dd></div>
                    <div><dt>Daftar ulang</dt><dd><DateText :value="selectedPeriod.re_registration_start" :end-value="selectedPeriod.re_registration_end" fallback="Tanggal belum diatur" /></dd></div>
                </dl>
            </section>

        </template>

        <div v-if="activeOverviewTab === 'reports'" class="report-grid">
            <article class="panel admissions-panel report-panel">
                <div class="table-title"><div><h2>Rekap per jalur</h2><p>Jumlah pendaftar dan keterisian kuota periode terpilih.</p></div></div>
                <div class="report-table-wrap table-scroll" tabindex="0" role="region" aria-label="Rekapitulasi pendaftar per jalur">
                    <table class="report-table">
                        <thead><tr><th scope="col">Jalur</th><th scope="col">Pendaftar</th><th scope="col">Diterima</th><th scope="col">Kuota</th></tr></thead>
                        <tbody>
                            <tr v-for="track in trackOverview" :key="track.id"><th scope="row">{{ track.name }}</th><td>{{ track.applicants }}</td><td>{{ track.accepted }}</td><td>{{ track.accepted }} / {{ track.quota }}</td></tr>
                            <tr v-if="!trackOverview.length"><td colspan="4" class="report-empty">Belum ada jalur pada periode ini.</td></tr>
                        </tbody>
                        <tfoot><tr><th scope="row">Total</th><td>{{ applicants.length }}</td><td>{{ summary.accepted }}</td><td>{{ totalQuota }}</td></tr></tfoot>
                    </table>
                </div>
            </article>
            <article class="panel admissions-panel report-panel">
                <div class="table-title"><div><h2>Rekap status alur</h2><p>Sebaran posisi pendaftar dalam alur penerimaan.</p></div></div>
                <div class="status-report-list"><div v-for="status in statusReport" :key="status.value"><span>{{ status.label }}</span><strong>{{ status.count }}</strong></div></div>
            </article>
        </div>
    </template>
    <StateFeedback
        v-else
        state="empty"
        title="Belum ada periode untuk ditinjau"
        description="Buat periode pendaftaran terlebih dahulu melalui Pengaturan untuk membuka pendaftaran."
    >
        <template #actions>
            <Link href="/spmb/pengaturan" class="ui-button ui-button--primary ui-button--md">Buka Pengaturan</Link>
        </template>
    </StateFeedback>
</section>
</template>
