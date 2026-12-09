<script setup lang="ts">
import { usePublicContentText } from '@/composables/usePublicContentText';
import FormField from '@/components/FormField.vue';
import LegalizationProcedure from '@/components/LegalizationProcedure.vue';
import PublicHeader from '@/components/PublicHeader.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import { publicThemeStyle } from '@/composables/publicTheme';
import { Link, useForm } from '@inertiajs/vue3';
import Head from '@/components/PublicHead.vue';
import { computed, onMounted, ref } from 'vue';

interface LegalizationItem {
    id: number;
    legalization_code: string;
    document_type: string;
    certificate_number: string;
    copy_count: number;
    delivery_method: string;
    status: string;
    legalization_document_id?: number | null;
    picked_up_at?: string | null;
    picked_up_by_name?: string | null;
}

const props = defineProps<{
    school: { name: string; address?: string | null; logo_url?: string | null; theme?: { primary?: string | null } };
    myRequests: LegalizationItem[];
    issuedReceipt?: { id: number; legalization_code: string; ticket_code?: string | null; verification_secret: string } | null;
    contentBlocks?: Record<string, Record<string, any>>;
}>();

const heroBlock = computed(() => props.contentBlocks?.['legalization.hero'] ?? {});

const themeStyle = computed(() => publicThemeStyle(props.school.theme));
const activeTab = ref<'alur' | 'form'>(props.issuedReceipt ? 'form' : 'alur');

const form = useForm({
    applicant_name: '',
    applicant_nis: '',
    applicant_nisn: '',
    graduation_year: new Date().getFullYear(),
    phone: '',
    email: '',
    document_type: 'ijazah',
    certificate_number: '',
    copy_count: 5,
    purpose: '',
    delivery_method: 'pickup_direct',
    proxy_name: '',
    proxy_nik: '',
    proxy_relation: '',
    proxy_phone: '',
    signature_data: 'data:text/plain;base64,VFREX0FMVU1OSQ==',
    idempotency_key: `leg-${Date.now()}-${Math.random().toString(36).slice(2, 7)}`,
    attachments: [] as File[],
});

const sigCanvasRef = ref<HTMLCanvasElement | null>(null);
const isDrawing = ref(false);

const setupSignaturePad = () => {
    const canvas = sigCanvasRef.value;
    if (!canvas) return;
    const rect = canvas.getBoundingClientRect();
    canvas.width = Math.max(320, Math.round(rect.width || 600));
    canvas.height = 160;
    const ctx = canvas.getContext('2d');
    if (ctx) {
        ctx.lineWidth = 2.2;
        ctx.lineCap = 'round';
        ctx.lineJoin = 'round';
        ctx.strokeStyle = getComputedStyle(document.documentElement).getPropertyValue('--ink').trim() || 'CanvasText';
    }
};

const getCanvasPoint = (event: PointerEvent) => {
    const canvas = sigCanvasRef.value;
    if (!canvas) return { x: 0, y: 0 };
    const rect = canvas.getBoundingClientRect();
    const scaleX = canvas.width / (rect.width || 1);
    const scaleY = canvas.height / (rect.height || 1);
    return {
        x: (event.clientX - rect.left) * scaleX,
        y: (event.clientY - rect.top) * scaleY,
    };
};

const startDraw = (event: PointerEvent) => {
    const canvas = sigCanvasRef.value;
    const ctx = canvas?.getContext('2d');
    if (!canvas || !ctx) return;
    canvas.setPointerCapture(event.pointerId);
    const { x, y } = getCanvasPoint(event);
    ctx.beginPath();
    ctx.moveTo(x, y);
    isDrawing.value = true;
};

const moveDraw = (event: PointerEvent) => {
    if (!isDrawing.value) return;
    const ctx = sigCanvasRef.value?.getContext('2d');
    if (!ctx) return;
    const { x, y } = getCanvasPoint(event);
    ctx.lineTo(x, y);
    ctx.stroke();
};

const endDraw = () => {
    if (!isDrawing.value) return;
    isDrawing.value = false;
    if (sigCanvasRef.value) {
        form.signature_data = sigCanvasRef.value.toDataURL('image/png');
    }
};

const clearSignature = () => {
    const canvas = sigCanvasRef.value;
    const ctx = canvas?.getContext('2d');
    if (canvas && ctx) {
        ctx.clearRect(0, 0, canvas.width, canvas.height);
    }
    form.signature_data = 'data:text/plain;base64,VFREX0FMVU1OSQ==';
};

