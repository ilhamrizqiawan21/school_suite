<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { computed, nextTick, onMounted, ref } from 'vue';
import PortalField from '@/components/PortalField.vue';
import PortalServicePage from '@/components/PortalServicePage.vue';
import PortalSignature from '@/components/PortalSignature.vue';
import PortalSubmit from '@/components/PortalSubmit.vue';
import { usePortalForm } from '@/composables/usePortalForm';
import { appUrl } from '@/lib/appUrl';

const props = defineProps<{
    tabs: Record<string, { href: string; current: boolean }>;
    closed?: string | null;
    legalizationCode: string;
    generatedDocument?: { document_id: number; document_number: string; template_type: string } | null;
}>();

const form = useForm({
    template_type: 'power_of_attorney',
    grantor_name: '',
    grantor_nik: '',
    grantor_phone: '',
    grantor_graduation_year: '' as number | '',
    proxy_name: '',
    proxy_nik: '',
    proxy_relation: '',
    proxy_phone: '',
    document_ref_number: '',
    purpose: '',
    legalization_code: props.legalizationCode,
    grantor_signature_data: '',
    proxy_signature_data: '',
});
const delegated = computed(() => form.template_type === 'power_of_attorney');
const { problems, send } = usePortalForm(() => [
    !form.grantor_signature_data && 'Tanda tangan Anda masih kosong.',
]);

const heading = ref<HTMLElement | null>(null);
onMounted(() => { if (props.generatedDocument) void nextTick(() => heading.value?.focus()); });
</script>

