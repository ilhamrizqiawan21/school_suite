<script setup lang="ts">
import { usePublicContentText } from '@/composables/usePublicContentText';
import AppButton from '@/components/AppButton.vue';
import PublicHeader from '@/components/PublicHeader.vue';
import PublicPageHeader from '@/components/PublicPageHeader.vue';
import StateFeedback from '@/components/StateFeedback.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import { publicThemeStyle } from '@/composables/publicTheme';
import { router } from '@inertiajs/vue3';
import Head from '@/components/PublicHead.vue';
import { computed, ref } from 'vue';

interface DirectoryEntry {
    id: number;
    full_name: string;
    graduation_year: number;
    major_or_class?: string | null;
    status_label: string;
    institution_or_company?: string | null;
    position_or_program?: string | null;
    scholarship_info?: string | null;
    testimonial?: string | null;
    contact_email?: string | null;
}

const props = defineProps<{
    school: { name: string; logo_url?: string | null; theme?: { primary?: string | null } };
    alumni: DirectoryEntry[];
    statusOptions: { value: string; label: string }[];
    filters: { search: string; graduation_year: string; current_status: string };
}>();

const themeStyle = computed(() => publicThemeStyle(props.school.theme));
const search = ref(props.filters.search);
const graduationYear = ref(props.filters.graduation_year);
const currentStatus = ref(props.filters.current_status);

const applyFilter = () => {
    router.get('/alumni/direktori', {
        search: search.value || undefined,
        graduation_year: graduationYear.value || undefined,
        current_status: currentStatus.value || undefined,
    }, { preserveState: true, replace: true });
};
const publicText = usePublicContentText();
</script>

<template>
    <Head :title="`Direktori Alumni — ${school.name}`" />

    <div class="public-inner-page min-h-screen bg-[var(--public-paper)]" data-madrasah-service="alumni" :style="themeStyle">
        <PublicHeader :school="school" />

        <PublicPageHeader
            :title="publicText('copy.vue_alumni_directory', 'text_002', 'Direktori alumni')"
            :description="publicText('copy.vue_alumni_directory', 'text_003', 'Hanya menampilkan alumni yang telah dimoderasi dan menyetujui publikasi atribut profil.')"
            :breadcrumbs="[{ label: 'Beranda', href: '/' }, { label: 'Data alumni' }]"
        >
            <template #actions>
                <AppButton as="a" :href="publicText('copy.vue_alumni_directory', 'href_007', '/layanan/tracer-alumni')" variant="primary">
                    {{ publicText("copy.vue_alumni_directory", "text_004", "Perbarui data tracer / E-KTA") }}
                </AppButton>
            </template>
        </PublicPageHeader>

        <main class="space-y-6">
            <div class="public-filter-panel md:grid-cols-4">
                <input v-model="search" type="text" :placeholder="publicText('copy.vue_alumni_directory', 'placeholder_008', 'Cari nama, kampus, perusahaan...')" />
                <input v-model="graduationYear" type="number" :placeholder="publicText('copy.vue_alumni_directory', 'placeholder_009', 'Angkatan (tahun lulus)')" />
                <select v-model="currentStatus">
                    <option value="">{{ publicText("copy.vue_alumni_directory", "text_005", "Semua Status") }}</option>
                    <option v-for="s in statusOptions" :key="s.value" :value="s.value">{{ s.label }}</option>
                </select>
                <AppButton type="button" @click="applyFilter">{{ publicText("copy.vue_alumni_directory", "text_006", "Cari Direktori") }}</AppButton>
            </div>

            <StateFeedback v-if="alumni.length === 0" state="empty" :title="publicText('copy.vue_alumni_directory', 'title_010', 'Belum ada alumni terpublikasi')" :description="publicText('copy.vue_alumni_directory', 'description_011', 'Alumni akan muncul setelah profil dimoderasi dan disetujui untuk publikasi.')" />

            <div v-else class="grid gap-4 md:grid-cols-2">
                <article v-for="entry in alumni" :key="entry.id" class="public-content-card space-y-2 text-sm">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <h2 class="font-bold text-slate-900">{{ entry.full_name }}</h2>
                            <p class="text-xs text-slate-500">{{ publicText("copy.vue_alumni_directory", "text_9001", "Angkatan") }} {{ entry.graduation_year }} {{ entry.major_or_class ? `• ${entry.major_or_class}` : '' }}</p>
                        </div>
                        <StatusBadge status="active" :label="entry.status_label" size="sm" />
                    </div>
                    <p v-if="entry.institution_or_company" class="text-xs text-slate-700">
                        {{ entry.position_or_program ? `${entry.position_or_program} di ` : '' }}<strong>{{ entry.institution_or_company }}</strong>
                    </p>
                    <p v-if="entry.scholarship_info" class="text-xs text-emerald-700">{{ publicText("copy.vue_alumni_directory", "text_9002", "Beasiswa/Prestasi:") }} {{ entry.scholarship_info }}</p>
                    <p v-if="entry.testimonial" class="text-xs italic text-slate-600">"{{ entry.testimonial }}"</p>
                    <p v-if="entry.contact_email" class="text-xs text-slate-500">{{ publicText("copy.vue_alumni_directory", "text_9003", "Kontak:") }} {{ entry.contact_email }}</p>
                </article>
            </div>
        </main>
    </div>
</template>
