<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import PortalField from '@/components/PortalField.vue';
import PortalFiles from '@/components/PortalFiles.vue';
import PortalReceipt from '@/components/PortalReceipt.vue';
import PortalServicePage from '@/components/PortalServicePage.vue';
import PortalSignature from '@/components/PortalSignature.vue';
import PortalSubmit from '@/components/PortalSubmit.vue';
import { newRequestKey, usePortalForm } from '@/composables/usePortalForm';
import { appUrl } from '@/lib/appUrl';

defineProps<{
    tabs: Record<string, { href: string; current: boolean }>;
    closed?: string | null;
    statusLabels: Record<string, string>;
    myRequests: { id: number; legalization_code: string; document_type: string; copy_count: number; status: string; legalization_document_id?: number | null; revision_note?: string | null; rejection_reason?: string | null }[];
    issuedReceipt?: { legalization_code: string; ticket_code?: string | null; verification_secret: string } | null;
}>();

const documents: Record<string, string> = { ijazah: 'Ijazah', skl: 'Surat keterangan lulus', transkrip: 'Transkrip nilai', rapor: 'Rapor' };
const form = useForm({
    document_type: 'ijazah',
    certificate_number: '',
    copy_count: '' as number | '',
    purpose: '',
    attachments: [] as File[],
    applicant_name: '',
    graduation_year: '' as number | '',
    applicant_nisn: '',
    phone: '',
    email: '',
    delivery_method: 'pickup_direct',
    proxy_name: '',
    proxy_relation: '',
    proxy_phone: '',
    signature_data: '',
    idempotency_key: newRequestKey('leg'),
});
const { problems, send } = usePortalForm(() => [!form.signature_data && 'Tanda tangan masih kosong.']);
</script>

