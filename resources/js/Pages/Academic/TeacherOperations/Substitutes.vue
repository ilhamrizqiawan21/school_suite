<script setup lang="ts">
import AppButton from '@/components/AppButton.vue';
import StateFeedback from '@/components/StateFeedback.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import { formatDate } from '@/lib/format';
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, router, usePage } from '@inertiajs/vue3';
import { computed, reactive, ref } from 'vue';

interface Slot { id: number; subject: string | null; class_name: string | null; start_time: string; end_time: string; substitute: { id: number; name: string } | null; candidates: { id: number; name: string; nip: string | null }[] }
const props = defineProps<{ attendance: { id: number; date: string; status: string; teacher_name: string }; slots: Slot[] }>();
const page = usePage();
const message = computed(() => (page.props.flash as { message?: string }).message);
const errors = computed(() => page.props.errors as Record<string, string>);
const choices = reactive<Record<number, string>>({});
const notes = reactive<Record<number, string>>({});
const dateLabel = computed(() => formatDate(props.attendance.date, { weekday: 'long' }));

const filter = ref<'open' | 'assigned'>('open');
const pending = ref<number | null>(null);
const availableSlots = computed(() => props.slots.filter(slot => !slot.substitute));
const assignedSlots = computed(() => props.slots.filter(slot => slot.substitute));
const visibleSlots = computed(() => filter.value === 'open' ? availableSlots.value : assignedSlots.value);
const statuses: Record<string, string> = { permitted: 'Izin', sick: 'Sakit', absent: 'Alpa' };

function assign(slot: Slot) {
    if (pending.value !== null || !choices[slot.id]) return;
    router.post(`/akademik/absensi-guru/${props.attendance.id}/pengganti`, {
        schedule_id: slot.id,
        substitute_teacher_id: choices[slot.id],
        notes: notes[slot.id] ?? '',
    }, { preserveScroll: true, onStart: () => { pending.value = slot.id; }, onFinish: () => { pending.value = null; } });
}
</script>

<template>
    <AppLayout title="Guru Pengganti">
        <Head title="Guru Pengganti" />
        <main class="view space-y-6">
            <header class="page-heading">
                <div><h1>Guru pengganti</h1><p>{{ attendance.teacher_name }} · {{ statuses[attendance.status] ?? attendance.status }} · {{ dateLabel }}</p></div>
                <AppButton variant="secondary" size="sm" type="button" @click="router.get('/akademik/absensi-guru', { date: attendance.date })">Kembali ke presensi</AppButton>
            </header>
            <p v-if="message" class="panel p-4" role="status">{{ message }}</p>
            <div v-if="Object.keys(errors ?? {}).length" class="panel p-4" role="alert">
                <p v-for="(error, key) in errors" :key="key">{{ error }}</p>
            </div>
            <section class="panel overflow-hidden">
                <div class="flex flex-wrap gap-2 p-4" role="group" aria-label="Status guru pengganti">
                    <AppButton :variant="filter === 'open' ? 'primary' : 'secondary'" type="button" :aria-pressed="filter === 'open'" @click="filter = 'open'">
                        Belum ada pengganti <span v-if="availableSlots.length">{{ availableSlots.length }}</span>
                    </AppButton>
                    <AppButton :variant="filter === 'assigned' ? 'primary' : 'secondary'" type="button" :aria-pressed="filter === 'assigned'" @click="filter = 'assigned'">
                        Sudah ditetapkan <span v-if="assignedSlots.length">{{ assignedSlots.length }}</span>
                    </AppButton>
                </div>
                <StateFeedback v-if="!visibleSlots.length" :state="slots.length ? 'filtered-empty' : 'empty'"
                    :title="!slots.length ? 'Tidak ada sesi terjadwal' : filter === 'open' ? 'Semua sesi sudah memiliki pengganti' : 'Belum ada pengganti yang ditetapkan'" />
                <article v-for="slot in visibleSlots" :key="slot.id" class="grid gap-3 border-t border-[var(--line)] p-4 md:grid-cols-2">
                    <div class="space-y-1">
                        <h2 class="font-semibold">{{ slot.subject || 'Mata pelajaran' }}<span v-if="slot.class_name"> · {{ slot.class_name }}</span></h2>
                        <p class="text-meta text-[var(--ink-soft)]">{{ slot.start_time }}–{{ slot.end_time }}</p>
                        <StatusBadge :status="slot.substitute ? 'approved' : 'warning'" :label="slot.substitute ? 'Sudah ditetapkan' : 'Belum ada pengganti'" />
                        <p v-if="slot.substitute">Pengganti: {{ slot.substitute.name }}</p>
                        <p v-else-if="!slot.candidates.length" class="text-meta text-[var(--ink-soft)]">Tidak ada guru yang tersedia pada jam ini.</p>
                    </div>
                    <form v-if="!slot.substitute && slot.candidates.length" class="grid content-start gap-2" @submit.prevent="assign(slot)">
                        <select v-model="choices[slot.id]" class="min-h-11 rounded-md border border-[var(--line)] bg-[var(--surface)] px-3" required :disabled="pending !== null" :aria-label="`Guru pengganti untuk ${slot.subject} ${slot.class_name}`">
                            <option :value="undefined" disabled>Pilih guru pengganti</option>
                            <option v-for="candidate in slot.candidates" :key="candidate.id" :value="String(candidate.id)">{{ candidate.name }}</option>
                        </select>
                        <input v-model="notes[slot.id]" class="min-h-11 rounded-md border border-[var(--line)] bg-[var(--surface)] px-3" maxlength="255" placeholder="Catatan opsional" :aria-label="`Catatan pengganti ${slot.class_name}`" />
                        <div class="flex justify-end"><AppButton variant="primary" size="sm" type="submit" :loading="pending === slot.id" :disabled="pending !== null || !choices[slot.id]">Tetapkan pengganti</AppButton></div>
                    </form>
                </article>
            </section>
        </main>
    </AppLayout>
</template>
