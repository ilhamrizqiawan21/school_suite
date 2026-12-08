<script setup lang="ts">
import { usePublicContentText } from '@/composables/usePublicContentText';
import { Link, router, useForm } from '@inertiajs/vue3';
import Head from '@/components/PublicHead.vue';
import { computed, ref } from 'vue';
import FormField from '@/components/FormField.vue';
import PublicHeader from '@/components/PublicHeader.vue';
import { publicThemeStyle } from '@/composables/publicTheme';

const props = defineProps<{
    school: { name: string; logo_url?: string | null; theme?: { primary?: string | null } };
    contentBlocks?: Record<string, Record<string, any>>;
    urgencyOptions: { value: string; label: string }[];
}>();

const themeStyle = computed(() => publicThemeStyle(props.school.theme));
const quickTrackCode = ref('');
const quickTrackError = ref('');

const form = useForm({
    agency_name: '',
    contact_person: '',
    contact_position: '',
    contact_phone: '',
    contact_email: '',
    letter_number: '',
    letter_date: '',
    urgency: 'ordinary',
    classification: 'Umum',
    subject: '',
    summary: '',
    primary_pdf: null as File | null,
    supporting_files: [] as File[],
    verification_secret: '',
    statement_accepted: false,
    idempotency_key: `srt-${Date.now()}-${Math.random().toString(36).slice(2, 8)}`,
});

const onPrimaryPdfChange = (event: Event) => {
    const input = event.target as HTMLInputElement;
    form.primary_pdf = input.files?.[0] ?? null;
};

const onSupportingChange = (event: Event) => {
    const input = event.target as HTMLInputElement;
    form.supporting_files = Array.from(input.files ?? []);
};

const submit = () => {
    form.post('/layanan/surat-dinas', { forceFormData: true });
};

const submitQuickTrack = () => {
    const code = quickTrackCode.value.trim();
    if (!code) {
        quickTrackError.value = 'Masukkan kode tiket atau nomor surat terlebih dahulu.';
        return;
    }

    quickTrackError.value = '';
    router.get('/lacak', {
        code,
        category: 'surat_eksternal',
    });
};
const publicText = usePublicContentText();
</script>

