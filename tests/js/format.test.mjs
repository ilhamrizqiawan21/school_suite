import test from 'node:test';
import assert from 'node:assert/strict';
import { emptyText, formatDate, formatDateTime, formatMoney, formatNumber, formatTime, toDateInputValue } from '../../resources/js/lib/format.ts';

test('emptyText returns em-dash for null, undefined, and empty strings', () => {
    assert.equal(emptyText(null), '—');
    assert.equal(emptyText(undefined), '—');
    assert.equal(emptyText(''), '—');
    assert.equal(emptyText('   '), '—');
    assert.equal(emptyText(0), '0');
    assert.equal(emptyText('Teks'), 'Teks');
});

test('formatDate formats dates in id-ID Asia/Jakarta', () => {
    assert.equal(formatDate('2026-11-26'), '26 Nov 2026');
    assert.equal(formatDate('2026-11-25T23:52:00Z'), '26 Nov 2026');
    assert.equal(formatDate(null), '—');
    assert.equal(formatDate('invalid-date'), '—');
});

test('formatDateTime formats date and time with dot separator in Asia/Jakarta', () => {
    assert.equal(formatDateTime('2026-11-25T23:52:00Z'), '26 Nov 2026, 06.52');
    assert.equal(formatDateTime(undefined), '—');
});

test('formatTime formats time in Asia/Jakarta', () => {
    assert.equal(formatTime('2026-11-25T23:52:00Z'), '06.52');
    assert.equal(formatTime(''), '—');
});

test('formatMoney formats zero, positive, negative, and empty values', () => {
    assert.equal(formatMoney(0), 'Rp 0');
    assert.equal(formatMoney(1250000), 'Rp 1.250.000');
    assert.equal(formatMoney(-1250000), '-Rp 1.250.000');
    assert.equal(formatMoney(null), '—');
    assert.equal(formatMoney(''), '—');
    assert.equal(formatMoney(undefined), '—');
});

test('formatNumber formats numbers in id-ID and falls back on empty', () => {
    assert.equal(formatNumber(1250000), '1.250.000');
    assert.equal(formatNumber(0), '0');
    assert.equal(formatNumber(null), '—');
});

test('toDateInputValue memakai tanggal perangkat, bukan tanggal UTC', () => {
    assert.equal(toDateInputValue(new Date(2026, 11, 26, 0, 30)), '2026-12-26');
    assert.equal(toDateInputValue(new Date(2026, 0, 5, 23, 59)), '2026-01-05');
});
