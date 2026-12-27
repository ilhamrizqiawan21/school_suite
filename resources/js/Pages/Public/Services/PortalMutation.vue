<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
import PortalField from '@/components/PortalField.vue';
import PortalFiles from '@/components/PortalFiles.vue';
import PortalReceipt from '@/components/PortalReceipt.vue';
import PortalServicePage from '@/components/PortalServicePage.vue';
import PortalSubmit from '@/components/PortalSubmit.vue';
import { newRequestKey, usePortalForm } from '@/composables/usePortalForm';
import { appUrl } from '@/lib/appUrl';

interface MutationRow {
    id: number;
    direction: string;
    student_name: string;
    origin_school?: string | null;
    destination_school?: string | null;
    reason: string;
    status: string;
    revision_note?: string | null;
    decision_note?: string | null;
    has_official_letter: boolean;
}

const props = defineProps<{
    tabs: Record<string, { href: string; current: boolean }>;
    closed?: string | null;
    statusLabels: Record<string, string>;
    periodAvailable: boolean;
    students: { student_id: number; name: string; class_group_name?: string | null }[];
    classes: { id: number; name: string }[];
    myMutations: MutationRow[];
    issuedReceipt?: { ticket_code?: string | null; verification_secret: string } | null;
}>();

const form = useForm({
    direction: (props.students.length ? 'outgoing' : 'incoming') as 'incoming' | 'outgoing',
    student_id: (props.students.length === 1 ? props.students[0].student_id : '') as number | '',
    destination_school: '',
    student_name: '',
    nisn: '',
    gender: '',
    birth_date: '',
    origin_school: '',
    target_class_group_id: '' as number | '',
    reason: '',
    applicant_name: '',
    applicant_phone: '',
    attachments: [] as File[],
    idempotency_key: newRequestKey('mts'),
});
const { problems, send } = usePortalForm();

const revising = ref<number | null>(null);
const revision = useForm({ reason: '', school_name: '', attachments: [] as File[] });
const { problems: revisionProblems, send: sendRevision } = usePortalForm();
const openRevision = (row: MutationRow) => {
    revising.value = row.id;
    revision.clearErrors();
    revision.reason = row.reason;
    revision.school_name = row.origin_school || row.destination_school || '';
    revision.attachments = [];
};
</script>

