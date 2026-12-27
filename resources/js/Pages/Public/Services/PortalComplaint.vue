<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import PortalField from '@/components/PortalField.vue';
import PortalFiles from '@/components/PortalFiles.vue';
import PortalReceipt from '@/components/PortalReceipt.vue';
import PortalServicePage from '@/components/PortalServicePage.vue';
import PortalSubmit from '@/components/PortalSubmit.vue';
import { newRequestKey, usePortalForm } from '@/composables/usePortalForm';
import { appUrl } from '@/lib/appUrl';

defineProps<{
    tabs: Record<string, { href: string; current: boolean }>;
    closed?: string | null;
    categories: { value: string; label: string }[];
    issuedReceipt?: { ticket_code?: string | null; verification_secret: string; is_anonymous: boolean } | null;
}>();

const form = useForm({
    is_anonymous: null as '1' | '0' | null,
    reporter_name: '',
    reporter_contact: '',
    reporter_role: '',
    category: '',
    title: '',
    description: '',
    incident_date: '',
    location: '',
    evidence_files: [] as File[],
    idempotency_key: newRequestKey('adu'),
});
// Identitas yang sempat diketik tidak ikut terkirim bila pelapor memilih tanpa nama.
form.transform((data) => (data.is_anonymous === '1' ? { ...data, reporter_name: '', reporter_contact: '', reporter_role: '' } : data));
const { problems, send } = usePortalForm();
</script>

<template>
    <PortalServicePage title="Lapor atau mengadu" :tabs="tabs" :closed="closed">
        <PortalReceipt v-if="issuedReceipt" title="Laporan sudah terkirim" :ticket="issuedReceipt.ticket_code" :pin="issuedReceipt.verification_secret" again="/layanan/lapor" again-label="Buat laporan lain">
            <p>Petugas sekolah akan membacanya. Jawaban dan perkembangannya bisa dilihat lewat Lacak berkas.</p>
            <p v-if="issuedReceipt.is_anonymous">Karena Anda melapor tanpa nama, sekolah tidak bisa menghubungi Anda. Nomor dan PIN ini satu-satunya cara melihat perkembangannya.</p>
        </PortalReceipt>

        <div v-else class="pt-section">
            <form class="pt-wrap pt-steps" @submit.prevent="send(form, '/layanan/lapor')">
                <section class="pt-step" aria-labelledby="h-pelapor">
                    <h2 id="h-pelapor">Pelapor</h2>
                    <div>
                        <p class="pt-urgent">Ada yang sedang dalam bahaya? Jangan menunggu laporan ini dibaca. <a :href="appUrl('/kontak')">Hubungi sekolah sekarang</a>.</p>
                        <fieldset class="pt-choices pt-choices-wide">
                            <legend>Pakai nama Anda?</legend>
                            <label><input v-model="form.is_anonymous" type="radio" name="nama" value="0" required><span>Ya, tulis nama saya<small>Sekolah bisa menghubungi Anda untuk bertanya.</small></span></label>
                            <label><input v-model="form.is_anonymous" type="radio" name="nama" value="1"><span>Tidak, tanpa nama<small>Nama, kontak, dan akun Anda tidak dicatat di laporan.</small></span></label>
                        </fieldset>
                        <template v-if="form.is_anonymous === '0'">
                            <PortalField id="lapor-nama" v-slot="{ field }" label="Nama Anda" :error="form.errors.reporter_name">
                                <input v-bind="field" v-model="form.reporter_name" required maxlength="150" autocomplete="name">
                            </PortalField>
                            <div class="pt-pair">
                                <PortalField id="lapor-kontak" v-slot="{ field }" label="Nomor WhatsApp atau email" :error="form.errors.reporter_contact">
                                    <input v-bind="field" v-model="form.reporter_contact" maxlength="100">
                                </PortalField>
                                <PortalField id="lapor-peran" v-slot="{ field }" label="Anda siapa?" :error="form.errors.reporter_role">
                                    <select v-bind="field" v-model="form.reporter_role" required>
                                        <option value="" disabled>Pilih</option>
                                        <option value="siswa">Siswa</option>
                                        <option value="orang_tua">Orang tua atau wali</option>
                                        <option value="guru_staf">Guru atau staf</option>
                                        <option value="masyarakat">Warga atau tamu</option>
                                    </select>
                                </PortalField>
                            </div>
                        </template>
                    </div>
                </section>

                <section class="pt-step" aria-labelledby="h-kejadian">
                    <h2 id="h-kejadian">Kejadian</h2>
                    <div>
                        <fieldset class="pt-choices">
                            <legend>Tentang apa?</legend>
                            <label v-for="category in categories" :key="category.value"><input v-model="form.category" type="radio" name="jenis" :value="category.value" required>{{ category.label }}</label>
                        </fieldset>
                        <PortalField id="lapor-judul" v-slot="{ field }" label="Inti laporan dalam satu kalimat" :error="form.errors.title">
                            <input v-bind="field" v-model="form.title" required maxlength="200">
                        </PortalField>
                        <PortalField id="lapor-cerita" v-slot="{ field }" label="Ceritakan yang terjadi" :error="form.errors.description" :help="form.is_anonymous === '1' ? 'Jangan menulis hal yang membuat Anda mudah dikenali.' : undefined">
                            <textarea v-bind="field" v-model="form.description" rows="7" required maxlength="5000"></textarea>
                        </PortalField>
                        <div class="pt-pair">
                            <PortalField id="lapor-tanggal" v-slot="{ field }" label="Tanggal kejadian (bila ingat)" :error="form.errors.incident_date">
                                <input v-bind="field" v-model="form.incident_date" type="date">
                            </PortalField>
                            <PortalField id="lapor-tempat" v-slot="{ field }" label="Tempat kejadian" :error="form.errors.location">
                                <input v-bind="field" v-model="form.location" maxlength="180">
                            </PortalField>
                        </div>
                    </div>
                </section>

                <section class="pt-step" aria-labelledby="h-bukti">
                    <h2 id="h-bukti">Bukti</h2>
                    <div>
                        <PortalFiles id="lapor-bukti" v-model="form.evidence_files" name="evidence_files" label="Foto, tangkapan layar, atau dokumen (bila ada)" :errors="form.errors" />
                        <PortalSubmit label="Kirim laporan" :busy="form.processing" :problems="problems" />
                        <p class="pt-help">Rekap aduan yang masuk ada di <a :href="appUrl('/lapor/transparansi')">Penanganan aduan</a>.</p>
                    </div>
                </section>
            </form>
        </div>
    </PortalServicePage>
</template>
