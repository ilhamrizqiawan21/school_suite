<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { computed } from 'vue';
import PortalDocumentInputs from '@/components/PortalDocumentInputs.vue';
import PortalField from '@/components/PortalField.vue';
import PortalReceipt from '@/components/PortalReceipt.vue';
import PortalServicePage from '@/components/PortalServicePage.vue';
import PortalSubmit from '@/components/PortalSubmit.vue';
import { newRequestKey, usePortalForm } from '@/composables/usePortalForm';
import { appUrl } from '@/lib/appUrl';
import type { RequiredDocument } from '@/types/portal-ptsp';

const props = defineProps<{
    tabs: Record<string, { href: string; current: boolean }>;
    closed?: string | null;
    tracks: { id: number; period_id: number; name: string; period_name?: string | null; documents: RequiredDocument[] }[];
    issuedReceipt?: { id: number; registration_no: string; verification_secret: string } | null;
}>();

const form = useForm({
    track_id: (props.tracks.length === 1 ? props.tracks[0].id : '') as number | '',
    name: '',
    nisn: '',
    gender: '',
    birth_place: '',
    birth_date: '',
    previous_school: '',
    address: '',
    parent_name: '',
    parent_phone: '',
    documents: {} as Record<string, File>,
    idempotency_key: newRequestKey('spmb'),
});
const { problems, send } = usePortalForm();
const track = computed(() => props.tracks.find((option) => option.id === form.track_id));

// Hanya berkas untuk jalur terpilih yang dikirim; pilihan untuk jalur lain tidak ikut terbawa.
form.transform((data) => ({
    ...data,
    period_id: track.value?.period_id,
    documents: Object.fromEntries((track.value?.documents ?? []).filter(({ key }) => data.documents[key]).map(({ key }) => [key, data.documents[key]])),
}));
</script>

<template>
    <PortalServicePage title="Isi formulir" :tabs="tabs" :closed="issuedReceipt ? null : closed" map-view="760 440 390 260">
        <PortalReceipt
            v-if="issuedReceipt" title="Pendaftaran sudah terkirim" ticket-label="Nomor pendaftaran" :ticket="issuedReceipt.registration_no" :pin="issuedReceipt.verification_secret"
            track="/ppdb/status" track-label="Cek status" again="/ppdb/daftar" again-label="Daftarkan anak lain"
        >
            <p>Panitia akan memeriksa berkasnya. Pantau di halaman cek status, karena permintaan perbaikan dan hasil seleksi tampil di sana.</p>
            <template #actions><a class="pt-button pt-button-secondary" :href="appUrl(`/ppdb/bukti/${issuedReceipt.id}/pdf`)" target="_blank" rel="noopener">Unduh bukti (PDF)</a></template>
        </PortalReceipt>

        <div v-else-if="!tracks.length" class="pt-section">
            <div class="pt-wrap">
                <p class="pt-lead">Pendaftaran sedang tidak dibuka.</p>
                <p><a :href="appUrl('/ppdb')">Lihat jadwalnya</a>, atau <a :href="appUrl('/ppdb/status')">cek status</a> bila sudah mendaftar.</p>
            </div>
        </div>

        <div v-else class="pt-section">
            <form class="pt-wrap pt-steps" @submit.prevent="send(form, '/ppdb/daftar')">
                <section class="pt-step" aria-labelledby="h-jalur">
                    <h2 id="h-jalur">Jalur</h2>
                    <div>
                        <fieldset class="pt-choices pt-choices-wide">
                            <legend>Pilih jalur pendaftaran</legend>
                            <label v-for="option in tracks" :key="option.id">
                                <input v-model="form.track_id" type="radio" name="jalur" required :value="option.id">
                                <span>{{ option.name }}<small v-if="option.period_name">{{ option.period_name }}</small></span>
                            </label>
                        </fieldset>
                        <p v-if="form.errors.track_id" class="pt-error">{{ form.errors.track_id }}</p>
                    </div>
                </section>

                <template v-if="track">
                    <section class="pt-step" aria-labelledby="h-siswa">
                        <h2 id="h-siswa">Calon siswa</h2>
                        <div>
                            <PortalField id="spmb-nama" v-slot="{ field }" label="Nama lengkap" help="Sesuai akta kelahiran atau ijazah." :error="form.errors.name">
                                <input v-bind="field" v-model="form.name" required maxlength="150" autocomplete="off">
                            </PortalField>
                            <div class="pt-pair">
                                <PortalField id="spmb-kelamin" v-slot="{ field }" label="Jenis kelamin" :error="form.errors.gender">
                                    <select v-bind="field" v-model="form.gender" required>
                                        <option value="" disabled>Pilih</option>
                                        <option value="L">Laki-laki</option>
                                        <option value="P">Perempuan</option>
                                    </select>
                                </PortalField>
                                <PortalField id="spmb-nisn" v-slot="{ field }" label="NISN (bila ada)" :error="form.errors.nisn">
                                    <input v-bind="field" v-model="form.nisn" inputmode="numeric" maxlength="20" autocomplete="off">
                                </PortalField>
                                <PortalField id="spmb-tempat" v-slot="{ field }" label="Tempat lahir" :error="form.errors.birth_place">
                                    <input v-bind="field" v-model="form.birth_place" required maxlength="100" autocomplete="off">
                                </PortalField>
                                <PortalField id="spmb-lahir" v-slot="{ field }" label="Tanggal lahir" :error="form.errors.birth_date">
                                    <input v-bind="field" v-model="form.birth_date" type="date" required>
                                </PortalField>
                            </div>
                            <PortalField id="spmb-asal" v-slot="{ field }" label="Sekolah asal (bila ada)" :error="form.errors.previous_school">
                                <input v-bind="field" v-model="form.previous_school" maxlength="180" autocomplete="off">
                            </PortalField>
                            <PortalField id="spmb-alamat" v-slot="{ field }" label="Alamat tempat tinggal" :error="form.errors.address">
                                <textarea v-bind="field" v-model="form.address" rows="3" required maxlength="1000"></textarea>
                            </PortalField>
                        </div>
                    </section>

                    <section class="pt-step" aria-labelledby="h-wali">
                        <h2 id="h-wali">Orang tua atau wali</h2>
                        <div class="pt-pair">
                            <PortalField id="spmb-wali" v-slot="{ field }" label="Nama" :error="form.errors.parent_name">
                                <input v-bind="field" v-model="form.parent_name" required maxlength="150" autocomplete="name">
                            </PortalField>
                            <PortalField id="spmb-telepon" v-slot="{ field }" label="Nomor WhatsApp" :error="form.errors.parent_phone">
                                <input v-bind="field" v-model="form.parent_phone" type="tel" required maxlength="30" autocomplete="tel">
                            </PortalField>
                        </div>
                    </section>

                    <section class="pt-step" aria-labelledby="h-berkas">
                        <h2 id="h-berkas">{{ track.documents.length ? 'Berkas' : 'Kirim' }}</h2>
                        <div>
                            <template v-if="track.documents.length">
                                <p class="pt-gap">PDF atau foto yang tulisannya terbaca, masing-masing paling besar 5 MB.</p>
                                <PortalDocumentInputs v-model="form.documents" name="documents" :documents="track.documents" :stored="{}" :errors="form.errors" />
                            </template>
                            <PortalSubmit label="Kirim pendaftaran" :busy="form.processing" :problems="problems" />
                        </div>
                    </section>
                </template>
            </form>
        </div>
    </PortalServicePage>
</template>