<template>
    <PortalServicePage title="Pindah sekolah" :tabs="tabs" :closed="closed">
        <PortalReceipt v-if="issuedReceipt" title="Permohonan sudah terkirim" :ticket="issuedReceipt.ticket_code" :pin="issuedReceipt.verification_secret" again="/layanan/mutasi" again-label="Ajukan yang lain">
            <p>Tata usaha akan memeriksanya dan menghubungi Anda bila ada yang kurang.</p>
        </PortalReceipt>

        <div v-else-if="!periodAvailable" class="pt-section">
            <div class="pt-wrap">
                <p class="pt-lead">Pengajuan pindah sekolah belum dibuka.</p>
                <p>Sekolah belum mengaktifkan semester berjalan. <a :href="appUrl('/kontak')">Hubungi tata usaha</a> bila perlu pindah sekarang.</p>
            </div>
        </div>

        <div v-else class="pt-section">
            <form class="pt-wrap pt-steps" @submit.prevent="send(form, '/layanan/mutasi')">
                <section class="pt-step" aria-labelledby="h-arah">
                    <h2 id="h-arah">Siswa</h2>
                    <div>
                        <fieldset class="pt-choices">
                            <legend>Pindah ke mana?</legend>
                            <label><input v-model="form.direction" type="radio" name="arah" value="incoming">Masuk ke sekolah ini</label>
                            <label><input v-model="form.direction" type="radio" name="arah" value="outgoing">Keluar ke sekolah lain</label>
                        </fieldset>

                        <template v-if="form.direction === 'incoming'">
                            <PortalField id="pindah-nama" v-slot="{ field }" label="Nama siswa" :error="form.errors.student_name">
                                <input v-bind="field" v-model="form.student_name" required maxlength="150" autocomplete="off">
                            </PortalField>
                            <div class="pt-pair">
                                <PortalField id="pindah-nisn" v-slot="{ field }" label="NISN" :error="form.errors.nisn">
                                    <input v-bind="field" v-model="form.nisn" required inputmode="numeric" maxlength="30" autocomplete="off">
                                </PortalField>
                                <PortalField id="pindah-lahir" v-slot="{ field }" label="Tanggal lahir" :error="form.errors.birth_date">
                                    <input v-bind="field" v-model="form.birth_date" type="date" required>
                                </PortalField>
                                <PortalField id="pindah-kelamin" v-slot="{ field }" label="Jenis kelamin" :error="form.errors.gender">
                                    <select v-bind="field" v-model="form.gender" required>
                                        <option value="" disabled>Pilih</option>
                                        <option value="L">Laki-laki</option>
                                        <option value="P">Perempuan</option>
                                    </select>
                                </PortalField>
                                <PortalField v-if="classes.length" id="pindah-kelas" v-slot="{ field }" label="Kelas yang dituju" :error="form.errors.target_class_group_id">
                                    <select v-bind="field" v-model="form.target_class_group_id">
                                        <option value="">Belum tahu</option>
                                        <option v-for="group in classes" :key="group.id" :value="group.id">{{ group.name }}</option>
                                    </select>
                                </PortalField>
                            </div>
                            <PortalField id="pindah-asal" v-slot="{ field }" label="Sekolah asal" :error="form.errors.origin_school">
                                <input v-bind="field" v-model="form.origin_school" required maxlength="180">
                            </PortalField>
                        </template>

                        <template v-else-if="students.length">
                            <PortalField id="pindah-siswa" v-slot="{ field }" label="Siswa yang pindah" :error="form.errors.student_id">
                                <select v-bind="field" v-model="form.student_id" required>
                                    <option value="" disabled>Pilih</option>
                                    <option v-for="student in students" :key="student.student_id" :value="student.student_id">{{ student.name }}{{ student.class_group_name ? `, ${student.class_group_name}` : '' }}</option>
                                </select>
                            </PortalField>
                            <PortalField id="pindah-tujuan" v-slot="{ field }" label="Sekolah tujuan" :error="form.errors.destination_school">
                                <input v-bind="field" v-model="form.destination_school" required maxlength="180">
                            </PortalField>
                        </template>

                        <div v-else class="pt-token">
                            <h3>Masuk dulu dengan akun orang tua atau siswa</h3>
                            <p>Supaya hanya keluarganya yang bisa mengajukan siswa keluar dari sekolah ini. Belum punya akun? <a :href="appUrl('/kontak')">Hubungi tata usaha</a>.</p>
                            <p class="pt-actions"><a class="pt-button" :href="appUrl('/login')">Masuk</a></p>
                        </div>
                    </div>
                </section>

                <template v-if="form.direction === 'incoming' || students.length">
                    <section class="pt-step" aria-labelledby="h-alasan">
                        <h2 id="h-alasan">Alasan dan berkas</h2>
                        <div>
                            <PortalField id="pindah-alasan" v-slot="{ field }" label="Alasan pindah" :error="form.errors.reason">
                                <textarea v-bind="field" v-model="form.reason" rows="3" required maxlength="2000"></textarea>
                            </PortalField>
                            <PortalFiles id="pindah-berkas" v-model="form.attachments" name="attachments" label="Rapor dan surat dari sekolah" :errors="form.errors" help="Boleh menyusul bila belum lengkap." />
                        </div>
                    </section>

                    <section class="pt-step" aria-labelledby="h-wali">
                        <h2 id="h-wali">Orang tua atau wali</h2>
                        <div>
                            <div class="pt-pair">
                                <PortalField id="pindah-wali" v-slot="{ field }" label="Nama Anda" :error="form.errors.applicant_name">
                                    <input v-bind="field" v-model="form.applicant_name" required maxlength="150" autocomplete="name">
                                </PortalField>
                                <PortalField id="pindah-telepon" v-slot="{ field }" label="Nomor WhatsApp" :error="form.errors.applicant_phone">
                                    <input v-bind="field" v-model="form.applicant_phone" type="tel" required maxlength="30" autocomplete="tel">
                                </PortalField>
                            </div>
                            <PortalSubmit label="Kirim permohonan" :busy="form.processing" :problems="problems" />
                        </div>
                    </section>
                </template>
            </form>
        </div>

        <template #after>
            <section v-if="myMutations.length" class="pt-section pt-tint" aria-labelledby="h-riwayat">
                <div class="pt-wrap">
                    <h2 id="h-riwayat">Permohonan Anda</h2>
                    <ul class="pt-history">
                        <li v-for="row in myMutations" :key="row.id">
                            <div>
                                <b>{{ statusLabels[row.status] ?? 'Diproses' }}</b>
                                <span>{{ row.student_name }}, {{ row.direction === 'incoming' ? `dari ${row.origin_school}` : `ke ${row.destination_school}` }}</span>
                                <span v-if="row.revision_note || row.decision_note">Catatan tata usaha: {{ row.revision_note || row.decision_note }}</span>
                            </div>
                            <p class="pt-actions">
                                <button v-if="row.status === 'needs_revision' && revising !== row.id" class="pt-button pt-button-small" type="button" @click="openRevision(row)">Perbaiki</button>
                                <a v-if="row.has_official_letter" class="pt-button pt-button-secondary pt-button-small" :href="appUrl(`/layanan/mutasi/${row.id}/surat.pdf`)">Unduh surat pindah</a>
                            </p>
                            <form v-if="revising === row.id && row.status === 'needs_revision'" class="pt-form" @submit.prevent="sendRevision(revision, `/layanan/mutasi/${row.id}/perbaiki`)">
                                <PortalField id="perbaiki-sekolah" v-slot="{ field }" :label="row.direction === 'incoming' ? 'Sekolah asal' : 'Sekolah tujuan'" :error="revision.errors.school_name">
                                    <input v-bind="field" v-model="revision.school_name" required maxlength="180">
                                </PortalField>
                                <PortalField id="perbaiki-alasan" v-slot="{ field }" label="Alasan pindah" :error="revision.errors.reason">
                                    <textarea v-bind="field" v-model="revision.reason" rows="3" required maxlength="2000"></textarea>
                                </PortalField>
                                <PortalFiles id="perbaiki-berkas" v-model="revision.attachments" name="attachments" label="Berkas tambahan (bila diminta)" :errors="revision.errors" />
                                <PortalSubmit label="Kirim perbaikan" :busy="revision.processing" :problems="revisionProblems">
                                    <button class="pt-button pt-button-secondary" type="button" @click="revising = null">Batal</button>
                                </PortalSubmit>
                            </form>
                        </li>
                    </ul>
                </div>
            </section>
        </template>
    </PortalServicePage>
</template>
