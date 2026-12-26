<script setup lang="ts">
import AppButton from '@/components/AppButton.vue';
import RowActionButton from '@/components/RowActionButton.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import DateText from '@/components/DateText.vue';
import { vTableCards } from '@/lib/tableCards';
import type { Teacher } from '@/types';

defineProps<{ teachers: Teacher[]; canManage: boolean; hasTerm: boolean }>();
defineEmits<{ edit: [Teacher]; reset: [Teacher]; remove: [Teacher] }>();

const accountLabels = {
    no_account: 'Belum terhubung',
    default: 'Wajib ganti sandi',
    changed: 'Terhubung',
    unavailable: 'Akun tidak tersedia',
};
</script>

<template>
    <div class="table-scroll" role="region" aria-label="Daftar guru dan penugasan" tabindex="0">
        <table v-table-cards class="app-table">
            <thead>
                <tr>
                    <th scope="col">Guru</th>
                    <th scope="col">Mengajar</th>
                    <th scope="col">Status</th>
                    <th v-if="canManage" scope="col">Akun</th>
                    <th v-if="canManage" scope="col">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="teacher in teachers" :key="teacher.id">
                    <td class="card-title">
                        <strong>{{ teacher.name }}</strong>
                        <small v-if="teacher.nip">NIP {{ teacher.nip }}</small>
                        <small v-if="teacher.email">{{ teacher.email }}</small>
                        <small v-if="teacher.phone">{{ teacher.phone }}</small>
                    </td>
                    <td>
                        <div v-if="teacher.teaching_class_count">
                            {{ teacher.teaching_subjects?.join(' · ') }}
                            <small>{{ teacher.teaching_class_count }} rombel</small>
                        </div>
                        <StatusBadge v-else-if="hasTerm && teacher.is_active" status="warning" label="Tanpa penugasan" />
                        <span v-else>{{ hasTerm ? 'Tanpa penugasan' : 'Belum ada semester aktif' }}</span>
                    </td>
                    <td>
                        <div>
                            <StatusBadge :status="teacher.is_active ? 'active' : 'inactive'" />
                            <small v-if="teacher.employment_status">{{ teacher.employment_status }}</small>
                            <small v-if="teacher.retirement_date">Pensiun <DateText :value="teacher.retirement_date" /></small>
                            <small v-if="teacher.homeroom_class_groups?.length">Wali {{ teacher.homeroom_class_groups.map(group => group.name).join(', ') }}</small>
                        </div>
                    </td>
                    <td v-if="canManage">
                        <StatusBadge :status="teacher.account_status ?? 'unavailable'" :label="accountLabels[teacher.account_status ?? 'unavailable']" />
                    </td>
                    <td v-if="canManage" class="is-actions">
                        <div class="flex flex-wrap items-center gap-2">
                            <AppButton variant="secondary" size="sm" type="button" :aria-label="`Ubah ${teacher.name}`" @click="$emit('edit', teacher)">Ubah</AppButton>
                            <AppButton v-if="teacher.account_status === 'default' || teacher.account_status === 'changed'" variant="secondary" size="sm" type="button" :aria-label="`Reset kata sandi ${teacher.name}`" @click="$emit('reset', teacher)">Reset sandi</AppButton>
                            <RowActionButton action="delete" :label="`Hapus ${teacher.name}`" @click="$emit('remove', teacher)" />
                        </div>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</template>

<style scoped>
th { text-align: center; }
td { overflow-wrap: anywhere; }
small { display: block; color: var(--ink-soft); font-size: var(--type-meta); }
@media (max-width: 700px) {
    .is-actions :deep(button) { min-height: 44px; }
}
</style>
