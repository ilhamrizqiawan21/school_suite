<script setup lang="ts">
import { usePublicContentText } from '@/composables/usePublicContentText';
import { Link, router, useForm, usePage } from '@inertiajs/vue3';
import Head from '@/components/PublicHead.vue';
import { computed, ref, watch } from 'vue';
import FormField from '@/components/FormField.vue';
import PublicHeader from '@/components/PublicHeader.vue';
import StateFeedback from '@/components/StateFeedback.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import { publicThemeStyle } from '@/composables/publicTheme';

interface RequiredDocRule {
    key: string;
    label: string;
    required: boolean;
}

interface PtspCatalogItem {
    id: number;
    code: string;
    name: string;
    category: string;
    description?: string | null;
    requirements: string[];
    required_documents: RequiredDocRule[];
    estimated_duration: string;
    service_hours?: string | null;
    delivery_mode: string;
    requires_verification_secret: boolean;
    is_active: boolean;
}

interface PtspRequestItem {
    id: number;
    ptsp_service_id: number;
    ticket_code?: string | null;
    service_snapshot: {
        name?: string;
        code?: string;
        estimated_duration?: string;
        requirements?: string[];
        required_documents?: RequiredDocRule[];
    };
    applicant_type: string;
    applicant_name: string;
    applicant_phone?: string | null;
    applicant_email?: string | null;
    applicant_organization?: string | null;
    purpose: string;
    notes?: string | null;
    attachment_document_ids: { requirement_key: string; document_id: number; original_name: string }[];
    status: string;
    public_summary?: string | null;
    revision_note?: string | null;
    updated_at?: string | null;
}

const props = defineProps<{
    school: { name: string; logo_url?: string | null; theme?: { primary?: string | null } };
    contentBlocks?: Record<string, Record<string, any>>;
    catalog: PtspCatalogItem[];
    categories: { value: string; label: string }[];
    applicant: {
        id: number;
        applicant_type: string;
        full_name: string;
        phone?: string | null;
        email?: string | null;
        organization_name?: string | null;
    } | null;
    authUser: { name: string; email?: string | null; phone?: string | null; role?: string | null } | null;
    myRequests: PtspRequestItem[];
    activeDraft: PtspRequestItem | null;
    selectedServiceId: number | null;
    applicantTypes: { value: string; label: string }[];
}>();

const page = usePage();
const flashMessage = computed(() => (page.props.flash as { message?: string } | undefined)?.message);
const themeStyle = computed(() => publicThemeStyle(props.school.theme));

const selectedCategory = ref('all');
const showReviewStep = ref(false);
const showCatalog = ref(props.catalog.length > 0 || Boolean(props.activeDraft) || props.myRequests.length > 0);
const fileInputs = ref<Record<string, File | null>>({});

const filteredCatalog = computed(() => {
    if (selectedCategory.value === 'all') return props.catalog;
    return props.catalog.filter((item) => item.category === selectedCategory.value);
});

const defaultServiceId = computed(() => {
    if (props.activeDraft) return props.activeDraft.ptsp_service_id;
    if (props.selectedServiceId) return props.selectedServiceId;
    return props.catalog.find((item) => item.is_active)?.id ?? props.catalog[0]?.id ?? null;
});

const form = useForm({
    request_id: props.activeDraft?.id ?? (null as number | null),
    ptsp_service_id: defaultServiceId.value as number | null,
    applicant_type: props.activeDraft?.applicant_type ?? props.applicant?.applicant_type ?? (props.authUser ? 'student' : 'general'),
    applicant_name: props.activeDraft?.applicant_name ?? props.applicant?.full_name ?? props.authUser?.name ?? '',
    applicant_phone: props.activeDraft?.applicant_phone ?? props.applicant?.phone ?? props.authUser?.phone ?? '',
    applicant_email: props.activeDraft?.applicant_email ?? props.applicant?.email ?? props.authUser?.email ?? '',
    applicant_organization: props.activeDraft?.applicant_organization ?? props.applicant?.organization_name ?? '',
    purpose: props.activeDraft?.purpose ?? '',
    notes: props.activeDraft?.notes ?? '',
    verification_secret: '',
    agreement_accepted: false,
    idempotency_key: `ptsp-${Date.now()}-${Math.random().toString(36).slice(2, 8)}`,
});

const selectedService = computed(() =>
    props.catalog.find((item) => item.id === form.ptsp_service_id) ?? null,
);

const currentRequiredDocs = computed<RequiredDocRule[]>(() => {
    if (props.activeDraft && props.activeDraft.ptsp_service_id === form.ptsp_service_id) {
        return props.activeDraft.service_snapshot.required_documents ?? [];
    }
    return selectedService.value?.required_documents ?? [];
});

const currentRequirements = computed<string[]>(() => {
    if (props.activeDraft && props.activeDraft.ptsp_service_id === form.ptsp_service_id) {
        return props.activeDraft.service_snapshot.requirements ?? [];
    }
    return selectedService.value?.requirements ?? [];
});

const draftUploadedMap = computed(() => {
    const map: Record<string, { document_id: number; original_name: string }> = {};
    for (const item of props.activeDraft?.attachment_document_ids ?? []) {
        map[item.requirement_key] = item;
    }
    return map;
});