<template>
    <Head :title="`Kirim Surat Dinas Eksternal — ${school.name}`" />
    <main class="public-site public-portal-page" data-madrasah-service="external-letter" :style="themeStyle">
        <PublicHeader :school="school" />

        <header v-if="contentBlocks?.['external_letter.hero']?.visible !== false" class="surat-hero-mesh parity-letter-hero">
            <div class="hero-dot-grid" aria-hidden="true" />
            <div class="hero-inner">
                <div class="parity-letter-copy">
                    <p class="surat-service-label">
                        <span class="pulse-dot" aria-hidden="true" />
                        <span>{{ publicText("copy.vue_services_externalletter", "text_001", "KANAL DINAS RESMI TERVERIFIKASI") }}</span>
                        <span aria-hidden="true">•</span>
                        <span class="label-sub">{{ publicText("copy.vue_services_externalletter", "text_002", "Persuratan Eksternal") }}</span>
                    </p>
                    <h1>
                        {{ contentBlocks?.['external_letter.hero']?.title ?? 'Penerimaan & Agenda Digital' }}
                        <span class="hero-title-highlight">{{ contentBlocks?.['external_letter.hero']?.highlight ?? 'Surat Kedinasan Eksternal' }}</span>
                    </h1>
                    <p class="hero-lead">
                        {{ contentBlocks?.['external_letter.hero']?.lead ?? `Fasilitas resmi bagi instansi pemerintah, lembaga pendidikan, dan organisasi mitra untuk mengirimkan surat dinas secara langsung ke meja Tata Usaha ${school.name}. Teragendakan otomatis, aman, dan dapat dilacak secara real-time.` }}
                    </p>

                    <div class="workflow-steps" :aria-label="publicText('copy.vue_services_externalletter', 'aria_label_038', 'Alur layanan surat dinas')">
                        <div class="workflow-step">
                            <span class="workflow-step-label">{{ publicText("copy.vue_services_externalletter", "text_003", "Tahap 1") }}</span>
                            <p><i class="fa-solid fa-file-pdf step-icon--amber" aria-hidden="true"></i> {{ publicText("copy.vue_services_externalletter", "text_004", "Unggah Scan PDF") }}</p>
                        </div>
                        <div class="workflow-step">
                            <span class="workflow-step-label">{{ publicText("copy.vue_services_externalletter", "text_005", "Tahap 2") }}</span>
                            <p><i class="fa-solid fa-qrcode step-icon--emerald" aria-hidden="true"></i> {{ publicText("copy.vue_services_externalletter", "text_006", "Resi & QR Tiket") }}</p>
                        </div>
                        <div class="workflow-step">
                            <span class="workflow-step-label">{{ publicText("copy.vue_services_externalletter", "text_007", "Tahap 3") }}</span>
                            <p><i class="fa-solid fa-stamp step-icon--blue" aria-hidden="true"></i> {{ publicText("copy.vue_services_externalletter", "text_008", "Disposisi Pimpinan") }}</p>
                        </div>
                        <div class="workflow-step">
                            <span class="workflow-step-label">{{ publicText("copy.vue_services_externalletter", "text_009", "Tahap 4") }}</span>
                            <p><i class="fa-solid fa-magnifying-glass-chart step-icon--emerald" aria-hidden="true"></i> {{ publicText("copy.vue_services_externalletter", "text_010", "Lacak Real-Time") }}</p>
                        </div>
                    </div>

                    <div class="hero-links">
                        <a :href="publicText('copy.vue_services_externalletter', 'href_039', '#external-letter-form-title')" class="hero-btn hero-btn--primary">
                            <i class="fa-solid fa-paper-plane" aria-hidden="true"></i>
                            <span>{{ publicText("copy.vue_services_externalletter", "text_011", "Buat Pengiriman Surat Baru") }}</span>
                        </a>
                        <Link href="/lacak?category=surat_eksternal" class="hero-btn hero-btn--secondary">
                            <i class="fa-solid fa-magnifying-glass-chart" aria-hidden="true"></i>
                            <span>{{ publicText("copy.vue_services_externalletter", "text_012", "Lacak Status Surat (Tracking)") }}</span>
                        </Link>
                    </div>
                </div>

                <aside class="letter-sidebar">
                    <article class="glass-sidebar-card">
                        <div class="sidebar-card-head">
                            <div class="sidebar-card-title-wrap">
                                <i class="fa-solid fa-shield-halved sidebar-shield-icon" aria-hidden="true"></i>
                                <h2 class="sidebar-title">{{ publicText("copy.vue_services_externalletter", "text_013", "Standar Layanan Administrasi") }}</h2>
                            </div>
                            <span class="sidebar-badge">{{ publicText("copy.vue_services_externalletter", "text_014", "ISO 9001 Terpadu") }}</span>
                        </div>

                        <ul class="sidebar-list">
                            <li>
                                <span class="sidebar-icon sidebar-icon--emerald"><i class="fa-solid fa-clock-rotate-left" aria-hidden="true"></i></span>
                                <div>
                                    <strong>{{ publicText("copy.vue_services_externalletter", "text_015", "Pencatatan Agenda Otomatis") }}</strong>
                                    <span>{{ publicText("copy.vue_services_externalletter", "text_016", "Setiap surat resmi langsung memperoleh nomor agenda Tata Usaha & resi digital.") }}</span>
                                </div>
                            </li>
                            <li>
                                <span class="sidebar-icon sidebar-icon--amber"><i class="fa-solid fa-fingerprint" aria-hidden="true"></i></span>
                                <div>
                                    <strong>{{ publicText("copy.vue_services_externalletter", "text_017", "Otoritas Tanda Terima Digital") }}</strong>
                                    <span>{{ publicText("copy.vue_services_externalletter", "text_018", "Pengirim memperoleh Tanda Terima Elektronik resmi dengan Kode Tiket & PIN pelacakan.") }}</span>
                                </div>
                            </li>
                            <li>
                                <span class="sidebar-icon sidebar-icon--blue"><i class="fa-solid fa-book-bookmark" aria-hidden="true"></i></span>
                                <div>
                                    <strong>{{ publicText("copy.vue_services_externalletter", "text_019", "Tanpa Biaya (Rp 0,-)") }}</strong>
                                    <span>{{ publicText("copy.vue_services_externalletter", "text_020", "Seluruh layanan penerimaan surat dinas bebas biaya dan diproses oleh Tata Usaha.") }}</span>
                                </div>
                            </li>
                        </ul>

                        <form class="quick-track-box" @submit.prevent="submitQuickTrack">
                            <label for="quick-track-input" class="quick-track-label">
                                <i class="fa-solid fa-bolt" aria-hidden="true"></i>
                                <span>{{ publicText("copy.vue_services_externalletter", "text_021", "Cek Cepat Status Surat:") }}</span>
                            </label>
                            <div class="quick-track-row">
                                <input
                                    id="quick-track-input"
                                    v-model="quickTrackCode"
                                    type="text"
                                    :placeholder="publicText('copy.vue_services_externalletter', 'placeholder_040', 'Ketik Kode Tiket (SRT-...)...')"
                                />
                                <button type="submit" :aria-label="publicText('copy.vue_services_externalletter', 'aria_label_041', 'Lacak surat')">
                                    <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                                </button>
                            </div>
                            <p v-if="quickTrackError" class="quick-track-error" role="alert">{{ quickTrackError }}</p>
                        </form>

                        <div class="sidebar-footer-row">
                            <span>{{ publicText("copy.vue_services_externalletter", "text_022", "Butuh bantuan langsung?") }}</span>
                            <Link href="/kontak" class="sidebar-contact-link">{{ publicText("copy.vue_services_externalletter", "text_023", "Hubungi Tata Usaha →") }}</Link>
                        </div>
                    </article>
                </aside>
            </div>
        </header>

        <section class="portal-container parity-letter-main">
            <div class="letter-layout parity-letter-form">
                <form class="bento-form-grid" @submit.prevent="submit">
                    <section class="portal-card bento-card bento-card--agency" aria-labelledby="external-letter-form-title">
                        <div class="bento-card-header">
                            <div class="bento-icon bento-icon--emerald">
                                <i class="fa-solid fa-landmark-dome" aria-hidden="true"></i>
                            </div>
                            <div>
                                <h2 id="external-letter-form-title" class="service-form-title">{{ publicText("copy.vue_services_externalletter", "text_024", "1. Lembaga Pengirim") }}</h2>
                                <p class="bento-subtitle">{{ publicText("copy.vue_services_externalletter", "text_025", "Data instansi asal & narahubung resmi") }}</p>
                            </div>
                        </div>

                        <div class="agency-fields">
                            <FormField id="ext-agency" :label="publicText('copy.vue_services_externalletter', 'label_10001', 'Nama Instansi / Lembaga Pengirim')" required :error="form.errors.agency_name" v-slot="{ inputId, describedBy, invalid }">
                                <input :id="inputId" v-model="form.agency_name" type="text" required :placeholder="publicText('copy.vue_services_externalletter', 'placeholder_042', 'Dinas Pendidikan / Kementerian Agama')" :aria-describedby="describedBy" :aria-invalid="invalid" />
                            </FormField>

                            <FormField id="ext-contact-person" :label="publicText('copy.vue_services_externalletter', 'label_10002', 'Nama Narahubung')" required :error="form.errors.contact_person" v-slot="{ inputId, describedBy, invalid }">
                                <input :id="inputId" v-model="form.contact_person" type="text" required :placeholder="publicText('copy.vue_services_externalletter', 'placeholder_043', 'Nama lengkap narahubung / PIC')" :aria-describedby="describedBy" :aria-invalid="invalid" />
                            </FormField>

                            <FormField id="ext-contact-pos" :label="publicText('copy.vue_services_externalletter', 'label_10003', 'Jabatan Narahubung')" required :error="form.errors.contact_position" v-slot="{ inputId, describedBy, invalid }">
                                <input :id="inputId" v-model="form.contact_position" type="text" required :placeholder="publicText('copy.vue_services_externalletter', 'placeholder_044', 'Kasubbag Tata Usaha / Staf')" :aria-describedby="describedBy" :aria-invalid="invalid" />
                            </FormField>

                            <FormField id="ext-contact-phone" :label="publicText('copy.vue_services_externalletter', 'label_10004', 'Nomor Telepon / WhatsApp Narahubung')" required :error="form.errors.contact_phone" v-slot="{ inputId, describedBy, invalid }">
                                <input :id="inputId" v-model="form.contact_phone" type="text" required :placeholder="publicText('copy.vue_services_externalletter', 'placeholder_045', '08xxxxxxxxxx')" :aria-describedby="describedBy" :aria-invalid="invalid" />
                            </FormField>

                            <FormField id="ext-contact-email" :label="publicText('copy.vue_services_externalletter', 'label_10005', 'Email Narahubung (Opsional)')" :error="form.errors.contact_email" v-slot="{ inputId, describedBy, invalid }">
                                <input :id="inputId" v-model="form.contact_email" type="email" :placeholder="publicText('copy.vue_services_externalletter', 'placeholder_10006', 'persuratan@instansi.go.id')" :aria-describedby="describedBy" :aria-invalid="invalid" />
                            </FormField>
                        </div>
                    </section>

                    <section class="portal-card bento-card bento-card--letter" aria-labelledby="external-letter-spec-title">
                        <div class="bento-card-header">
                            <div class="bento-icon bento-icon--amber">
                                <i class="fa-solid fa-envelope-open-text" aria-hidden="true"></i>
                            </div>
                            <div>
                                <h2 id="external-letter-spec-title" class="service-form-title">{{ publicText("copy.vue_services_externalletter", "text_026", "2. Spesifikasi Surat Dinas") }}</h2>
                                <p class="bento-subtitle">{{ publicText("copy.vue_services_externalletter", "text_027", "Nomor, perihal, dan derajat kepentingan surat") }}</p>
                            </div>
                        </div>

                        <div class="form-grid">
                            <div class="full-span">
                                <FormField id="ext-letter-number" :label="publicText('copy.vue_services_externalletter', 'label_10007', 'Nomor Surat Dinas')" required :error="form.errors.letter_number" v-slot="{ inputId, describedBy, invalid }">
                                    <input :id="inputId" v-model="form.letter_number" type="text" required :placeholder="publicText('copy.vue_services_externalletter', 'placeholder_046', '421/104/DISDIK/2026')" :aria-describedby="describedBy" :aria-invalid="invalid" />
                                </FormField>
                            </div>

                            <FormField id="ext-letter-date" :label="publicText('copy.vue_services_externalletter', 'label_10008', 'Tanggal Surat')" required :error="form.errors.letter_date" v-slot="{ inputId, describedBy, invalid }">
                                <input :id="inputId" v-model="form.letter_date" type="date" required :aria-describedby="describedBy" :aria-invalid="invalid" />
                            </FormField>

                            <FormField id="ext-urgency" :label="publicText('copy.vue_services_externalletter', 'label_10009', 'Sifat / Urgensi Surat')" required :error="form.errors.urgency" v-slot="{ inputId, describedBy, invalid }">
                                <select :id="inputId" v-model="form.urgency" :aria-describedby="describedBy" :aria-invalid="invalid">
                                    <option v-for="opt in urgencyOptions" :key="opt.value" :value="opt.value">{{ opt.label }}</option>
                                </select>
                            </FormField>

                            <FormField id="ext-classification" :label="publicText('copy.vue_services_externalletter', 'label_10010', 'Klasifikasi Surat')" :error="form.errors.classification" v-slot="{ inputId, describedBy, invalid }">
                                <input :id="inputId" v-model="form.classification" type="text" :aria-describedby="describedBy" :aria-invalid="invalid" />
                            </FormField>

                            <FormField id="ext-secret" :label="publicText('copy.vue_services_externalletter', 'label_10011', 'PIN Verifikasi Tanda Terima (Opsional)')" :hint="publicText('copy.vue_services_externalletter', 'hint_10012', 'Kosongkan untuk PIN otomatis 6 digit.')" :error="form.errors.verification_secret" v-slot="{ inputId, describedBy, invalid }">
                                <input :id="inputId" v-model="form.verification_secret" type="text" minlength="4" maxlength="24" :placeholder="publicText('copy.vue_services_externalletter', 'placeholder_047', '4–24 karakter')" :aria-describedby="describedBy" :aria-invalid="invalid" />
                            </FormField>

                            <div class="full-span">
                                <FormField id="ext-subject" :label="publicText('copy.vue_services_externalletter', 'label_10013', 'Perihal Surat')" required :error="form.errors.subject" v-slot="{ inputId, describedBy, invalid }">
                                    <input :id="inputId" v-model="form.subject" type="text" required :placeholder="publicText('copy.vue_services_externalletter', 'placeholder_048', 'Undangan Rapat Koordinasi / Permohonan Narasumber')" :aria-describedby="describedBy" :aria-invalid="invalid" />
                                </FormField>
                            </div>

                            <div class="full-span">
                                <FormField id="ext-summary" :label="publicText('copy.vue_services_externalletter', 'label_10014', 'Ringkasan Isi Surat')" required :error="form.errors.summary" v-slot="{ inputId, describedBy, invalid }">
                                    <textarea :id="inputId" v-model="form.summary" rows="3" required :placeholder="publicText('copy.vue_services_externalletter', 'placeholder_049', 'Tuliskan intisari isi surat atau jadwal pelaksanaan kegiatan...')" :aria-describedby="describedBy" :aria-invalid="invalid" />
                                </FormField>
                            </div>
                        </div>
                    </section>

                    <section class="portal-card bento-card bento-card--files full-span" aria-labelledby="external-letter-files-title">
                        <div class="bento-card-header bento-card-header--split">
                            <div class="bento-card-title-group">
                                <div class="bento-icon bento-icon--blue">
                                    <i class="fa-solid fa-cloud-arrow-up" aria-hidden="true"></i>
                                </div>
                                <div>
                                    <h2 id="external-letter-files-title" class="service-form-title">{{ publicText("copy.vue_services_externalletter", "text_028", "3. Berkas Dokumen Resmi") }}</h2>
                                    <p class="bento-subtitle">{{ publicText("copy.vue_services_externalletter", "text_029", "Unggah file pindaian resmi (Scan) bertanda tangan & stempel sah") }}</p>
                                </div>
                            </div>
                            <span class="security-pill">
                                <i class="fa-solid fa-shield-halved" aria-hidden="true"></i> {{ publicText("copy.vue_services_externalletter", "text_030", "Enkripsi Data Aman") }}
                            </span>
                        </div>

                        <div class="dropzone-grid">
                            <div class="dropzone-box dropzone-box--primary">
                                <div class="dropzone-icon dropzone-icon--pdf">
                                    <i class="fa-solid fa-file-pdf" aria-hidden="true"></i>
                                </div>
                                <FormField id="ext-primary-pdf" class="dropzone-field dropzone-field--primary" :label="publicText('copy.vue_services_externalletter', 'label_10015', 'Unggah Berkas Surat Utama (PDF)')" :hint="publicText('copy.vue_services_externalletter', 'hint_10016', 'Wajib PDF pindaian resmi bertanda tangan & stempel basah (Maks. 5 MB)')" required :error="form.errors.primary_pdf" v-slot="{ inputId, describedBy, invalid }">
                                    <input :id="inputId" type="file" accept=".pdf" required :aria-describedby="describedBy" :aria-invalid="invalid" @change="onPrimaryPdfChange" />
                                </FormField>
                                <p v-if="form.primary_pdf" class="file-preview-pill file-preview-pill--emerald">
                                    <i class="fa-solid fa-file-pdf" aria-hidden="true"></i>
                                    <span>{{ publicText("copy.vue_services_externalletter", "text_9001", "Terpilih:") }} {{ form.primary_pdf.name }}</span>
                                </p>
                            </div>

                            <div class="dropzone-box dropzone-box--secondary">
                                <div class="dropzone-icon dropzone-icon--attach">
                                    <i class="fa-solid fa-paperclip" aria-hidden="true"></i>
                                </div>
                                <FormField id="ext-supporting" class="dropzone-field dropzone-field--secondary" :label="publicText('copy.vue_services_externalletter', 'label_10017', 'Lampiran Pendukung (Opsional)')" :hint="publicText('copy.vue_services_externalletter', 'hint_10018', 'Berkas pelengkap maks. 5 berkas (PDF, JPG, PNG, WEBP)')" :error="form.errors.supporting_files" v-slot="{ inputId, describedBy, invalid }">
                                    <input :id="inputId" type="file" multiple accept=".pdf,.jpg,.jpeg,.png,.webp" :aria-describedby="describedBy" :aria-invalid="invalid" @change="onSupportingChange" />
                                </FormField>
                                <p v-if="form.supporting_files.length > 0" class="file-preview-pill">
                                    <i class="fa-solid fa-paperclip" aria-hidden="true"></i>
                                    <span>{{ publicText("copy.vue_services_externalletter", "text_9002", "Terpilih (") }}{{ form.supporting_files.length }}): {{ form.supporting_files.map((f) => f.name).join(', ') }}</span>
                                </p>
                            </div>
                        </div>

                        <div class="statement-box">
                            <label class="checkbox-label">
                                <input v-model="form.statement_accepted" type="checkbox" />
                                <span><strong>{{ publicText("copy.vue_services_externalletter", "text_031", "Pernyataan Keabsahan:") }}</strong> {{ publicText("copy.vue_services_externalletter", "text_9003", "Saya menyatakan surat dinas beserta lampiran yang dikirimkan resmi dan sah dari instansi pengirim, serta bersedia dikonfirmasi oleh Tata Usaha") }} {{ school.name }}.</span>
                            </label>
                            <p v-if="form.errors.statement_accepted" class="field-error" role="alert">{{ form.errors.statement_accepted }}</p>
                        </div>

                        <div class="submit-footer-row">
                            <p class="submit-note">
                                <i class="fa-solid fa-certificate" aria-hidden="true"></i>
                                <span>{{ publicText("copy.vue_services_externalletter", "text_032", "Resi digital bertanda terima resmi terbit seketika setelah surat dikirim.") }}</span>
                            </p>
                            <button type="submit" class="submit-btn-gradient" :disabled="form.processing">
                                <i class="fa-solid fa-paper-plane" aria-hidden="true"></i>
                                <span>{{ publicText("copy.vue_services_externalletter", "text_033", "Kirim Surat & Terbitkan Tanda Terima") }}</span>
                            </button>
                        </div>
                    </section>
                </form>
            </div>
        </section>

        <footer class="surat-footer">
            <div class="surat-footer-inner">
                <div class="surat-footer-brand">
                    <img v-if="school.logo_url" :src="school.logo_url" :alt="school.name" class="surat-footer-logo" />
                    <div>
                        <p class="surat-footer-title">{{ publicText("copy.vue_services_externalletter", "text_9004", "© 2026 Tata Usaha") }} {{ school.name }}</p>
                        <p class="surat-footer-sub">{{ publicText("copy.vue_services_externalletter", "text_034", "Sistem Informasi Akademik & Persuratan Terintegrasi") }}</p>
                    </div>
                </div>
                <nav class="surat-footer-links" :aria-label="publicText('copy.vue_services_externalletter', 'aria_label_050', 'Tautan cepat persuratan')">
                    <Link href="/">{{ publicText("copy.vue_services_externalletter", "text_035", "Beranda") }}</Link>
                    <Link href="/layanan/ptsp">{{ publicText("copy.vue_services_externalletter", "text_036", "Layanan PTSP") }}</Link>
                    <Link href="/login" class="surat-footer-login">{{ publicText("copy.vue_services_externalletter", "text_037", "Login Pegawai") }}</Link>
                </nav>
            </div>
        </footer>
    </main>
