<script setup lang="ts">
import type { PermitRow, useStudentPermit } from '@/composables/useStudentPermit';
import { appUrl } from '@/lib/appUrl';

/** Izin milik orang tua atau siswa yang sudah masuk, beserta formulir perbaikannya. */
const props = defineProps<{
    permits: PermitRow[];
    failure: string;
    permit: ReturnType<typeof useStudentPermit>;
    period: (start: string, end: string) => string;
}>();
const { revisingPermit, revisionForm, openRevision, submitRevision } = props.permit;
const pickFile = (event: Event) => { revisionForm.attachment = (event.target as HTMLInputElement).files?.[0] ?? null; };
</script>

<template>
    <section class="pt-section pt-tint" aria-labelledby="h-riwayat">
        <div class="pt-wrap">
            <h2 id="h-riwayat">Izin yang pernah diajukan</h2>
            <ul class="pt-history">
                <li v-for="row in permits" :key="row.id">
                    <div>
                        <b>{{ row.status_label }}</b>
                        <span>{{ row.student_name }}, {{ row.title }}</span>
                        <span>{{ period(row.start_date, row.end_date) }}</span>
                        <span v-if="row.decision_note">Catatan wali kelas: {{ row.decision_note }}</span>
                    </div>
                    <p class="pt-actions">
                        <button v-if="row.status === 'needs_revision' && revisingPermit?.id !== row.id" class="pt-button pt-button-small" type="button" @click="openRevision(row)">Perbaiki</button>
                        <a class="pt-button pt-button-secondary pt-button-small" :href="appUrl(`/layanan/izin-siswa/${row.id}/pdf`)" target="_blank" rel="noopener">Bukti (PDF)</a>
                    </p>
                    <form v-if="revisingPermit?.id === row.id" class="pt-form" @submit.prevent="submitRevision">
                        <div class="pt-pair">
                            <div class="pt-field"><label for="revisi-mulai">Mulai tanggal</label><input id="revisi-mulai" v-model="revisionForm.start_date" type="date" required><p v-if="revisionForm.errors.start_date" class="pt-error">{{ revisionForm.errors.start_date }}</p></div>
                            <div class="pt-field"><label for="revisi-selesai">Sampai tanggal</label><input id="revisi-selesai" v-model="revisionForm.end_date" type="date" required><p v-if="revisionForm.errors.end_date" class="pt-error">{{ revisionForm.errors.end_date }}</p></div>
                        </div>
                        <div class="pt-field"><label for="revisi-judul">Izin untuk apa?</label><input id="revisi-judul" v-model="revisionForm.title" required maxlength="200"><p v-if="revisionForm.errors.title" class="pt-error">{{ revisionForm.errors.title }}</p></div>
                        <div class="pt-field"><label for="revisi-alasan">Keterangan untuk wali kelas</label><textarea id="revisi-alasan" v-model="revisionForm.reason" rows="3" required maxlength="3000"></textarea><p v-if="revisionForm.errors.reason" class="pt-error">{{ revisionForm.errors.reason }}</p></div>
                        <div class="pt-field"><label for="revisi-bukti">Bukti baru (bila perlu diganti)</label><input id="revisi-bukti" type="file" accept=".pdf,.jpg,.jpeg,.png,.webp" @change="pickFile"><p v-if="revisionForm.errors.attachment" class="pt-error">{{ revisionForm.errors.attachment }}</p></div>
                        <p v-if="failure" class="pt-problem" role="alert">{{ failure }}</p>
                        <p class="pt-actions">
                            <button class="pt-button" type="submit" :disabled="revisionForm.processing">Kirim perbaikan</button>
                            <button class="pt-button pt-button-secondary" type="button" @click="revisingPermit = null">Batal</button>
                        </p>
                    </form>
                </li>
            </ul>
        </div>
    </section>
</template>
