<script setup lang="ts">
import AppButton from '@/components/AppButton.vue';
import { formatDate } from '@/lib/format';
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import HomeNews from './HomeNews.vue';
import HomeQueue from './HomeQueue.vue';
import HomeSheet from './HomeSheet.vue';
import { SETUP_LABELS, isClassReady, isOverCapacity, numberText, type Announcement, type OperatorOverview } from './roleHome';

const props = defineProps<{ overview: OperatorOverview; metrics: Record<string, number>; announcements: Announcement[] }>();

const ready = computed(() => props.overview.classes.filter(isClassReady).length);
const summary = computed(() => {
    const people = `${numberText(props.metrics.students ?? 0)} siswa aktif dan ${numberText(props.metrics.teachers ?? 0)} guru.`;
    return props.overview.classes.length ? `${ready.value} dari ${props.overview.classes.length} rombel sudah lengkap. ${people}` : people;
});
const todos = computed(() => props.overview.todos.map((item) => ({ ...item, ...SETUP_LABELS[item.key] })));
</script>

<template>
    <div class="home operator-home">
        <header class="dashboard-intro has-actions">
            <div><h1>Kelengkapan rombel</h1><p>{{ summary }}</p></div>
            <div class="intro-actions">
                <AppButton as="link" href="/akademik/siswa?aksi=impor">Impor siswa</AppButton>
                <AppButton as="link" variant="primary" href="/akademik/siswa?aksi=tambah">Tambah siswa</AppButton>
            </div>
        </header>

        <div v-if="overview.term_notice" class="home-notice" role="status">
            <p v-if="overview.term_notice.state === 'ended'"><strong>Semester sudah berakhir {{ formatDate(overview.term_notice.date) }}</strong>, tetapi masih menjadi periode aktif.</p>
            <p v-else><strong>Semester aktif baru dimulai {{ formatDate(overview.term_notice.date) }}</strong>.</p>
            <AppButton as="link" href="/akademik/pengaturan">Atur periode</AppButton>
        </div>

        <div v-if="overview.classes.length" class="readiness">
            <table class="app-table">
                <caption class="sr-only">Kelengkapan tiap rombel. Isian yang belum lengkap berupa tautan ke halaman untuk melengkapinya.</caption>
                <thead><tr><th scope="col">Rombel</th><th scope="col">Siswa dan kapasitas</th><th scope="col">Wali kelas</th><th scope="col">Mapel terjadwal</th><th scope="col">Siswa punya akun</th></tr></thead>
                <tbody>
                    <tr v-for="item in overview.classes" :key="item.id">
                        <th scope="row">{{ item.name }}</th>
                        <td data-label="Siswa">
                            <Link v-if="isOverCapacity(item)" :href="`/akademik/siswa?class_group_id=${item.id}`" class="is-missing">{{ item.students }} dari {{ item.capacity }}, melebihi kapasitas</Link>
                            <Link v-else-if="!item.students" :href="`/akademik/siswa?class_group_id=${item.id}`" class="is-missing">Belum ada siswa</Link>
                            <template v-else>{{ item.students }} dari {{ item.capacity }}</template>
                        </td>
                        <td data-label="Wali kelas" class="is-name">
                            <template v-if="item.homeroom_name">{{ item.homeroom_name }}</template>
                            <Link v-else href="/akademik/kelas" class="is-missing">Belum ditetapkan</Link>
                        </td>
                        <td data-label="Mapel terjadwal">
                            <Link v-if="!item.subjects" href="/akademik/guru" class="is-missing">Belum ada penugasan</Link>
                            <Link v-else-if="item.scheduled < item.subjects" :href="`/akademik/jadwal?class_group_id=${item.id}`" class="is-missing">{{ item.scheduled }} dari {{ item.subjects }}</Link>
                            <template v-else>{{ item.scheduled }} dari {{ item.subjects }}</template>
                        </td>
                        <td data-label="Punya akun">{{ item.students ? `${item.accounts} dari ${item.students}` : '—' }}</td>
                    </tr>
                </tbody>
            </table>
        </div>
        <p v-else class="home-notice">Belum ada rombel pada periode aktif. <Link href="/akademik/kelas" class="home-link">Buat rombel</Link></p>

        <div class="home-columns">
            <HomeSheet title="Pekerjaan hari ini">
                <HomeQueue v-if="todos.length" :items="todos" />
                <p v-else class="home-empty">Tidak ada absensi guru atau penempatan siswa yang tertunda.</p>
            </HomeSheet>
            <HomeNews :items="announcements" />
        </div>
    </div>
</template>

<style scoped>
.readiness { overflow: hidden; background: var(--surface); border: 1px solid var(--line); border-radius: var(--radius-lg); }
.readiness td { text-align: center; font-variant-numeric: tabular-nums; }
.readiness td.is-name { text-align: left; }
.readiness tbody th[scope='row'] { text-align: center; font-weight: var(--weight-semibold); }
.readiness tbody tr:last-child td { border-bottom: 0; }
.is-missing { color: var(--warning); font-weight: var(--weight-semibold); text-decoration: underline; text-decoration-color: color-mix(in srgb, currentColor 40%, transparent); text-underline-offset: 3px; }
.is-missing:hover { text-decoration-color: currentColor; }
@media (max-width: 760px) {
    .readiness table, .readiness tbody { display: block; }
    .readiness thead { position: absolute; width: 1px; height: 1px; overflow: hidden; clip-path: inset(50%); }
    .readiness tbody tr { display: grid; padding: 12px 16px; border-bottom: 1px solid var(--line); }
    .readiness tbody tr:last-child { border-bottom: 0; }
    .readiness tbody th[scope='row'] { height: auto; padding: 0 0 4px; border: 0; font-size: var(--type-md); text-align: left; }
    .readiness td, .readiness td.is-name { display: flex; align-items: center; justify-content: space-between; gap: 16px; height: auto; min-height: 32px; padding: 0; border: 0; color: var(--ink); text-align: right; white-space: normal; }
    .readiness td::before { flex: 0 0 auto; color: var(--ink-soft); content: attr(data-label); }
    .readiness .is-missing { display: inline-flex; align-items: center; min-height: 44px; }
}
</style>