</template>

<style scoped>
.public-portal-page { min-height: 100vh; background: var(--public-paper); color: var(--public-ink); }

.parity-letter-hero {
    position: relative;
    overflow: hidden;
    padding: 2.5rem 1rem 4rem;
    border-radius: 0;
    background: linear-gradient(135deg, var(--public-deep) 0%, var(--public-primary) 100%);
    color: var(--public-on-deep);
}

.hero-dot-grid {
    display: none;
}

.hero-inner {
    position: relative;
    z-index: 1;
    width: min(1280px, 100%);
    margin-inline: auto;
    padding-inline: .5rem;
    display: grid;
    grid-template-columns: minmax(0, 1fr);
    gap: 2rem;
    align-items: center;
}

@media (min-width: 1024px) {
    .hero-inner {
        grid-template-columns: minmax(0, 7fr) minmax(0, 5fr);
    }
}

.parity-letter-copy {
    display: grid;
    gap: 1rem;
    text-align: left;
}

.surat-service-label {
    width: fit-content;
    display: inline-flex;
    align-items: center;
    gap: .625rem;
    margin: 0;
    padding: .375rem .875rem;
    border-radius: 999px;
    background: color-mix(in srgb, var(--mix-deep) 60%, transparent);
    border: 1px solid color-mix(in srgb, var(--public-accent) 45%, transparent);
    color: var(--public-accent);
    font-size: var(--type-xs);
    font-weight: var(--weight-bold);
}