watch(() => props.activeDraft, (draft) => {
    if (!draft) return;
    form.request_id = draft.id;
    form.ptsp_service_id = draft.ptsp_service_id;
    form.applicant_type = draft.applicant_type;
    form.applicant_name = draft.applicant_name;
    form.applicant_phone = draft.applicant_phone ?? '';
    form.applicant_email = draft.applicant_email ?? '';
    form.applicant_organization = draft.applicant_organization ?? '';
    form.purpose = draft.purpose;
    form.notes = draft.notes ?? '';
});

const selectService = (item: PtspCatalogItem) => {
    if (!item.is_active) return;
    form.ptsp_service_id = item.id;
    showReviewStep.value = false;
};

const onFileChange = (key: string, event: Event) => {
    const input = event.target as HTMLInputElement;
    fileInputs.value[key] = input.files?.[0] ?? null;
};

const attachmentError = (key: string): string | undefined => {
    const errors = form.errors as Record<string, string | undefined>;
    return errors[`attachments.${key}`] || errors.attachments;
};

const buildFormDataPayload = () => {
    const attachments: Record<string, File> = {};
    for (const [k, file] of Object.entries(fileInputs.value)) {
        if (file) attachments[k] = file;
    }
    return {
        ...form.data(),
        attachments,
    };
};

const saveDraft = () => {
    form.transform(() => buildFormDataPayload()).post('/layanan/ptsp/draf', {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            fileInputs.value = {};
        },
    });
};

const submitFinal = () => {
    form.transform(() => buildFormDataPayload()).post('/layanan/ptsp/ajukan', {
        forceFormData: true,
        preserveScroll: true,
    });
};

const quickLoginForm = useForm({
    email: '',
    password: '',
});

const submitQuickLogin = () => {
    quickLoginForm.post('/layanan/ptsp/akun/masuk', {
        onFinish: () => quickLoginForm.reset('password'),
    });
};

const removeDraftAttachment = (requestId: number, documentId: number) => {
    router.delete(`/layanan/ptsp/draf/${requestId}/lampiran/${documentId}`, { preserveScroll: true });
};
const publicText = usePublicContentText();
</script>

