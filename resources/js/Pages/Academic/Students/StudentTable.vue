<script setup lang="ts">
import AppButton from '@/components/AppButton.vue';
import RowActionButton from '@/components/RowActionButton.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import { computed } from 'vue';
import type { Student } from '../../../types';
import type { StudentGroup } from './types';

const props = defineProps<{
    students: Student[];
    groups: StudentGroup[];
    canManage: boolean;
    canViewLedger: boolean;
    searching: boolean;
}>();
defineEmits<{ edit: [student: Student]; resetPassword: [student: Student]; remove: [student: Student] }>();

const statusLabels: Record<string, string> = {
    active: 'Aktif',
    graduated: 'Lulus',
    transferred: 'Pindah',
    dropped_out: 'Keluar',
};
const accountStatusLabels: Record<string, string> = {
    no_account: 'Belum ada akun',
    default: 'Perlu ganti sandi',
    changed: 'Sudah diganti',
    unavailable: 'Tidak tersedia',
};

const groupTitle = (group: StudentGroup) => {
    const title = { unassigned: 'Belum ada rombel', class: group.name ?? '', left: 'Tanpa rombel', no_term: 'Semua siswa' }[group.kind];
    return group.start > 1 ? `${title}, lanjutan` : title;
};
const groupNote = (group: StudentGroup) => {
    if (group.kind === 'unassigned') return `${group.total} siswa perlu ditempatkan`;
    if (group.kind === 'left') return `${group.total} siswa sudah tidak aktif`;
    if (group.kind === 'no_term') return `${group.total} siswa, belum ada semester aktif`;
    const total = `${group.total} siswa${props.searching ? ' cocok' : ''}`;
    return group.homeroom_name ? `${total}, wali kelas ${group.homeroom_name}` : `${total}, belum ada wali kelas`;
};

// Baris sudah diurutkan server; tiap kelompok mengambil potongannya sesuai jumlah yang dikirim.
const sections = computed(() => props.groups.map((group, index) => {
    const offset = props.groups.slice(0, index).reduce((sum, previous) => sum + previous.count, 0);
    return {
        key: `${group.kind}-${index}`,
        title: groupTitle(group),
        note: groupNote(group),
        needsPlacement: group.kind === 'unassigned',
        rows: props.students.slice(offset, offset + group.count).map((student, row) => ({
            student,
            number: group.start + row,
        })),
    };
}));
const columnCount = computed(() => props.canManage ? 8 : props.canViewLedger ? 7 : 6);
const hasActions = computed(() => props.canManage || props.canViewLedger);
const canReset = (student: Student) => Boolean(student.user_id) && ['default', 'changed'].includes(student.account_status ?? '');
const resetTitle = (student: Student) => student.user_id
    ? `Reset kata sandi akun ${student.name}`
    : `${student.name} belum memiliki akun`;
</script>

