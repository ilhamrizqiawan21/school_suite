type ScanId = { client_event_id: string };

export function acknowledgeScans<T extends ScanId>(queued: T[], batch: ScanId[], results: unknown) {
    const sent = new Set(batch.map(scan => scan.client_event_id));
    const accepted = new Set<string>();
    if (Array.isArray(results)) {
        for (const result of results) {
            if (result && sent.has(result.client_event_id) && ['recorded', 'checked_out', 'duplicate'].includes(result.status)) {
                accepted.add(result.client_event_id);
            }
        }
    }
    return {
        remaining: queued.filter(scan => !accepted.has(scan.client_event_id)),
        acknowledged: queued.filter(scan => accepted.has(scan.client_event_id)).length,
    };
}

export function serializeScans() {
    let tail = Promise.resolve();
    return (scan: () => Promise<void>) => {
        tail = tail.then(scan, scan);
        return tail;
    };
}
