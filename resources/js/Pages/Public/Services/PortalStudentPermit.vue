<script setup lang="ts">
import { computed, nextTick, onMounted, ref, watch } from 'vue';
import Head from '@/components/PublicHead.vue';
import PortalPermitHistory from '@/components/PortalPermitHistory.vue';
import PortalPlaceHead from '@/components/PortalPlaceHead.vue';
import { useStudentPermit, type PermitRow, type StudentOption } from '@/composables/useStudentPermit';
import { appUrl } from '@/lib/appUrl';
import { formatDate } from '@/lib/format';

const props = defineProps<{
    tabs: Record<string, { href: string; current: boolean }>;
    closed?: string | null;
    students: StudentOption[];
    myPermits: PermitRow[];
    today: string;
    localHour: string;
    issuedReceipt?: { id: number; ticket_code?: string | null; verification_secret: string } | null;
}>();

const permitKinds = [
    { value: 'sick', type: 'sick', label: 'Sakit' },
    { value: 'medical', type: 'sick', label: 'Periksa ke dokter' },
    { value: 'personal', type: 'personal', label: 'Urusan keluarga' },
    { value: 'bereavement', type: 'personal', label: 'Duka cita' },
    { value: 'event', type: 'event', label: 'Lomba atau tugas sekolah' },
    { value: 'religious', type: 'event', label: 'Kegiatan keagamaan' },
    { value: 'special', type: 'other', label: 'Tes atau urusan resmi' },
    { value: 'other', type: 'other', label: 'Lainnya' },
];

const receiptHeading = ref<HTMLElement | null>(null);
const focusReceipt = () => { if (props.issuedReceipt) void nextTick(() => receiptHeading.value?.focus()); };
onMounted(focusReceipt);
watch(() => props.issuedReceipt, focusReceipt);

const failure = ref('');
const permit = useStudentPermit(props, permitKinds, () => window.scrollTo({ top: 0 }), (message) => { failure.value = message; });
const {
    studentNisn, studentName, studentLookupMessage, selectedStudent, recordedPermits, lookupBusy, selectStudent,
    homeroomContact, tokenVerified, tokenMessage, tokenBusy, verifyToken,
    permitKind, otherKind, form, durationDays, requiresToken, requiresEvidence, datesConflict,
    attachmentPreview, attachmentInput, clearAttachment, pickAttachment,
    signatureCanvas, startSignature, moveSignature, finishSignature, clearSignature, submitPermit,
} = permit;

const period = (start: string, end: string) => (start === end ? formatDate(start) : `${formatDate(start)} sampai ${formatDate(end)}`);

/** Alasan formulir belum bisa dikirim, di luar isian kosong yang sudah ditandai peramban. */
const blockers = computed(() => [
    datesConflict.value && 'Tanggal yang dipilih sudah punya izin. Ganti tanggalnya.',
    durationDays.value < 1 && 'Tanggal selesai lebih awal daripada tanggal mulai.',
    requiresToken.value && !tokenVerified.value && 'Kode dari wali kelas belum diperiksa.',
    requiresEvidence.value && !form.attachment && 'Izin sakit tiga hari atau lebih perlu surat dokter.',
    !form.signature_data && 'Tanda tangan masih kosong.',
].filter((reason): reason is string => Boolean(reason)));
const showBlockers = ref(false);
const send = () => {
    failure.value = '';
    showBlockers.value = blockers.value.length > 0;
    if (!showBlockers.value) submitPermit();
};
</script>