.surat-service-label .label-sub {
    color: var(--public-on-deep-muted);
    font-weight: var(--weight-medium);
}

.pulse-dot {
    width: .5rem;
    height: .5rem;
    border-radius: 999px;
    background: var(--public-accent);
}

.parity-letter-copy h1 {
    margin: 0;
    color: var(--public-on-deep);
    font-size: clamp(1.875rem, 4vw, 3rem);
    font-weight: var(--weight-bold);
    line-height: 1.15;
    letter-spacing: -.02em;
}

.hero-title-highlight {
    display: block;
    color: var(--public-accent);
}

.hero-lead {
    margin: 0;
    color: var(--public-on-deep-muted);
    max-width: 42rem;
    font-size: var(--type-md);
    line-height: 1.625;
}

.workflow-steps {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: .625rem;
    padding-top: .5rem;
}

@media (min-width: 640px) {
    .workflow-steps {
        grid-template-columns: repeat(4, minmax(0, 1fr));
    }
}

.workflow-step {
    background: color-mix(in srgb, var(--public-on-deep) 10%, transparent);
    border: 1px solid color-mix(in srgb, var(--public-on-deep) 14%, transparent);
    border-radius: var(--public-radius-md);
    padding: .625rem;
}

.workflow-step-label {
    display: block;
    font-size: var(--type-xs);
    font-weight: var(--weight-bold);
    color: var(--public-accent);
}

