import assert from 'node:assert/strict';
import test from 'node:test';
import { acknowledgeScans, serializeScans } from '../../resources/js/lib/kiosk-queue.ts';

test('acknowledgements only remove successful IDs in the batch, even on repeated replies', () => {
    const records = ['first', 'duplicate', 'rejected', 'later'].map(id => ({ client_event_id: id }));
    const batch = records.slice(0, 3);
    const reply = [
        { client_event_id: 'duplicate', status: 'duplicate' },
        { client_event_id: 'first', status: 'recorded' },
        { client_event_id: 'rejected', status: 'rejected' },
        { client_event_id: 'later', status: 'recorded' },
    ];
    const first = acknowledgeScans(records, batch, reply);
    assert.equal(first.acknowledged, 2);
    assert.deepEqual(first.remaining, records.slice(2));
    assert.deepEqual(acknowledgeScans(first.remaining, batch, reply), { remaining: records.slice(2), acknowledged: 0 });
});

test('a rapid second scan is kept and waits for the first request', async () => {
    const enqueue = serializeScans();
    const order = [];
    let release;
    const first = enqueue(async () => {
        order.push('first');
        await new Promise(resolve => { release = resolve; });
        throw new Error('request failed');
    });
    const second = enqueue(async () => { order.push('second'); });
    await Promise.resolve();
    assert.deepEqual(order, ['first']);
    release();
    await assert.rejects(first);
    await second;
    assert.deepEqual(order, ['first', 'second']);
});