<template>
    <Head title="Izin siswa" />
    <main class="pt">
        <PortalPlaceHead title="Izin siswa" :tabs="tabs" map-view="655 350 360 240" />

        <section v-if="issuedReceipt" class="pt-section" aria-labelledby="h-terkirim">
            <div class="pt-wrap">
                <h2 id="h-terkirim" ref="receiptHeading" tabindex="-1">Izin sudah terkirim</h2>
                <p>Wali kelas akan memeriksanya. Simpan nomor dan PIN ini untuk melihat keputusannya.</p>
                <dl class="pt-stub">
                    <div><dt>Nomor pengajuan</dt><dd>{{ issuedReceipt.ticket_code }}</dd></div>
                    <div><dt>PIN</dt><dd>{{ issuedReceipt.verification_secret }}</dd></div>
                </dl>
                <p class="pt-actions">
                    <a class="pt-button" :href="appUrl(`/layanan/izin-siswa/${issuedReceipt.id}/pdf`)" target="_blank" rel="noopener">Unduh bukti (PDF)</a>
                    <a class="pt-button pt-button-secondary" :href="appUrl('/layanan/izin-siswa')">Ajukan izin lain</a>
                </p>
            </div>
        </section>

        <div v-else-if="closed" class="pt-section"><div class="pt-wrap"><p class="pt-lead">Layanan ini sedang ditutup.</p><p>{{ closed }}</p></div></div>

        <div v-else class="pt-section">
            <div class="pt-wrap pt-steps">
                <form class="pt-step" @submit.prevent="selectStudent">
                    <h2>Siswa</h2>
                    <div>
                        <p v-if="studentLookupMessage || form.errors.student_nisn" id="masalah-siswa" class="pt-problem" role="alert">{{ studentLookupMessage || form.errors.student_nisn }}</p>
                        <div class="pt-pair">
                            <div class="pt-field">
                                <label for="izin-nisn">NISN</label>
                                <input id="izin-nisn" v-model="studentNisn" required inputmode="numeric" maxlength="30" autocomplete="off" :aria-describedby="studentLookupMessage ? 'masalah-siswa' : undefined">
                            </div>
                            <div class="pt-field">
                                <label for="izin-nama">Nama siswa</label>
                                <input id="izin-nama" v-model="studentName" required minlength="3" maxlength="120" autocomplete="off" :aria-describedby="studentLookupMessage ? 'masalah-siswa' : undefined">
                            </div>
                        </div>
                        <p v-if="!selectedStudent" class="pt-help pt-field">NISN tertulis di rapor. Bila tidak ketemu, tanyakan kepada wali kelas.</p>
                        <button v-if="!selectedStudent" class="pt-button" type="submit" :disabled="lookupBusy">{{ lookupBusy ? 'Memeriksa…' : 'Cek siswa' }}</button>
                        <div role="status">
                            <template v-if="selectedStudent">
                                <p class="pt-lead">{{ selectedStudent.name }}<template v-if="selectedStudent.class_group_name">, kelas {{ selectedStudent.class_group_name }}</template></p>
                                <template v-if="recordedPermits.length">
                                    <h3>Izin yang sudah tercatat</h3>
                                    <ul class="pt-files">
                                        <li v-for="row in recordedPermits" :key="`${row.ticket_code}-${row.start_date}`">
                                            <b>{{ row.status_label }}</b><span>{{ row.type_label }}, {{ period(row.start_date, row.end_date) }}</span>
                                        </li>
                                    </ul>
                                </template>
                            </template>
                        </div>
                    </div>
                </form>

                <form v-if="selectedStudent" class="pt-steps" @submit.prevent="send">
                    <section class="pt-step" aria-labelledby="h-izin">
                        <h2 id="h-izin">Izin</h2>
                        <div>
                            <fieldset class="pt-choices">
                                <legend>Alasan tidak masuk</legend>
                                <label v-for="kind in permitKinds" :key="kind.value"><input v-model="permitKind" type="radio" name="jenis" :value="kind.value">{{ kind.label }}</label>
                            </fieldset>
                            <div v-if="permitKind === 'other'" class="pt-field">
                                <label for="izin-lain">Izin untuk apa?</label>
                                <input id="izin-lain" v-model="otherKind" required maxlength="200">
                                <p v-if="form.errors.title" class="pt-error">{{ form.errors.title }}</p>
                            </div>
                            <div class="pt-pair">
                                <div class="pt-field">
                                    <label for="izin-mulai">Mulai tanggal</label>
                                    <input id="izin-mulai" v-model="form.start_date" type="date" required>
                                    <p v-if="form.errors.start_date" class="pt-error">{{ form.errors.start_date }}</p>
                                </div>
                                <div class="pt-field">
                                    <label for="izin-selesai">Sampai tanggal</label>
                                    <input id="izin-selesai" v-model="form.end_date" type="date" required :min="form.start_date">
                                    <p v-if="form.errors.end_date" class="pt-error">{{ form.errors.end_date }}</p>
                                </div>
                            </div>
                            <p v-if="datesConflict" class="pt-problem" role="alert">Tanggal ini sudah punya izin. Untuk mengubahnya, hubungi wali kelas.</p>
                            <div class="pt-field">
                                <label for="izin-alasan">Keterangan untuk wali kelas</label>
                                <textarea id="izin-alasan" v-model="form.reason" rows="3" required maxlength="3000"></textarea>
                                <p v-if="form.errors.reason" class="pt-error">{{ form.errors.reason }}</p>
                            </div>
                            <div v-if="requiresToken" class="pt-token">
                                <h3>Perlu kode dari wali kelas</h3>
                                <p>Antara pukul 08.00 dan 22.00, izin untuk hari ini hanya bisa dikirim dengan kode sekali pakai. Minta kepada {{ homeroomContact?.name ?? 'wali kelas' }} atau guru piket.</p>
                                <p v-if="homeroomContact?.whatsapp_url"><a :href="homeroomContact.whatsapp_url" target="_blank" rel="noopener">Minta lewat WhatsApp</a></p>
                                <div class="pt-field">
                                    <label for="izin-kode">Kode</label>
                                    <div class="pt-with-button">
                                        <input id="izin-kode" v-model="form.one_time_token" maxlength="60" autocomplete="off" spellcheck="false" aria-describedby="hasil-kode">
                                        <button class="pt-button pt-button-secondary" type="button" :disabled="tokenBusy || !form.one_time_token" @click="verifyToken">Periksa kode</button>
                                    </div>
                                    <p id="hasil-kode" role="status" :class="{ 'pt-error': !tokenVerified }">{{ tokenVerified ? 'Kode cocok.' : tokenMessage || form.errors.one_time_token }}</p>
                                </div>
                            </div>
                        </div>
                    </section>

                    <section class="pt-step" aria-labelledby="h-pemohon">
                        <h2 id="h-pemohon">Orang tua atau wali</h2>
                        <div>
                            <div class="pt-field">
                                <label for="izin-pemohon">Nama Anda</label>
                                <input id="izin-pemohon" v-model="form.contact_name" required maxlength="150" autocomplete="name">
                                <p v-if="form.errors.contact_name" class="pt-error">{{ form.errors.contact_name }}</p>
                            </div>
                            <div class="pt-pair">
                                <div class="pt-field">
                                    <label for="izin-hubungan">Hubungan dengan siswa</label>
                                    <select id="izin-hubungan" v-model="form.contact_relationship" required>
                                        <option value="father">Ayah</option>
                                        <option value="mother">Ibu</option>
                                        <option value="guardian">Wali</option>
                                        <option value="family">Keluarga dekat</option>
                                    </select>
                                </div>
                                <div class="pt-field">
                                    <label for="izin-wa">Nomor WhatsApp</label>
                                    <input id="izin-wa" v-model="form.contact_phone" type="tel" required maxlength="30" autocomplete="tel">
                                    <p v-if="form.errors.contact_phone" class="pt-error">{{ form.errors.contact_phone }}</p>
                                </div>
                            </div>
                        </div>
                    </section>

                    <section class="pt-step" aria-labelledby="h-bukti">
                        <h2 id="h-bukti">Bukti</h2>
                        <div>
                            <div class="pt-field">
                                <label for="izin-bukti">Surat dokter atau surat keterangan{{ requiresEvidence ? '' : ' (bila ada)' }}</label>
                                <p id="aturan-bukti" class="pt-help">Foto JPG atau PNG, atau PDF, paling besar 5 MB. Wajib untuk sakit tiga hari atau lebih.</p>
                                <input id="izin-bukti" ref="attachmentInput" type="file" accept="image/jpeg,image/png,application/pdf" aria-describedby="aturan-bukti" @change="pickAttachment">
                                <p v-if="form.errors.attachment" class="pt-error" role="alert">{{ form.errors.attachment }}</p>
                            </div>
                            <img v-if="attachmentPreview" class="pt-preview" :src="attachmentPreview" alt="Pratinjau bukti izin">
                            <button v-if="form.attachment" class="pt-button pt-button-secondary pt-button-small" type="button" @click="clearAttachment">Hapus bukti</button>
                        </div>
                    </section>

                    <section class="pt-step" aria-labelledby="h-ttd">
                        <h2 id="h-ttd">Tanda tangan</h2>
                        <div>
                            <p>Tulis tanda tangan di dalam kotak dengan jari atau tetikus.</p>
                            <canvas
                                ref="signatureCanvas" class="pt-signature" width="600" height="180" role="img"
                                aria-label="Kotak tanda tangan orang tua atau wali"
                                @pointerdown.prevent="startSignature" @pointermove="moveSignature" @pointerup="finishSignature" @pointercancel="finishSignature"
                            ></canvas>
                            <p v-if="form.errors.signature_data" class="pt-error" role="alert">{{ form.errors.signature_data }}</p>
                            <button v-if="form.signature_data" class="pt-button pt-button-secondary pt-button-small" type="button" @click="clearSignature">Ulangi tanda tangan</button>
                            <div v-if="showBlockers && blockers.length" class="pt-problem" role="alert">
                                <p>Izin belum bisa dikirim.</p>
                                <ul><li v-for="reason in blockers" :key="reason">{{ reason }}</li></ul>
                            </div>
                            <p v-else-if="failure" class="pt-problem" role="alert">{{ failure }}</p>
                            <p class="pt-actions"><button class="pt-button" type="submit" :disabled="form.processing">{{ form.processing ? 'Mengirim…' : 'Kirim izin' }}</button></p>
                        </div>
                    </section>
                </form>
            </div>
        </div>

        <PortalPermitHistory v-if="myPermits.length" :failure="failure" :permits="myPermits" :permit="permit" :period="period" />
    </main>
</template>