.workflow-step p {
    margin: .125rem 0 0;
    color: var(--public-on-deep);
    font-size: var(--type-xs);
    font-weight: var(--weight-bold);
    display: flex;
    align-items: center;
    gap: .35rem;
}

.step-icon--amber { color: var(--public-accent); }
.step-icon--emerald { color: var(--public-on-deep); }
.step-icon--blue { color: var(--public-on-deep-muted); }

.hero-links {
    display: flex;
    flex-wrap: wrap;
    gap: .625rem;
    padding-top: .75rem;
}

.hero-btn {
    display: inline-flex;
    align-items: center;
    gap: .625rem;
    padding: .75rem 1.25rem;
    border-radius: var(--public-radius-sm);
    font-size: var(--type-sm);
    font-weight: var(--weight-bold);
    text-decoration: none;
    transition: transform .15s ease, background-color .15s ease;
}

.hero-btn--primary {
    background: var(--public-surface);
    color: var(--public-ink);
    border: 1px solid var(--public-surface);
    box-shadow: var(--public-shadow);
}

.hero-btn--primary i { color: var(--public-primary); }
.hero-btn--primary:hover { transform: scale(1.02); }

.hero-btn--secondary {
    background: color-mix(in srgb, var(--mix-deep) 55%, transparent);
    color: var(--public-on-deep);
    border: 1px solid color-mix(in srgb, var(--public-on-deep) 35%, transparent);
}

