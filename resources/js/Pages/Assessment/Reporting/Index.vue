<script setup lang="ts">
import AppButton from '@/components/AppButton.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { Head } from '@inertiajs/vue3';
import { ref } from 'vue';

const props = defineProps<{
    active_term: any;
    classes: any[];
    selected_class_id: number | null;
    metrics: any;
    trends: any[];
    teachers: any[];
}>();

const classId = ref(String(props.selected_class_id ?? props.classes[0]?.id ?? ''));
const url = (type: string) => classId.value ? `/laporan/${type}?class_group_id=${classId.value}` : undefined;
const monthFormat = new Intl.DateTimeFormat('id-ID', { month: 'long', year: 'numeric', timeZone: 'UTC' });
const monthLabel = (value: string) => /^\d{4}-(0[1-9]|1[0-2])$/.test(value)
    ? monthFormat.format(new Date(`${value}-01T00:00:00Z`))
    : value;
</script>
<template>
    <Head title="Pusat Laporan" />
    <AppLayout title="Pusat Laporan">
        <div class="view space-y-6 reporting-page">
            <header class="page-heading reporting-hero">
                <div>
                    <h1>Pelaporan &amp; ekspor</h1>
                    <p>Ringkasan operasional sekolah dan ekspor data berbasis semester aktif.</p>
                </div>
                <label class="class-picker">
                    Rombongan belajar
                    <select v-model="classId" :disabled="!classes.length" aria-label="Pilih rombongan belajar">
                        <option v-if="!classes.length" value="">Belum ada rombel</option>
                        <option v-for="c in classes" :key="c.id" :value="String(c.id)">{{ c.name }}</option>
                    </select>
                </label>
            </header>

            <section class="panel export-panel">
                <h2>Ekspor rombel</h2>
                <div class="exports">
                    <AppButton variant="secondary" icon="excel" keep-label as="a" class="file-action-button file-action-button--excel" :disabled="!classId" :href="url('nilai')">Nilai</AppButton>
                    <AppButton variant="secondary" icon="excel" keep-label as="a" class="file-action-button file-action-button--excel" :disabled="!classId" :href="url('presensi')">Presensi</AppButton>
                    <AppButton variant="secondary" icon="excel" keep-label as="a" class="file-action-button file-action-button--excel" :disabled="!classId" :href="url('tugas')">Tugas</AppButton>
                    <AppButton variant="secondary" icon="excel" keep-label as="a" class="file-action-button file-action-button--excel" :disabled="!classId" :href="url('sikap')">Sikap</AppButton>
                </div>
            </section>

            <section class="panel table-wrap table-scroll" tabindex="0" role="region" aria-label="Aktivitas operasional guru">
                <div class="table-title">
                    <h2>Aktivitas operasional guru</h2>
                    <p>Periksa kelengkapan jurnal dan aktivitas pembelajaran tiap guru.</p>
                </div>
                <table class="app-table table-lock-name">
                    <thead>
                        <tr>
                            <th scope="col" class="is-name">Guru</th>
                            <th scope="col" class="num-col">Penugasan</th>
                            <th scope="col" class="num-col">Sesi</th>
                            <th scope="col" class="num-col">Jurnal</th>
                            <th scope="col" class="num-col">Kelengkapan</th>
                            <th scope="col" class="num-col">Materi</th>
                            <th scope="col" class="num-col">Tugas</th>
                            <th scope="col" class="num-col">Ujian</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="t in teachers" :key="t.id">
                            <td class="is-name"><strong>{{ t.name }}</strong></td>
                            <td class="num-col">{{ t.assignments }}</td>
                            <td class="num-col">{{ t.sessions }}</td>
                            <td class="num-col">{{ t.journals }}</td>
                            <td class="num-col">{{ t.journal_rate }}%</td>
                            <td class="num-col">{{ t.materials }}</td>
                            <td class="num-col">{{ t.tasks }}</td>
                            <td class="num-col">{{ t.exams }}</td>
                        </tr>
                        <tr v-if="!teachers.length">
                            <td colspan="8" class="empty-row">Belum ada data aktivitas operasional guru pada semester aktif.</td>
                        </tr>
                    </tbody>
                </table>
            </section>
            <div class="content-grid two-columns">
                <section class="panel chart">
                    <h2>Tren kehadiran bulanan</h2>
                    <div v-for="t in trends" :key="t.month" class="bar">
                        <span>{{ monthLabel(t.month) }}</span>
                        <i><b :style="{ width: `${t.rate}%` }"></b></i>
                        <strong>{{ t.rate }}%</strong>
                    </div>
                    <p v-if="!trends.length" class="empty-note">Belum ada data tren.</p>
                </section>
                <section class="panel coverage">
                    <h2>Cakupan wali kelas</h2>
                    <strong>{{ metrics.homeroom_coverage }}%</strong>
                    <p>Persentase rombel yang telah memiliki wali kelas.</p>
                </section>
            </div>

        </div>
    </AppLayout>
</template>
<style scoped>
.reporting-page { max-width: 1440px; margin-inline: auto; }
.reporting-hero h1 { margin: 0; color: var(--ink); font-size: var(--type-2xl); font-weight: var(--weight-semibold); letter-spacing: -.01em; line-height: 1.333; }
.reporting-hero > div > p:last-child { max-width: 62ch; margin: 0; color: var(--ink-soft); font-size: var(--type-sm); line-height: 1.55; }
.class-picker { display: grid; gap: .35rem; min-width: 210px; color: var(--ink-soft); font-size: var(--type-meta); font-weight: var(--weight-bold); }
.reporting-hero select { min-height: 42px; min-width: 180px; padding: .55rem .75rem; border: 1px solid var(--line-strong); border-radius: 8px; background: var(--surface); color: var(--ink); }
.export-panel, .chart, .coverage { padding: 1.25rem; }
.export-panel h2, .chart h2, .coverage h2, .table-title h2 { font-weight: var(--weight-bold); color: var(--ink); }
.exports { display: flex; flex-wrap: wrap; gap: .7rem; margin-top: 1rem; }
.exports a[aria-disabled='true'] { opacity: .52; cursor: not-allowed; pointer-events: none; }
.bar { display: grid; grid-template-columns: 75px 1fr 50px; gap: .6rem; align-items: center; margin-top: .8rem; color: var(--ink); }
.bar i { height: .55rem; background: var(--surface-strong); border-radius: 8px; overflow: hidden; }
.bar b { display: block; height: 100%; background: var(--primary); }
.coverage > strong { display: block; margin-top: 1rem; font-size: 2.5rem; color: var(--primary); font-variant-numeric: tabular-nums; }
.coverage p, .empty-note { margin-top: .5rem; color: var(--ink-soft); font-size: var(--type-sm); }
.table-wrap { overflow: auto; }
.table-title { padding: 1rem 1.25rem; }
.table-title p { color: var(--ink-soft); font-size: var(--type-meta); }
.app-table { min-width: 780px; }
.app-table .num-col { text-align: center; font-variant-numeric: tabular-nums; }
.empty-row { text-align: center; padding: 2rem 1rem; color: var(--ink-soft); }
@media (max-width: 760px) {
    .reporting-hero select { width: 100%; }
}
</style>