<template>
    <Head :title="`PTSP Online — ${school.name}`" />
    <main class="public-site public-portal-page" data-madrasah-service="ptsp" :style="themeStyle">
        <PublicHeader :school="school" />

        <section class="portal-container">
            <header v-if="contentBlocks?.['ptsp.hero']?.visible !== false" class="portal-hero madrasah-service-hero parity-ptsp-hero">
                <div>
                    <p class="madrasah-service-label"><i class="fa-solid fa-building-columns" aria-hidden="true"></i> {{ contentBlocks?.['ptsp.hero']?.label ?? 'Pelayanan Terpadu Satu Pintu (PTSP)' }}</p>
                    <img class="parity-ptsp-logo" :src="school.logo_url || '/madrasah-theme/images/logo-kemenag.png'" alt="" />
                    <h1>{{ contentBlocks?.['ptsp.hero']?.use_custom_title === true ? (contentBlocks['ptsp.hero'].title ?? '') : publicText("copy.vue_services_ptsp", "text_001", "Layanan Online Terintegrasi") }}<br />{{ school.name }}<br /><span>{{ publicText("copy.vue_services_ptsp", "text_002", "(PTSP Online)") }}</span></h1>
                    <p>{{ contentBlocks?.['ptsp.hero']?.subtitle ?? 'Layanan Permohonan, Informasi, Konsultasi, Pengaduan dan Legalisir.' }}</p>
                </div>
                <div class="hero-actions">
                    <a :href="selectedService ? '#form-ptsp' : '#katalog-ptsp'" class="btn-ajukan-hero parity-ptsp-btn-apply" @click="showCatalog = true">
                        {{ publicText("copy.vue_services_ptsp", "text_003", "Ajukan permohonan") }} <i class="fa-regular fa-file-lines" aria-hidden="true"></i>
                    </a>

                    <Link href="/lacak?category=ptsp" class="btn-cek-hero parity-ptsp-btn-check">
                        {{ publicText("copy.vue_services_ptsp", "text_004", "Cek Permohonan") }} <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                    </Link>
                </div>
            </header>

            <div v-if="flashMessage" class="alert-banner parity-ptsp-container mt-4" role="status">{{ flashMessage }}</div>

            <section id="tentang-ptsp" class="parity-ptsp-about-band" aria-labelledby="ptsp-about-title">
                <div class="parity-ptsp-container parity-ptsp-about">
                    <div class="parity-ptsp-about__media">
                        <img :src="publicText('copy.vue_services_ptsp', 'src_066', '/madrasah-theme/images/logo-cek.png')" :alt="publicText('copy.vue_services_ptsp', 'alt_067', 'PTSP Online')" />
                    </div>
                    <div class="parity-ptsp-about__copy">
                        <span class="parity-ptsp-pill"><i class="fa-solid fa-shield-halved" aria-hidden="true"></i> {{ publicText("copy.vue_services_ptsp", "text_005", "Pelayanan Publik Digital Resmi") }}</span>
                        <h2 id="ptsp-about-title">{{ publicText("copy.vue_services_ptsp", "text_006", "PTSP Online") }}</h2>
                        <p>
                            <em>{{ publicText("copy.vue_services_ptsp", "text_007", "Pelayanan Terpadu dalam Satu Pintu Online (PTSP Online)") }}</em> {{ publicText("copy.vue_services_ptsp", "text_008", "adalah aplikasi website resmi yang dibangun untuk memberikan pelayanan administrasi permohonan surat dan perizinan kepada masyarakat, siswa, alumni, dan orang tua wali secara terpadu dan efisien.") }}
                            <a :href="publicText('copy.vue_services_ptsp', 'href_068', '#katalog-ptsp')" class="parity-ptsp-inline-cta" @click="showCatalog = true">{{ publicText("copy.vue_services_ptsp", "text_009", "Buka Layanan") }} <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a>
                        </p>
                        <ul class="parity-ptsp-checklist">
                            <li><i class="fa-solid fa-circle-check" aria-hidden="true"></i> {{ publicText("copy.vue_services_ptsp", "text_010", "Proses Aman & Tervalidasi") }}</li>
                            <li><i class="fa-solid fa-circle-check" aria-hidden="true"></i> {{ publicText("copy.vue_services_ptsp", "text_011", "Respon Cepat Terjadwal") }}</li>
                            <li><i class="fa-solid fa-circle-check" aria-hidden="true"></i> {{ publicText("copy.vue_services_ptsp", "text_012", "Alur Mudah & Transparan") }}</li>
                            <li><i class="fa-solid fa-circle-check" aria-hidden="true"></i> {{ publicText("copy.vue_services_ptsp", "text_013", "Hemat Waktu Tanpa Antre Fisik") }}</li>
                        </ul>
                    </div>
                </div>
            </section>

            <section class="parity-ptsp-benefits-band" aria-labelledby="ptsp-benefits-title">
                <div class="parity-ptsp-container">
                    <div class="parity-ptsp-benefits__head">
                        <span class="parity-ptsp-pill">{{ publicText("copy.vue_services_ptsp", "text_014", "KEUNGGULAN SISTEM") }}</span>
                        <h2 id="ptsp-benefits-title">{{ publicText("copy.vue_services_ptsp", "text_015", "Keunggulan Layanan PTSP Online") }}</h2>
                        <p class="parity-ptsp-benefits__desc">{{ publicText("copy.vue_services_ptsp", "text_016", "Pelayanan Terpadu dalam Satu Pintu Online memberikan kemudahan administrasi bagi guru, siswa, alumni, dan masyarakat umum dalam pengajuan permohonan berbagai macam kebutuhan sekolah dalam satu portal resmi.") }}</p>
                    </div>
                    <div class="parity-ptsp-benefit-grid">
                        <article class="parity-feature-box">
                            <span class="parity-feature-box__icon"><i class="fa-solid fa-clock-rotate-left" aria-hidden="true"></i></span>
                            <div>
                                <h3>{{ publicText("copy.vue_services_ptsp", "text_017", "Hemat Waktu") }}</h3>
                                <p>{{ publicText("copy.vue_services_ptsp", "text_018", "Sistem online memudahkan pengurusan perizinan lebih cepat dan menghemat waktu tanpa perlu datang antre langsung.") }}</p>
                            </div>
                        </article>
                        <article class="parity-feature-box">
                            <span class="parity-feature-box__icon"><i class="fa-solid fa-shield-halved" aria-hidden="true"></i></span>
                            <div>
                                <h3>{{ publicText("copy.vue_services_ptsp", "text_019", "Proses Aman") }}</h3>
                                <p>{{ publicText("copy.vue_services_ptsp", "text_020", "Sistem PTSP ONLINE menerapkan nomor resi dan verifikasi berkas berstandar digital guna menjamin keaslian dokumen.") }}</p>
                            </div>
                        </article>
                        <article class="parity-feature-box">
                            <span class="parity-feature-box__icon"><i class="fa-solid fa-envelope-circle-check" aria-hidden="true"></i></span>
                            <div>
                                <h3>{{ publicText("copy.vue_services_ptsp", "text_021", "Respon Cepat") }}</h3>
                                <p>{{ publicText("copy.vue_services_ptsp", "text_022", "Petugas langsung memproses dan memvalidasi berkas yang masuk dengan notifikasi status berkala.") }}</p>
                            </div>
                        </article>
                        <article class="parity-feature-box">
                            <span class="parity-feature-box__icon"><i class="fa-solid fa-circle-check" aria-hidden="true"></i></span>
                            <div>
                                <h3>{{ publicText("copy.vue_services_ptsp", "text_023", "Mudah & Transparan") }}</h3>
                                <p>{{ publicText("copy.vue_services_ptsp", "text_024", "Kemudahan menyeluruh dari pendaftaran, pengunggahan berkas syarat, pemantauan resi, hingga unduh dokumen jadi.") }}</p>
                            </div>
                        </article>
                    </div>
                </div>
            </section>

            <section class="parity-ptsp-procedure-band" aria-labelledby="ptsp-procedure">
                <div class="parity-ptsp-container">
                    <div class="parity-ptsp-procedure__head">
                        <span class="parity-ptsp-pill">{{ publicText("copy.vue_services_ptsp", "text_025", "PANDUAN ALUR") }}</span>
                        <h2 id="ptsp-procedure">{{ publicText("copy.vue_services_ptsp", "text_026", "Prosedur Pengajuan PTSP Online") }}</h2>
                        <p>{{ publicText("copy.vue_services_ptsp", "text_027", "Ikuti tata cara pengajuan berikut untuk memastikan berkas Anda diproses dengan lancar.") }}</p>
                    </div>
                    <div class="parity-ptsp-procedure__grid">
                        <ol class="parity-ptsp-steps">
                            <li><span>1</span><div><strong>{{ publicText("copy.vue_services_ptsp", "text_028", "Pendaftaran Akun") }}</strong><p>{{ publicText("copy.vue_services_ptsp", "text_029", "Lakukan pendaftaran untuk mendapatkan akun pemohon dengan mengisi formulir identitas NIK & No. WhatsApp aktif.") }}</p></div></li>
                            <li><span>2</span><div><strong>{{ publicText("copy.vue_services_ptsp", "text_030", "Login Pemohon") }}</strong><p>{{ publicText("copy.vue_services_ptsp", "text_031", "Setelah terdaftar, masuk ke aplikasi menggunakan NIK dan No. WhatsApp/Password yang telah Anda daftarkan.") }}</p></div></li>
                            <li><span>3</span><div><strong>{{ publicText("copy.vue_services_ptsp", "text_032", "Pilih Layanan & Unggah Berkas") }}</strong><p>{{ publicText("copy.vue_services_ptsp", "text_033", "Pilih jenis surat/layanan yang Anda butuhkan dan unggah dokumen persyaratan yang diminta (PDF/JPG/ZIP).") }}</p></div></li>
                            <li><span>4</span><div><strong>{{ publicText("copy.vue_services_ptsp", "text_034", "Verifikasi Petugas") }}</strong><p>{{ publicText("copy.vue_services_ptsp", "text_035", "Petugas PTSP madrasah akan mengecek keabsahan syarat administrasi dan kelengkapan dokumen permohonan Anda.") }}</p></div></li>
                            <li><span>5</span><div><strong>{{ publicText("copy.vue_services_ptsp", "text_036", "Cek Status Resi") }}</strong><p>{{ publicText("copy.vue_services_ptsp", "text_037", "Simpan nomor resi yang terbit. Buka menu Cek Permohonan untuk memantau apakah permohonan sedang diproses atau butuh revisi.") }}</p></div></li>
                            <li><span>6</span><div><strong>{{ publicText("copy.vue_services_ptsp", "text_038", "Penyelesaian Dokumen") }}</strong><p>{{ publicText("copy.vue_services_ptsp", "text_039", "Setelah ditandatangani pejabat berwenang, status tiket berubah menjadi Selesai.") }}</p></div></li>
                            <li><span>7</span><div><strong>{{ publicText("copy.vue_services_ptsp", "text_040", "Unduh / Pengambilan Surat") }}</strong><p>{{ publicText("copy.vue_services_ptsp", "text_041", "Unduh file hasil surat jadi langsung dari aplikasi atau ambil berkas fisik di loket PTSP madrasah.") }}</p></div></li>
                        </ol>
                        <aside class="parity-ptsp-login-box">
                            <div class="parity-ptsp-login-box__head">
                                <span class="parity-ptsp-login-box__icon"><i class="fa-solid fa-right-to-bracket" aria-hidden="true"></i></span>
                                <h3>{{ publicText("copy.vue_services_ptsp", "text_042", "LOGIN PTSP ONLINE") }}</h3>
                                <p>{{ publicText("copy.vue_services_ptsp", "text_043", "Masuk untuk mengajukan atau memantau permohonan Anda") }}</p>
                            </div>
                            <form v-if="!applicant" class="parity-ptsp-login-form" autocomplete="off" @submit.prevent="submitQuickLogin">
                                <div class="parity-ptsp-login-field">
                                    <label for="ptsp_home_login_email">{{ publicText("copy.vue_services_ptsp", "text_044", "Email / NIK") }}</label>
                                    <input id="ptsp_home_login_email" v-model="quickLoginForm.email" name="ptsp_home_login_nik" type="text" autocomplete="off" :placeholder="publicText('copy.vue_services_ptsp', 'placeholder_069', 'Masukkan Email atau NIK')" required />
                                    <p v-if="quickLoginForm.errors.email" class="mt-1 text-xs font-semibold text-rose-600" role="alert">{{ quickLoginForm.errors.email }}</p>
                                </div>
                                <div class="parity-ptsp-login-field">
                                    <label for="ptsp_home_login_pass">{{ publicText("copy.vue_services_ptsp", "text_045", "Password / No. HP") }}</label>
                                    <input id="ptsp_home_login_pass" v-model="quickLoginForm.password" name="ptsp_home_login_pass" type="password" autocomplete="new-password" :placeholder="publicText('copy.vue_services_ptsp', 'placeholder_070', 'Masukkan Password atau No. HP')" required />
                                    <p v-if="quickLoginForm.errors.password" class="mt-1 text-xs font-semibold text-rose-600" role="alert">{{ quickLoginForm.errors.password }}</p>
                                </div>
                                <div class="parity-ptsp-login-box__actions">
                                    <button type="submit" class="parity-ptsp-login-submit" :disabled="quickLoginForm.processing">
                                        <i class="fa-solid fa-right-to-bracket" aria-hidden="true"></i> {{ publicText("copy.vue_services_ptsp", "text_046", "Masuk Aplikasi") }}
                                    </button>
                                    <Link href="/layanan/ptsp/akun" class="parity-ptsp-login-register">
                                        <i class="fa-solid fa-user-plus" aria-hidden="true"></i> {{ publicText("copy.vue_services_ptsp", "text_047", "Buat Akun Baru") }}
                                    </Link>
                                </div>
                                <div class="parity-ptsp-login-help">
                                    <Link href="/kontak"><i class="fa-solid fa-comments" aria-hidden="true"></i> {{ publicText("copy.vue_services_ptsp", "text_048", "Bantuan / Lupa Password? Hubungi Live Chat") }}</Link>
                                </div>
                            </form>
                            <div v-else class="parity-ptsp-login-box__actions">
                                <Link href="/layanan/ptsp/akun" class="parity-ptsp-login-submit">
                                    <i class="fa-solid fa-user-check" aria-hidden="true"></i> {{ publicText("copy.vue_services_ptsp", "text_9001", "Akun:") }} {{ applicant.full_name }}
                                </Link>
                                <a :href="publicText('copy.vue_services_ptsp', 'href_068', '#katalog-ptsp')" class="parity-ptsp-login-register" @click="showCatalog = true">{{ publicText("copy.vue_services_ptsp", "text_049", "Buka Katalog") }}</a>
                            </div>
                            <hr class="parity-ptsp-login-divider" />
                            <p class="parity-ptsp-login-box__note">
                                {{ publicText("copy.vue_services_ptsp", "text_9002", "Dengan mengklik Buat Akun Baru, Anda menyetujui Ketentuan Layanan dan Kebijakan Privasi dari") }} {{ school.name }}.
                            </p>
                        </aside>
                    </div>
                </div>
            </section>

            <section v-if="showCatalog" id="katalog-ptsp" class="portal-card">
                    <Link href="/layanan/ptsp/akun" class="ui-button ui-button--secondary ui-button--md">
                        {{ applicant ? `Akun: ${applicant.full_name}` : 'Masuk / Daftar Akun Pemohon' }}
                    </Link>
                <div class="section-head">
                    <h2>{{ publicText("copy.vue_services_ptsp", "text_050", "Katalog Layanan PTSP") }}</h2>
                    <div class="chip-row" role="group" :aria-label="publicText('copy.vue_services_ptsp', 'aria_label_071', 'Filter kategori layanan PTSP')">
                        <button type="button" class="chip-btn" :class="{ 'is-active': selectedCategory === 'all' }" @click="selectedCategory = 'all'">{{ publicText("copy.vue_services_ptsp", "text_051", "Semua") }}</button>
                        <button v-for="cat in categories" :key="cat.value" type="button" class="chip-btn" :class="{ 'is-active': selectedCategory === cat.value }" @click="selectedCategory = cat.value">
                            {{ cat.label }}
                        </button>
                    </div>
                </div>

                <div v-if="filteredCatalog.length" class="catalog-grid">
                    <button
                        v-for="item in filteredCatalog"
                        :key="item.id"
                        type="button"
                        class="service-card"
                        :class="{ 'is-selected': form.ptsp_service_id === item.id, 'is-closed': !item.is_active }"
                        :disabled="!item.is_active"
                        @click="selectService(item)"
                    >
                        <div class="service-card__top">
                            <span class="service-code">{{ item.code }}</span>
                            <StatusBadge :status="item.is_active ? 'active' : 'inactive'" :label="item.is_active ? 'Buka' : 'Tutup'" size="sm" />
                        </div>
                        <strong>{{ item.name }}</strong>
                        <p v-if="item.description">{{ item.description }}</p>
                        <div class="service-meta">
                            <span>{{ publicText("copy.vue_services_ptsp", "text_9003", "Estimasi:") }} {{ item.estimated_duration }}</span>
                            <span v-if="item.service_hours">{{ publicText("copy.vue_services_ptsp", "text_9004", "Jam:") }} {{ item.service_hours }}</span>
                        </div>
                    </button>
                </div>

                <StateFeedback
                    v-else
                    state="empty"
                    :title="publicText('copy.vue_services_ptsp', 'title_072', 'Belum ada layanan tersedia')"
                    :description="publicText('copy.vue_services_ptsp', 'description_073', 'Tidak ada layanan PTSP pada kategori ini saat ini.')"
                />
            </section>

            <section v-if="selectedService" id="form-ptsp" class="portal-card">
                <div class="section-head">
                    <div>
                        <h2>{{ publicText("copy.vue_services_ptsp", "text_9005", "Formulir Pengajuan —") }} {{ selectedService.name }}</h2>
                        <p class="muted">
                            {{ publicText("copy.vue_services_ptsp", "text_9006", "Estimasi selesai:") }} {{ selectedService.estimated_duration }}
                            <template v-if="selectedService.service_hours"> {{ publicText("copy.vue_services_ptsp", "text_9007", "· Jam layanan:") }} {{ selectedService.service_hours }}</template>
                        </p>
                    </div>
                    <StatusBadge v-if="activeDraft" status="draft" :label="publicText('copy.vue_services_ptsp', 'label_10001', 'Mengedit Draf')" />
                </div>

                <div v-if="currentRequirements.length" class="requirements-box">
                    <strong>{{ publicText("copy.vue_services_ptsp", "text_052", "Persyaratan Layanan:") }}</strong>
                    <ul>
                        <li v-for="(req, idx) in currentRequirements" :key="idx">{{ req }}</li>
                    </ul>
                </div>

                <form class="form-grid" @submit.prevent="submitFinal">
                    <FormField id="ptsp-applicant-type" :label="publicText('copy.vue_services_ptsp', 'label_10002', 'Kategori Pemohon')" required :error="form.errors.applicant_type" v-slot="{ inputId, describedBy, invalid }">
                        <select :id="inputId" v-model="form.applicant_type" :aria-describedby="describedBy" :aria-invalid="invalid">
                            <option v-for="t in applicantTypes" :key="t.value" :value="t.value">{{ t.label }}</option>
                        </select>
                    </FormField>

                    <FormField id="ptsp-applicant-name" :label="publicText('copy.vue_services_ptsp', 'label_10003', 'Nama Lengkap Pemohon')" required :error="form.errors.applicant_name" v-slot="{ inputId, describedBy, invalid }">
                        <input :id="inputId" v-model="form.applicant_name" type="text" required :aria-describedby="describedBy" :aria-invalid="invalid" />
                    </FormField>

                    <FormField id="ptsp-applicant-phone" :label="publicText('copy.vue_services_ptsp', 'label_10004', 'Nomor HP / WhatsApp')" :error="form.errors.applicant_phone" v-slot="{ inputId, describedBy, invalid }">
                        <input :id="inputId" v-model="form.applicant_phone" type="text" :placeholder="publicText('copy.vue_services_ptsp', 'placeholder_074', '08xxxxxxxxxx')" :aria-describedby="describedBy" :aria-invalid="invalid" />
                    </FormField>

                    <FormField id="ptsp-applicant-email" :label="publicText('copy.vue_services_ptsp', 'label_10005', 'Email')" :error="form.errors.applicant_email" v-slot="{ inputId, describedBy, invalid }">
                        <input :id="inputId" v-model="form.applicant_email" type="email" :aria-describedby="describedBy" :aria-invalid="invalid" />
                    </FormField>

                    <FormField id="ptsp-applicant-org" :label="publicText('copy.vue_services_ptsp', 'label_10006', 'Kelas / Angkatan / Instansi Asal')" :error="form.errors.applicant_organization" v-slot="{ inputId, describedBy, invalid }">
                        <input :id="inputId" v-model="form.applicant_organization" type="text" :aria-describedby="describedBy" :aria-invalid="invalid" />
                    </FormField>

                    <FormField id="ptsp-secret" :label="publicText('copy.vue_services_ptsp', 'label_10007', 'PIN Verifikasi Resi (Opsional)')" :hint="publicText('copy.vue_services_ptsp', 'hint_10008', 'Kosongkan agar sistem membuat PIN otomatis 6 digit.')" :error="form.errors.verification_secret" v-slot="{ inputId, describedBy, invalid }">
                        <input :id="inputId" v-model="form.verification_secret" type="text" minlength="4" maxlength="24" :placeholder="publicText('copy.vue_services_ptsp', 'placeholder_075', 'Kode verifikasi 4-24 karakter')" :aria-describedby="describedBy" :aria-invalid="invalid" />
                    </FormField>

                    <div class="full-span">
                        <FormField id="ptsp-purpose" :label="publicText('copy.vue_services_ptsp', 'label_10009', 'Keperluan / Judul Permohonan')" required :error="form.errors.purpose" v-slot="{ inputId, describedBy, invalid }">
                            <input :id="inputId" v-model="form.purpose" type="text" required :placeholder="publicText('copy.vue_services_ptsp', 'placeholder_076', 'Tulis keperluan pengajuan layanan')" :aria-describedby="describedBy" :aria-invalid="invalid" />
                        </FormField>
                    </div>

                    <div class="full-span">
                        <FormField id="ptsp-notes" :label="publicText('copy.vue_services_ptsp', 'label_10010', 'Catatan Tambahan')" :error="form.errors.notes" v-slot="{ inputId, describedBy, invalid }">
                            <textarea :id="inputId" v-model="form.notes" rows="3" :aria-describedby="describedBy" :aria-invalid="invalid" />
                        </FormField>
                    </div>

                    <div v-if="currentRequiredDocs.length" class="full-span docs-section">
                        <h3>{{ publicText("copy.vue_services_ptsp", "text_053", "Lampiran Persyaratan (PDF/JPG/PNG/WEBP, maks. 5 MB)") }}</h3>
                        <div class="docs-grid">
                            <FormField
                                v-for="docRule in currentRequiredDocs"
                                :key="docRule.key"
                                :id="`doc-${docRule.key}`"
                                :label="docRule.label"
                                :required="docRule.required"
                                :error="attachmentError(docRule.key)"
                                v-slot="{ inputId, describedBy, invalid }"
                            >
                                <input :id="inputId" type="file" accept=".pdf,.jpg,.jpeg,.png,.webp" :aria-describedby="describedBy" :aria-invalid="invalid" @change="onFileChange(docRule.key, $event)" />
                                <div v-if="draftUploadedMap[docRule.key]" class="draft-file-chip">
                                    <span>{{ publicText("copy.vue_services_ptsp", "text_9008", "Tersimpan:") }} {{ draftUploadedMap[docRule.key].original_name }}</span>
                                    <button v-if="activeDraft" type="button" class="link-danger" @click="removeDraftAttachment(activeDraft.id, draftUploadedMap[docRule.key].document_id)">{{ publicText("copy.vue_services_ptsp", "text_054", "Hapus") }}</button>
                                </div>
                            </FormField>
                        </div>
                    </div>

                    <div v-if="showReviewStep" class="full-span summary-box">
                        <h3>{{ publicText("copy.vue_services_ptsp", "text_055", "Ringkasan Pengajuan") }}</h3>
                        <p><strong>{{ publicText("copy.vue_services_ptsp", "text_056", "Layanan:") }}</strong> {{ selectedService.name }}</p>
                        <p><strong>{{ publicText("copy.vue_services_ptsp", "text_057", "Pemohon:") }}</strong> {{ form.applicant_name || '-' }} ({{ form.applicant_phone || form.applicant_email || '-' }})</p>
                        <p><strong>{{ publicText("copy.vue_services_ptsp", "text_058", "Keperluan:") }}</strong> {{ form.purpose || '-' }}</p>
                    </div>

                    <div class="full-span agreement-row">
                        <label class="checkbox-label">
                            <input v-model="form.agreement_accepted" type="checkbox" />
                            <span>{{ publicText("copy.vue_services_ptsp", "text_059", "Saya menyatakan data dan berkas yang diajukan adalah benar dan siap diverifikasi oleh Tata Usaha.") }}</span>
                        </label>
                        <p v-if="form.errors.agreement_accepted" class="field-error" role="alert">{{ form.errors.agreement_accepted }}</p>
                    </div>

                    <div class="full-span action-row">
                        <button type="button" class="ui-button ui-button--secondary ui-button--md" :disabled="form.processing" @click="saveDraft">
                            {{ publicText("copy.vue_services_ptsp", "text_060", "Simpan Draf") }}
                        </button>
                        <button type="button" class="ui-button ui-button--secondary ui-button--md" @click="showReviewStep = !showReviewStep">
                            {{ showReviewStep ? 'Tutup Ringkasan' : 'Lihat Ringkasan' }}
                        </button>
                        <button type="submit" class="ui-button ui-button--primary ui-button--md" :disabled="form.processing">
                            {{ publicText("copy.vue_services_ptsp", "text_061", "Kirim & Terbitkan Resi") }}
                        </button>
                    </div>
                </form>
            </section>

            <section v-if="myRequests.length" class="portal-card">
                <h2>{{ publicText("copy.vue_services_ptsp", "text_062", "Riwayat & Draf Permohonan Saya") }}</h2>
                <div class="history-list">
                    <article v-for="req in myRequests" :key="req.id" class="history-item">
                        <div>
                            <div class="history-head">
                                <strong>{{ req.ticket_code || 'Draf belum diajukan' }}</strong>
                                <StatusBadge :status="req.status" size="sm" />
                            </div>
                            <p class="history-title">{{ req.service_snapshot.name }} — {{ req.purpose }}</p>
                            <p v-if="req.revision_note && req.status === 'needs_revision'" class="revision-callout">
                                {{ publicText("copy.vue_services_ptsp", "text_9009", "Catatan Perbaikan:") }} {{ req.revision_note }}
                            </p>
                        </div>
                        <div class="history-actions">
                            <Link v-if="req.status === 'draft'" :href="`/layanan/ptsp?draf=${req.id}`" class="ui-button ui-button--secondary ui-button--sm">{{ publicText("copy.vue_services_ptsp", "text_063", "Lanjutkan Draf") }}</Link>
                            <Link v-if="req.ticket_code" :href="`/layanan/ptsp/resi/${req.ticket_code}`" class="ui-button ui-button--secondary ui-button--sm">{{ publicText("copy.vue_services_ptsp", "text_064", "Lihat Resi") }}</Link>
                            <Link v-if="req.ticket_code && req.status === 'needs_revision'" :href="`/layanan/ptsp/${req.ticket_code}/perbaiki`" class="ui-button ui-button--primary ui-button--sm">{{ publicText("copy.vue_services_ptsp", "text_065", "Perbaiki") }}</Link>
                        </div>
                    </article>
                </div>
            </section>
        </section>
    </main>
