<script setup lang="ts">
import { computed, ref } from 'vue';
import StatusBadge from '@/components/StatusBadge.vue';
import type { ClassItem, ScheduleItem } from './types';

const props = defineProps<{
    days: { id: number; name: string }[];
    classes: ClassItem[];
    schedules: ScheduleItem[];
    conflictLabels: Record<number, string>;
    highlightConflicts: boolean;
    canManage: boolean;
    canAdd: boolean;
    markToday: boolean;
}>();
const emit = defineEmits<{ edit: [slot: ScheduleItem]; add: [day: number, classId: number] }>();

const todayId = new Date().getDay() || 7;
const isToday = (dayId: number) => props.markToday && dayId === todayId;

// Di ponsel hanya satu hari yang tampil.
const pickedDay = ref(todayId);
const phoneDay = computed(() => (props.days.some(day => day.id === pickedDay.value) ? pickedDay.value : props.days[0]?.id));

const slotsByCell = computed(() => props.schedules.reduce<Record<string, ScheduleItem[]>>((cells, slot) => {
    const key = `${slot.class_group_id}:${slot.day_of_week}`;
    return { ...cells, [key]: [...(cells[key] ?? []), slot] };
}, {}));
const slotsFor = (classId: number, dayId: number) => slotsByCell.value[`${classId}:${dayId}`] ?? [];
const conflictDays = computed(() => new Set(props.schedules.filter(slot => props.conflictLabels[slot.id]).map(slot => slot.day_of_week)));

const timeRange = (slot: ScheduleItem) => `${slot.start_time.substring(0, 5)}–${slot.end_time.substring(0, 5)}`;
</script>

<template>
    <div v-if="days.length > 1" class="roster-days" role="group" aria-label="Pilih hari">
        <button v-for="day in days" :key="day.id" type="button" :aria-pressed="day.id === phoneDay" @click="pickedDay = day.id">
            <span aria-hidden="true">{{ day.name.slice(0, 3) }}</span><span class="sr-only">{{ day.name }}</span>
            <span v-if="conflictDays.has(day.id)" class="roster-day-conflict"><span class="sr-only">, ada bentrok</span></span>
        </button>
    </div>
    <div class="roster-scroll" tabindex="0" role="region" aria-label="Roster mingguan">
        <table class="roster" :class="{ 'is-highlighting': highlightConflicts, 'is-single-day': days.length === 1 }">
            <thead>
                <tr>
                    <th scope="col" class="roster-class">Rombel</th>
                    <th v-for="day in days" :key="day.id" scope="col" :class="{ 'is-today': isToday(day.id), 'is-other-day': day.id !== phoneDay }">
                        {{ day.name }}<span v-if="isToday(day.id)">, hari ini</span>
                    </th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="item in classes" :key="item.id">
                    <th scope="row" class="roster-class">{{ item.name }}</th>
                    <td v-for="day in days" :key="day.id" :class="{ 'is-other-day': day.id !== phoneDay }">
                        <div class="roster-cell">
                            <component
                                :is="canManage ? 'button' : 'div'"
                                v-for="slot in slotsFor(item.id, day.id)"
                                :key="slot.id"
                                :type="canManage ? 'button' : undefined"
                                :title="canManage ? 'Ubah atau hapus sesi' : undefined"
                                class="roster-slot"
                                :class="{ 'is-conflict': conflictLabels[slot.id] }"
                                @click="canManage && emit('edit', slot)"
                            >
                                <span class="roster-time">{{ timeRange(slot) }}</span>
                                <strong>{{ slot.subject.name }}</strong>
                                <span>{{ slot.teacher.name }}</span>
                                <span>{{ slot.room || 'Ruang belum diisi' }}</span>
                                <StatusBadge v-if="slot.status === 'draft'" status="draft" size="sm" />
                                <span v-if="conflictLabels[slot.id]" class="roster-conflict">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 9v4m0 4h.01M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z" /></svg>
                                    {{ conflictLabels[slot.id] }}
                                </span>
                            </component>
                            <button v-if="canAdd" type="button" class="roster-add" :aria-label="`Tambah sesi ${item.name}, ${day.name}`" :title="`Tambah sesi ${item.name}, ${day.name}`" @click="emit('add', day.id, item.id)">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14" /></svg>
                            </button>
                            <span v-else-if="!slotsFor(item.id, day.id).length" class="roster-none">Tidak ada sesi</span>
                        </div>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</template>

