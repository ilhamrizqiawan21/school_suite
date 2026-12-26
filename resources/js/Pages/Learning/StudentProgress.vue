<script setup lang="ts">
import StatusBadge from '@/components/StatusBadge.vue';
import type { StudentProgressGroup } from './progressTypes';

defineProps<{ student: StudentProgressGroup }>();
</script>

<template>
    <details class="min-w-0">
        <summary class="cursor-pointer py-2">
            <strong>{{ student.student_name }}</strong>
            <span class="block">{{ student.class_name }} · NIS {{ student.nis }}</span>
            <span class="block">{{ student.assignments_submitted }}/{{ student.assignments_total }} tugas · {{ student.materials_read }}/{{ student.materials_total }} materi</span>
            <StatusBadge
                v-if="student.needs_attention"
                status="pending"
                label="Perlu perhatian"
            />
        </summary>
        <ul class="grid gap-2 py-2 pl-4">
            <li v-for="subject in student.subjects" :key="subject.row_key">
                <strong>{{ subject.subject_name }}</strong>
                <span class="block">{{ subject.assignments_submitted }}/{{ subject.assignments_total }} tugas · {{ subject.materials_read }}/{{ subject.materials_total }} materi</span>
                <span v-if="subject.late_count" class="block">{{ subject.late_count }} terlambat</span>
                <span v-if="subject.revision_count" class="block">{{ subject.revision_count }} perlu revisi</span>
                <span v-if="subject.average_score !== null" class="block">Rerata nilai {{ subject.average_score }}</span>
            </li>
        </ul>
    </details>
</template>
