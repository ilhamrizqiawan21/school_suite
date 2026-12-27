<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { computed } from 'vue';
import PortalDocumentInputs from '@/components/PortalDocumentInputs.vue';
import PortalField from '@/components/PortalField.vue';
import PortalSubmit from '@/components/PortalSubmit.vue';
import { usePortalForm } from '@/composables/usePortalForm';
import { appUrl } from '@/lib/appUrl';
import type { AdmissionApplication } from '@/types/portal-admission';

/** Satu pendaftaran: keadaannya sekarang dan yang perlu dikerjakan keluarga. */
const props = defineProps<{ application: AdmissionApplication }>();
const app = computed(() => props.application);

const statusText: Record<string, string> = {
    registered: 'Menunggu diperiksa', needs_revision: 'Perlu diperbaiki', documents_verified: 'Berkas sudah sesuai', selection_review: 'Dalam seleksi',
    accepted: 'Diterima', waitlisted: 'Cadangan', rejected: 'Tidak diterima', re_registered: 'Sudah daftar ulang',
};
const documentText: Record<string, string> = { pending: 'Menunggu diperiksa', valid: 'Sudah sesuai', needs_revision: 'Perlu diganti', rejected: 'Ditolak' };

const next = computed(() => {
    const { status, announcement_date: announced, re_registration_range: range } = app.value;
    const waiting = announced ? `Hasil diumumkan ${announced}.` : 'Tanggal pengumuman belum ditetapkan.';
    if (status === 'needs_revision') return app.value.revision_notes || 'Panitia meminta perbaikan. Lihat catatan pada berkas di bawah.';
    if (status === 'accepted') {
        if (app.value.re_registration_submitted) return 'Konfirmasi daftar ulang sudah terkirim dan menunggu panitia.';
        if (app.value.can_re_register) return range ? `Lakukan daftar ulang. Jadwalnya ${range}.` : 'Lakukan daftar ulang di bawah ini.';
        return range ? `Jadwal daftar ulang ${range}.` : 'Jadwal daftar ulang belum ditetapkan.';
    }
    if (status === 'waitlisted') return 'Bisa diterima bila ada tempat yang kosong. Tanyakan perkembangannya ke panitia.';
    if (status === 'rejected') return 'Terima kasih sudah mendaftar. Hubungi panitia bila ada yang ingin ditanyakan.';
    if (status === 're_registered') return 'Pendaftaran selesai.';
    return app.value.is_result_released ? 'Hubungi panitia untuk hasilnya.' : waiting;
});

const key = (id: number | null) => String(id ?? '');
const documents = computed(() => app.value.requirements.map((requirement) => ({
    ...requirement, stored: app.value.documents.find((document) => document.requirement_id === requirement.id),
})));
// Berkas yang sudah sesuai tidak perlu dikirim ulang.
const fixable = computed(() => documents.value.filter(({ stored }) => stored?.status !== 'valid')
    .map(({ id, label, is_required, stored }) => ({ key: key(id), label, required: is_required && (!stored || stored.status !== 'pending') })));

const revision = useForm({ name: app.value.name, ...app.value.details, documents: {} as Record<string, File> });
const { problems, send } = usePortalForm();
const confirmation = useForm({ notes: '' });
const { problems: confirmationProblems, send: sendConfirmation } = usePortalForm();
const id = (name: string) => `${name}-${app.value.id}`;
</script>

<template>
    <section class="pt-section pt-ticket" :aria-labelledby="id('h-status')">
        <div class="pt-wrap pt-columns">
            <div>
                <p>{{ app.name }}, nomor <b>{{ app.registration_no }}</b></p>
                <h2 :id="id('h-status')">{{ statusText[app.status] ?? 'Diproses' }}</h2>
                <p class="pt-ticket-summary">{{ next }}</p>

                <form v-if="app.status === 'needs_revision'" class="pt-form pt-below-wide" @submit.prevent="send(revision, `/ppdb/perbaiki/${app.id}`)">
                    <h3>Kirim perbaikan</h3>
                    <PortalDocumentInputs v-model="revision.documents" name="documents" :id-prefix="id('berkas')" :documents="fixable" :stored="{}" :errors="revision.errors" />
                    <PortalField :id="id('nama')" v-slot="{ field }" label="Nama lengkap siswa" :error="revision.errors.name">
                        <input v-bind="field" v-model="revision.name" required maxlength="150" autocomplete="off">
                    </PortalField>
                    <PortalField :id="id('asal')" v-slot="{ field }" label="Sekolah asal" :error="revision.errors.previous_school">
                        <input v-bind="field" v-model="revision.previous_school" maxlength="180" autocomplete="off">
                    </PortalField>
                    <PortalField :id="id('wali')" v-slot="{ field }" label="Nama orang tua atau wali" :error="revision.errors.parent_name">
                        <input v-bind="field" v-model="revision.parent_name" maxlength="150" autocomplete="name">
                    </PortalField>
                    <PortalField :id="id('telepon')" v-slot="{ field }" label="Nomor WhatsApp" :error="revision.errors.parent_phone">
                        <input v-bind="field" v-model="revision.parent_phone" type="tel" maxlength="30" autocomplete="tel">
                    </PortalField>
                    <PortalField :id="id('alamat')" v-slot="{ field }" label="Alamat tempat tinggal" :error="revision.errors.address">
                        <textarea v-bind="field" v-model="revision.address" rows="3" maxlength="1000"></textarea>
                    </PortalField>
                    <PortalSubmit label="Kirim perbaikan" :busy="revision.processing" :problems="problems" />
                </form>

                <form v-if="app.can_re_register && !app.re_registration_submitted" class="pt-form pt-below-wide" @submit.prevent="sendConfirmation(confirmation, `/ppdb/daftar-ulang/${app.id}`)">
                    <h3>Daftar ulang</h3>
                    <p class="pt-gap">Dengan mengirim ini, keluarga menyatakan siswa jadi masuk ke sekolah ini.</p>
                    <PortalField :id="id('catatan')" v-slot="{ field }" label="Catatan untuk panitia (bila ada)" :error="confirmation.errors.notes">
                        <textarea v-bind="field" v-model="confirmation.notes" rows="2" maxlength="1000"></textarea>
                    </PortalField>
                    <PortalSubmit label="Konfirmasi daftar ulang" :busy="confirmation.processing" :problems="confirmationProblems" />
                </form>

                <p class="pt-actions"><a class="pt-button pt-button-secondary" :href="appUrl(`/ppdb/bukti/${app.id}/pdf`)" target="_blank" rel="noopener">Unduh bukti pendaftaran (PDF)</a></p>
            </div>
            <div>
                <dl class="pt-identity">
                    <div><dt>Periode</dt><dd>{{ app.period_name }}</dd></div>
                    <div><dt>Jalur</dt><dd>{{ app.track_name }}</dd></div>
                    <div v-if="app.selection_rank"><dt>Peringkat seleksi</dt><dd>{{ app.selection_rank }}</dd></div>
                </dl>
                <template v-if="documents.length">
                    <h3>Berkas</h3>
                    <ul class="pt-files">
                        <li v-for="document in documents" :key="document.id">
                            <b>{{ document.label }}</b>
                            <span>{{ document.stored ? documentText[document.stored.status] ?? 'Menunggu diperiksa' : 'Belum dikirim' }}<template v-if="document.stored?.notes">. {{ document.stored.notes }}</template></span>
                        </li>
                    </ul>
                </template>
            </div>
        </div>
    </section>
</template>
