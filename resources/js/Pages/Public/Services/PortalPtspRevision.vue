<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { computed } from 'vue';
import PortalDocumentInputs from '@/components/PortalDocumentInputs.vue';
import PortalField from '@/components/PortalField.vue';
import PortalServicePage from '@/components/PortalServicePage.vue';
import PortalSubmit from '@/components/PortalSubmit.vue';
import { usePortalForm } from '@/composables/usePortalForm';
import { appUrl } from '@/lib/appUrl';
import type { PtspRequest } from '@/types/portal-ptsp';

const props = defineProps<{
    tabs: Record<string, { href: string; current: boolean }>;
    ptspRequest: PtspRequest & { ticket_code: string };
    verificationSecret?: string;
    needsPin: boolean;
}>();

const form = useForm({
    purpose: props.ptspRequest.purpose,
    notes: props.ptspRequest.notes ?? '',
    revision_reply: '',
    verification_secret: props.verificationSecret ?? '',
    attachments: {} as Record<string, File>,
});
const { problems, send } = usePortalForm();
const stored = computed(() => Object.fromEntries(props.ptspRequest.attachment_document_ids.map((item) => [item.requirement_key, item])));
const documents = computed(() => props.ptspRequest.service_snapshot.required_documents ?? []);
const receiptUrl = computed(() => appUrl(`/layanan/ptsp/resi/${props.ptspRequest.ticket_code}`));
</script>

<template>
    <PortalServicePage title="Perbaiki permohonan" :tabs="tabs">
        <div v-if="ptspRequest.status !== 'needs_revision'" class="pt-section">
            <div class="pt-wrap">
                <p class="pt-lead">Permohonan ini tidak sedang menunggu perbaikan.</p>
                <p class="pt-actions"><a class="pt-button" :href="receiptUrl">Lihat permohonan</a></p>
            </div>
        </div>
        <div v-else class="pt-section">
            <form class="pt-wrap pt-steps" @submit.prevent="send(form, `/layanan/ptsp/${ptspRequest.ticket_code}/perbaiki`)">
                <section class="pt-step" aria-labelledby="h-catatan">
                    <h2 id="h-catatan">Catatan petugas</h2>
                    <div>
                        <p class="pt-lead">{{ ptspRequest.revision_note || 'Petugas meminta permohonan ini diperiksa lagi.' }}</p>
                        <p>{{ ptspRequest.service_snapshot.name }}, nomor {{ ptspRequest.ticket_code }}</p>
                    </div>
                </section>
                <section class="pt-step" aria-labelledby="h-perbaikan">
                    <h2 id="h-perbaikan">Perbaikan</h2>
                    <div>
                        <PortalField id="perbaiki-perlu" v-slot="{ field }" label="Keperluan" :error="form.errors.purpose">
                            <input v-bind="field" v-model="form.purpose" required maxlength="255">
                        </PortalField>
                        <PortalField id="perbaiki-catatan" v-slot="{ field }" label="Catatan permohonan (bila ada)" :error="form.errors.notes">
                            <textarea v-bind="field" v-model="form.notes" rows="3" maxlength="3000"></textarea>
                        </PortalField>
                        <template v-if="documents.length">
                            <h3>Ganti berkas yang salah</h3>
                            <p class="pt-help pt-gap">Berkas yang tidak diganti tetap dipakai.</p>
                            <PortalDocumentInputs v-model="form.attachments" :documents="documents" :stored="stored" :errors="form.errors" replacing />
                        </template>
                        <PortalField id="perbaiki-balasan" v-slot="{ field }" label="Pesan untuk petugas (bila ada)" :error="form.errors.revision_reply">
                            <textarea v-bind="field" v-model="form.revision_reply" rows="2" maxlength="1000"></textarea>
                        </PortalField>
                        <PortalField v-if="needsPin" id="perbaiki-pin" v-slot="{ field }" label="PIN dari tanda terima" :error="form.errors.verification_secret">
                            <input v-bind="field" v-model="form.verification_secret" required maxlength="80" autocomplete="off" spellcheck="false">
                        </PortalField>
                        <PortalSubmit label="Kirim perbaikan" :busy="form.processing" :problems="problems">
                            <a class="pt-button pt-button-secondary" :href="receiptUrl">Batal</a>
                        </PortalSubmit>
                    </div>
                </section>
            </form>
        </div>
    </PortalServicePage>
</template>
