<script setup lang="ts">
import { router, useForm } from '@inertiajs/vue3';
import { computed, watch } from 'vue';
import PortalDocumentInputs from '@/components/PortalDocumentInputs.vue';
import PortalField from '@/components/PortalField.vue';
import PortalSubmit from '@/components/PortalSubmit.vue';
import { newRequestKey, usePortalForm } from '@/composables/usePortalForm';
import type { PtspApplicant, PtspRequest, PtspService } from '@/types/portal-ptsp';

const props = defineProps<{
    service: Pick<PtspService, 'id' | 'name' | 'description' | 'requirements' | 'required_documents' | 'estimated_duration' | 'service_hours'>;
    draft: PtspRequest | null;
    applicant: PtspApplicant | null;
    applicantTypes: { value: string; label: string }[];
}>();

const form = useForm({
    request_id: props.draft?.id ?? null,
    ptsp_service_id: props.service.id,
    applicant_type: props.draft?.applicant_type ?? props.applicant?.applicant_type ?? '',
    applicant_name: props.draft?.applicant_name ?? props.applicant?.full_name ?? '',
    applicant_phone: props.draft?.applicant_phone ?? props.applicant?.phone ?? '',
    applicant_email: props.draft?.applicant_email ?? props.applicant?.email ?? '',
    applicant_organization: props.draft?.applicant_organization ?? props.applicant?.organization_name ?? '',
    purpose: props.draft?.purpose ?? '',
    notes: props.draft?.notes ?? '',
    attachments: {} as Record<string, File>,
    agreement_accepted: false,
    idempotency_key: newRequestKey('ptsp'),
});
const { problems, send } = usePortalForm();
const stored = computed(() => Object.fromEntries((props.draft?.attachment_document_ids ?? []).map((item) => [item.requirement_key, item])));
// Berkas yang sudah tersimpan di draf tidak perlu dikirim ulang.
watch(stored, (saved) => { form.attachments = Object.fromEntries(Object.entries(form.attachments).filter(([key]) => !saved[key])); });
const removeStored = (documentId: number) => router.delete(`/layanan/ptsp/draf/${props.draft?.id}/lampiran/${documentId}`, { preserveScroll: true });
</script>

<template>
    <div class="pt-section">
        <form class="pt-wrap pt-steps" @submit.prevent="send(form, '/layanan/ptsp/ajukan')">
            <section class="pt-step" aria-labelledby="h-layanan">
                <h2 id="h-layanan">{{ service.name }}</h2>
                <div>
                    <p v-if="service.description">{{ service.description }}</p>
                    <template v-if="service.requirements.length">
                        <h3>Yang perlu disiapkan</h3>
                        <ul class="pt-bullets"><li v-for="requirement in service.requirements" :key="requirement">{{ requirement }}</li></ul>
                    </template>
                    <dl class="pt-identity pt-below">
                        <div v-if="service.estimated_duration"><dt>Perkiraan selesai</dt><dd>{{ service.estimated_duration }}</dd></div>
                        <div v-if="service.service_hours"><dt>Jam layanan</dt><dd>{{ service.service_hours }}</dd></div>
                    </dl>
                </div>
            </section>

            <section class="pt-step" aria-labelledby="h-perlu">
                <h2 id="h-perlu">Keperluan</h2>
                <div>
                    <PortalField id="ptsp-perlu" v-slot="{ field }" label="Untuk keperluan apa?" :error="form.errors.purpose">
                        <input v-bind="field" v-model="form.purpose" required maxlength="255">
                    </PortalField>
                    <PortalField id="ptsp-catatan" v-slot="{ field }" label="Catatan untuk petugas (bila ada)" :error="form.errors.notes">
                        <textarea v-bind="field" v-model="form.notes" rows="3" maxlength="3000"></textarea>
                    </PortalField>
                    <template v-if="service.required_documents.length">
                        <h3>Berkas</h3>
                        <p class="pt-help pt-gap">PDF atau foto, masing-masing paling besar 5 MB.</p>
                        <PortalDocumentInputs v-model="form.attachments" :documents="service.required_documents" :stored="stored" :errors="form.errors" @remove="removeStored" />
                    </template>
                </div>
            </section>

            <section class="pt-step" aria-labelledby="h-pemohon">
                <h2 id="h-pemohon">Pemohon</h2>
                <div>
                    <div class="pt-pair">
                        <PortalField id="ptsp-nama" v-slot="{ field }" label="Nama Anda" :error="form.errors.applicant_name">
                            <input v-bind="field" v-model="form.applicant_name" required maxlength="150" autocomplete="name">
                        </PortalField>
                        <PortalField id="ptsp-sebagai" v-slot="{ field }" label="Mengajukan sebagai" :error="form.errors.applicant_type">
                            <select v-bind="field" v-model="form.applicant_type" required>
                                <option value="" disabled>Pilih</option>
                                <option v-for="type in applicantTypes" :key="type.value" :value="type.value">{{ type.label }}</option>
                            </select>
                        </PortalField>
                        <PortalField id="ptsp-telepon" v-slot="{ field }" label="Nomor WhatsApp" :error="form.errors.applicant_phone">
                            <input v-bind="field" v-model="form.applicant_phone" type="tel" required maxlength="30" autocomplete="tel">
                        </PortalField>
                        <PortalField id="ptsp-email" v-slot="{ field }" label="Email (bila ada)" :error="form.errors.applicant_email">
                            <input v-bind="field" v-model="form.applicant_email" type="email" maxlength="150" autocomplete="email">
                        </PortalField>
                    </div>
                    <PortalField v-if="form.applicant_type === 'external_agency'" id="ptsp-instansi" v-slot="{ field }" label="Nama instansi" :error="form.errors.applicant_organization">
                        <input v-bind="field" v-model="form.applicant_organization" required maxlength="180" autocomplete="organization">
                    </PortalField>
                    <label class="pt-check"><input v-model="form.agreement_accepted" type="checkbox" required>Data dan berkas ini benar.</label>
                    <PortalSubmit label="Kirim permohonan" :busy="form.processing" :problems="problems">
                        <button class="pt-button pt-button-secondary" type="button" :disabled="form.processing" @click="send(form, '/layanan/ptsp/draf')">Simpan dulu</button>
                    </PortalSubmit>
                </div>
            </section>
        </form>
    </div>
</template>
