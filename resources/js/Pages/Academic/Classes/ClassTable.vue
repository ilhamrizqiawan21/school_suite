<script setup lang="ts">
import { computed } from 'vue';
import AppButton from '@/components/AppButton.vue';
import RowActionButton from '@/components/RowActionButton.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import type { ClassGroup } from '@/types';

const props = defineProps<{ classes: ClassGroup[]; canManage: boolean; hasTerm: boolean }>();
defineEmits<{ homeroom: [ClassGroup]; edit: [ClassGroup]; remove: [ClassGroup] }>();

const levels = computed(() => {
    const groups = new Map<number, ClassGroup[]>();
    for (const group of props.classes) {
        const rows = groups.get(group.grade_level) ?? [];
        rows.push(group);
        groups.set(group.grade_level, rows);
    }
    return [...groups.entries()];
});

const excess = (group: ClassGroup) => (group.enrollments_count ?? 0) - group.capacity;
</script>

<template>
    <div class="table-scroll" role="region" aria-label="Daftar rombel per tingkat" tabindex="0">
        <table class="app-table class-table" role="table">
            <thead role="rowgroup">
                <tr role="row">
                    <th scope="col">Rombel</th>
                    <th scope="col">Siswa / kapasitas</th>
                    <th scope="col">Wali kelas</th>
                    <th scope="col">Mapel terjadwal</th>
                    <th v-if="canManage" scope="col">Aksi</th>
                </tr>
            </thead>
            <tbody v-for="[level, rows] in levels" :key="level" role="rowgroup">
                <tr class="level-row" role="row"><th scope="rowgroup" :colspan="canManage ? 5 : 4">Tingkat {{ level }}</th></tr>
                <tr v-for="group in rows" :key="group.id" role="row">
                    <th scope="row" class="class-name">{{ group.name }}</th>
                    <td role="cell" class="numeric">
                        <span class="mobile-label" aria-hidden="true">Siswa / kapasitas</span>
                        <div>
                            {{ hasTerm ? group.enrollments_count ?? 0 : '—' }} / {{ group.capacity }}
                            <div v-if="hasTerm && excess(group) > 0"><StatusBadge status="rejected" :label="`Lebih ${excess(group)} siswa`" /></div>
                        </div>
                    </td>
                    <td role="cell">
                        <span class="mobile-label" aria-hidden="true">Wali kelas</span>
                        <span v-if="group.homeroom_teacher">{{ group.homeroom_teacher.name }}</span>
                        <StatusBadge v-else status="warning" label="Belum ditetapkan" />
                    </td>
                    <td role="cell" class="numeric">
                        <span class="mobile-label" aria-hidden="true">Mapel terjadwal</span>
                        <div v-if="hasTerm && group.subjects_count">
                            {{ group.scheduled_subjects_count ?? 0 }} dari {{ group.subjects_count }}
                            <small v-if="(group.scheduled_subjects_count ?? 0) < group.subjects_count">
                                {{ group.subjects_count - (group.scheduled_subjects_count ?? 0) }} belum terjadwal
                            </small>
                        </div>
                        <span v-else>{{ hasTerm ? 'Belum ada penugasan' : 'Belum ada semester' }}</span>
                    </td>
                    <td v-if="canManage" role="cell">
                        <div class="class-actions flex flex-wrap items-center gap-2">
                            <AppButton variant="secondary" size="sm" type="button"
                                :aria-label="`${group.homeroom_teacher_id ? 'Ubah' : 'Tetapkan'} wali kelas ${group.name}`"
                                @click="$emit('homeroom', group)">{{ group.homeroom_teacher_id ? 'Ubah' : 'Tetapkan' }} wali kelas</AppButton>
                            <RowActionButton action="edit" :label="`Ubah rombel ${group.name}`" @click="$emit('edit', group)" />
                            <RowActionButton action="delete" :label="`Hapus rombel ${group.name}`" @click="$emit('remove', group)" />
                        </div>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</template>

<style scoped>
thead th, .numeric { text-align: center; }
td { overflow-wrap: anywhere; }
.level-row th { background: var(--surface-strong); color: var(--ink-soft); text-align: start; font-size: var(--type-meta); }
small { display: block; color: var(--ink-soft); font-size: var(--type-meta); }
.mobile-label { display: none; }
@media (max-width: 760px) {
    .class-table, tbody, tr { display: block; }
    thead { position: absolute; width: 1px; height: 1px; overflow: hidden; clip-path: inset(50%); }
    tbody tr { margin: .6rem; padding: .5rem .75rem; border: 1px solid var(--line); border-radius: var(--radius-md); }
    tbody .level-row { padding: 0; border: 0; }
    tbody th, tbody td { display: block; padding: .35rem 0; border: 0; text-align: start; }
    .level-row th { padding: .4rem .75rem; border-radius: var(--radius-md); }
    td:has(.mobile-label) { display: grid; grid-template-columns: minmax(5.5rem, .8fr) minmax(0, 1.2fr); gap: .5rem; align-items: start; }
    .mobile-label { display: block; color: var(--ink-soft); font-size: var(--type-meta); }
    .class-actions :deep(button) { min-height: 44px; }
}
</style>