.hero-btn--secondary i { color: var(--public-accent); }
.hero-btn--secondary:hover { background: var(--public-deep); color: var(--public-on-deep); }

.glass-sidebar-card {
    background: color-mix(in srgb, var(--mix-deep) 45%, var(--public-deep));
    border: 1px solid color-mix(in srgb, var(--public-on-deep) 22%, transparent);
    border-radius: var(--public-radius-md);
    padding: 1.4rem;
    box-shadow: var(--public-shadow);
    display: grid;
    gap: 1rem;
}

.sidebar-card-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: .75rem;
    padding-bottom: .75rem;
    border-bottom: 1px solid color-mix(in srgb, var(--public-on-deep) 16%, transparent);
}

.sidebar-card-title-wrap {
    display: flex;
    align-items: center;
    gap: .5rem;
}

.sidebar-shield-icon { color: var(--public-accent); font-size: var(--type-md); }

.sidebar-title {
    margin: 0;
    font-size: var(--type-sm);
    font-weight: var(--weight-bold);
    color: var(--public-on-deep);
}

.sidebar-badge {
    font-size: var(--type-xs);
    font-weight: var(--weight-bold);
    padding: .2rem .55rem;
    border-radius: 999px;
    background: color-mix(in srgb, var(--public-on-deep) 14%, transparent);
    color: var(--public-on-deep);
    border: 1px solid color-mix(in srgb, var(--public-on-deep) 25%, transparent);
}

.sidebar-list {
    margin: 0;
    padding: 0;
    list-style: none;
    display: grid;
    gap: .75rem;
}

.sidebar-list li {
    display: flex;
    align-items: flex-start;
    gap: .7rem;
    font-size: var(--type-xs);
    line-height: 1.45;
}

.sidebar-list strong {
    display: block;
    color: var(--public-on-deep);
    font-weight: var(--weight-bold);
}

.sidebar-list span:not(.sidebar-icon) {
    color: var(--public-on-deep-muted);
}

.sidebar-icon {
    width: 1.85rem;
    height: 1.85rem;
    border-radius: var(--public-radius-sm);
    display: grid;
    place-items: center;
    flex-shrink: 0;
    margin-top: .1rem;
}

.sidebar-icon--emerald { background: color-mix(in srgb, var(--public-on-deep) 16%, transparent); color: var(--public-on-deep); }
.sidebar-icon--amber { background: color-mix(in srgb, var(--public-accent) 22%, transparent); color: var(--public-accent); }
.sidebar-icon--blue { background: color-mix(in srgb, var(--public-on-deep) 16%, transparent); color: var(--public-on-deep-muted); }

.quick-track-box {
    background: color-mix(in srgb, var(--mix-deep) 35%, transparent);
    border: 1px solid color-mix(in srgb, var(--public-on-deep) 14%, transparent);
    border-radius: var(--public-radius-md);
    padding: .85rem;
    display: grid;
    gap: .45rem;
}

.quick-track-label {
    font-size: var(--type-xs);
    font-weight: var(--weight-bold);
    color: var(--public-accent);
    display: flex;
    align-items: center;
    gap: .4rem;
}

.quick-track-row {
    display: flex;
    gap: .45rem;
}

