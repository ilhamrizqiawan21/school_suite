import test from 'node:test';
import assert from 'node:assert/strict';
import { navEntries, visibleNavSections } from '../../resources/js/lib/navigation.ts';

const entriesFor = (keys, role) => navEntries(visibleNavSections(new Set(keys), role), role);

test('menu hanya memuat kunci yang diizinkan server', () => {
    assert.deepEqual(entriesFor(['profile'], 'parent').map((entry) => entry.href), ['/profil']);
    assert.deepEqual(entriesFor([], 'parent'), []);
});

test('pencarian memuat menu yang dipindah ke Lainnya', () => {
    const labels = entriesFor(['facilities', 'bk-cases', 'ptsp', 'guestbook'], 'admin').map((entry) => entry.label);
    for (const label of ['Sarana & Prasarana', 'Kasus Disiplin BK', 'Pelayanan PTSP', 'Buku Tamu Digital']) assert.ok(labels.includes(label), label);
});

test('alamat dan nama menu mengikuti peran', () => {
    const [teacher] = entriesFor(['communication'], 'teacher');
    const [principal] = entriesFor(['communication'], 'principal');
    assert.equal(teacher.href, '/guru/pengumuman');
    assert.equal(principal.href, '/kepsek/pengumuman');
    assert.equal(principal.label, 'Pengumuman');
});
