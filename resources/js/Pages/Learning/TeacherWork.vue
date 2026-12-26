<script setup lang="ts">
import StateFeedback from '@/components/StateFeedback.vue';
import { useShowMore } from '@/composables/useShowMore';
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps<{
    assignments: {
        id: number;
        title: string;
        teaching_assignment: { class_group: { name: string }; subject: { name: string } };
        submissions: { status: string; review_status?: string }[];
    }[];
}>();

const queue = computed(() => props.assignments.map((assignment) => ({
    assignment,
    count: assignment.submissions.filter((submission) =>
        submission.status !== 'graded' && (!submission.review_status || submission.review_status === 'pending'),
    ).length,
})).filter(({ count }) => count > 0).sort((a, b) => b.count - a.count));
const list = useShowMore(() => queue.value);
</script>

<template>
    <section class="panel grid gap-3 p-4" aria-label="Tugas perlu dinilai">
        <h2 class="font-semibold">Perlu dinilai</h2>
        <ul v-if="queue.length" class="divide-y divide-[var(--line)]">
            <li v-for="{ assignment, count } in list.shown" :key="assignment.id" class="flex flex-wrap items-center justify-between gap-2 py-2">
                <div class="min-w-0 break-words">
                    <strong>{{ assignment.title }}</strong>
                    <p>{{ assignment.teaching_assignment.class_group.name }} · {{ assignment.teaching_assignment.subject.name }} · {{ count }} jawaban</p>
                </div>
                <Link class="ui-button ui-button--secondary ui-button--sm" :href="`/pembelajaran/tugas/${assignment.id}/pengumpulan`">Periksa jawaban</Link>
            </li>
        </ul>
        <StateFeedback v-else state="empty" title="Tidak ada jawaban yang menunggu penilaian" />
        <button v-if="list.remaining" type="button" class="ui-button ui-button--secondary justify-self-start" @click="list.showMore()">
            Tampilkan lagi ({{ list.remaining }} tugas)
        </button>
    </section>
</template>