<template>
    <PortalServicePage title="Legalisir ijazah" :tabs="tabs" :closed="closed">
        <PortalReceipt v-if="issuedReceipt" title="Permohonan sudah terkirim" :ticket="issuedReceipt.ticket_code" :pin="issuedReceipt.verification_secret" again="/layanan/legalisir" again-label="Ajukan legalisir lain">
            <p>Tata usaha akan memeriksanya. Bawa dokumen aslinya saat mengambil hasil legalisir.</p>
            <p>Kode legalisir: <b>{{ issuedReceipt.legalization_code }}</b>. Kode ini diminta bila Anda membuat surat kuasa.</p>
            <template #actions><a class="pt-button pt-button-secondary" :href="appUrl(`/layanan/surat-kuasa?kode=${encodeURIComponent(issuedReceipt.legalization_code)}`)">Buat surat kuasa</a></template>
        </PortalReceipt>

        <div v-else class="pt-section">
            <form class="pt-wrap pt-steps" @submit.prevent="send(form, '/layanan/legalisir')">
                <section class="pt-step" aria-labelledby="h-dokumen">
                    <h2 id="h-dokumen">Dokumen</h2>
                    <div>
                        <fieldset class="pt-choices">
                            <legend>Yang dilegalisir</legend>
                            <label v-for="(label, value) in documents" :key="value"><input v-model="form.document_type" type="radio" name="dokumen" :value="value">{{ label }}</label>
                        </fieldset>
                        <div class="pt-pair">
                            <PortalField id="leg-nomor" v-slot="{ field }" label="Nomor dokumen" :error="form.errors.certificate_number">
                                <input v-bind="field" v-model="form.certificate_number" required maxlength="80" autocomplete="off">
                            </PortalField>
                            <PortalField id="leg-lembar" v-slot="{ field }" label="Berapa lembar? (1 sampai 20)" :error="form.errors.copy_count">
                                <input v-bind="field" v-model="form.copy_count" type="number" inputmode="numeric" min="1" max="20" required>
                            </PortalField>
                        </div>
                        <PortalField id="leg-perlu" v-slot="{ field }" label="Untuk keperluan apa?" :error="form.errors.purpose">
                            <input v-bind="field" v-model="form.purpose" required maxlength="255">
                        </PortalField>
                        <PortalFiles id="leg-berkas" v-model="form.attachments" name="attachments" label="Pindaian atau foto dokumen (bila ada)" :errors="form.errors" />
                    </div>
                </section>

                <section class="pt-step" aria-labelledby="h-pemilik">
                    <h2 id="h-pemilik">Pemilik dokumen</h2>
                    <div>
                        <PortalField id="leg-nama" v-slot="{ field }" label="Nama sesuai dokumen" :error="form.errors.applicant_name">
                            <input v-bind="field" v-model="form.applicant_name" required maxlength="150" autocomplete="name">
                        </PortalField>
                        <div class="pt-pair">
                            <PortalField id="leg-tahun" v-slot="{ field }" label="Tahun lulus" :error="form.errors.graduation_year">
                                <input v-bind="field" v-model="form.graduation_year" type="number" inputmode="numeric" min="1980" max="2100" required>
                            </PortalField>
                            <PortalField id="leg-nisn" v-slot="{ field }" label="NISN (bila ingat)" :error="form.errors.applicant_nisn">
                                <input v-bind="field" v-model="form.applicant_nisn" inputmode="numeric" maxlength="30" autocomplete="off">
                            </PortalField>
                            <PortalField id="leg-telepon" v-slot="{ field }" label="Nomor WhatsApp" :error="form.errors.phone">
                                <input v-bind="field" v-model="form.phone" type="tel" required maxlength="30" autocomplete="tel">
                            </PortalField>
                            <PortalField id="leg-email" v-slot="{ field }" label="Email (bila ada)" :error="form.errors.email">
                                <input v-bind="field" v-model="form.email" type="email" maxlength="150" autocomplete="email">
                            </PortalField>
                        </div>
                    </div>
                </section>

                <section class="pt-step" aria-labelledby="h-ambil">
                    <h2 id="h-ambil">Pengambilan</h2>
                    <div>
                        <fieldset class="pt-choices">
                            <legend>Siapa yang mengambil?</legend>
                            <label><input v-model="form.delivery_method" type="radio" name="ambil" value="pickup_direct">Saya sendiri</label>
                            <label><input v-model="form.delivery_method" type="radio" name="ambil" value="pickup_proxy">Orang lain</label>
                        </fieldset>
                        <template v-if="form.delivery_method === 'pickup_proxy'">
                            <PortalField id="leg-wakil" v-slot="{ field }" label="Nama yang mengambil" :error="form.errors.proxy_name">
                                <input v-bind="field" v-model="form.proxy_name" required maxlength="150">
                            </PortalField>
                            <div class="pt-pair">
                                <PortalField id="leg-hubungan" v-slot="{ field }" label="Hubungan dengan Anda" :error="form.errors.proxy_relation">
                                    <input v-bind="field" v-model="form.proxy_relation" maxlength="60">
                                </PortalField>
                                <PortalField id="leg-telepon-wakil" v-slot="{ field }" label="Nomor teleponnya" :error="form.errors.proxy_phone">
                                    <input v-bind="field" v-model="form.proxy_phone" type="tel" maxlength="30">
                                </PortalField>
                            </div>
                            <p class="pt-help">Pengambil perlu membawa surat kuasa. Suratnya bisa dibuat setelah permohonan ini terkirim.</p>
                        </template>
                        <PortalSignature v-model="form.signature_data" label="Tanda tangan pemohon" :error="form.errors.signature_data" />
                        <PortalSubmit label="Kirim permohonan" :busy="form.processing" :problems="problems" />
                    </div>
                </section>
            </form>
        </div>

        <template #after>
            <section v-if="myRequests.length" class="pt-section pt-tint" aria-labelledby="h-riwayat">
                <div class="pt-wrap">
                    <h2 id="h-riwayat">Permohonan Anda</h2>
                    <ul class="pt-history">
                        <li v-for="row in myRequests" :key="row.id">
                            <div>
                                <b>{{ statusLabels[row.status] ?? 'Diproses' }}</b>
                                <span>{{ documents[row.document_type] ?? row.document_type }}, {{ row.copy_count }} lembar. Kode {{ row.legalization_code }}</span>
                                <span v-if="row.revision_note || row.rejection_reason">Catatan tata usaha: {{ row.revision_note || row.rejection_reason }}</span>
                            </div>
                            <p v-if="row.legalization_document_id" class="pt-actions"><a class="pt-button pt-button-secondary pt-button-small" :href="appUrl(`/layanan/legalisir/dokumen/${row.legalization_document_id}`)">Unduh pengesahan</a></p>
                        </li>
                    </ul>
                </div>
            </section>
        </template>
    </PortalServicePage>
</template>
