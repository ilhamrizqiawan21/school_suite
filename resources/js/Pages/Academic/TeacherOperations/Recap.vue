<script setup lang="ts">
import AppButton from '@/components/AppButton.vue';
import StateFeedback from '@/components/StateFeedback.vue';
import { computed, ref } from 'vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';

interface RecapRow { teacher_id: number; name: string; nip: string | null; present: number; permitted: number; sick: number; absent: number }
const props = defineProps<{ month: string; rows: RecapRow[]; summary: { teachers: number; present: number; permitted: number; sick: number; absent: number } }>();

const total = (row: RecapRow) => row.present + row.permitted + row.sick + row.absent;
const rate = (row: RecapRow) => row.present / total(row);
const rowsByRate = computed(() => [...props.rows].sort((a, b) => rate(a) - rate(b) || a.name.localeCompare(b.name, 'id')));
const percent = new Intl.NumberFormat('id', { style: 'percent', maximumFractionDigits: 1 });
const loading = ref(false);
const failedMonth = ref('');
function loadMonth(month: string) {
    failedMonth.value = '';
    router.get('/akademik/absensi-guru/rekap', { month }, {
        preserveScroll: true, onStart: () => { loading.value = true; },
        onFinish: () => { loading.value = false; },
        onHttpException: () => { failedMonth.value = month; return false; },
        onNetworkError: () => { failedMonth.value = month; return false; },
    });
}

function changeMonth(event: Event) {
    const month = (event.target as HTMLInputElement).value;
    if (month) loadMonth(month);
}
</script>

<template>
    <AppLayout title="Rekap Absensi Guru">
        <Head title="Rekap Absensi Guru" />
        <main class="view teacher-recap-page space-y-6">
            <section class="page-heading teacher-recap-hero">
                <div><h1>Rekap presensi guru</h1><p>Diurutkan dari tingkat kehadiran terendah.</p></div>
                <div class="flex flex-wrap gap-2"><Link class="secondary-button ui-button ui-button--secondary ui-button--md" href="/akademik/absensi-guru">Kembali ke absensi</Link><AppButton variant="secondary" icon="pdf" as="a" class="file-action-button file-action-button--pdf" target="_blank" rel="noopener noreferrer" :href="`/akademik/absensi-guru/rekap/pdf?month=${month}`">Unduh PDF</AppButton></div>
            </section>
            <section class="panel flex flex-wrap items-end justify-between gap-4 p-5">
                <label class="grid gap-1 text-sm font-medium text-[var(--ink-soft)]">Bulan rekap<input class="min-h-10 rounded-lg border border-[var(--line)] bg-[var(--surface)] px-3 text-sm" type="month" :disabled="loading" :value="month" @change="changeMonth" /></label>
                <div class="text-sm text-[var(--ink-soft)]">{{ summary.teachers }} guru · {{ summary.present + summary.permitted + summary.sick + summary.absent }} catatan</div>
            </section>
            <section class="panel overflow-hidden">
                <StateFeedback v-if="failedMonth" state="error" title="Rekap gagal dimuat" @retry="loadMonth(failedMonth)" />
                <StateFeedback v-else-if="loading" state="loading" title="Memuat rekap" />
                <div v-else class="overflow-x-auto table-scroll" tabindex="0" role="region" aria-label="Rekap presensi guru, geser untuk melihat semua kolom"><table class="app-table w-full min-w-[640px] text-left text-sm"><thead class="bg-[var(--surface-subtle)] text-meta text-[var(--ink-soft)]"><tr><th scope="col" class="px-5 py-3">Guru</th><th scope="col" class="px-5 py-3 text-center">Hadir</th><th scope="col" class="px-5 py-3 text-center">Izin</th><th scope="col" class="px-5 py-3 text-center">Sakit</th><th scope="col" class="px-5 py-3 text-center">Alpa</th><th scope="col">Hari tercatat</th><th scope="col" aria-sort="ascending">Kehadiran ↑</th></tr></thead><tbody class="divide-y divide-[var(--line)]"><tr v-for="row in rowsByRate" :key="row.teacher_id"><td class="px-5 py-4"><strong class="block font-semibold text-[var(--ink)]">{{ row.name }}</strong><small class="text-[var(--ink-soft)]">NIP {{ row.nip || '—' }}</small></td><td class="px-5 py-4 text-center">{{ row.present }}</td><td class="px-5 py-4 text-center">{{ row.permitted }}</td><td class="px-5 py-4 text-center">{{ row.sick }}</td><td class="px-5 py-4 text-center">{{ row.absent }}</td><td class="text-center">{{ total(row) }}</td><td class="text-center">{{ percent.format(rate(row)) }}</td></tr><tr v-if="!rows.length"><td colspan="7" class="px-5 py-12 text-center text-sm text-[var(--ink-soft)]">Belum ada catatan absensi pada bulan ini.</td></tr></tbody></table></div><p v-if="rows.length && !loading && !failedMonth" class="px-5 py-3 text-meta text-[var(--ink-soft)]">Kehadiran dihitung dari hari hadir dibagi hari tercatat.</p>
            </section>
        </main>
    </AppLayout>
</template>
<style scoped>
.teacher-recap-page { color: var(--ink); }
.teacher-recap-hero { min-height: 0; padding: 0 0 1.25rem; color: var(--ink); background: transparent; border: 0; border-radius: 0; box-shadow: none; }
.teacher-recap-hero h1 { color: var(--ink); font-size: var(--type-2xl); }
.teacher-recap-hero p { color: var(--ink-soft); }
.teacher-recap-hero .eyebrow { color: var(--primary); font-size: var(--type-meta); font-weight: var(--weight-semibold); text-transform: none; }
.teacher-recap-page .grade-summary > div { border: 1px solid var(--line); border-radius: 8px; background: var(--surface); }
.teacher-recap-page input { color: var(--ink); background: var(--surface); border-color: var(--line-strong); }
.teacher-recap-page thead { color: var(--ink-soft); background: var(--surface-subtle); }
@media (max-width: 700px) { .teacher-recap-hero { align-items: flex-start; flex-direction: column; }.teacher-recap-hero > div:last-child { width: 100%; }.teacher-recap-hero a { flex: 1; text-align: center; } }
</style>
