import test from 'node:test';
import assert from 'node:assert/strict';
import fs from 'node:fs';
import ts from 'typescript';

const source = fs.readFileSync(new URL('../../resources/js/Pages/Dashboard/teacherHome.ts', import.meta.url), 'utf8');
const { outputText } = ts.transpileModule(source, { compilerOptions: { module: ts.ModuleKind.ESNext, target: ts.ScriptTarget.ES2022 } });
const { lessonAction, lessonProgress, weekSentence } = await import(`data:text/javascript;base64,${Buffer.from(outputText).toString('base64')}`);

const lesson = (overrides = {}) => ({ subject_name: 'Matematika', session_id: 1, meeting_number: 4, recorded: 0, total: 32, ...overrides });

test('lesson text and action follow the attendance progress', () => {
    const cases = [
        [{ session_id: null, meeting_number: null, total: 0 }, 'Pertemuan belum dibuka.', 'Buka pertemuan'],
        [{}, 'Pertemuan 4. Presensi belum diisi.', 'Isi presensi'],
        [{ recorded: 8 }, 'Pertemuan 4. Presensi baru 8 dari 32 siswa.', 'Lanjutkan presensi'],
        [{ recorded: 32 }, 'Pertemuan 4. Presensi 32 siswa lengkap.', 'Lihat presensi'],
    ];
    for (const [overrides, progress, action] of cases) {
        assert.equal(lessonProgress(lesson(overrides)), progress);
        assert.equal(lessonAction(lesson(overrides)), action);
    }
});

test('week sentence names the subject only when there is one', () => {
    const week = (...subjects) => [{ lessons: subjects.map((subject_name) => lesson({ subject_name })) }];
    assert.equal(weekSentence(week('Matematika', 'Matematika'), 'VII-A'), '2 pertemuan Matematika dan satu kelas binaan, VII-A.');
    assert.equal(weekSentence(week('Matematika', 'IPA')), '2 pertemuan.');
    assert.equal(weekSentence(week()), 'Tidak ada jam mengajar.');
    assert.equal(weekSentence(week(), 'VII-A'), 'Tidak ada jam mengajar, satu kelas binaan, VII-A.');
});