<template>
    <PortalServicePage title="Surat kuasa" :tabs="tabs" :closed="closed">
        <section v-if="generatedDocument" class="pt-section" aria-labelledby="h-jadi">
            <div class="pt-wrap">
                <h2 id="h-jadi" ref="heading" tabindex="-1">{{ generatedDocument.template_type === 'sptjm' ? 'Surat pernyataan sudah jadi' : 'Surat kuasa sudah jadi' }}</h2>
                <p>Unduh, cetak, lalu bawa bersama dokumen asli dan KTP saat ke tata usaha.</p>
                <dl class="pt-stub pt-stub-single"><div><dt>Nomor surat</dt><dd>{{ generatedDocument.document_number }}</dd></div></dl>
                <p class="pt-actions">
                    <a class="pt-button" :href="appUrl(`/layanan/legalisir/dokumen/${generatedDocument.document_id}`)">Unduh surat (PDF)</a>
                    <a class="pt-button pt-button-secondary" :href="appUrl('/layanan/surat-kuasa')">Buat surat lain</a>
                </p>
            </div>
        </section>

        <div v-else class="pt-section">
            <form class="pt-wrap pt-steps" @submit.prevent="send(form, '/layanan/surat-kuasa')">
                <section class="pt-step" aria-labelledby="h-jenis">
                    <h2 id="h-jenis">Surat</h2>
                    <div>
                        <fieldset class="pt-choices pt-choices-wide">
                            <legend>Surat apa yang dibuat?</legend>
                            <label><input v-model="form.template_type" type="radio" name="surat" value="power_of_attorney"><span>Surat kuasa<small>Orang lain mengurus atau mengambil dokumen Anda.</small></span></label>
                            <label><input v-model="form.template_type" type="radio" name="surat" value="sptjm"><span>Surat pernyataan tanggung jawab<small>Anda menjamin dokumen yang diajukan benar (SPTJM).</small></span></label>
                        </fieldset>
                        <PortalField id="kuasa-perlu" v-slot="{ field }" label="Untuk keperluan apa?" :error="form.errors.purpose">
                            <input v-bind="field" v-model="form.purpose" required maxlength="255">
                        </PortalField>
                        <div class="pt-pair">
                            <PortalField id="kuasa-dokumen" v-slot="{ field }" label="Nomor ijazah atau dokumen (bila ada)" :error="form.errors.document_ref_number">
                                <input v-bind="field" v-model="form.document_ref_number" maxlength="80" autocomplete="off">
                            </PortalField>
                            <PortalField id="kuasa-kode" v-slot="{ field }" label="Kode legalisir (bila ada)" :error="form.errors.legalization_code">
                                <input v-bind="field" v-model="form.legalization_code" maxlength="40" autocomplete="off" autocapitalize="characters" spellcheck="false">
                            </PortalField>
                        </div>
                    </div>
                </section>

                <section class="pt-step" aria-labelledby="h-pemberi">
                    <h2 id="h-pemberi">{{ delegated ? 'Yang memberi kuasa' : 'Yang menyatakan' }}</h2>
                    <div>
                        <PortalField id="kuasa-nama" v-slot="{ field }" label="Nama Anda" :error="form.errors.grantor_name">
                            <input v-bind="field" v-model="form.grantor_name" required maxlength="150" autocomplete="name">
                        </PortalField>
                        <div class="pt-pair">
                            <PortalField id="kuasa-nik" v-slot="{ field }" label="NIK" help="Hanya empat angka terakhir yang disimpan." :error="form.errors.grantor_nik">
                                <input v-bind="field" v-model="form.grantor_nik" required inputmode="numeric" maxlength="30" autocomplete="off">
                            </PortalField>
                            <PortalField id="kuasa-telepon" v-slot="{ field }" label="Nomor telepon" :error="form.errors.grantor_phone">
                                <input v-bind="field" v-model="form.grantor_phone" type="tel" required maxlength="30" autocomplete="tel">
                            </PortalField>
                        </div>
                        <PortalField id="kuasa-tahun" v-slot="{ field }" label="Tahun lulus (bila alumni)" :error="form.errors.grantor_graduation_year">
                            <input v-bind="field" v-model="form.grantor_graduation_year" type="number" inputmode="numeric" min="1980" max="2100">
                        </PortalField>
                        <PortalSignature v-model="form.grantor_signature_data" label="Tanda tangan Anda" :error="form.errors.grantor_signature_data" />
                    </div>
                </section>

                <section v-if="delegated" class="pt-step" aria-labelledby="h-penerima">
                    <h2 id="h-penerima">Yang diberi kuasa</h2>
                    <div>
                        <PortalField id="kuasa-wakil" v-slot="{ field }" label="Nama" :error="form.errors.proxy_name">
                            <input v-bind="field" v-model="form.proxy_name" required maxlength="150">
                        </PortalField>
                        <div class="pt-pair">
                            <PortalField id="kuasa-nik-wakil" v-slot="{ field }" label="NIK" :error="form.errors.proxy_nik">
                                <input v-bind="field" v-model="form.proxy_nik" required inputmode="numeric" maxlength="30" autocomplete="off">
                            </PortalField>
                            <PortalField id="kuasa-hubungan" v-slot="{ field }" label="Hubungan dengan Anda" :error="form.errors.proxy_relation">
                                <input v-bind="field" v-model="form.proxy_relation" required maxlength="60">
                            </PortalField>
                        </div>
                        <PortalField id="kuasa-telepon-wakil" v-slot="{ field }" label="Nomor telepon (bila ada)" :error="form.errors.proxy_phone">
                            <input v-bind="field" v-model="form.proxy_phone" type="tel" maxlength="30">
                        </PortalField>
                        <PortalSignature v-model="form.proxy_signature_data" label="Tanda tangan penerima (boleh menyusul di kertas)" :error="form.errors.proxy_signature_data" />
                    </div>
                </section>

                <section class="pt-step" aria-labelledby="h-buat">
                    <h2 id="h-buat">Buat surat</h2>
                    <div>
                        <p>Periksa lagi nama dan nomornya. Surat yang sudah jadi tidak bisa diubah.</p>
                        <PortalSubmit label="Buat surat" :busy="form.processing" :problems="problems" />
                    </div>
                </section>
            </form>
        </div>
    </PortalServicePage>
</template>