.quick-track-row input {
    flex: 1;
    min-width: 0;
    padding: .55rem .8rem;
    border-radius: var(--public-radius-sm);
    border: 0;
    background: var(--public-surface);
    color: var(--public-ink);
    font-size: var(--type-xs);
}

.quick-track-row button {
    padding: .55rem .9rem;
    border-radius: var(--public-radius-sm);
    border: 0;
    background: var(--public-accent);
    color: var(--mix-deep);
    font-weight: var(--weight-bold);
    cursor: pointer;
    flex-shrink: 0;
}

.quick-track-row button:hover { opacity: 0.92; }
.quick-track-error { margin: 0; font-size: var(--type-xs); color: var(--red-soft); font-weight: var(--weight-semibold); }

.sidebar-footer-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: .5rem;
    font-size: var(--type-xs);
    color: var(--public-on-deep-muted);
}

.sidebar-contact-link {
    padding: .4rem .75rem;
    border-radius: var(--public-radius-sm);
    background: color-mix(in srgb, var(--public-on-deep) 10%, transparent);
    border: 1px solid color-mix(in srgb, var(--public-accent) 45%, transparent);
    color: var(--public-accent);
    font-weight: var(--weight-bold);
    text-decoration: none;
}

.sidebar-contact-link:hover { background: color-mix(in srgb, var(--public-on-deep) 18%, transparent); }

.parity-letter-main {
    width: min(1240px, calc(100% - 2rem));
    margin: -2rem auto 0;
    padding: 0 0 4rem;
    position: relative;
    z-index: 20;
}

.bento-form-grid {
    display: grid;
    grid-template-columns: minmax(0, 1fr);
    gap: 1.25rem;
    align-items: start;
}

@media (min-width: 960px) {
    .bento-form-grid {
        grid-template-columns: repeat(12, minmax(0, 1fr));
    }
    .bento-card--agency { grid-column: span 5; }
    .bento-card--letter { grid-column: span 7; }
    .bento-card--files { grid-column: span 12; }
}

.portal-card.bento-card {
    background: var(--public-surface);
    border: 1px solid var(--public-line);
    border-radius: var(--public-radius-md);
    padding: 1.5rem 1.65rem;
    box-shadow: var(--public-shadow);
    display: grid;
    gap: 1.25rem;
}

.bento-card-header {
    display: flex;
    align-items: center;
    gap: .85rem;
    padding-bottom: .9rem;
    border-bottom: 1px solid var(--public-line);
}

.bento-card-header--split {
    flex-wrap: wrap;
    justify-content: space-between;
}

.bento-card-title-group {
    display: flex;
    align-items: center;
    gap: .85rem;
}

.bento-icon {
    width: 2.5rem;
    height: 2.5rem;
    border-radius: var(--public-radius-sm);
    display: grid;
    place-items: center;
    font-size: var(--type-md);
    flex-shrink: 0;
}

.bento-icon--emerald { background: var(--primary-soft); color: var(--public-primary); }
.bento-icon--amber { background: var(--gold-soft); color: var(--gold); }
.bento-icon--blue { background: var(--blue-soft); color: var(--blue); }

.bento-subtitle {
    margin: .15rem 0 0;
    font-size: var(--type-xs);
    color: var(--public-muted);
}

.security-pill {
    display: inline-flex;
    align-items: center;
    gap: .4rem;
    padding: .3rem .75rem;
    border-radius: 999px;
    background: var(--green-soft);
    border: 1px solid var(--green);
    color: var(--green);
    font-size: var(--type-xs);
    font-weight: var(--weight-bold);
}

.agency-fields {
    display: grid;
    gap: .95rem;
}

.bento-card :deep(.ss-form-field__label) {
    font-size: var(--type-xs);
    font-weight: var(--weight-bold);
    color: var(--public-ink);
}

.bento-card :deep(.ss-form-field__control input:not([type='file']):not([type='checkbox'])),
.bento-card :deep(.ss-form-field__control select),
.bento-card :deep(.ss-form-field__control textarea) {
    border-radius: var(--public-radius-sm);
    border: 1px solid var(--public-line-strong);
    background: var(--public-surface-alt);
    padding: .625rem .875rem;
    font-size: var(--type-sm);
    color: var(--public-ink);
    transition: all .2s var(--ease);
}

.bento-card :deep(.ss-form-field__control input:not([type='file']):not([type='checkbox']):focus),
.bento-card :deep(.ss-form-field__control select:focus),
.bento-card :deep(.ss-form-field__control textarea:focus) {
    border-color: var(--public-primary);
    box-shadow: var(--shadow-focus);
    background-color: var(--public-surface);
    outline: none;
}

.dropzone-field {
    width: 100%;
    justify-items: center;
    text-align: center;
}

.dropzone-field :deep(.ss-form-field__label) {
    justify-content: center;
    font-size: var(--type-sm);
    font-weight: var(--weight-bold);
    color: var(--public-ink);
}

.dropzone-field :deep(.ss-form-field__hint) {
    font-size: var(--type-xs);
    color: var(--public-muted);
}

.dropzone-field :deep(input[type='file']) {
    border: 0 !important;
    background: transparent !important;
    padding: .25rem 0 !important;
    min-height: auto !important;
    font-size: var(--type-xs) !important;
    color: var(--public-muted) !important;
    text-align: center;
    cursor: pointer;
}

