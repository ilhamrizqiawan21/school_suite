<script setup lang="ts">
import { useForm, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import PortalDocumentInputs from '@/components/PortalDocumentInputs.vue';
import PortalField from '@/components/PortalField.vue';
import PortalServicePage from '@/components/PortalServicePage.vue';
import PortalSubmit from '@/components/PortalSubmit.vue';
import { usePortalForm } from '@/composables/usePortalForm';
import { appUrl } from '@/lib/appUrl';

interface AlumniProfile {
    id: number;
    full_name: string;
    nis?: string | null;
    nisn?: string | null;
    graduation_year: number;
    major_or_class?: string | null;
    current_status: string;
    institution_or_company?: string | null;
    position_or_program?: string | null;
    career_notes?: string | null;
    scholarship_info?: string | null;
    testimonial?: string | null;
    phone?: string | null;
    email?: string | null;
    diploma_serial?: string | null;
    activity_location?: string | null;
    residence_city?: string | null;
    linkedin_url?: string | null;
    instagram_handle?: string | null;
    proof_document_id?: number | null;
    photo_document_id?: number | null;
    opt_in_directory: boolean;
    opt_in_contact: boolean;
    opt_in_career: boolean;
    opt_in_testimonial: boolean;
    moderation_status: string;
    moderation_note?: string | null;
    ekta_number?: string | null;
    ekta_document_id?: number | null;
}

const props = defineProps<{
    tabs: Record<string, { href: string; current: boolean }>;
    closed?: string | null;
    activities: Record<string, string>;
    authenticatedAlumni: boolean;
    accountName?: string | null;
    accountEmail?: string | null;
    profile?: AlumniProfile | null;
}>();

const saved = props.profile;
const message = computed(() => (usePage().props.flash as { message?: string } | undefined)?.message);
const form = useForm({
    full_name: saved?.full_name ?? props.accountName ?? '',
    nis: saved?.nis ?? '',
    nisn: saved?.nisn ?? '',
    graduation_year: (saved?.graduation_year ?? '') as number | '',
    major_or_class: saved?.major_or_class ?? '',
    diploma_serial: saved?.diploma_serial ?? '',
    current_status: saved?.current_status ?? '',
    institution_or_company: saved?.institution_or_company ?? '',
    position_or_program: saved?.position_or_program ?? '',
    activity_location: saved?.activity_location ?? '',
    career_notes: saved?.career_notes ?? '',
    scholarship_info: saved?.scholarship_info ?? '',
    phone: saved?.phone ?? '',
    email: saved?.email ?? props.accountEmail ?? '',
    residence_city: saved?.residence_city ?? '',
    linkedin_url: saved?.linkedin_url ?? '',
    instagram_handle: saved?.instagram_handle ?? '',
    testimonial: saved?.testimonial ?? '',
    opt_in_directory: saved?.opt_in_directory ?? false,
    opt_in_career: saved?.opt_in_career ?? false,
    opt_in_contact: saved?.opt_in_contact ?? false,
    opt_in_testimonial: saved?.opt_in_testimonial ?? false,
    files: {} as Record<string, File>,
});
const { problems, send } = usePortalForm();

// Tanpa izin direktori tidak ada yang tampil, jadi izin turunannya ikut dimatikan.
form.transform(({ files, ...data }) => ({
    ...data,
    opt_in_career: data.opt_in_directory && data.opt_in_career,
    opt_in_contact: data.opt_in_directory && data.opt_in_contact,
    opt_in_testimonial: data.opt_in_directory && data.opt_in_testimonial,
    ...files,
}));

const documents = computed(() => [
    { key: 'proof_file', label: props.profile?.proof_document_id ? 'Ganti bukti kelulusan yang tersimpan' : 'Ijazah atau surat keterangan lulus', required: false },
    { key: 'photo_file', label: props.profile?.photo_document_id ? 'Ganti foto diri yang tersimpan' : 'Foto diri', required: false },
]);
const fileErrors = computed(() => {
    const errors = form.errors as Record<string, string>;
    return { 'files.proof_file': errors.proof_file, 'files.photo_file': errors.photo_file };
});
const place = computed(() => ({ studying: 'Kampus', training: 'Lembaga', entrepreneur: 'Nama usaha' })[form.current_status] ?? 'Tempat kerja');
const role = computed(() => ({ studying: 'Program studi', training: 'Bidang', entrepreneur: 'Jenis usaha' })[form.current_status] ?? 'Pekerjaan');
const worksOrStudies = computed(() => !['', 'homemaker', 'retired', 'job_seeking'].includes(form.current_status));
const sharing = [
    { key: 'opt_in_career', label: 'Kegiatan, tempat kuliah atau kerja, dan beasiswa' },
    { key: 'opt_in_contact', label: 'Nomor WhatsApp dan email' },
    { key: 'opt_in_testimonial', label: 'Cerita saya' },
] as const;
</script>

<template>
    <PortalServicePage title="Data alumni" :tabs="tabs" :closed="closed" map-view="430 170 500 320">
        <div v-if="!authenticatedAlumni" class="pt-section">
            <div class="pt-wrap">
                <p class="pt-lead">Masuk dulu dengan akun alumni.</p>
                <p>Akun menjaga supaya hanya Anda yang bisa mengubah data ini. Setelah disetujui sekolah, kartu alumni bisa diunduh di halaman ini.</p>
                <p class="pt-actions"><a class="pt-button" :href="appUrl('/layanan/ptsp/akun?return_to=/layanan/tracer-alumni')">Masuk atau buat akun</a></p>
            </div>
        </div>

        <template v-else>
            <section v-if="profile" class="pt-section pt-tint" aria-labelledby="h-status">
                <div class="pt-wrap">
                    <p v-if="message" class="pt-result" role="status">Data sudah disimpan.</p>
                    <template v-if="profile.moderation_status === 'approved'">
                        <h2 id="h-status">Data Anda sudah disetujui</h2>
                        <p>{{ profile.opt_in_directory ? 'Nama Anda tampil di direktori alumni.' : 'Nama Anda tidak tampil di direktori karena belum Anda izinkan.' }}</p>
                    </template>
                    <template v-else-if="profile.moderation_status === 'rejected'">
                        <h2 id="h-status">Data perlu diperbaiki</h2>
                        <p v-if="profile.moderation_note">Catatan sekolah: {{ profile.moderation_note }}</p>
                        <p>Perbaiki di bawah, lalu simpan. Sekolah akan memeriksanya lagi.</p>
                    </template>
                    <template v-else>
                        <h2 id="h-status">Sedang diperiksa sekolah</h2>
                        <p>Nama Anda belum tampil di direktori selama diperiksa.</p>
                    </template>
                    <template v-if="profile.ekta_document_id">
                        <dl class="pt-stub pt-stub-single"><div><dt>Nomor kartu alumni</dt><dd>{{ profile.ekta_number }}</dd></div></dl>
                        <p><a class="pt-button" :href="appUrl(`/alumni/${profile.id}/ekta.pdf`)">Unduh kartu alumni (PDF)</a></p>
                    </template>
                </div>
            </section>

            <div class="pt-section">
                <form class="pt-wrap pt-steps" @submit.prevent="send(form, '/layanan/tracer-alumni')">
                    <section class="pt-step" aria-labelledby="h-lulusan">
                        <h2 id="h-lulusan">Saat di sekolah</h2>
                        <div>
                            <PortalField id="al-nama" v-slot="{ field }" label="Nama sesuai ijazah" :error="form.errors.full_name">
                                <input v-bind="field" v-model="form.full_name" required maxlength="150" autocomplete="name">
                            </PortalField>
                            <div class="pt-pair">
                                <PortalField id="al-tahun" v-slot="{ field }" label="Tahun lulus" :error="form.errors.graduation_year">
                                    <input v-bind="field" v-model="form.graduation_year" type="number" inputmode="numeric" min="1980" :max="new Date().getFullYear()" required>
                                </PortalField>
                                <PortalField id="al-kelas" v-slot="{ field }" label="Kelas atau jurusan terakhir" :error="form.errors.major_or_class">
                                    <input v-bind="field" v-model="form.major_or_class" maxlength="100" autocomplete="off">
                                </PortalField>
                                <PortalField id="al-nisn" v-slot="{ field }" label="NISN (bila ingat)" :error="form.errors.nisn">
                                    <input v-bind="field" v-model="form.nisn" inputmode="numeric" maxlength="30" autocomplete="off">
                                </PortalField>
                                <PortalField id="al-nis" v-slot="{ field }" label="NIS (bila ingat)" :error="form.errors.nis">
                                    <input v-bind="field" v-model="form.nis" maxlength="30" autocomplete="off">
                                </PortalField>
                            </div>
                            <PortalField id="al-ijazah" v-slot="{ field }" label="Nomor ijazah (bila ada)" :error="form.errors.diploma_serial">
                                <input v-bind="field" v-model="form.diploma_serial" maxlength="100" autocomplete="off">
                            </PortalField>
                            <PortalDocumentInputs v-model="form.files" name="files" id-prefix="al" :documents="documents" :stored="{}" :errors="fileErrors" />
                        </div>
                    </section>

                    <section class="pt-step" aria-labelledby="h-kegiatan">
                        <h2 id="h-kegiatan">Sekarang</h2>
                        <div>
                            <PortalField id="al-kegiatan" v-slot="{ field }" label="Kegiatan utama" :error="form.errors.current_status">
                                <select v-bind="field" v-model="form.current_status" required>
                                    <option value="" disabled>Pilih</option>
                                    <option v-for="(label, value) in activities" :key="value" :value="value">{{ label }}</option>
                                </select>
                            </PortalField>
                            <template v-if="worksOrStudies">
                                <div class="pt-pair">
                                    <PortalField id="al-tempat" v-slot="{ field }" :label="place" :error="form.errors.institution_or_company">
                                        <input v-bind="field" v-model="form.institution_or_company" maxlength="180" autocomplete="organization">
                                    </PortalField>
                                    <PortalField id="al-bidang" v-slot="{ field }" :label="role" :error="form.errors.position_or_program">
                                        <input v-bind="field" v-model="form.position_or_program" maxlength="150" autocomplete="off">
                                    </PortalField>
                                </div>
                                <PortalField id="al-lokasi" v-slot="{ field }" label="Kota tempat kegiatan" :error="form.errors.activity_location">
                                    <input v-bind="field" v-model="form.activity_location" maxlength="150" autocomplete="off">
                                </PortalField>
                            </template>
                            <PortalField id="al-beasiswa" v-slot="{ field }" label="Beasiswa yang pernah diterima (bila ada)" :error="form.errors.scholarship_info">
                                <input v-bind="field" v-model="form.scholarship_info" maxlength="1000" autocomplete="off">
                            </PortalField>
                            <PortalField id="al-riwayat" v-slot="{ field }" label="Riwayat kuliah atau kerja sebelumnya (bila ada)" help="Hanya dibaca petugas sekolah." :error="form.errors.career_notes">
                                <textarea v-bind="field" v-model="form.career_notes" rows="3" maxlength="2000"></textarea>
                            </PortalField>
                        </div>
                    </section>

                    <section class="pt-step" aria-labelledby="h-kontak">
                        <h2 id="h-kontak">Kontak</h2>
                        <div>
                            <div class="pt-pair">
                                <PortalField id="al-telepon" v-slot="{ field }" label="Nomor WhatsApp" :error="form.errors.phone">
                                    <input v-bind="field" v-model="form.phone" type="tel" maxlength="30" autocomplete="tel">
                                </PortalField>
                                <PortalField id="al-email" v-slot="{ field }" label="Email" :error="form.errors.email">
                                    <input v-bind="field" v-model="form.email" type="email" maxlength="150" autocomplete="email">
                                </PortalField>
                                <PortalField id="al-kota" v-slot="{ field }" label="Kota tempat tinggal" :error="form.errors.residence_city">
                                    <input v-bind="field" v-model="form.residence_city" maxlength="150" autocomplete="address-level2">
                                </PortalField>
                                <PortalField id="al-instagram" v-slot="{ field }" label="Akun Instagram (bila ada)" :error="form.errors.instagram_handle">
                                    <input v-bind="field" v-model="form.instagram_handle" maxlength="50" autocomplete="off">
                                </PortalField>
                            </div>
                            <PortalField id="al-linkedin" v-slot="{ field }" label="Tautan LinkedIn (bila ada)" help="Diawali https://" :error="form.errors.linkedin_url">
                                <input v-bind="field" v-model="form.linkedin_url" type="url" maxlength="255" autocomplete="url">
                            </PortalField>
                        </div>
                    </section>

                    <section class="pt-step" aria-labelledby="h-izin">
                        <h2 id="h-izin">Yang boleh tampil</h2>
                        <div>
                            <PortalField id="al-cerita" v-slot="{ field }" label="Cerita untuk adik kelas (bila ada)" :error="form.errors.testimonial">
                                <textarea v-bind="field" v-model="form.testimonial" rows="4" maxlength="2000"></textarea>
                            </PortalField>
                            <p class="pt-gap">Yang tidak dicentang hanya dilihat petugas sekolah. Direktori bisa dibuka siapa saja di internet, dan izin ini bisa Anda ubah kapan saja.</p>
                            <fieldset class="pt-consent">
                                <legend class="pt-lead">Tampilkan di direktori alumni</legend>
                                <label class="pt-check"><input v-model="form.opt_in_directory" type="checkbox">Nama, tahun lulus, dan kelas saya</label>
                                <label v-for="option in sharing" :key="option.key" class="pt-check"><input v-model="form[option.key]" type="checkbox" :disabled="!form.opt_in_directory">{{ option.label }}</label>
                            </fieldset>
                            <p v-if="profile?.moderation_status === 'approved' && form.opt_in_directory" class="pt-gap">Setelah disimpan, sekolah memeriksa perubahannya dulu. Selama itu nama Anda tidak tampil di direktori.</p>
                            <PortalSubmit :label="profile ? 'Simpan perubahan' : 'Simpan data'" :busy="form.processing" :problems="problems" />
                        </div>
                    </section>
                </form>
            </div>
        </template>
    </PortalServicePage>
</template>