<template>
    <div>
        <div class="table-scroll student-table-wrap" tabindex="0" role="region" aria-label="Tabel siswa">
            <table class="app-table student-table">
                <thead>
                    <tr>
                        <th scope="col" class="col-number">No</th>
                        <th scope="col" class="col-nis">NIS / NISN</th>
                        <th scope="col">Nama lengkap</th>
                        <th scope="col" class="col-gender"><abbr title="Laki-laki atau perempuan">L/P</abbr></th>
                        <th scope="col">Kontak orang tua</th>
                        <th v-if="canManage" scope="col" class="col-account">Akun</th>
                        <th scope="col" class="col-status">Status</th>
                        <th v-if="hasActions" scope="col" :class="canManage ? 'col-actions' : 'col-view'">Aksi</th>
                    </tr>
                </thead>
                <tbody v-for="section in sections" :key="section.key">
                    <tr class="group-row">
                        <th :colspan="columnCount" scope="rowgroup">
                            <span class="group-title">{{ section.title }}</span>
                            <span class="group-note" :class="{ 'is-warning': section.needsPlacement }">
                                <svg v-if="section.needsPlacement" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 9v4m0 4h.01M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z" /></svg>
                                {{ section.note }}
                            </span>
                        </th>
                    </tr>
                    <tr v-for="{ student, number } in section.rows" :key="student.id" class="student-data-row">
                        <td class="col-number">{{ number }}</td>
                        <td class="col-nis">{{ student.nis }}<small v-if="student.nisn"> / {{ student.nisn }}</small></td>
                        <td class="col-name"><span class="cell-text" :title="student.name">{{ student.name }}</span></td>
                        <td class="col-gender">{{ student.gender }}</td>
                        <td class="col-contact">
                            <span class="cell-text" :title="[student.parent_name, student.parent_phone].filter(Boolean).join(', ') || undefined">
                                {{ student.parent_phone || student.parent_name || '—' }}
                                <small v-if="student.parent_phone && student.parent_name">{{ student.parent_name }}</small>
                            </span>
                        </td>
                        <td v-if="canManage" class="is-status"><StatusBadge :status="student.account_status ?? 'unavailable'" :label="accountStatusLabels[student.account_status ?? 'unavailable']" /></td>
                        <td class="is-status"><StatusBadge :status="student.status" :label="statusLabels[student.status] ?? student.status" /></td>
                        <td v-if="hasActions" class="is-actions">
                            <div class="row-actions-group">
                                <RowActionButton v-if="canViewLedger" action="view" label="Lihat" :href="`/akademik/buku-induk/${student.id}`" :aria-label="`Lihat buku induk ${student.name}`" />
                                <template v-if="canManage">
                                    <RowActionButton action="edit" label="Ubah" :aria-label="`Ubah data ${student.name}`" @click="$emit('edit', student)" />
                                    <span class="inline-flex" :title="resetTitle(student)">
                                        <AppButton variant="secondary" size="sm" icon-only type="button" class="row-action-button" :disabled="!canReset(student)" :aria-label="resetTitle(student)" @click="$emit('resetPassword', student)">
                                            <template #icon><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><rect x="5" y="10" width="14" height="10" rx="2" /><path d="M8 10V7a4 4 0 1 1 8 0v3" /></svg></template>
                                            <span>Reset kata sandi</span>
                                        </AppButton>
                                    </span>
                                    <RowActionButton action="delete" label="Hapus" :aria-label="`Hapus data ${student.name}`" @click="$emit('remove', student)" />
                                </template>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div class="student-cards">
            <section v-for="section in sections" :key="section.key" :aria-label="section.title">
                <header>
                    <h2>{{ section.title }}</h2>
                    <p :class="{ 'is-warning': section.needsPlacement }">{{ section.note }}</p>
                </header>
                <article v-for="{ student, number } in section.rows" :key="student.id">
                    <span class="card-number" aria-hidden="true">{{ number }}</span>
                    <div class="card-identity">
                        <h3>{{ student.name }}</h3>
                        <p>NIS {{ student.nis }}<template v-if="student.nisn">, NISN {{ student.nisn }}</template>, {{ student.gender === 'L' ? 'laki-laki' : 'perempuan' }}</p>
                        <p v-if="student.parent_name || student.parent_phone">Orang tua: {{ [student.parent_name, student.parent_phone].filter(Boolean).join(', ') }}</p>
                        <p v-if="canManage">Akun: {{ accountStatusLabels[student.account_status ?? 'unavailable'].toLowerCase() }}</p>
                    </div>
                    <StatusBadge :status="student.status" :label="statusLabels[student.status] ?? student.status" />
                    <div v-if="hasActions" class="card-actions">
                        <RowActionButton v-if="canViewLedger" action="view" label="Lihat" :href="`/akademik/buku-induk/${student.id}`" :aria-label="`Lihat buku induk ${student.name}`" />
                        <template v-if="canManage">
                            <RowActionButton action="edit" label="Ubah" :aria-label="`Ubah data ${student.name}`" @click="$emit('edit', student)" />
                            <AppButton variant="secondary" size="sm" icon-only type="button" :disabled="!canReset(student)" :aria-label="resetTitle(student)" :title="resetTitle(student)" @click="$emit('resetPassword', student)">
                                <template #icon><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><rect x="5" y="10" width="14" height="10" rx="2" /><path d="M8 10V7a4 4 0 1 1 8 0v3" /></svg></template>
                                <span>Reset kata sandi</span>
                            </AppButton>
                            <RowActionButton action="delete" label="Hapus" :aria-label="`Hapus data ${student.name}`" @click="$emit('remove', student)" />
                        </template>
                    </div>
                </article>
            </section>
        </div>
    </div>
