<script setup lang="ts">
import { router, useForm } from '@inertiajs/vue3';
import { watch } from 'vue';
import PortalAdmissionCard from '@/components/PortalAdmissionCard.vue';
import PortalField from '@/components/PortalField.vue';
import PortalServicePage from '@/components/PortalServicePage.vue';
import PortalSubmit from '@/components/PortalSubmit.vue';
import { usePortalForm } from '@/composables/usePortalForm';
import type { AdmissionApplication } from '@/types/portal-admission';

const props = defineProps<{ tabs: Record<string, { href: string; current: boolean }>; applications: AdmissionApplication[] }>();

const form = useForm({ registration_no: '', pin: '' });
const { problems, send } = usePortalForm();
// PIN tidak boleh tertinggal di isian setelah datanya terbuka.
watch(() => props.applications, () => form.reset());
</script>

<template>
    <PortalServicePage title="Cek status" :tabs="tabs" map-view="760 440 390 260">
        <!-- Kunci memuat status supaya formulir perbaikan dimulai ulang setelah keadaannya berubah. -->
        <PortalAdmissionCard v-for="application in applications" :key="`${application.id}-${application.status}`" :application="application" />

        <section class="pt-section" :class="{ 'pt-tint': applications.length }" aria-labelledby="h-cari">
            <div class="pt-wrap">
                <form class="pt-form" @submit.prevent="send(form, '/ppdb/cek-hasil')">
                    <h2 id="h-cari">{{ applications.length ? 'Cek pendaftaran lain' : 'Masukkan nomor dan PIN' }}</h2>
                    <PortalField id="cek-nomor" v-slot="{ field }" label="Nomor pendaftaran" :help="applications.length ? undefined : 'Tertulis di tanda terima, diawali SPMB.'" :error="form.errors.registration_no">
                        <input v-bind="field" v-model="form.registration_no" required maxlength="40" autocomplete="off" autocapitalize="characters" spellcheck="false">
                    </PortalField>
                    <PortalField id="cek-pin" v-slot="{ field }" label="PIN" :error="form.errors.pin">
                        <input v-bind="field" v-model="form.pin" required inputmode="numeric" maxlength="20" autocomplete="off">
                    </PortalField>
                    <PortalSubmit label="Lihat status" :busy="form.processing" :problems="form.errors.pin ? [] : problems" />
                </form>
                <template v-if="applications.length">
                    <p class="pt-below-wide">Memakai perangkat bersama? Tutup data pendaftaran ini setelah selesai.</p>
                    <p class="pt-actions"><button class="pt-button pt-button-secondary" type="button" @click="router.post('/ppdb/status/selesai')">Selesai dan tutup</button></p>
                </template>
            </div>
        </section>
    </PortalServicePage>
</template>
