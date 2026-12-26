import test from 'node:test';
import assert from 'node:assert/strict';
import fs from 'node:fs';
import ts from 'typescript';

const source = fs.readFileSync(new URL('../../resources/js/Pages/Dashboard/roleHome.ts', import.meta.url), 'utf8');
const { outputText } = ts.transpileModule(source, { compilerOptions: { module: ts.ModuleKind.ESNext, target: ts.ScriptTarget.ES2022 } });
const { isClassReady, joinWords, longDay, percentText, studentSentence, workDetail } = await import(`data:text/javascript;base64,${Buffer.from(outputText).toString('base64')}`);

const work = (state, overrides = {}) => ({ key: state, state, title: 'Kuis', subject_name: 'IPA', deadline: '2027-01-02T02:11:00Z', url: '/ujian', ...overrides });

test('student sentence counts only work that can be done now', () => {
    const overview = (items, className = 'VII-A') => ({ class_name: className, work: items });
    assert.equal(studentSentence(overview([work('exam_open'), work('assignment_late'), work('exam_upcoming')])), 'Kelas VII-A. Ada 1 ujian dan 1 tugas yang bisa dikerjakan.');
    assert.equal(studentSentence(overview([work('exam_upcoming')])), 'Kelas VII-A. Tidak ada tugas atau ujian yang menunggu.');
    assert.equal(studentSentence(overview([], null)), 'Kamu belum masuk ke kelas pada semester ini.');
});

test('work detail states the deadline in Jakarta time', () => {
    assert.equal(workDetail(work('exam_open')), 'Ujian IPA, ditutup 2 Januari pukul 09.11');
    assert.equal(workDetail(work('assignment_open', { deadline: null, subject_name: null })), 'Tugas, tanpa tenggat');
});

test('a class is ready only when every part is filled', () => {
    const ready = { students: 30, capacity: 32, homeroom_name: 'Guru A', subjects: 7, scheduled: 7, accounts: 0 };
    assert.equal(isClassReady(ready), true);
    for (const gap of [{ students: 33 }, { students: 0 }, { homeroom_name: null }, { scheduled: 6 }, { subjects: 0, scheduled: 0 }]) {
        assert.equal(isClassReady({ ...ready, ...gap }), false);
    }
});

test('text helpers follow Indonesian writing', () => {
    assert.equal(joinWords(['a', 'b', 'c']), 'a, b, dan c');
    assert.equal(joinWords(['a', 'b']), 'a dan b');
    assert.equal(percentText(86.7), '86,7%');
    assert.equal(percentText(null), '—');
    assert.equal(longDay('2026-12-28'), 'Senin 28 Desember');
});
