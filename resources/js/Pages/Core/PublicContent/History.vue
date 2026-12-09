<script setup lang="ts">
import AppButton from '@/components/AppButton.vue';
import StateFeedback from '@/components/StateFeedback.vue';
import { formatDateTime } from '@/lib/format';
import ConfirmDialog from '@/components/ConfirmDialog.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import DraftStatusBar from '@/components/public-content/DraftStatusBar.vue';
import type { DraftStatus } from '@/components/public-content/types';
import { Head, router, usePage } from '@inertiajs/vue3';
import { ref } from 'vue';
import AppLayout from '../../../layouts/AppLayout.vue';

interface RevisionRow {
    id: number;
    revision_no: number;
    status: string;
    note: string | null;
    restored_from_revision_no: number | null;
    created_by_name: string;
    published_by_name: string | null;
    created_at: string | null;
    published_at: string | null;
    publish_at: string | null;
    section_count: number;
}

const props = defineProps<{
    revisions: RevisionRow[];
    draftStatus: DraftStatus;
}>();

const page = usePage<{ flash?: { message?: string } }>();
const pendingRestore = ref<RevisionRow | null>(null);
const showCancelSchedule = ref(false);
const showUnpublish = ref(false);

const confirmRestore = () => {
    if (!pendingRestore.value) return;
    const revNo = pendingRestore.value.revision_no;
    pendingRestore.value = null;
    router.post(`/situs-publik/riwayat/${revNo}/pulihkan`, {
        expected_revision: props.draftStatus.current_revision,
    }, { preserveScroll: true });
};

const confirmCancelSchedule = () => {
    showCancelSchedule.value = false;
    router.post('/situs-publik/batalkan-jadwal', {
        expected_revision: props.draftStatus.current_revision,
    }, { preserveScroll: true });
};

const confirmUnpublish = () => {
    showUnpublish.value = false;
    router.post('/situs-publik/tarik-terbit', {
        expected_revision: props.draftStatus.current_revision,
    }, { preserveScroll: true });
};

const statusLabel = (status: string) => ({
    published: 'Terbit',
    scheduled: 'Terjadwal',
    archived: 'Arsip',
    draft: 'Draft',
}[status] ?? status);

const formatDate = (iso: string | null) => {
    if (!iso) return '—';
    return formatDateTime(iso, { fallback: '—' });
};
</script>

<template>
    <Head title="Riwayat & Jadwal Terbit" />
    <AppLayout title="Riwayat & Jadwal Terbit">
        <main class="view public-history-view">
            <header class="page-head">
                <div>
                    <h1>Riwayat &amp; jadwal terbit</h1>
                    <p>Pantau 15 revisi terakhir, jadwalkan terbit, atau pulihkan revisi sebelumnya ke draft.</p>
                </div>
                <div v-if="draftStatus.can_publish" class="flex flex-wrap gap-2">
                    <AppButton v-if="draftStatus.scheduled_revision" variant="secondary" type="button" @click="showCancelSchedule = true">
                        Batalkan jadwal
                    </AppButton>
                    <AppButton v-if="draftStatus.active_revision" variant="danger" type="button" @click="showUnpublish = true">
                        Tarik konten terbit
                    </AppButton>
                </div>
            </header>

            <DraftStatusBar :draft-status="draftStatus" />

            <div v-if="page.props.flash?.message" class="notice success" role="status">{{ page.props.flash.message }}</div>

            <section class="panel">
                <div v-if="revisions.length" class="table-scroll">
                    <table class="app-table admin-table">
                        <thead>
                            <tr>
                                <th class="text-center">Revisi</th>
                                <th class="text-center">Status</th>
                                <th class="text-center">Penulis</th>
                                <th class="text-center">Waktu</th>
                                <th class="text-center">Catatan</th>
                                <th class="text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="rev in revisions" :key="rev.id">
                                <td class="text-center font-mono">
                                    <strong>#{{ rev.revision_no }}</strong>
                                    <div v-if="rev.restored_from_revision_no" class="text-xs text-[var(--ink-soft)]">
                                        dari #{{ rev.restored_from_revision_no }}
                                    </div>
                                </td>
                                <td class="is-status">
                                    <StatusBadge :status="rev.status" :label="statusLabel(rev.status)" />
                                </td>
                                <td class="text-center">{{ rev.published_by_name || rev.created_by_name }}</td>
                                <td class="text-center text-xs text-[var(--ink-soft)]">
                                    <template v-if="rev.status === 'scheduled'">Jadwal: {{ formatDate(rev.publish_at) }}</template>
                                    <template v-else>{{ formatDate(rev.published_at || rev.created_at) }}</template>
                                </td>
                                <td class="text-left text-xs text-[var(--ink-soft)]">{{ rev.note || `${rev.section_count} section` }}</td>
                                <td class="text-center">
                                    <AppButton type="button" variant="secondary" size="sm" @click="pendingRestore = rev">
                                        Pulihkan ke draft
                                    </AppButton>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <StateFeedback
                    v-else
                    state="empty"
                    title="Belum ada riwayat revisi"
                    description="Revisi akan tercatat setelah Anda menerbitkan atau menjadwalkan perubahan pertama."
                />
            </section>

            <ConfirmDialog
                :open="pendingRestore !== null"
                title="Pulihkan revisi ke draft?"
                :message="`Isi revisi #${pendingRestore?.revision_no ?? ''} akan disalin ke tabel draft. Konten yang sedang tayang di situs publik TIDAK berubah sampai Anda meninjau pratinjau dan menekan Terbitkan.`"
                confirm-label="Pulihkan ke draft"
                variant="warning"
                @confirm="confirmRestore"
                @cancel="pendingRestore = null"
            />
            <ConfirmDialog
                :open="showCancelSchedule"
                title="Batalkan jadwal terbit?"
                message="Revisi terjadwal akan diarsipkan dan tidak diterbitkan otomatis."
                confirm-label="Ya, batalkan jadwal"
                @confirm="confirmCancelSchedule"
                @cancel="showCancelSchedule = false"
            />
            <ConfirmDialog
                :open="showUnpublish"
                title="Tarik konten terbit?"
                message="Konten terbit akan ditarik dari tampilan publik sementara draft tetap tersimpan."
                confirm-label="Tarik konten"
                @confirm="confirmUnpublish"
                @cancel="showUnpublish = false"
            />
        </main>
    </AppLayout>
</template>

<style scoped>
.public-history-view { display: grid; gap: 16px; }
.public-history-view .panel { padding: 18px 20px; }
.page-head { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px; }
.page-head h1 { margin: 0; font-size: 1.5rem; font-weight: 600; }
.page-head p { margin: 4px 0 0; color: var(--ink-soft); font-size: .875rem; }
.status-pill { display: inline-block; padding: 2px 10px; border-radius: 999px; font-size: .75rem; font-weight: 500; }
.status-pill.is-published { background: #dcfce7; color: #166534; }
.status-pill.is-scheduled { background: #dbeafe; color: #1d4ed8; }
.status-pill.is-archived { background: #e2e8f0; color: #475569; }
</style>