const openFormTab = () => {
    activeTab.value = 'form';
    requestAnimationFrame(() => setupSignaturePad());
};

onMounted(() => {
    setupSignaturePad();
});

const pickFiles = (event: Event) => {
    const files = (event.target as HTMLInputElement).files;
    form.attachments = files ? Array.from(files) : [];
};

const submit = () => {
    form.post('/layanan/legalisir', { forceFormData: true, preserveScroll: true });
};

const statusTone = (status: string): 'neutral' | 'info' | 'warning' | 'success' | 'danger' => {
    if (status === 'completed' || status === 'approved') return 'success';
    if (status === 'needs_revision') return 'warning';
    if (status === 'rejected') return 'danger';
    return 'info';
};
const publicText = usePublicContentText();
</script>

<template>
    <Head :title="`LEGALISIR IJAZAH | ${school.name}`" />

    <div class="legalisir-page" data-madrasah-service="legalization" :style="themeStyle">
        <PublicHeader :school="school" />

        <section v-if="contentBlocks?.['legalization.hero']?.visible !== false" class="legalisir-hero-banner">
            <div class="legalisir-container legalisir-hero-inner">
                <div class="legalisir-hero-pill">
                    <i class="fa-solid fa-certificate" aria-hidden="true"></i>
                    <span>{{ heroBlock.badge || 'Layanan Legalisir Ijazah Online' }}</span>
                </div>
                <h1>{{ school.name.toUpperCase() }}</h1>
                <h4>{{ heroBlock.academic_year_label || 'Tahun Pelajaran 2026/2027' }}</h4>
                <p>
                    {{ heroBlock.description || 'Formulir Permohonan Legalisir, Pembuatan Surat Kuasa & SPTJM dengan Tanda Tangan Digital Langsung secara online.' }}
                </p>
            </div>
        </section>

        <div class="legalisir-container legalisir-tabs-wrap">
            <nav class="legalisir-tabs" :aria-label="publicText('copy.vue_services_legalization', 'aria_label_053', 'Navigasi layanan')">
                <button type="button" class="btn-tab-menu" :class="{ active: activeTab === 'alur' }" @click="activeTab = 'alur'">
                    <i class="fa-solid fa-list-ol" aria-hidden="true"></i>
                    <span>{{ publicText("copy.vue_services_legalization", "text_001", "Alur & Ketentuan") }}</span>
                </button>
                <button type="button" class="btn-tab-menu" :class="{ active: activeTab === 'form' }" @click="openFormTab">
                    <i class="fa-solid fa-pen-to-square" aria-hidden="true"></i>
                    <span>{{ publicText("copy.vue_services_legalization", "text_002", "Formulir Pengajuan") }}</span>
                </button>
                <Link href="/layanan/surat-kuasa?jenis=power_of_attorney" class="btn-tab-menu">
                    <i class="fa-solid fa-file-lines" aria-hidden="true"></i>
                    <span>{{ publicText("copy.vue_services_legalization", "text_003", "Cetak Surat Kuasa") }}</span>
                </Link>
                <Link href="/layanan/surat-kuasa?jenis=sptjm" class="btn-tab-menu">
                    <i class="fa-solid fa-shield-halved" aria-hidden="true"></i>
                    <span>{{ publicText("copy.vue_services_legalization", "text_004", "Cetak SPTJM") }}</span>
                </Link>
                <Link href="/lacak?category=legalisir" class="btn-tab-menu">
                    <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                    <span>{{ publicText("copy.vue_services_legalization", "text_005", "Cek Status Pengajuan") }}</span>
                </Link>
            </nav>
        </div>

        <main class="legalisir-container legalisir-main">
            <div v-show="activeTab === 'alur'" id="alur-legalisir" class="legalisir-alur-grid">
                <div>
                    <LegalizationProcedure :school-name="school.name" />
                </div>

                <aside class="legalisir-sidebar">
                    <div class="card-custom">
                        <div class="sidebar-card-header">
                            <i class="fa-solid fa-circle-check text-primary" aria-hidden="true"></i>
                            <span>{{ publicText("copy.vue_services_legalization", "text_006", "Ringkasan Persyaratan") }}</span>
                        </div>
                        <div class="sidebar-card-body">
                            <div class="check-item">
                                <i class="fa-solid fa-circle-check" aria-hidden="true"></i>
                                <span>{{ publicText("copy.vue_services_legalization", "text_007", "Membawa") }} <strong>{{ publicText("copy.vue_services_legalization", "text_008", "Ijazah Asli") }}</strong> {{ publicText("copy.vue_services_legalization", "text_009", "untuk verifikasi fisik.") }}</span>
                            </div>
                            <div class="check-item">
                                <i class="fa-solid fa-circle-check" aria-hidden="true"></i>
                                <span>{{ publicText("copy.vue_services_legalization", "text_010", "Salinan") }} <strong>{{ publicText("copy.vue_services_legalization", "text_011", "Fotokopi Ijazah") }}</strong> {{ publicText("copy.vue_services_legalization", "text_012", "(kualitas cetak bersih & jelas).") }}</span>
                            </div>
                            <div class="check-item">
                                <i class="fa-solid fa-circle-check" aria-hidden="true"></i>
                                <span>{{ publicText("copy.vue_services_legalization", "text_013", "Maksimal pengajuan disarankan") }} <strong>{{ publicText("copy.vue_services_legalization", "text_014", "5 - 10 lembar") }}</strong> {{ publicText("copy.vue_services_legalization", "text_015", "per permohonan.") }}</span>
                            </div>
                            <div class="check-item">
                                <i class="fa-solid fa-circle-check" aria-hidden="true"></i>
                                <span>{{ publicText("copy.vue_services_legalization", "text_016", "Jika diwakilkan: Wajib menyertakan") }} <strong>{{ publicText("copy.vue_services_legalization", "text_017", "Surat Kuasa bermaterai Rp 10.000") }}</strong> &amp; <strong>{{ publicText("copy.vue_services_legalization", "text_018", "SPTJM") }}</strong>.</span>
                            </div>
                        </div>
                    </div>

                    <div class="card-custom">
                        <div class="sidebar-card-header">
                            <i class="fa-regular fa-clock text-warning" aria-hidden="true"></i>
                            <span>{{ publicText("copy.vue_services_legalization", "text_019", "Jadwal Pelayanan TU") }}</span>
                        </div>
                        <div class="sidebar-card-body">
                            <table class="app-table table-jam">
                                <tbody>
                                    <tr>
                                        <td><strong>{{ publicText("copy.vue_services_legalization", "text_020", "Senin - Kamis") }}</strong></td>
                                        <td class="text-right text-primary font-bold">{{ publicText("copy.vue_services_legalization", "text_021", "08.00 - 14.00 WITA") }}</td>
                                    </tr>
                                    <tr>
                                        <td><strong>{{ publicText("copy.vue_services_legalization", "text_022", "Jumat") }}</strong></td>
                                        <td class="text-right text-primary font-bold">{{ publicText("copy.vue_services_legalization", "text_023", "08.00 - 11.00 WITA") }}</td>
                                    </tr>
                                    <tr>
                                        <td><strong>{{ publicText("copy.vue_services_legalization", "text_024", "Sabtu - Minggu") }}</strong></td>
                                        <td class="text-right text-danger font-bold">{{ publicText("copy.vue_services_legalization", "text_025", "Tutup / Libur") }}</td>
                                    </tr>
                                    <tr>
                                        <td><strong>{{ publicText("copy.vue_services_legalization", "text_026", "Hari Libur Nasional") }}</strong></td>
                                        <td class="text-right text-danger font-bold">{{ publicText("copy.vue_services_legalization", "text_025", "Tutup / Libur") }}</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div class="card-custom">
                        <div class="sidebar-card-header">
                            <i class="fa-solid fa-building-columns text-info" aria-hidden="true"></i>
                            <span>{{ publicText("copy.vue_services_legalization", "text_027", "Lokasi & Layanan") }}</span>
                        </div>
                        <div class="sidebar-card-body">
                            <p class="sidebar-school-name">{{ school.name.toUpperCase() }}</p>
                            <p class="sidebar-school-address">
                                <i class="fa-solid fa-location-dot text-danger" aria-hidden="true"></i>
                                <span>{{ school.address || 'Alamat Tata Usaha Sekolah' }}</span>
                            </p>
                            <Link href="/alumni/direktori" class="sidebar-btn sidebar-btn-outline">
                                <i class="fa-solid fa-graduation-cap" aria-hidden="true"></i>
                                <span>{{ publicText("copy.vue_services_legalization", "text_028", "Cek Data Alumni") }}</span>
                            </Link>
                            <Link href="/" class="sidebar-btn sidebar-btn-light">
                                <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>
                                <span>{{ publicText("copy.vue_services_legalization", "text_029", "Kembali ke Beranda") }}</span>
                            </Link>
                        </div>
                    </div>
                </aside>
            </div>

            <div v-if="issuedReceipt" class="legalisir-receipt-alert" role="status">
                <p class="font-bold">{{ publicText("copy.vue_services_legalization", "text_030", "Permohonan Legalisir Diterima!") }}</p>
                <p>
                    {{ publicText("copy.vue_services_legalization", "text_031", "Kode Legalisir:") }} <strong class="font-mono">{{ issuedReceipt.legalization_code }}</strong> {{ publicText("copy.vue_services_legalization", "text_032", "|\n                    Tiket Lacak:") }} <strong class="font-mono">{{ issuedReceipt.ticket_code }}</strong> {{ publicText("copy.vue_services_legalization", "text_033", "|\n                    PIN:") }} <strong class="font-mono">{{ issuedReceipt.verification_secret }}</strong>
                </p>
                <p class="text-xs">
                    {{ publicText("copy.vue_services_legalization", "text_034", "Jika diwakilkan, lanjutkan pembuatan") }}
                    <Link :href="`/layanan/surat-kuasa?kode=${issuedReceipt.legalization_code}`" class="font-semibold underline">{{ publicText("copy.vue_services_legalization", "text_035", "Surat Kuasa / SPTJM") }}</Link>.
                </p>
            </div>

            <div v-show="activeTab === 'form' || !!issuedReceipt" class="card-custom legalisir-form-card">
                <div class="legalisir-form-head">
                    <div>
                        <h2 id="legalization-form-title">
                            <i class="fa-solid fa-pen-to-square" aria-hidden="true"></i>
                            <span>{{ publicText("copy.vue_services_legalization", "text_036", "Formulir Pengajuan Legalisir Online") }}</span>
                        </h2>
                        <small>{{ publicText("copy.vue_services_legalization", "text_037", "Isi data permohonan untuk mendapatkan nomor registrasi resmi") }}</small>
                    </div>
                </div>

                <form aria-labelledby="legalization-form-title" class="space-y-4" @submit.prevent="submit">
                    <div class="form-section-header">
                        <i class="fa-solid fa-user" aria-hidden="true"></i>
                        <span>{{ publicText("copy.vue_services_legalization", "text_038", "Data Alumni / Pemohon") }}</span>
                    </div>

                    <div class="grid gap-4 md:grid-cols-3">
                        <FormField id="leg-name" :label="publicText('copy.vue_services_legalization', 'label_10001', 'Nama Lengkap Alumni')" :error="form.errors.applicant_name" required>
                            <input id="leg-name" v-model="form.applicant_name" type="text" :placeholder="publicText('copy.vue_services_legalization', 'placeholder_054', 'Nama lengkap sesuai Ijazah')" class="legalisir-input" />
                        </FormField>
                        <FormField id="leg-nisn" :label="publicText('copy.vue_services_legalization', 'label_10002', 'NISN Alumni')" :error="form.errors.applicant_nisn">
                            <input id="leg-nisn" v-model="form.applicant_nisn" type="text" :placeholder="publicText('copy.vue_services_legalization', 'placeholder_055', 'Masukkan 10 digit NISN...')" class="legalisir-input" />
                        </FormField>
                        <FormField id="leg-year" :label="publicText('copy.vue_services_legalization', 'label_10003', 'Tahun Kelulusan')" :error="form.errors.graduation_year" required>
                            <input id="leg-year" v-model.number="form.graduation_year" type="number" class="legalisir-input" />
                        </FormField>
                    </div>

                    <div class="grid gap-4 md:grid-cols-3">
                        <FormField id="leg-phone" :label="publicText('copy.vue_services_legalization', 'label_10004', 'No. Telepon / WhatsApp Aktif')" :error="form.errors.phone" required>
                            <input id="leg-phone" v-model="form.phone" type="text" :placeholder="publicText('copy.vue_services_legalization', 'placeholder_056', '08xxxxxxxxxx')" class="legalisir-input" />
                        </FormField>
                        <FormField id="leg-email" :label="publicText('copy.vue_services_legalization', 'label_10005', 'Email (Opsional)')" :error="form.errors.email">
                            <input id="leg-email" v-model="form.email" type="email" :placeholder="publicText('copy.vue_services_legalization', 'placeholder_10006', 'nama@email.com')" class="legalisir-input" />
                        </FormField>
                        <FormField id="leg-cert-no" :label="publicText('copy.vue_services_legalization', 'label_10007', 'Nomor Seri Ijazah')" :error="form.errors.certificate_number" required>
                            <input id="leg-cert-no" v-model="form.certificate_number" type="text" :placeholder="publicText('copy.vue_services_legalization', 'placeholder_057', 'DN-xx/MA/xx/...')" class="legalisir-input" />
                        </FormField>
                    </div>

                    <div class="form-section-header">
                        <i class="fa-solid fa-file-lines" aria-hidden="true"></i>
                        <span>{{ publicText("copy.vue_services_legalization", "text_039", "Rincian Permohonan Legalisir") }}</span>
                    </div>

                    <div class="grid gap-4 md:grid-cols-3">
                        <FormField id="leg-doc-type" :label="publicText('copy.vue_services_legalization', 'label_10008', 'Jenis Dokumen')" required>
                            <select id="leg-doc-type" v-model="form.document_type" class="legalisir-input">
                                <option value="ijazah">{{ publicText("copy.vue_services_legalization", "text_040", "Ijazah") }}</option>
                                <option value="skl">{{ publicText("copy.vue_services_legalization", "text_041", "SKL") }}</option>
                                <option value="transkrip">{{ publicText("copy.vue_services_legalization", "text_042", "Transkrip Nilai") }}</option>
                                <option value="rapor">{{ publicText("copy.vue_services_legalization", "text_043", "Rapor") }}</option>
                            </select>
                        </FormField>
                        <FormField id="leg-copies" :label="publicText('copy.vue_services_legalization', 'label_10009', 'Jumlah Lembar Legalisir')" :error="form.errors.copy_count" required>
                            <input id="leg-copies" v-model.number="form.copy_count" type="number" min="1" max="20" class="legalisir-input" />
                        </FormField>
                        <FormField id="leg-delivery" :label="publicText('copy.vue_services_legalization', 'label_10010', 'Metode Pengambilan')" required>
                            <select id="leg-delivery" v-model="form.delivery_method" class="legalisir-input">
                                <option value="pickup_direct">{{ publicText("copy.vue_services_legalization", "text_044", "Hadir Sendiri") }}</option>
                                <option value="pickup_proxy">{{ publicText("copy.vue_services_legalization", "text_045", "Diwakilkan (Melalui Surat Kuasa)") }}</option>
                            </select>
                        </FormField>
                    </div>

                    <div v-if="form.delivery_method === 'pickup_proxy'" class="legalisir-proxy-box">
                        <h6><i class="fa-solid fa-users" aria-hidden="true"></i> {{ publicText("copy.vue_services_legalization", "text_046", "Data Perwakilan / Penerima Kuasa:") }}</h6>
                        <div class="grid gap-3 md:grid-cols-4">
                            <FormField id="leg-proxy-name" :label="publicText('copy.vue_services_legalization', 'label_10011', 'Nama Penerima Kuasa')" :error="form.errors.proxy_name" required>
                                <input id="leg-proxy-name" v-model="form.proxy_name" type="text" :placeholder="publicText('copy.vue_services_legalization', 'placeholder_058', 'Nama perwakilan...')" class="legalisir-input" />
                            </FormField>
                            <FormField id="leg-proxy-nik" :label="publicText('copy.vue_services_legalization', 'label_10012', 'NIK / No. KTP Penerima Kuasa')">
                                <input id="leg-proxy-nik" v-model="form.proxy_nik" type="text" :placeholder="publicText('copy.vue_services_legalization', 'placeholder_059', '16 digit NIK...')" class="legalisir-input" />
                            </FormField>
                            <FormField id="leg-proxy-rel" :label="publicText('copy.vue_services_legalization', 'label_10013', 'Hubungan')">
                                <input id="leg-proxy-rel" v-model="form.proxy_relation" type="text" :placeholder="publicText('copy.vue_services_legalization', 'placeholder_060', 'Ortu/Kakak/dll')" class="legalisir-input" />
                            </FormField>
                            <FormField id="leg-proxy-phone" :label="publicText('copy.vue_services_legalization', 'label_10014', 'No. HP Kuasa')">
                                <input id="leg-proxy-phone" v-model="form.proxy_phone" type="text" :placeholder="publicText('copy.vue_services_legalization', 'placeholder_056', '08xxxxxxxxxx')" class="legalisir-input" />
                            </FormField>
                        </div>
                    </div>

                    <div class="grid gap-4 md:grid-cols-2">
                        <FormField id="leg-purpose" :label="publicText('copy.vue_services_legalization', 'label_10015', 'Keperluan Pengesahan / Legalisir')" :error="form.errors.purpose" required>
                            <input id="leg-purpose" v-model="form.purpose" type="text" :placeholder="publicText('copy.vue_services_legalization', 'placeholder_061', 'Keperluan legalisir dokumen')" class="legalisir-input" />
                        </FormField>
                        <FormField id="leg-attachments" :label="publicText('copy.vue_services_legalization', 'label_10016', 'Unggah Pindaian Dokumen (Ijazah / KTP / Syarat)')">
                            <input id="leg-attachments" type="file" multiple accept=".pdf,.jpg,.jpeg,.png" class="legalisir-input" @change="pickFiles" />
                        </FormField>
                    </div>

                    <div class="form-section-header">
                        <i class="fa-solid fa-pen" aria-hidden="true"></i>
                        <span>{{ publicText("copy.vue_services_legalization", "text_047", "Tanda Tangan Digital Pemohon") }}</span>
                    </div>

                    <div>
                        <label class="sig-label">{{ publicText("copy.vue_services_legalization", "text_048", "Goreskan Tanda Tangan Pemohon di Kotak Bawah Ini:") }}</label>
                        <div class="sig-container">
                            <canvas
                                ref="sigCanvasRef"
                                class="sig-canvas"
                                @pointerdown="startDraw"
                                @pointermove="moveDraw"
                                @pointerup="endDraw"
                                @pointerleave="endDraw"
                            ></canvas>
                        </div>
                        <div class="sig-toolbar">
                            <small><i class="fa-solid fa-arrow-pointer" aria-hidden="true"></i> {{ publicText("copy.vue_services_legalization", "text_049", "Gunakan mouse atau sentuhan layar HP/tablet.") }}</small>
                            <button type="button" class="btn-clear-sig" @click="clearSignature">
                                <i class="fa-solid fa-eraser" aria-hidden="true"></i> {{ publicText("copy.vue_services_legalization", "text_050", "Hapus / Ulangi TTD") }}
                            </button>
                        </div>
                    </div>

                    <hr class="legalisir-divider" />

                    <div class="text-center">
                        <button type="submit" class="btn-submit-legalisir" :disabled="form.processing">
                            <i class="fa-solid fa-paper-plane" aria-hidden="true"></i>
                            <span>{{ form.processing ? 'Mengirim...' : 'Kirim Permohonan Legalisir' }}</span>
                        </button>
                    </div>
                </form>
            </div>

            <div v-if="myRequests.length" class="card-custom legalisir-history-card">
                <h2>{{ publicText("copy.vue_services_legalization", "text_051", "Permohonan Legalisir Anda") }}</h2>
                <div class="space-y-3">
                    <div v-for="req in myRequests" :key="req.id" class="legalisir-history-item">
                        <div>
                            <p class="font-semibold">{{ req.legalization_code }} — {{ req.document_type.toUpperCase() }} ({{ req.copy_count }} {{ publicText("copy.vue_services_legalization", "text_9001", "lembar)") }}</p>
                            <p class="text-xs text-slate-600">{{ publicText("copy.vue_services_legalization", "text_9002", "No.") }} {{ req.certificate_number }} • {{ req.picked_up_at ? `Diambil: ${req.picked_up_by_name}` : req.delivery_method }}</p>
                        </div>
                        <div class="flex items-center gap-2">
                            <StatusBadge :status="req.status" :tone="statusTone(req.status)" size="sm" />
                            <a
                                v-if="req.legalization_document_id"
                                :href="`/layanan/legalisir/dokumen/${req.legalization_document_id}`"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="text-xs font-semibold text-[var(--public-primary)] underline"
                            >
                                {{ publicText("copy.vue_services_legalization", "text_052", "Unduh Lembar Pengesahan") }}
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>
</template>

<style scoped>
.legalisir-page {
    min-height: 100vh;
    background-color: var(--public-paper);
    color: var(--public-ink);
}

.legalisir-container {
    width: 100%;
    max-width: 1140px;
    margin: 0 auto;
    padding-inline: 15px;
}

.legalisir-hero-banner {
    background: linear-gradient(135deg, var(--public-deep) 0%, var(--public-primary) 100%);
    color: var(--public-on-deep);
    padding: 40px 0 30px;
    margin-bottom: 25px;
    border-radius: 0 0 var(--public-radius-md) var(--public-radius-md);
    box-shadow: var(--public-shadow);
    text-align: center;
}

.legalisir-hero-pill {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    margin-bottom: 8px;
    padding: 4px 12px;
    border-radius: 999px;
    background: color-mix(in srgb, var(--public-on-deep) 15%, transparent);
    border: 1px solid color-mix(in srgb, var(--public-on-deep) 25%, transparent);
    font-size: var(--type-xs);
    font-weight: var(--weight-bold);
    color: var(--public-accent);
    letter-spacing: 0.01em;
}

.legalisir-hero-banner h1 {
    margin: 0 0 6px;
    font-weight: var(--weight-bold);
    font-size: var(--type-2xl);
    letter-spacing: -0.01em;
    color: var(--public-on-deep);
    line-height: 1.25;
}

.legalisir-hero-banner h4 {
    margin: 0 0 10px;
    font-weight: var(--weight-semibold);
    font-size: var(--type-md);
    opacity: 0.95;
    color: var(--public-on-deep-muted);
    line-height: 1.3;
}

.legalisir-hero-banner p {
    font-size: var(--type-sm);
    opacity: 0.9;
    max-width: 680px;
    margin: 0 auto;
    line-height: 1.6;
    color: var(--public-on-deep);
}

.legalisir-tabs-wrap {
    margin-bottom: 24px;
    text-align: center;
}

.legalisir-tabs {
    display: inline-flex;
    flex-wrap: wrap;
    justify-content: center;
}

.btn-tab-menu {
    color: var(--public-muted);
    background-color: var(--public-surface-alt);
    border-radius: var(--public-radius-sm);
    font-weight: var(--weight-semibold);
    padding: 11px 20px;
    margin: 0 5px 10px 5px;
    border: 1px solid var(--public-line-strong);
    cursor: pointer;
    outline: none;
    transition: all 0.2s ease-in-out;
    font-size: var(--type-sm);
    line-height: 1.4;
    display: inline-flex;
    align-items: center;
    gap: 6px;
    text-decoration: none;
}

.btn-tab-menu:hover {
    background-color: var(--primary-soft);
    color: var(--public-primary);
    text-decoration: none;
}

.btn-tab-menu.active {
    color: var(--public-on-deep);
    background: var(--public-primary);
    border-color: var(--public-primary);
    box-shadow: var(--public-shadow);
}

.legalisir-main {
    padding-bottom: 48px;
}

.legalisir-alur-grid {
    display: grid;
    grid-template-columns: minmax(0, 2fr) minmax(0, 1fr);
    gap: 30px;
    align-items: start;
}

.legalisir-sidebar {
    display: flex;
    flex-direction: column;
    gap: 24px;
}

.card-custom {
    border: 1px solid var(--public-line);
    border-radius: var(--public-radius-md);
    box-shadow: var(--public-shadow);
    background: var(--public-surface);
    overflow: hidden;
}

.sidebar-card-header {
    padding: 15px 20px;
    background: var(--public-surface-alt);
    border-bottom: 1px solid var(--public-line);
    font-weight: var(--weight-bold);
    font-size: var(--type-md);
    color: var(--public-ink);
    display: flex;
    align-items: center;
    gap: 8px;
}

.sidebar-card-body {
    padding: 16px 20px;
}

.text-primary { color: var(--public-primary); }
.text-warning { color: var(--gold); }
.text-info { color: var(--blue); }
.text-danger { color: var(--delete); }

.check-item {
    display: flex;
    align-items: flex-start;
    margin-bottom: 10px;
    font-size: var(--type-sm);
    line-height: 1.5;
    color: var(--public-ink);
}

.check-item:last-child {
    margin-bottom: 0;
}

.check-item i {
    color: var(--green);
    margin-right: 8px;
    margin-top: 3px;
    font-size: var(--type-sm);
    flex-shrink: 0;
}

.table-jam {
    width: 100%;
    border-collapse: collapse;
    margin: 0;
}

.table-jam td {
    padding: 8px 6px;
    font-size: var(--type-sm);
    border-top: 1px solid var(--public-line);
    color: var(--public-ink);
}

.table-jam tr:first-child td {
    border-top: 0;
}

.text-right {
    text-align: right;
}

.sidebar-school-name {
    margin: 0 0 4px;
    font-weight: var(--weight-bold);
    font-size: var(--type-sm);
    color: var(--public-ink);
}

.sidebar-school-address {
    margin: 0 0 16px;
    font-size: var(--type-xs);
    color: var(--public-muted);
    display: flex;
    align-items: flex-start;
    gap: 6px;
    line-height: 1.5;
}

.sidebar-school-address i {
    margin-top: 3px;
    flex-shrink: 0;
}

.sidebar-btn {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
    width: 100%;
    padding: 7px 12px;
    font-size: var(--type-xs);
    font-weight: var(--weight-semibold);
    border-radius: var(--public-radius-sm);
    text-decoration: none;
    transition: all 0.2s ease;
}

.sidebar-btn-outline {
    border: 1px solid var(--public-primary);
    color: var(--public-primary);
    background: var(--public-surface);
    margin-bottom: 8px;
}

.sidebar-btn-outline:hover {
    background: var(--public-primary);
    color: var(--public-on-deep);
}

.sidebar-btn-light {
    border: 1px solid var(--public-line);
    background: var(--public-surface-alt);
    color: var(--public-muted);
}

.sidebar-btn-light:hover {
    background: var(--primary-soft);
}

.legalisir-receipt-alert {
    margin-bottom: 20px;
    padding: 16px;
    border-radius: var(--public-radius-md);
    border: 1px solid var(--green);
    background: var(--green-soft);
    color: var(--green);
    font-size: var(--type-sm);
}

.legalisir-form-card {
    padding: 24px;
}

.legalisir-form-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 20px;
    padding-bottom: 14px;
    border-bottom: 1px solid var(--public-line);
}

