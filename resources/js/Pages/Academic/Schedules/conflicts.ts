import type { ConflictType, ScheduleConflict } from './types';

const typeNames: Record<ConflictType, string> = { teacher: 'guru', class: 'rombel', room: 'ruang' };

const describe = (conflict: ScheduleConflict, other: ScheduleConflict['sessions'][number]): string => {
    const names = conflict.types.map(type => typeNames[type]).join(' dan ');
    const target = conflict.types.includes('class') ? other.subject_name : other.class_name;
    return `${names.charAt(0).toUpperCase()}${names.slice(1)} bentrok dengan ${target}`;
};

/** Keterangan bentrok per id jadwal, misalnya "Guru dan ruang bentrok dengan VII-B". */
export const conflictLabels = (conflicts: ScheduleConflict[]): Record<number, string> => {
    const pairs = conflicts.flatMap(conflict => conflict.sessions.map((session, index) => ({
        id: session.id,
        label: describe(conflict, conflict.sessions[1 - index]),
    })));
    return pairs.reduce<Record<number, string>>((labels, { id, label }) => ({
        ...labels,
        [id]: labels[id] ? `${labels[id]}. ${label}` : label,
    }), {});
};