</template>

<style scoped>
.public-portal-page { min-height: 100vh; background: var(--public-paper); color: var(--public-ink); }
.portal-container { width: min(1140px, calc(100% - 2rem)); margin-inline: auto; padding: 2.25rem 0 4rem; display: grid; gap: 1.5rem; }
.portal-hero { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: flex-end; gap: 1rem; }
.portal-hero h1 { margin: .35rem 0 .45rem; font-size: clamp(1.75rem, 3.6vw, 2.5rem); line-height: 1.15; }
.portal-hero p { margin: 0; color: var(--public-muted); max-width: 65ch; }
.hero-actions { display: flex; flex-wrap: wrap; gap: .75rem; }
.portal-card { background: var(--public-surface); border: 1px solid var(--public-panel-border); border-radius: var(--public-radius-md); padding: 1.5rem; display: grid; gap: 1.25rem; }
.section-head { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: .85rem; }
.section-head h2 { margin: 0; font-size: var(--type-xl); }
.muted { margin: .25rem 0 0; color: var(--public-muted); font-size: var(--type-sm); }
.chip-row { display: flex; flex-wrap: wrap; gap: .45rem; }
.chip-btn { min-height: 40px; padding: .35rem .85rem; border-radius: var(--radius-pill); border: 1px solid var(--public-panel-border); background: var(--public-surface); font: inherit; font-weight: var(--weight-semibold); cursor: pointer; }
.chip-btn.is-active { background: var(--public-primary); border-color: var(--public-primary); color: var(--public-on-deep); }
.catalog-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(250px, 1fr)); gap: .9rem; }
.service-card { text-align: left; display: grid; gap: .45rem; padding: 1rem; border-radius: var(--public-radius-md); border: 1px solid var(--public-panel-border); background: var(--public-surface); font: inherit; color: inherit; cursor: pointer; }
.service-card.is-selected { border-color: var(--public-primary); box-shadow: var(--shadow-focus); }
.service-card.is-closed { opacity: .65; cursor: not-allowed; background: var(--public-surface-alt); }
.service-card__top { display: flex; justify-content: space-between; align-items: center; gap: .5rem; }
.service-code { font-size: var(--type-xs); font-weight: var(--weight-bold); color: var(--public-primary); }
.service-card p { margin: 0; font-size: var(--type-sm); color: var(--public-muted); }
.service-meta { display: flex; flex-wrap: wrap; gap: .75rem; font-size: var(--type-xs); color: var(--public-muted); }
.requirements-box { background: var(--public-surface-alt); border: 1px solid var(--public-panel-border); border-radius: var(--public-radius-md); padding: 1rem; }
.requirements-box ul { margin: .5rem 0 0 1.25rem; padding: 0; display: grid; gap: .25rem; }
.form-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 1rem; }
.full-span { grid-column: 1 / -1; }
.docs-section { display: grid; gap: .85rem; }
.docs-section h3 { margin: 0; font-size: var(--type-md); }
.docs-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 1rem; }
.draft-file-chip { display: flex; align-items: center; justify-content: space-between; gap: .5rem; margin-top: .35rem; padding: .35rem .6rem; background: var(--primary-soft); border-radius: var(--public-radius-sm); font-size: var(--type-xs); }
.link-danger { border: 0; background: none; color: var(--delete); font-weight: var(--weight-semibold); cursor: pointer; }
.summary-box { padding: 1rem; border-radius: var(--public-radius-md); background: var(--public-surface-alt); border: 1px solid var(--public-panel-border); display: grid; gap: .3rem; }
.summary-box h3, .summary-box p { margin: 0; }
.checkbox-label { display: flex; align-items: flex-start; gap: .6rem; font-size: var(--type-sm); cursor: pointer; }
.checkbox-label input { width: 20px; height: 20px; margin-top: .1rem; }
.field-error { margin: .35rem 0 0; color: var(--delete); font-size: var(--type-xs); font-weight: var(--weight-semibold); }
.action-row { display: flex; flex-wrap: wrap; gap: .75rem; }
.history-list { display: grid; gap: .85rem; }
.history-item { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 1rem; padding: 1rem; border: 1px solid var(--public-panel-border); border-radius: var(--public-radius-md); }
.history-head { display: flex; align-items: center; gap: .6rem; }
.history-title { margin: .3rem 0 0; font-size: var(--type-sm); color: var(--public-muted); }
.revision-callout { margin: .35rem 0 0; font-size: var(--type-sm); color: var(--gold); font-weight: var(--weight-semibold); }
.history-actions { display: flex; flex-wrap: wrap; gap: .5rem; }
.alert-banner { padding: .85rem 1rem; border-radius: var(--public-radius-md); background: var(--green-soft); color: var(--green); border: 1px solid var(--green); font-weight: var(--weight-semibold); }
.benefit-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); gap: .85rem; }
.benefit-card { padding: 1rem; border: 1px solid var(--public-line); border-radius: var(--public-radius-md); background: var(--public-surface-alt); display: grid; gap: .35rem; align-content: start; }
.benefit-card h3 { margin: 0; font-size: var(--type-md); font-weight: var(--weight-bold); color: var(--public-ink); }
.benefit-card p { margin: 0; font-size: var(--type-sm); color: var(--public-muted); line-height: 1.5; }
.benefit-icon { width: 2.1rem; height: 2.1rem; border-radius: var(--public-radius-sm); background: var(--primary-soft); color: var(--public-primary); display: grid; place-items: center; font-size: var(--type-sm); }
</style>