.legalisir-form-head h2 {
    margin: 0 0 2px;
    font-size: var(--type-xl);
    font-weight: var(--weight-bold);
    color: var(--public-primary);
    display: flex;
    align-items: center;
    gap: 8px;
}

.legalisir-form-head small {
    font-size: var(--type-xs);
    color: var(--public-muted);
}

.form-section-header {
    background: var(--primary-soft);
    padding: 10px 16px;
    border-left: 4px solid var(--public-primary);
    border-radius: var(--public-radius-sm);
    font-weight: var(--weight-bold);
    color: var(--public-primary);
    margin: 8px 0 14px;
    font-size: var(--type-md);
    display: flex;
    align-items: center;
    gap: 8px;
}

.legalisir-input {
    width: 100%;
    border-radius: var(--public-radius-sm);
    border: 1px solid var(--public-line-strong);
    padding: 9px 12px;
    font-size: var(--type-sm);
    color: var(--public-ink);
    background: var(--public-surface);
}

.legalisir-proxy-box {
    padding: 16px;
    border-radius: var(--public-radius-md);
    background: var(--public-surface-alt);
    border: 1px solid var(--public-line);
}

.legalisir-proxy-box h6 {
    margin: 0 0 12px;
    font-size: var(--type-sm);
    font-weight: var(--weight-bold);
    color: var(--gold);
    display: flex;
    align-items: center;
    gap: 6px;
}

