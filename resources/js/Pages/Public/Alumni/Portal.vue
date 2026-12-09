<script setup lang="ts">
import { usePublicContentText } from '@/composables/usePublicContentText';
import AppButton from '@/components/AppButton.vue';
import FormField from '@/components/FormField.vue';
import PublicHeader from '@/components/PublicHeader.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import { publicThemeStyle } from '@/composables/publicTheme';
import { useForm, usePage } from '@inertiajs/vue3';
import Head from '@/components/PublicHead.vue';
import { computed } from 'vue';

interface AlumniProfileItem {
    id: number;
    full_name: string;
    nis?: string | null;
    nisn?: string | null;
    graduation_year: number;
    major_or_class?: string | null;
    current_status: string;
    institution_or_company?: string | null;
    position_or_program?: string | null;
    scholarship_info?: string | null;
    testimonial?: string | null;
    phone?: string | null;
    email?: string | null;
    diploma_serial?: string | null;
    activity_location?: string | null;
    residence_city?: string | null;
    linkedin_url?: string | null;
    instagram_handle?: string | null;
    photo_document_id?: number | null;
    opt_in_directory: boolean;
    opt_in_contact: boolean;
    opt_in_career: boolean;
    opt_in_testimonial: boolean;
    moderation_status: string;
    ekta_number?: string | null;
    ekta_document_id?: number | null;
    ekta_verification_token?: string | null;
}

const props = defineProps<{
    school: { name: string; logo_url?: string | null; theme?: { primary?: string | null } };
    authenticatedAlumni: boolean;
    accountName?: string | null;
    accountEmail?: string | null;
    statusOptions: { value: string; label: string }[];
    profile?: AlumniProfileItem | null;
}>();

const themeStyle = computed(() => publicThemeStyle(props.school.theme));
const page = usePage();
const flashMessage = computed(() => (page.props.flash as { message?: string } | undefined)?.message);

const form = useForm({
    full_name: props.profile?.full_name ?? props.accountName ?? '',
    nis: props.profile?.nis ?? '',
    nisn: props.profile?.nisn ?? '',
    graduation_year: props.profile?.graduation_year ?? '',
    major_or_class: props.profile?.major_or_class ?? '',
    current_status: props.profile?.current_status ?? '',
    institution_or_company: props.profile?.institution_or_company ?? '',
    position_or_program: props.profile?.position_or_program ?? '',
    scholarship_info: props.profile?.scholarship_info ?? '',
    testimonial: props.profile?.testimonial ?? '',
    phone: props.profile?.phone ?? '',
    email: props.profile?.email ?? props.accountEmail ?? '',
    opt_in_directory: props.profile?.opt_in_directory ?? false,
    opt_in_contact: props.profile?.opt_in_contact ?? false,
    opt_in_career: props.profile?.opt_in_career ?? false,
    opt_in_testimonial: props.profile?.opt_in_testimonial ?? false,
    proof_file: null as File | null,
    photo_file: null as File | null,
    diploma_serial: props.profile?.diploma_serial ?? '',
    activity_location: props.profile?.activity_location ?? '',
    residence_city: props.profile?.residence_city ?? '',
    linkedin_url: props.profile?.linkedin_url ?? '',
    instagram_handle: props.profile?.instagram_handle ?? '',
});

const latestGraduationYear = Math.max(new Date().getFullYear(), props.profile?.graduation_year ?? 0);
const graduationYears = Array.from({ length: latestGraduationYear - 1979 }, (_, index) => latestGraduationYear - index);

const pickProof = (event: Event) => {
    form.proof_file = (event.target as HTMLInputElement).files?.[0] ?? null;
};

const pickPhoto = (event: Event) => {
    form.photo_file = (event.target as HTMLInputElement).files?.[0] ?? null;
};

const submit = () => {
    if (!props.authenticatedAlumni) return;
    form.post('/layanan/tracer-alumni', { forceFormData: true, preserveScroll: true });
};
const publicText = usePublicContentText();
</script>

