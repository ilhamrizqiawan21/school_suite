<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { nextTick, onBeforeUnmount, onMounted, ref } from 'vue';
import PortalField from '@/components/PortalField.vue';
import PortalServicePage from '@/components/PortalServicePage.vue';
import PortalSubmit from '@/components/PortalSubmit.vue';
import { usePortalForm } from '@/composables/usePortalForm';
import { appUrl } from '@/lib/appUrl';
import { formatDateTime } from '@/lib/format';
import { compressImage } from '@/lib/uploadFile';

const props = defineProps<{
    tabs: Record<string, { href: string; current: boolean }>;
    closed?: string | null;
    categories: { value: string; label: string }[];
    hosts: { id: number; name: string }[];
    confirmationSlip?: { visit_code: string; visitor_name: string; host_name: string; checked_in_at?: string | null } | null;
}>();

const PHOTO_MAX_SIDE = 1024;
const PHOTO_QUALITY = 0.7;
const PHOTO_MAX_BYTES = 512 * 1024;

const form = useForm({
    visitor_name: '',
    visitor_organization: '',
    visitor_phone: '',
    category: '',
    purpose: '',
    host_teacher_id: '' as number | '',
    photo: null as File | null,
});
const { problems, send } = usePortalForm();

const preview = ref('');
const photoInput = ref<HTMLInputElement | null>(null);
const clearPhoto = () => {
    if (preview.value) URL.revokeObjectURL(preview.value);
    preview.value = '';
    form.photo = null;
    if (photoInput.value) photoInput.value.value = '';
};
const pickPhoto = async (event: Event) => {
    const file = (event.target as HTMLInputElement).files?.[0];
    clearPhoto();
    form.clearErrors('photo');
    if (!file) return;
    const photo = await compressImage(file, PHOTO_MAX_SIDE, PHOTO_QUALITY);
    if (photo.type !== 'image/jpeg' || photo.size > PHOTO_MAX_BYTES) {
        form.setError('photo', 'Foto ini tidak bisa dipakai. Ambil foto baru, atau lewati saja.');
        return;
    }
    form.photo = photo;
    preview.value = URL.createObjectURL(photo);
};
onBeforeUnmount(clearPhoto);

const slipHeading = ref<HTMLElement | null>(null);
onMounted(() => { if (props.confirmationSlip) void nextTick(() => slipHeading.value?.focus()); });
</script>

<template>
    <PortalServicePage title="Buku tamu" :tabs="tabs" :closed="closed">
        <section v-if="confirmationSlip" class="pt-section" aria-labelledby="h-tercatat">
            <div class="pt-wrap">
                <h2 id="h-tercatat" ref="slipHeading" tabindex="-1">Selamat datang, {{ confirmationSlip.visitor_name }}</h2>
                <p>Kunjungan Anda sudah tercatat. Tunjukkan halaman ini kepada petugas.</p>
                <dl class="pt-stub">
                    <div><dt>Bertemu</dt><dd>{{ confirmationSlip.host_name === 'Petugas / Tata Usaha' ? 'Tata usaha' : confirmationSlip.host_name }}</dd></div>
                    <div><dt>Nomor kunjungan</dt><dd>{{ confirmationSlip.visit_code }}</dd></div>
                </dl>
                <p v-if="confirmationSlip.checked_in_at">Datang {{ formatDateTime(confirmationSlip.checked_in_at) }}.</p>
                <p class="pt-actions"><a class="pt-button pt-button-secondary" :href="appUrl('/layanan/buku-tamu')">Catat tamu lain</a></p>
            </div>
        </section>

        <div v-else class="pt-section">
            <div class="pt-wrap"><form class="pt-guest" @submit.prevent="send(form, '/layanan/buku-tamu')">
                <p class="pt-lead">Isi saat Anda sudah tiba di sekolah.</p>
                <PortalField id="tamu-nama" v-slot="{ field }" label="Nama Anda" :error="form.errors.visitor_name">
                    <input v-bind="field" v-model="form.visitor_name" required maxlength="150" autocomplete="name">
                </PortalField>
                <div class="pt-pair">
                    <PortalField id="tamu-telepon" v-slot="{ field }" label="Nomor telepon" :error="form.errors.visitor_phone">
                        <input v-bind="field" v-model="form.visitor_phone" type="tel" required maxlength="30" autocomplete="tel">
                    </PortalField>
                    <PortalField id="tamu-asal" v-slot="{ field }" label="Asal instansi (bila ada)" :error="form.errors.visitor_organization">
                        <input v-bind="field" v-model="form.visitor_organization" maxlength="180" autocomplete="organization">
                    </PortalField>
                </div>
                <div class="pt-pair">
                    <PortalField id="tamu-jenis" v-slot="{ field }" label="Datang sebagai" :error="form.errors.category">
                        <select v-bind="field" v-model="form.category" required>
                            <option value="" disabled>Pilih</option>
                            <option v-for="category in categories" :key="category.value" :value="category.value">{{ category.label }}</option>
                        </select>
                    </PortalField>
                    <PortalField id="tamu-tujuan" v-slot="{ field }" label="Ingin bertemu" :error="form.errors.host_teacher_id">
                        <select v-bind="field" v-model="form.host_teacher_id">
                            <option value="">Petugas tata usaha</option>
                            <option v-for="host in hosts" :key="host.id" :value="host.id">{{ host.name }}</option>
                        </select>
                    </PortalField>
                </div>
                <PortalField id="tamu-perlu" v-slot="{ field }" label="Keperluan" :error="form.errors.purpose">
                    <input v-bind="field" v-model="form.purpose" required maxlength="255">
                </PortalField>
                <PortalField id="tamu-foto" v-slot="{ field }" label="Foto wajah (bila diminta petugas)" :error="form.errors.photo">
                    <input v-bind="field" ref="photoInput" type="file" accept="image/*" capture="user" @change="pickPhoto">
                </PortalField>
                <template v-if="preview">
                    <img class="pt-preview" :src="preview" alt="Pratinjau foto wajah">
                    <button class="pt-button pt-button-secondary pt-button-small" type="button" @click="clearPhoto">Hapus foto</button>
                </template>
                <PortalSubmit label="Catat kedatangan" :busy="form.processing" :problems="problems" />
                <p class="pt-help">Data ini hanya dilihat petugas sekolah.</p>
            </form></div>
        </div>
    </PortalServicePage>
</template>
