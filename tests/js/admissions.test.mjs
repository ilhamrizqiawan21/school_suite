import test from 'node:test';
import assert from 'node:assert/strict';
import { isAccepted, phaseAction, phaseDeadlineText, ranksByTrack, requiredDocumentIssues } from '../../resources/js/Pages/Admissions/admissions.ts';

test('each phase links to its corresponding work with the configured deadline', () => {
    assert.deepEqual(phaseAction({ status: 'selection', selection_end: '2026-12-31' }), {
        path: '/spmb/seleksi', label: 'Lanjutkan seleksi', deadline: 'selection_end', date: '2026-12-31',
    });
    assert.equal(phaseAction({ status: 'draft' }).path, '/spmb/pengaturan');
    assert.equal(phaseAction({ status: 'completed' }).path, '/spmb/laporan');
});

test('deadlines are counted by Jakarta calendar days', () => {
    const now = new Date('2026-12-25T17:00:00Z');
    assert.equal(phaseDeadlineText('2026-12-27', now), '1 hari lagi');
    assert.equal(phaseDeadlineText('2026-12-26', now), 'Sesuai jadwal hari ini');
    assert.equal(phaseDeadlineText('2026-12-25', now), 'Tanggal tahap telah lewat');
    assert.equal(phaseDeadlineText(null, now), 'Jadwal tahap belum diatur');
});

test('required document gaps account for replacements and ignore optional items', () => {
    const requirements = [
        { id: 1, label: 'Akta kelahiran', is_required: true },
        { id: 2, label: 'Kartu keluarga', is_required: true },
        { id: 3, label: 'Rapor', is_required: true },
        { id: 4, label: 'Sertifikat', is_required: false },
    ];
    const documents = [
        { requirement: { id: 2 }, status: 'needs_revision' },
        { requirement: { id: 2 }, status: 'valid' },
        { requirement: { id: 3 }, status: 'needs_revision' },
    ];
    assert.deepEqual(requiredDocumentIssues({ documents }, requirements), [
        'Akta kelahiran belum diunggah', 'Rapor perlu perbaikan',
    ]);
});

test('assigned ranks restart per track, follow stored order, and omit candidates without a rank', () => {
    const applicants = [
        { id: 11, track_id: 1, selection_result: { rank: 4 } },
        { id: 12, track_id: 2, selection_result: { rank: 1 } },
        { id: 13, track_id: 1, selection_result: { rank: 2 } },
        { id: 14, track_id: 1, selection_result: { rank: null } },
        { id: 15, selection_result: { rank: 3 } },
    ];
    assert.deepEqual([...ranksByTrack(applicants)], [[12, 1], [13, 1], [11, 2]]);
    assert.deepEqual(applicants.map((applicant) => applicant.id), [11, 12, 13, 14, 15]);
});

test('accepted counts include applicants who completed re-registration', () => {
    assert.equal(isAccepted({ status: 'accepted' }), true);
    assert.equal(isAccepted({ status: 're_registered' }), true);
    assert.equal(isAccepted({ status: 'waitlisted' }), false);
});
