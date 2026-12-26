<script setup lang="ts">
import ConfirmDialog from '@/components/ConfirmDialog.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, usePage } from '@inertiajs/vue3';
import type { AdmissionsProps } from './admissions';
import { provideAdmissions } from './useAdmissions';
import Overview from './Overview.vue';
import Applicants from './Applicants.vue';
import Selection from './Selection.vue';
import Settings from './Settings.vue';
import ApplicantDialog from './ApplicantDialog.vue';
import './admissions.css';

const props = defineProps<AdmissionsProps>();
const validationPage = usePage();
const {
    workspaceMode, sectionTitle, periodStatusLabels, changePeriod,
    confirmDialog,
} = provideAdmissions(props);
</script>

<template>
    <Head :title="workspaceMode === 'overview' ? 'SPMB' : sectionTitle" />
    <AppLayout :title="workspaceMode === 'overview' ? 'SPMB' : sectionTitle">
        <div class="view space-y-6 spmb-page">
            <Overview v-if="workspaceMode === 'overview'" />
            <!-- HEADER FOR OTHER WORKSPACES -->
            <template v-else>
                <section class="admissions-page-header">
                    <div class="admissions-header-top">
                        <div>
                            <h1>{{ sectionTitle }}</h1>

                        </div>
                        <section class="period-context-inline">
                            <label>Periode aktif
                                <select :value="selected_period_id ?? ''" @change="changePeriod">
                                    <option value="">Belum ada periode</option>
                                    <option v-for="period in periods" :key="period.id" :value="period.id">{{ period.name }} · {{ periodStatusLabels[period.status] ?? period.status }}</option>
                                </select>
                            </label>
                        </section>
                    </div>
                </section>
            </template>

            <Applicants v-if="workspaceMode === 'intake'" />
            <Selection v-if="workspaceMode === 'decision'" />
            <Settings v-if="workspaceMode === 'settings'" />
            <ApplicantDialog :show-create="workspaceMode === 'intake'" />
        </div>
        <ConfirmDialog :open="confirmDialog !== null" :title="confirmDialog?.title || ''" :message="confirmDialog?.message || ''" confirm-label="Ya, Lanjutkan" @cancel="confirmDialog = null" @confirm="confirmDialog?.onConfirm()" />
    </AppLayout>
    <div v-if="Object.keys(validationPage.props.errors || {}).length" role="alert" class="fixed bottom-4 right-4 z-[100] max-w-sm rounded-lg border border-red-300 bg-[var(--surface)] p-4 text-red-800">
        <strong>Periksa data yang diisi</strong>
        <ul><li v-for="(error, field) in validationPage.props.errors" :key="field">{{ error }}</li></ul>
    </div>
</template>