.sig-label {
    display: block;
    font-size: var(--type-sm);
    font-weight: var(--weight-bold);
    color: var(--public-ink);
    margin-bottom: 8px;
}

.sig-container {
    border: 2px dashed var(--public-line-strong);
    border-radius: var(--public-radius-md);
    background: var(--public-surface);
    position: relative;
    margin-bottom: 8px;
    touch-action: none;
    cursor: crosshair;
}

.sig-canvas {
    width: 100%;
    height: 160px;
    display: block;
    border-radius: var(--public-radius-md);
}

.sig-toolbar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 8px;
    flex-wrap: wrap;
}

.sig-toolbar small {
    font-size: var(--type-xs);
    color: var(--public-muted);
}

.btn-clear-sig {
    padding: 5px 12px;
    border-radius: var(--public-radius-sm);
    border: 1px solid var(--public-line-strong);
    background: var(--public-surface);
    color: var(--public-muted);
    font-size: var(--type-xs);
    font-weight: var(--weight-semibold);
    cursor: pointer;
}

.legalisir-divider {
    border: 0;
    border-top: 1px solid var(--public-line);
    margin: 20px 0;
}

.btn-submit-legalisir {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 12px 36px;
    border-radius: var(--public-radius-sm);
    border: 0;
    background: var(--public-primary);
    color: var(--public-on-deep);
    font-size: var(--type-md);
    font-weight: var(--weight-bold);
    cursor: pointer;
    box-shadow: var(--public-shadow);
}

.btn-submit-legalisir:disabled {
    opacity: 0.65;
    cursor: not-allowed;
}

.legalisir-history-card {
    margin-top: 24px;
    padding: 24px;
}

.legalisir-history-card h2 {
    margin: 0 0 12px;
    font-size: var(--type-md);
    font-weight: var(--weight-bold);
    color: var(--public-ink);
}

.legalisir-history-item {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    border: 1px solid var(--public-line);
    border-radius: var(--public-radius-md);
    padding: 14px;
    font-size: var(--type-sm);
}

@media (max-width: 991.98px) {
    .legalisir-alur-grid {
        grid-template-columns: minmax(0, 1fr);
    }
}
</style>
