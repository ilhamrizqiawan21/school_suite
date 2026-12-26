<script setup lang="ts">
import StudentProgress from './StudentProgress.vue';
import type { StudentProgressGroup } from './progressTypes';

defineProps<{ students: StudentProgressGroup[] }>();
</script>

<template>
    <ul class="divide-y divide-[var(--line)] px-4" aria-label="Progres per siswa">
        <li v-for="student in students" :key="student.enrollment_id">
            <StudentProgress :student="student" />
        </li>
    </ul>
</template>