<style scoped>
.roster-days { display: none; }
.roster-scroll { overflow-x: auto; }
.roster-scroll:focus-visible { outline: 2px solid var(--primary); outline-offset: -2px; }
.roster { width: 100%; min-width: 1080px; border-collapse: separate; border-spacing: 0; table-layout: fixed; font-size: var(--type-sm); }
.roster.is-single-day { min-width: 0; }
.roster th, .roster td { border-bottom: 1px solid var(--line); border-right: 1px solid var(--line); }
.roster tr > :last-child { border-right: 0; }
.roster tbody tr:last-child > * { border-bottom: 0; }
.roster thead th { height: 40px; padding: 0 8px; color: var(--ink); background: color-mix(in srgb, var(--primary) 9%, var(--surface)); font-weight: var(--weight-semibold); text-align: center; }
.roster thead th.is-today { box-shadow: inset 0 -3px var(--primary); }
.roster .roster-class { position: sticky; left: 0; z-index: 1; width: 88px; border-right-color: var(--line-strong); }
.roster tbody .roster-class { padding: 10px 12px; color: var(--ink); background: var(--surface); font-size: var(--type-md); font-weight: var(--weight-bold); text-align: left; vertical-align: top; }
.roster td { height: 1px; padding: 0; vertical-align: top; }
.roster-cell { display: flex; flex-direction: column; height: 100%; min-height: 56px; }

.roster-slot { display: grid; justify-items: start; gap: 1px; width: 100%; padding: 8px 10px; color: var(--ink-soft); background: transparent; border: 0; border-bottom: 1px solid var(--line); font-size: var(--type-meta); line-height: 1.4; text-align: left; overflow-wrap: anywhere; transition: background-color .15s; }
.roster-slot:last-child { border-bottom: 0; }
.roster-slot strong { color: var(--ink); font-size: var(--type-sm); font-weight: var(--weight-semibold); }
.roster-time { font-variant-numeric: tabular-nums; }
button.roster-slot { cursor: pointer; }
button.roster-slot:hover { background: var(--surface-strong); }
.roster-slot.is-conflict { background: var(--destructive-soft); }
button.roster-slot.is-conflict:hover { background: color-mix(in srgb, var(--destructive-soft) 88%, var(--destructive)); }
.roster-conflict { display: flex; gap: 4px; margin-top: 2px; color: var(--destructive); font-weight: var(--weight-medium); }
.roster-conflict svg { width: 14px; height: 14px; flex: 0 0 14px; margin-top: 1px; }
.is-highlighting .roster-slot:not(.is-conflict) { opacity: .35; }

.roster-add { display: grid; flex: 1; place-items: center; width: 100%; min-height: 28px; color: var(--ink-faint); background: transparent; border: 0; cursor: pointer; }
.roster-add svg { width: 14px; height: 14px; opacity: .6; }
.roster-add:hover, .roster-add:focus-visible { color: var(--primary); background: var(--surface-strong); }
.roster-add:is(:hover, :focus-visible) svg { opacity: 1; }
.roster-slot:focus-visible, .roster-add:focus-visible, .roster-days button:focus-visible { outline: 2px solid var(--primary); outline-offset: -2px; }
.roster-none { padding: 10px; color: var(--ink-faint); font-size: var(--type-meta); }

@media (max-width: 720px) {
    .roster-days { display: flex; border-bottom: 1px solid var(--line); }
    .roster-days button { position: relative; flex: 1 1 0; min-width: 0; min-height: 44px; padding: 0; color: var(--ink-soft); background: transparent; border: 0; font-size: var(--type-sm); font-weight: var(--weight-medium); }
    .roster-days button[aria-pressed='true'] { color: var(--ink); font-weight: var(--weight-semibold); box-shadow: inset 0 -3px var(--primary); }
    .roster-day-conflict { position: absolute; top: 9px; right: 4px; width: 6px; height: 6px; background: var(--destructive); border-radius: 50%; }
    .roster { min-width: 0; }
    .roster .is-other-day { display: none; }
    .roster td { border-right: 0; }
    .roster .roster-class { width: 76px; }
    .roster-add { min-height: 44px; }
}
</style>
