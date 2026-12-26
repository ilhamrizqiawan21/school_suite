/** Kelompok baris pada halaman ini. `start` adalah posisi baris pertamanya di dalam kelompok. */
export interface StudentGroup {
    kind: 'unassigned' | 'class' | 'left' | 'no_term';
    name: string | null;
    homeroom_name: string | null;
    total: number;
    start: number;
    count: number;
}
