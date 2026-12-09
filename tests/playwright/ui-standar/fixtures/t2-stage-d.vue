<script setup>
import { computed, ref } from 'vue';
import RowActionButton from '@/components/RowActionButton.vue';
import TablePagination from '@/components/TablePagination.vue';
import ConfirmDialog from '@/components/ConfirmDialog.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import DateText from '@/components/DateText.vue';

defineProps({ visited: Boolean });
const page = ref(1);
const rows = ref(Array.from({ length: 31 }, (_, index) => ({ id: index + 1, name: `Aisyah Rahma ${index + 1}`, nis: `202610${String(index + 1).padStart(2, '0')}` })));
const visible = computed(() => rows.value.slice((page.value - 1) * 15, page.value * 15));
const pending = ref(null);
const tones = ['neutral', 'info', 'warning', 'success', 'danger'];
function remove() { rows.value = rows.value.filter(row => row.id !== pending.value); pending.value = null; }
</script>

<template>
    <main class="stage-d-fixture">
        <h1>Daftar siswa</h1>
        <p data-date-range><DateText value="2026-12-09" end-value="2026-12-10" /></p>
        <p data-weekday><DateText value="2026-12-09" weekday="long" /></p>
        <p data-empty-range><DateText :value="null" :end-value="null" fallback="Tanggal belum diatur" /></p>
        <p data-end-only><DateText :value="null" end-value="2026-12-10" /></p>
        <p v-if="visited" role="status">Profil siswa dibuka melalui Inertia.</p>
        <div class="fixture-table-scroll">
            <table class="app-table">
                <thead><tr><th>No</th><th>Nama</th><th>NIS</th><th>Tanggal</th><th>Status</th><th>Aksi</th></tr></thead>
                <tbody><tr v-for="row in visible" :key="row.id">
                    <td class="is-code">{{ row.id }}</td><td><span class="cell-text" :title="row.name">{{ row.name }}</span></td><td class="is-code">{{ row.nis }}</td>
                    <td class="is-date"><DateText value="2026-12-09" /></td><td class="is-status"><StatusBadge status="active" /></td>
                    <td class="is-actions"><div class="row-actions-group">
                        <RowActionButton action="view" :label="`Lihat ${row.name}`" href="/__t2-d/next" />
                        <RowActionButton action="delete" :label="`Hapus ${row.name}`" @click="pending = row.id" />
                    </div></td>
                </tr></tbody>
            </table>
        </div>
        <TablePagination v-model:page="page" :total="rows.length" :per-page="15" />
        <div class="fixture-tones"><StatusBadge v-for="tone in tones" :key="tone" status="in_review" :tone="tone" :label="tone" /></div>
        <ConfirmDialog :open="pending !== null" title="Hapus data siswa?" message="Hapus baris sintetis ini dari pengujian." @cancel="pending = null" @confirm="remove" />
    </main>
</template>

<style scoped>
.stage-d-fixture { padding: var(--card-padding); color: var(--ink); background: var(--surface); }
.fixture-table-scroll { overflow-x: auto; }
.fixture-tones { display: flex; flex-wrap: wrap; gap: var(--space-2); }
</style>
