<script setup lang="ts">
import StateFeedback from '@/components/StateFeedback.vue';
import { useShowMore } from '@/composables/useShowMore';
import { formatDateTime } from '@/lib/format';
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps<{
    items: { key: string; title: string; teaching_assignment_id: number; deadline: string | null; url: string; state: string }[];
    courses: { id: number; subject: { name: string } }[];
}>();

const subjects = computed(() => new Map(props.courses.map((course) => [course.id, course.subject.name])));
const list = useShowMore(() => [...props.items].sort((a, b) => (a.deadline ?? '9999').localeCompare(b.deadline ?? '9999')));
</script>

<template>
    <section class="panel grid gap-3 p-4" aria-label="Tugas yang harus dikerjakan">
        <h2 class="font-semibold">Harus dikerjakan</h2>
        <ul v-if="items.length" class="divide-y divide-[var(--line)]">
            <li v-for="item in list.shown" :key="item.key" class="flex flex-wrap items-center justify-between gap-2 py-2">
                <div class="min-w-0 break-words">
                    <strong>{{ item.title }}</strong>
                    <p>{{ subjects.get(item.teaching_assignment_id) }} · {{ formatDateTime(item.deadline, { fallback: 'Tanpa batas waktu' }) }}</p>
                    <p v-if="item.state === 'assignment_revision'">Perlu diperbaiki</p>
                    <p v-else-if="item.state === 'assignment_late'">Terlambat</p>
                </div>
                <Link class="ui-button ui-button--secondary ui-button--sm" :href="item.url">Buka tugas</Link>
            </li>
        </ul>
        <StateFeedback v-else state="empty" title="Tidak ada tugas yang bisa dikirim saat ini" />
        <button v-if="list.remaining" type="button" class="ui-button ui-button--secondary justify-self-start" @click="list.showMore()">
            Tampilkan lagi ({{ list.remaining }} tugas)
        </button>
    </section>
</template>