<template>
    <Head :title="`Portal &amp; Tracer Alumni — ${school.name}`" />

    <div class="bg-slate-50" :style="themeStyle">
        <PublicHeader :school="school" />

        <section class="alumni-hero">
            <p class="alumni-hero-badge">{{ publicText("copy.vue_alumni_portal", "text_001", "Pusat Database Alumni & Tracer Study") }}</p>
            <h1>{{ school.name }}</h1>
            <p class="alumni-hero-description">{{ publicText("copy.vue_alumni_portal", "text_002", "Penelusuran Data Kelulusan, Studi Lanjut, Karir & Pendataan Mandiri Siswa Alumni") }}</p>
        </section>
        <main id="tracer-alumni" class="alumni-container">
            <section class="alumni-ika"><div><span>{{ publicText("copy.vue_alumni_portal", "text_003", "Website Resmi IKA Alumni") }}</span><h2>{{ publicText("copy.vue_alumni_portal", "text_004", "Ingin Akses Komunitas & KTA Digital Alumni?") }}</h2><p>{{ publicText("copy.vue_alumni_portal", "text_005", "Kunjungi website Ikatan Keluarga Alumni untuk direktori, jejaring, dan informasi komunitas.") }}</p></div><a :href="publicText('copy.vue_alumni_portal', 'href_029', '/alumni')">{{ publicText("copy.vue_alumni_portal", "text_006", "Buka Web Alumni (IKA) →") }}</a></section>
            <section id="tracer-form" class="alumni-panel">
                <p v-if="flashMessage" role="status" class="rounded-[var(--public-radius-sm)] border border-[color-mix(in_srgb,var(--green)_35%,var(--public-line))] bg-[var(--green-soft)] p-4 text-sm font-semibold text-[var(--green)]">{{ flashMessage }}</p>
                <header class="alumni-form-heading">
                    <div>
                        <h2><i class="fa-solid fa-id-card text-blue-600" aria-hidden="true"></i> {{ publicText("copy.vue_alumni_portal", "text_007", "Formulir Pendaftaran & Pembaruan Status Alumni") }}</h2>
                        <p>{{ publicText("copy.vue_alumni_portal", "text_008", "Alumni angkatan lama maupun baru dapat mendaftarkan diri secara mandiri dan memperbarui aktivitas terkini.") }}</p>
                    </div>
                    <span class="alumni-integration"><i class="fa-solid fa-shield text-green-600" aria-hidden="true"></i> {{ publicText("copy.vue_alumni_portal", "text_009", "Terintegrasi Database Madrasah") }}</span>
                </header>
                <form action="/alumni/direktori" method="get" class="alumni-lookup">
                    <span class="alumni-lookup-icon" aria-hidden="true"><i class="fa-solid fa-magnifying-glass"></i></span>
                    <div>
                        <label for="alumni-directory-search">{{ publicText("copy.vue_alumni_portal", "text_010", "Sudah pernah terdaftar? Cari di Direktori Alumni:") }}</label>
                        <div class="alumni-lookup-controls">
                            <input id="alumni-directory-search" name="search" type="search" :placeholder="publicText('copy.vue_alumni_portal', 'placeholder_030', 'Ketik Nama Lengkap Anda…')" />
                            <button type="submit"><i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i> {{ publicText("copy.vue_alumni_portal", "text_011", "Cari Data") }}</button>
                        </div>
                    </div>
                </form>
                <div id="alumni-kta" class="ika-kta-info"><h3>{{ publicText("copy.vue_alumni_portal", "text_012", "KTA Digital Alumni") }}</h3><p>{{ publicText("copy.vue_alumni_portal", "text_013", "Kartu alumni tersedia setelah data Anda diverifikasi dan disetujui oleh pengelola.") }}</p></div>
                <div v-if="profile" class="rounded-2xl border border-slate-200 bg-white p-5 flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <p class="text-sm font-semibold text-slate-900">{{ publicText("copy.vue_alumni_portal", "text_014", "Status Moderasi Direktori & E-KTA") }}</p>
                        <p class="text-xs text-slate-600">
                            {{ publicText("copy.vue_alumni_portal", "text_015", "E-KTA:") }} <strong class="font-mono">{{ profile.ekta_number || 'Menunggu persetujuan moderasi' }}</strong>
                        </p>
                    </div>
                    <div class="flex items-center gap-2">
                        <StatusBadge :status="profile.moderation_status" :tone="profile.moderation_status === 'approved' ? 'success' : 'warning'" size="sm" />
                        <a
                            v-if="profile.ekta_document_id"
                            :href="`/alumni/${profile.id}/ekta.pdf`"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="ui-button ui-button--primary ui-button--sm"
                        >
                            {{ publicText("copy.vue_alumni_portal", "text_016", "Unduh E-KTA (PDF)") }}
                        </a>
                    </div>
                </div>

                <form @submit.prevent="submit">
                    <fieldset :disabled="!authenticatedAlumni" class="space-y-4">
                    <legend class="alumni-legend"><i class="fa-solid fa-circle-user text-blue-600" aria-hidden="true"></i> {{ publicText("copy.vue_alumni_portal", "text_017", "1. Identitas Alumni") }}</legend>
                    <div class="alumni-fields">
                        <FormField id="al-nisn" :label="publicText('copy.vue_alumni_portal', 'label_10001', 'NISN / Nomor Induk')" :error="form.errors.nisn" :hint="publicText('copy.vue_alumni_portal', 'hint_10002', 'Jika belum memiliki NISN atau lupa nomornya, silakan dikosongkan.')">
                            <input id="al-nisn" v-model="form.nisn" type="text" inputmode="numeric" :placeholder="publicText('copy.vue_alumni_portal', 'placeholder_031', '10 digit NISN')" />
                        </FormField>
                        <FormField id="al-name" :label="publicText('copy.vue_alumni_portal', 'label_10003', 'Nama Lengkap Siswa / Alumni')" :error="form.errors.full_name" required>
                            <input id="al-name" v-model="form.full_name" type="text" :placeholder="publicText('copy.vue_alumni_portal', 'placeholder_032', 'Nama lengkap sesuai ijazah')" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" />
                        </FormField>
                        <FormField id="al-year" :label="publicText('copy.vue_alumni_portal', 'label_10004', 'Tahun Kelulusan')" :error="form.errors.graduation_year" required>
                            <select id="al-year" v-model="form.graduation_year" required>
                                <option value="">{{ publicText("copy.vue_alumni_portal", "text_018", "-- Pilih Tahun Lulus --") }}</option>
                                <option v-for="year in graduationYears" :key="year" :value="year">{{ publicText("copy.vue_alumni_portal", "text_9001", "Lulusan") }} {{ year }}</option>
                            </select>
                        </FormField>
                        <FormField id="al-major" :label="publicText('copy.vue_alumni_portal', 'label_10005', 'Jurusan / Peminatan')">
                            <input id="al-major" v-model="form.major_or_class" type="text" :placeholder="publicText('copy.vue_alumni_portal', 'placeholder_033', 'MIPA / IPS / Keagamaan')" />
                        </FormField>
                        <FormField id="al-phone" :label="publicText('copy.vue_alumni_portal', 'label_10006', 'Nomor WhatsApp Aktif')" :error="form.errors.phone">
                            <input id="al-phone" v-model="form.phone" type="tel" :placeholder="publicText('copy.vue_alumni_portal', 'placeholder_034', '08xx-xxxx-xxxx')" />
                        </FormField>
                        <FormField id="al-email" :label="publicText('copy.vue_alumni_portal', 'label_10007', 'Alamat Email')" :error="form.errors.email">
                            <input id="al-email" v-model="form.email" type="email" :placeholder="publicText('copy.vue_alumni_portal', 'placeholder_10008', 'email@gmail.com')" />
                        </FormField>
                        <FormField id="al-diploma" :label="publicText('copy.vue_alumni_portal', 'label_10009', 'Nomor Seri Ijazah')" :error="form.errors.diploma_serial">
                            <input id="al-diploma" v-model="form.diploma_serial" type="text" maxlength="100" :placeholder="publicText('copy.vue_alumni_portal', 'placeholder_035', 'DN-xx/MA/xxxx/xxxxxx')" />
                        </FormField>
                        <FormField id="al-proof" :label="publicText('copy.vue_alumni_portal', 'label_10010', 'Scan Ijazah / SKL Asli')" :error="form.errors.proof_file" :hint="publicText('copy.vue_alumni_portal', 'hint_10011', 'PDF / JPG / PNG / WebP, maks. 5 MB')">
                            <input id="al-proof" type="file" accept=".pdf,.jpg,.jpeg,.png,.webp" @change="pickProof" />
                        </FormField>
                    </div>

                    <h3 class="alumni-legend"><i class="fa-solid fa-briefcase text-green-600" aria-hidden="true"></i> {{ publicText("copy.vue_alumni_portal", "text_019", "2. Aktivitas & Status Terkini") }}</h3>
                    <div class="alumni-fields">
                        <FormField id="al-status" :label="publicText('copy.vue_alumni_portal', 'label_10012', 'Status Saat Ini')" :error="form.errors.current_status" required>
                            <select id="al-status" v-model="form.current_status" required>
                                <option value="">{{ publicText("copy.vue_alumni_portal", "text_020", "-- Pilih Status --") }}</option>
                                <option v-for="s in statusOptions" :key="s.value" :value="s.value">{{ s.label }}</option>
                            </select>
                        </FormField>
                        <FormField id="al-inst" :label="publicText('copy.vue_alumni_portal', 'label_10013', 'Nama Perusahaan / Kampus / Nama Usaha')">
                            <input id="al-inst" v-model="form.institution_or_company" type="text" :placeholder="publicText('copy.vue_alumni_portal', 'placeholder_036', 'Nama perguruan tinggi atau perusahaan')" />
                        </FormField>
                        <FormField id="al-pos" :label="publicText('copy.vue_alumni_portal', 'label_10014', 'Jabatan / Posisi / Program Studi')">
                            <input id="al-pos" v-model="form.position_or_program" type="text" :placeholder="publicText('copy.vue_alumni_portal', 'placeholder_037', 'Jabatan atau program studi')" />
                        </FormField>
                        <FormField id="al-location" :label="publicText('copy.vue_alumni_portal', 'label_10015', 'Kota / Lokasi Tempat Bekerja atau Kuliah')" :error="form.errors.activity_location">
                            <input id="al-location" v-model="form.activity_location" type="text" maxlength="150" :placeholder="publicText('copy.vue_alumni_portal', 'placeholder_038', 'Kota atau kabupaten lokasi aktivitas')" />
                        </FormField>
                    </div>

                    <h3 class="alumni-legend"><i class="fa-solid fa-share-nodes text-cyan-600" aria-hidden="true"></i> {{ publicText("copy.vue_alumni_portal", "text_021", "3. Kontak Tambahan & Media Sosial") }}</h3>
                    <div class="alumni-fields">
                        <FormField class="alumni-field-wide" id="al-residence" :label="publicText('copy.vue_alumni_portal', 'label_10016', 'Kota Domisili / Tempat Tinggal Sekarang')" :error="form.errors.residence_city">
                            <input id="al-residence" v-model="form.residence_city" type="text" maxlength="150" :placeholder="publicText('copy.vue_alumni_portal', 'placeholder_039', 'Kota, Provinsi')" />
                        </FormField>
                        <FormField id="al-linkedin" :label="publicText('copy.vue_alumni_portal', 'label_10017', 'Profil LinkedIn')" :error="form.errors.linkedin_url">
                            <input id="al-linkedin" v-model="form.linkedin_url" type="url" maxlength="255" :placeholder="publicText('copy.vue_alumni_portal', 'placeholder_040', 'https://linkedin.com/in/username')" />
                        </FormField>
                        <FormField id="al-instagram" :label="publicText('copy.vue_alumni_portal', 'label_10018', 'Akun Instagram')" :error="form.errors.instagram_handle">
                            <input id="al-instagram" v-model="form.instagram_handle" type="text" maxlength="50" :placeholder="publicText('copy.vue_alumni_portal', 'placeholder_10019', '@username')" />
                        </FormField>
                    </div>

                    <h3 class="alumni-legend"><i class="fa-solid fa-camera text-amber-500" aria-hidden="true"></i> {{ publicText("copy.vue_alumni_portal", "text_022", "4. Foto Profil & Testimoni Almamater") }}</h3>
                    <div class="alumni-fields">
                    <FormField id="al-photo" :label="publicText('copy.vue_alumni_portal', 'label_10020', 'Foto Profil Alumni')" :error="form.errors.photo_file" :hint="profile?.photo_document_id ? 'Foto profil tersimpan.' : 'JPG / PNG / WebP, maks. 5 MB'">
                        <input id="al-photo" type="file" accept="image/jpeg,image/png,image/webp" @change="pickPhoto" />
                    </FormField>
                    <FormField id="al-testimonial" :label="publicText('copy.vue_alumni_portal', 'label_10021', 'Testimoni untuk Almamater')">
                        <textarea id="al-testimonial" v-model="form.testimonial" rows="3" :placeholder="publicText('copy.vue_alumni_portal', 'placeholder_041', 'Tuliskan pengalaman atau pesan motivasi bagi adik kelas…')" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm" />
                    </FormField>
                    </div>

                    <div class="rounded-xl border border-slate-200 bg-slate-50 p-4 space-y-2 text-sm">
                        <p class="font-semibold text-slate-800">{{ publicText("copy.vue_alumni_portal", "text_023", "Preferensi Privasi & Persetujuan Publikasi Direktori") }}</p>
                        <label class="flex items-center gap-2"><input v-model="form.opt_in_directory" type="checkbox" /> {{ publicText("copy.vue_alumni_portal", "text_024", "Tampilkan profil saya di Direktori Alumni (setelah moderasi admin)") }}</label>
                        <label class="flex items-center gap-2"><input v-model="form.opt_in_career" type="checkbox" /> {{ publicText("copy.vue_alumni_portal", "text_025", "Tampilkan informasi instansi/karier/beasiswa") }}</label>
                        <label class="flex items-center gap-2"><input v-model="form.opt_in_testimonial" type="checkbox" /> {{ publicText("copy.vue_alumni_portal", "text_026", "Tampilkan testimoni saya") }}</label>
                        <label class="flex items-center gap-2"><input v-model="form.opt_in_contact" type="checkbox" /> {{ publicText("copy.vue_alumni_portal", "text_027", "Izinkan publikasi email/kontak profesional") }}</label>
                    </div>

                    <AppButton v-if="authenticatedAlumni" type="submit" :disabled="form.processing">
                        {{ form.processing ? 'Menyimpan...' : 'Simpan Profil Alumni' }}
                    </AppButton>
                    </fieldset>
                    <a v-if="!authenticatedAlumni" :href="publicText('copy.vue_alumni_portal', 'href_042', '/layanan/ptsp/akun?return_to=/layanan/tracer-alumni')" class="mt-5 inline-block rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white">{{ publicText("copy.vue_alumni_portal", "text_028", "Masuk sebagai Alumni untuk mengisi formulir") }}</a>
                </form>
            </section>

        </main>
    </div>