.dropzone-field--primary :deep(input[type='file']::file-selector-button) {
    margin-right: .75rem;
    padding: .5rem 1rem;
    border-radius: var(--public-radius-sm);
    border: 0;
    background: var(--public-primary);
    color: var(--public-on-deep);
    font-size: var(--type-xs);
    font-weight: var(--weight-bold);
    cursor: pointer;
}

.dropzone-field--primary :deep(input[type='file']::file-selector-button:hover) {
    background: var(--public-deep);
}

.dropzone-field--secondary :deep(input[type='file']::file-selector-button) {
    margin-right: .75rem;
    padding: .5rem 1rem;
    border-radius: var(--public-radius-sm);
    border: 0;
    background: var(--public-muted-strong);
    color: var(--public-on-deep);
    font-size: var(--type-xs);
    font-weight: var(--weight-bold);
    cursor: pointer;
}

.dropzone-field--secondary :deep(input[type='file']::file-selector-button:hover) {
    background: var(--public-ink);
}

.surat-footer {
    background: var(--mix-deep);
    color: var(--public-on-deep-muted);
    padding: 2rem 1rem;
    font-size: var(--type-xs);
    border-top: 1px solid var(--public-line);
}

.surat-footer-inner {
    width: min(1280px, 100%);
    margin-inline: auto;
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 1rem;
}

.surat-footer-brand {
    display: flex;
    align-items: center;
    gap: .75rem;
}

.surat-footer-logo {
    width: 2rem;
    height: 2rem;
    object-fit: contain;
}

.surat-footer-title {
    margin: 0;
    font-weight: var(--weight-bold);
    color: var(--public-on-deep);
}

.surat-footer-sub {
    margin: .1rem 0 0;
    font-size: var(--type-xs);
    color: var(--public-on-deep-muted);
}

.surat-footer-links {
    display: flex;
    align-items: center;
    gap: 1rem;
}

.surat-footer-links a {
    color: var(--public-on-deep-muted);
    text-decoration: none;
    transition: color .15s ease;
}

.surat-footer-links a:hover { color: var(--public-on-deep); }
.surat-footer-links a.surat-footer-login:hover { color: var(--public-accent); }

.form-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
    gap: 1rem;
}

.full-span { grid-column: 1 / -1; }

.dropzone-grid {
    display: grid;
    grid-template-columns: minmax(0, 1fr);
    gap: 1.15rem;
}

@media (min-width: 768px) {
    .dropzone-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}

.dropzone-box {
    border-radius: var(--public-radius-md);
    padding: 1.35rem;
    border: 2px dashed var(--public-line-strong);
    background: var(--public-surface-alt);
    display: grid;
    gap: .75rem;
    justify-items: center;
    text-align: center;
}

.dropzone-box--primary {
    border-color: var(--public-primary);
    background: var(--primary-soft);
}

.dropzone-icon {
    width: 3rem;
    height: 3rem;
    border-radius: var(--public-radius-md);
    background: var(--public-surface);
    display: grid;
    place-items: center;
    font-size: var(--type-lg);
    box-shadow: var(--public-shadow);
}

.dropzone-icon--pdf { color: var(--delete); }
.dropzone-icon--attach { color: var(--public-muted); }

.file-preview-pill {
    margin: 0;
    padding: .35rem .75rem;
    border-radius: var(--public-radius-sm);
    background: var(--public-surface);
    border: 1px solid var(--public-line);
    color: var(--public-ink);
    font-size: var(--type-xs);
    font-weight: var(--weight-bold);
    display: inline-flex;
    align-items: center;
    gap: .4rem;
    max-width: 100%;
    word-break: break-word;
}

.file-preview-pill--emerald {
    border-color: var(--green);
    color: var(--green);
}

.statement-box {
    background: var(--gold-soft);
    border: 1px solid var(--gold);
    border-radius: var(--public-radius-md);
    padding: 1rem 1.1rem;
}

.checkbox-label { display: flex; align-items: flex-start; gap: .65rem; font-size: var(--type-sm); line-height: 1.5; color: var(--public-ink); cursor: pointer; }
.checkbox-label input { width: 18px; height: 18px; margin-top: .15rem; flex-shrink: 0; }
.field-error { margin: .35rem 0 0; color: var(--delete); font-size: var(--type-xs); font-weight: var(--weight-semibold); }

.submit-footer-row {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 1rem;
    padding-top: .35rem;
}

.submit-note {
    margin: 0;
    font-size: var(--type-xs);
    color: var(--public-muted);
    display: flex;
    align-items: center;
    gap: .45rem;
}

.submit-note i { color: var(--public-primary); }

.submit-btn-gradient {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: .6rem;
    padding: .9rem 1.65rem;
    border: 0;
    border-radius: var(--public-radius-sm);
    background: var(--public-primary);
    color: var(--public-on-deep);
    font-size: var(--type-sm);
    font-weight: var(--weight-bold);
    cursor: pointer;
    box-shadow: var(--public-shadow);
    transition: transform .15s ease, opacity .15s ease;
}

.submit-btn-gradient i { color: var(--public-accent); }
.submit-btn-gradient:hover:not(:disabled) { transform: translateY(-1px); background: var(--public-deep); }
.submit-btn-gradient:disabled { opacity: .65; cursor: not-allowed; }
</style>
