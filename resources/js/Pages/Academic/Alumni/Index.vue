<script setup lang="ts">
import { vTableCards } from '@/lib/tableCards';
import RowActionButton from '@/components/RowActionButton.vue';
import AppButton from '@/components/AppButton.vue';
import StateFeedback from '@/components/StateFeedback.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, router } from '@inertiajs/vue3';
import { ref } from 'vue';

interface AlumniRow {
    id: number;
    full_name: string;
    graduation_year: number;
    current_status: string;
    institution_or_company?: string | null;
    moderation_status: string;
    opt_in_directory: boolean;
    ekta_number?: string | null;
}

const props = defineProps<{
    profiles: AlumniRow[];
    statusLabels: Record<string, string>;
    filters: { status: string };
}>();

const rejectingProfile = ref<AlumniRow | null>(null);
const rejectionNote = ref('');

const moderate = (id: number, decision: 'approved' | 'rejected') => {
    if (decision === 'rejected') {
        const target = props.profiles.find((p) => p.id === id) ?? null;
        rejectingProfile.value = target;
        rejectionNote.value = '';
        return;
    }
    router.post(`/akademik/alumni/${id}/moderasi`, {
        moderation_status: decision,
        moderation_note: null,
        issue_ekta: true,
    }, { preserveScroll: true });
};

const submitReject = () => {
    if (!rejectingProfile.value || !rejectionNote.value.trim()) return;
    router.post(`/akademik/alumni/${rejectingProfile.value.id}/moderasi`, {
        moderation_status: 'rejected',
        moderation_note: rejectionNote.value.trim(),
        issue_ekta: false,
    }, {
        preserveScroll: true,
        onSuccess: () => {
            rejectingProfile.value = null;
            rejectionNote.value = '';
        },
    });
};
</script>

<template>
    <AppLayout title="Moderasi Alumni &amp; Tracer">
        <Head title="Moderasi Alumni &amp; Tracer" />

        <div class="space-y-6">
            <header class="page-heading">
                <div>
                    <h1>Moderasi Profil Alumni, Tracer &amp; E-KTA</h1>
                    <p>Setujui publikasi profil alumni ke direktori dan terbitkan Kartu Alumni Elektronik (E-KTA).</p>
                </div>
            </header>

            <div class="rounded-lg border border-[var(--line)] bg-[var(--surface)] p-5">
                <StateFeedback
                    v-if="profiles.length === 0"
                    state="empty"
                    title="Belum ada pengajuan alumni"
                    description="Data alumni yang masuk melalui portal tracer akan muncul di sini."
                />

                <div v-else class="overflow-x-auto">
                    <table v-table-cards class="app-table">
                        <thead class="bg-[var(--surface-subtle)] text-center text-xs font-semibold text-[var(--ink-faint)]">
                            <tr>
                                <th class="px-3 py-2.5 text-center">Alumni</th>
                                <th class="px-3 py-2.5 text-center">Status &amp; Instansi</th>
                                <th class="px-3 py-2.5 text-center">Direktori</th>
                                <th class="px-3 py-2.5 text-center">Moderasi</th>
                                <th class="px-3 py-2.5 text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="p in profiles" :key="p.id">
                                <td class="card-title px-3 py-3">
                                    <span class="cell-text" :title="`${p.full_name} · Angkatan ${p.graduation_year} · E-KTA: ${p.ekta_number || '—'}`">{{ p.full_name }} · Angkatan {{ p.graduation_year }} · E-KTA: {{ p.ekta_number || '—' }}</span>
                                </td>
                                <td class="px-3 py-3 text-xs">
                                    <span class="cell-text" :title="`${statusLabels[p.current_status] || p.current_status} · ${p.institution_or_company || '—'}`">{{ statusLabels[p.current_status] || p.current_status }} · {{ p.institution_or_company || '—' }}</span>
                                </td>
                                <td class="card-wide is-code">
                                    {{ p.opt_in_directory ? 'Opt-In Publikasi' : 'Privat' }}
                                </td>
                                <td class="is-status">
                                    <StatusBadge :status="p.moderation_status" size="sm" />
                                </td>
                                <td class="is-actions">
                                    <RowActionButton action="edit" label="Setujui dan terbitkan E-KTA" @click="moderate(p.id, 'approved')" />
                                    <RowActionButton action="archive" label="Tolak moderasi alumni" @click="moderate(p.id, 'rejected')" />
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div
            v-if="rejectingProfile"
            role="dialog"
            aria-modal="true"
            tabindex="-1"
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4"
            @click.self="rejectingProfile = null"
            @keydown.esc="rejectingProfile = null"
        >
            <div class="w-full max-w-md rounded-lg bg-[var(--surface)] p-5 shadow-xl space-y-4">
                <div class="flex items-center justify-between border-b border-[var(--line)] pb-3">
                    <h3 class="text-base font-bold text-[var(--ink)]">Tolak Moderasi Alumni</h3>
                    <button type="button" class="text-sm text-[var(--ink-faint)] hover:text-[var(--ink-soft)]" @click="rejectingProfile = null">Tutup</button>
                </div>
                <form class="space-y-3" @submit.prevent="submitReject">
                    <p class="text-xs text-[var(--ink-soft)]">Alumni: <strong>{{ rejectingProfile.full_name }}</strong></p>
                    <div>
                        <label for="alumni-reject-note" class="block text-xs font-semibold text-[var(--ink-soft)]">Alasan Penolakan</label>
                        <textarea
                            id="alumni-reject-note"
                            v-model="rejectionNote"
                            rows="3"
                            required
                            class="mt-1 w-full rounded-lg border border-[var(--line)] px-3 py-2 text-sm"
                        />
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <AppButton type="button" variant="secondary" @click="rejectingProfile = null">Batal</AppButton>
                        <AppButton type="submit">Simpan Penolakan</AppButton>
                    </div>
                </form>
            </div>
        </div>
    </AppLayout>
</template>