</template>

<style scoped>
.student-table { min-width: 900px; font-variant-numeric: tabular-nums; }
.student-table td { padding-block: 3px; }
.student-table td.col-name { color: var(--ink); font-weight: var(--weight-medium); }
.student-table .col-contact small { margin-left: 6px; }
.student-table small { color: var(--ink-soft); font-size: var(--type-meta); font-weight: var(--weight-regular, 400); }
.student-table abbr { text-decoration: none; }
.col-number, .col-gender { width: 52px; }
.col-nis { width: 170px; white-space: nowrap; }
.col-account { width: 160px; }
.col-status { width: 110px; }
.col-actions { width: 180px; }
.col-view { width: 72px; }
.student-table td:is(.col-number, .col-nis, .col-gender) { text-align: center; }

.student-table .group-row, .student-table .group-row:hover { background: var(--surface-subtle); }
.student-table .group-row th { z-index: 1; height: 44px; padding: 8px 16px; background: var(--surface-subtle); border-bottom: 1px solid var(--line-strong); text-align: left; }
.student-table tbody:not(:last-child) tr:last-child td { border-bottom: 1px solid var(--line); }
.group-title { margin-right: 12px; color: var(--ink); font-size: var(--type-md); font-weight: var(--weight-semibold); }
.group-note { color: var(--ink-soft); font-size: var(--type-meta); font-weight: var(--weight-regular, 400); }
.group-note.is-warning, .student-cards header .is-warning { color: var(--warning); font-weight: var(--weight-medium); }
.group-note svg { display: inline-block; width: 16px; height: 16px; margin-right: 2px; vertical-align: -3px; }

/* Status cukup ikon dan teks: baris yang berbeda lebih cepat terlihat tanpa deretan kapsul. */
.student-table :deep(.ss-status-badge), .student-cards :deep(.ss-status-badge) { padding: 0; background: none; border: 0; }
.student-table :deep(.ss-status-badge__icon), .student-cards :deep(.ss-status-badge__icon) { width: 14px; height: 14px; }

.student-cards { display: none; }

/* Tabel muat tanpa digeser, jadi kepala kolom dan rombel boleh melekat di bawah bilah atas (tinggi nyatanya 109px). */
@media (min-width: 1180px) {
    .student-table { --head-top: 108px; }
    .student-table-wrap { overflow: visible; }
    .student-table thead th { top: var(--head-top); }
    .student-table .group-row th { top: calc(var(--head-top) + 39px); }
}
@media (max-width: 720px) {
    .student-table-wrap { display: none; }
    .student-cards { display: block; }
    .student-cards header { padding: 10px 16px; background: var(--surface-subtle); border-bottom: 1px solid var(--line-strong); }
    .student-cards h2 { margin: 0; color: var(--ink); font-size: var(--type-md); font-weight: var(--weight-semibold); }
    .student-cards p { margin: 2px 0 0; color: var(--ink-soft); font-size: var(--type-meta); line-height: 1.45; overflow-wrap: anywhere; }
    .student-cards article { display: grid; grid-template-columns: 24px minmax(0, 1fr) auto; gap: 8px; padding: 12px 16px; border-bottom: 1px solid var(--line); }
    .student-cards h3 { margin: 0; color: var(--ink); font-size: var(--type-md); font-weight: var(--weight-semibold); line-height: 1.35; }
    .card-number { color: var(--ink-soft); font-size: var(--type-sm); font-variant-numeric: tabular-nums; line-height: 1.55; }
    .card-actions { display: flex; grid-column: 2 / -1; gap: 8px; }
    .student-cards .card-actions :deep(.ui-button) { width: 44px; min-width: 44px; height: 44px; min-height: 44px; }
}
</style>
