<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
import PortalField from '@/components/PortalField.vue';
import PortalFiles from '@/components/PortalFiles.vue';
import PortalServicePage from '@/components/PortalServicePage.vue';
import PortalSubmit from '@/components/PortalSubmit.vue';
import { newRequestKey, usePortalForm } from '@/composables/usePortalForm';
import { MAX_UPLOAD_BYTES } from '@/lib/uploadFile';

defineProps<{ tabs: Record<string, { href: string; current: boolean }>; closed?: string | null }>();

const urgencies = [
    { value: 'ordinary', label: 'Biasa' },
    { value: 'important', label: 'Penting' },
    { value: 'urgent', label: 'Segera' },
    { value: 'confidential', label: 'Rahasia' },
];
const form = useForm({
    letter_number: '',
    letter_date: '',
    subject: '',
    summary: '',
    urgency: 'ordinary',
    primary_pdf: null as File | null,
    supporting_files: [] as File[],
    agency_name: '',
    contact_person: '',
    contact_position: '',
    contact_phone: '',
    contact_email: '',
    statement_accepted: false,
    idempotency_key: newRequestKey('srt'),
});
const { problems, send } = usePortalForm(() => [!form.primary_pdf && 'Pilih berkas PDF suratnya.']);

const refused = ref('');
const pickLetter = (event: Event) => {
    const file = (event.target as HTMLInputElement).files?.[0] ?? null;
    form.clearErrors('primary_pdf');
    refused.value = '';
    if (file && file.type !== 'application/pdf') refused.value = 'Suratnya harus berupa PDF.';
    else if (file && file.size > MAX_UPLOAD_BYTES) refused.value = 'Berkas lebih besar dari 5 MB.';
    form.primary_pdf = refused.value ? null : file;
};
</script>

<template>
    <PortalServicePage title="Kirim surat dinas" :tabs="tabs" :closed="closed">
        <div class="pt-section">
            <form class="pt-wrap pt-steps" @submit.prevent="send(form, '/layanan/surat-dinas')">
                <section class="pt-step" aria-labelledby="h-surat">
                    <h2 id="h-surat">Surat</h2>
                    <div>
                        <PortalField id="surat-pdf" v-slot="{ field }" label="Berkas surat" help="PDF, paling besar 5 MB." :error="refused || form.errors.primary_pdf">
                            <input v-bind="field" type="file" accept="application/pdf" required @change="pickLetter">
                        </PortalField>
                        <div class="pt-pair">
                            <PortalField id="surat-nomor" v-slot="{ field }" label="Nomor surat" :error="form.errors.letter_number">
                                <input v-bind="field" v-model="form.letter_number" required maxlength="120" autocomplete="off">
                            </PortalField>
                            <PortalField id="surat-tanggal" v-slot="{ field }" label="Tanggal surat" :error="form.errors.letter_date">
                                <input v-bind="field" v-model="form.letter_date" type="date" required>
                            </PortalField>
                        </div>
                        <PortalField id="surat-perihal" v-slot="{ field }" label="Perihal" :error="form.errors.subject">
                            <input v-bind="field" v-model="form.subject" required maxlength="255">
                        </PortalField>
                        <PortalField id="surat-ringkas" v-slot="{ field }" label="Isi singkat" :error="form.errors.summary">
                            <textarea v-bind="field" v-model="form.summary" rows="3" required maxlength="3000"></textarea>
                        </PortalField>
                        <fieldset class="pt-choices">
                            <legend>Sifat surat</legend>
                            <label v-for="urgency in urgencies" :key="urgency.value"><input v-model="form.urgency" type="radio" name="sifat" :value="urgency.value">{{ urgency.label }}</label>
                        </fieldset>
                        <PortalFiles id="surat-lampiran" v-model="form.supporting_files" name="supporting_files" label="Lampiran (bila ada)" :errors="form.errors" />
                    </div>
                </section>

                <section class="pt-step" aria-labelledby="h-pengirim">
                    <h2 id="h-pengirim">Pengirim</h2>
                    <div>
                        <PortalField id="surat-instansi" v-slot="{ field }" label="Nama instansi" :error="form.errors.agency_name">
                            <input v-bind="field" v-model="form.agency_name" required maxlength="180" autocomplete="organization">
                        </PortalField>
                        <div class="pt-pair">
                            <PortalField id="surat-orang" v-slot="{ field }" label="Orang yang bisa dihubungi" :error="form.errors.contact_person">
                                <input v-bind="field" v-model="form.contact_person" required maxlength="150" autocomplete="name">
                            </PortalField>
                            <PortalField id="surat-jabatan" v-slot="{ field }" label="Jabatan" :error="form.errors.contact_position">
                                <input v-bind="field" v-model="form.contact_position" required maxlength="150" autocomplete="organization-title">
                            </PortalField>
                            <PortalField id="surat-telepon" v-slot="{ field }" label="Nomor telepon" :error="form.errors.contact_phone">
                                <input v-bind="field" v-model="form.contact_phone" type="tel" required maxlength="30" autocomplete="tel">
                            </PortalField>
                            <PortalField id="surat-email" v-slot="{ field }" label="Email (bila ada)" :error="form.errors.contact_email">
                                <input v-bind="field" v-model="form.contact_email" type="email" maxlength="150" autocomplete="email">
                            </PortalField>
                        </div>
                        <label class="pt-check"><input v-model="form.statement_accepted" type="checkbox" required>Surat ini resmi dan dikirim atas nama instansi.</label>
                        <PortalSubmit label="Kirim surat" :busy="form.processing" :problems="problems" />
                    </div>
                </section>
            </form>
        </div>
    </PortalServicePage>
</template>
