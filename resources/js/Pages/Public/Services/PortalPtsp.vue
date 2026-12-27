<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import PortalPtspForm from '@/components/PortalPtspForm.vue';
import PortalServicePage from '@/components/PortalServicePage.vue';
import { appUrl } from '@/lib/appUrl';
import type { PtspApplicant, PtspRequest, PtspService } from '@/types/portal-ptsp';

const props = defineProps<{
    tabs: Record<string, { href: string; current: boolean }>;
    closed?: string | null;
    statusLabels: Record<string, string>;
    catalog: PtspService[];
    applicant: PtspApplicant | null;
    authUser: { name: string; email?: string | null; phone?: string | null; role?: string | null } | null;
    myRequests: PtspRequest[];
    activeDraft: PtspRequest | null;
    selectedServiceId: number | null;
}>();

const categoryLabels: Record<string, string> = { kesiswaan: 'Siswa', alumni: 'Alumni', persuratan: 'Surat-menyurat', umum: 'Urusan lain' };
const applicantTypes = [
    { value: 'student', label: 'Siswa' },
    { value: 'guardian', label: 'Orang tua atau wali' },
    { value: 'alumni', label: 'Alumni' },
    { value: 'external_agency', label: 'Instansi' },
    { value: 'general', label: 'Warga umum' },
];
const groups = computed(() => Object.entries(categoryLabels)
    .map(([value, label]) => ({ label, services: props.catalog.filter((service) => service.category === value) }))
    .filter((group) => group.services.length));

const selected = computed(() => {
    if (!props.activeDraft) return props.catalog.find((service) => service.id === props.selectedServiceId && service.is_active) ?? null;
    const snapshot = props.activeDraft.service_snapshot;
    return {
        id: props.activeDraft.ptsp_service_id,
        name: snapshot.name ?? 'Permohonan',
        description: snapshot.description,
        requirements: snapshot.requirements ?? [],
        required_documents: snapshot.required_documents ?? [],
        estimated_duration: snapshot.estimated_duration ?? '',
        service_hours: snapshot.service_hours,
    };
});
const person = computed<PtspApplicant | null>(() => props.applicant ?? (props.authUser && {
    applicant_type: ({ student: 'student', parent: 'guardian' } as Record<string, string>)[props.authUser.role ?? ''] ?? 'general',
    full_name: props.authUser.name,
    phone: props.authUser.phone,
    email: props.authUser.email,
}));
</script>

<template>
    <PortalServicePage title="Surat keterangan" :tabs="tabs" :closed="closed">
        <template v-if="selected">
            <div class="pt-wrap pt-back"><Link href="/layanan/ptsp">Pilih surat lain</Link></div>
            <PortalPtspForm :key="`${selected.id}-${activeDraft?.id}`" :service="selected" :draft="activeDraft" :applicant="person" :applicant-types="applicantTypes" />
        </template>

        <div v-else class="pt-section">
            <div class="pt-wrap">
                <template v-if="groups.length">
                    <h2>Anda perlu surat apa?</h2>
                    <div class="pt-directory">
                        <section v-for="group in groups" :key="group.label" :aria-label="group.label">
                            <h3 class="pt-directory-title">{{ group.label }}</h3>
                            <ul>
                                <li v-for="service in group.services" :key="service.id">
                                    <Link v-if="service.is_active" :href="`/layanan/ptsp?layanan=${service.id}`"><b>{{ service.name }}</b><span>{{ service.description }}</span></Link>
                                    <p v-else class="pt-directory-closed"><b>{{ service.name }}</b><span><strong>Tutup.</strong> Belum menerima permohonan.</span></p>
                                </li>
                            </ul>
                        </section>
                    </div>
                </template>
                <template v-else>
                    <p class="pt-lead">Belum ada surat yang bisa diminta lewat situs ini.</p>
                    <p><a :href="appUrl('/kontak')">Hubungi tata usaha</a> untuk mengurusnya langsung.</p>
                </template>
                <p class="pt-help pt-below-wide">
                    <template v-if="applicant">Masuk sebagai {{ applicant.full_name }}. <a :href="appUrl('/layanan/ptsp/akun')">Lihat akun</a></template>
                    <template v-else-if="!authUser">Sering mengurus surat? <a :href="appUrl('/layanan/ptsp/akun')">Masuk atau buat akun pemohon</a> supaya riwayatnya tersimpan. Tanpa akun juga bisa.</template>
                </p>
            </div>
        </div>

        <template #after>
            <section v-if="myRequests.length && !selected" class="pt-section pt-tint" aria-labelledby="h-riwayat">
                <div class="pt-wrap">
                    <h2 id="h-riwayat">Permohonan Anda</h2>
                    <ul class="pt-history">
                        <li v-for="row in myRequests" :key="row.id">
                            <div>
                                <b>{{ row.status === 'draft' ? 'Belum dikirim' : statusLabels[row.status] ?? 'Diproses' }}</b>
                                <span>{{ row.service_snapshot.name }}, {{ row.purpose }}</span>
                                <span v-if="row.status === 'needs_revision' && row.revision_note">Catatan tata usaha: {{ row.revision_note }}</span>
                            </div>
                            <p class="pt-actions">
                                <Link v-if="row.status === 'draft'" class="pt-button pt-button-small" :href="`/layanan/ptsp?draf=${row.id}`">Lanjutkan</Link>
                                <a v-else-if="row.ticket_code" class="pt-button pt-button-secondary pt-button-small" :href="appUrl(`/layanan/ptsp/resi/${row.ticket_code}`)">Lihat permohonan</a>
                            </p>
                        </li>
                    </ul>
                </div>
            </section>
        </template>
    </PortalServicePage>
</template>
