<script setup lang="ts">
import AppLayout from '../layouts/AppLayout.vue';
import { navEntries, visibleNavSections } from '@/lib/navigation';
import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import AdminHome from './Dashboard/AdminHome.vue';
import OperatorHome from './Dashboard/OperatorHome.vue';
import PrincipalHome from './Dashboard/PrincipalHome.vue';
import StaffHome from './Dashboard/StaffHome.vue';
import StudentHome from './Dashboard/StudentHome.vue';
import TeacherHome from './Dashboard/TeacherHome.vue';
import type { AdminOverview, Announcement, OperatorOverview, PrincipalOverview, StudentOverview } from './Dashboard/roleHome';
import type { HomeroomOverview, TeacherOverview } from './Dashboard/teacherHome';

interface DashboardStats {
    role_metrics?: Record<string, number>;
    latest_announcements?: Announcement[];
    admin_overview?: AdminOverview;
    operator_overview?: OperatorOverview;
    principal_overview?: PrincipalOverview;
    teacher_overview?: TeacherOverview;
    homeroom_overview?: HomeroomOverview;
    student_overview?: StudentOverview;
}

interface DashboardPageProps {
    auth?: { user?: { name: string; role?: string; role_label?: string } };
    navigation?: { visible_keys?: string[] };
    [key: string]: unknown;
}

const props = defineProps<{ stats?: DashboardStats }>();
const page = usePage<DashboardPageProps>();
const user = computed(() => page.props.auth?.user);
const firstName = computed(() => (user.value?.name ?? 'Rekan Sekolah').split(' ')[0]);
// Peran sekolah memakai array kosong dari PHP bila tidak ada angka, jadi disamakan menjadi objek.
const metrics = computed<Record<string, number>>(() => ({ ...(props.stats?.role_metrics ?? {}) }));
const announcements = computed(() => props.stats?.latest_announcements ?? []);
const entries = computed(() => navEntries(visibleNavSections(new Set(page.props.navigation?.visible_keys ?? []), user.value?.role), user.value?.role)
    .filter((entry) => entry.key !== 'dashboard'));
</script>

<template>
    <AppLayout title="Beranda">
        <section class="view dashboard-view">
            <TeacherHome v-if="stats?.teacher_overview" :first-name="firstName" :overview="stats.teacher_overview" :homeroom="stats.homeroom_overview" />
            <PrincipalHome v-else-if="stats?.principal_overview" :overview="stats.principal_overview" :metrics="metrics" :announcements="announcements" />
            <AdminHome v-else-if="stats?.admin_overview" :overview="stats.admin_overview" :metrics="metrics" :announcements="announcements" />
            <OperatorHome v-else-if="stats?.operator_overview" :overview="stats.operator_overview" :metrics="metrics" :announcements="announcements" />
            <StudentHome v-else-if="stats?.student_overview" :first-name="firstName" :overview="stats.student_overview" :announcements="announcements" />
            <StaffHome v-else :first-name="firstName" :role-label="user?.role_label ?? 'Pengguna'" :metrics="metrics" :entries="entries" />
        </section>
    </AppLayout>
</template>

<style src="../../css/dashboard-workspace.css"></style>