</template>

<style scoped>
.alumni-hero {
    padding: 45px 16px 50px;
    border-radius: 0 0 var(--public-radius-md) var(--public-radius-md);
    background: linear-gradient(135deg, var(--public-deep), var(--public-primary));
    box-shadow: var(--public-shadow);
    text-align: center;
    color: var(--public-on-deep);
}
.alumni-hero-badge { display: inline-block; border: 1px solid color-mix(in srgb, var(--public-accent) 45%, transparent); border-radius: 999px; background: color-mix(in srgb, var(--public-accent) 18%, transparent); padding: 5px 16px; color: var(--public-accent); font-size: var(--type-xs); font-weight: var(--weight-bold); }
.alumni-hero h1 { margin: 10px 0 4px; color: var(--public-on-deep); font-size: clamp(22px, 3vw, 28px); font-weight: var(--weight-bold); }
.alumni-hero-description { color: var(--public-on-deep-muted); font-size: var(--type-sm); }
.alumni-container { width: 90%; max-width: 1200px; margin: 25px auto 0; padding-bottom: 40px; }
.ika-kta-info { margin-block: 20px; padding: 16px; border: 1px solid var(--public-line); border-radius: var(--public-radius-md); background: var(--public-surface-alt); }
.ika-kta-info h3 { font-weight: var(--weight-bold); }
.ika-kta-info p { color: var(--public-muted); font-size: var(--type-sm); }
.alumni-ika, .alumni-tabs, .alumni-panel { border: 1px solid var(--public-line); box-shadow: var(--public-shadow); }
.alumni-ika { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 16px; border-radius: var(--public-radius-md); background: var(--public-deep); padding: 24px 28px; color: var(--public-on-deep); }
.alumni-ika span, .alumni-ika a { border-radius: var(--public-radius-sm); background: var(--public-accent); color: var(--mix-deep); }
.alumni-ika span { padding: 2px 12px; font-size: var(--type-xs); font-weight: var(--weight-bold); }
.alumni-ika h2, .alumni-panel h2 { font-size: var(--type-xl); font-weight: var(--weight-semibold); }
.alumni-ika p, .alumni-panel header p { font-size: var(--type-xs); color: var(--public-muted); }
.alumni-ika p { color: var(--public-on-deep-muted); }
.alumni-ika a { padding: 9px 16px; font-size: var(--type-sm); }
.alumni-tabs { display: flex; flex-wrap: wrap; margin: 25px 0 35px; border-radius: var(--public-radius-md); padding: 6px; background: var(--public-surface); }
.alumni-tabs a { flex: 1 1 max-content; border-radius: var(--public-radius-sm); padding: 12px 14px; text-align: center; font-size: var(--type-sm); font-weight: var(--weight-bold); }
.alumni-tabs a[aria-current] { background: var(--public-primary); color: var(--public-on-deep); }
.alumni-panel { border-radius: var(--public-radius-md); background: var(--public-surface); padding: clamp(18px, 3.5vw, 35px); }
.alumni-form-heading { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 8px 16px; }
.alumni-integration { display: inline-flex; align-items: center; gap: 5px; border: 1px solid var(--public-line); border-radius: var(--public-radius-sm); background: var(--public-surface-alt); padding: 4px 12px; color: var(--public-muted); font-size: var(--type-xs); font-weight: var(--weight-bold); }
.alumni-lookup { display: grid; grid-template-columns: auto minmax(0, 1fr); align-items: center; gap: 13px; margin: 20px 0 36px; padding: 14px 13px 13px 20px; border: 1px solid var(--public-line-strong); border-radius: var(--public-radius-md); background: var(--primary-soft); }
.alumni-lookup-icon { display: grid; width: 48px; height: 48px; place-items: center; border-radius: var(--public-radius-sm); background: var(--public-primary); color: var(--public-on-deep); font-size: var(--type-xl); }
.alumni-lookup label { display: block; margin-bottom: 4px; font-size: var(--type-sm); font-weight: var(--weight-bold); }
.alumni-lookup-controls { display: flex; }
.alumni-lookup input { flex: 1; min-width: 0; border: 1px solid var(--public-line-strong); border-radius: var(--public-radius-sm) 0 0 var(--public-radius-sm); background: var(--public-surface); padding: 12px 15px; font-size: var(--type-sm); }
.alumni-lookup button { border-radius: 0 var(--public-radius-sm) var(--public-radius-sm) 0; background: var(--public-primary); padding: 12px 16px; color: var(--public-on-deep); font-size: var(--type-sm); font-weight: var(--weight-bold); }
.alumni-legend { display: flex; align-items: center; gap: 8px; width: 100%; margin-bottom: 20px; padding: 0 0 12px; border-bottom: 1px solid var(--public-line); font-weight: var(--weight-bold); }
h3.alumni-legend { margin-top: 30px; }
.alumni-fields { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 16px 30px; }
.alumni-fields :is(input, select) { width: 100%; min-height: 48px; border: 1px solid var(--public-line-strong); border-radius: var(--public-radius-sm); background: var(--public-surface); padding: 10px 15px; font-size: var(--type-sm); }
.alumni-fields input[type="file"] { padding: 4px; }
.alumni-field-wide { grid-column: 1 / -1; }
@media (max-width: 560px) {
    .alumni-fields { grid-template-columns: minmax(0, 1fr); gap: 12px; }
    .alumni-lookup { grid-template-columns: minmax(0, 1fr); padding: 12px; }
    .alumni-lookup-icon { display: none; }
    .alumni-lookup button { padding-inline: 10px; }
}
</style>
