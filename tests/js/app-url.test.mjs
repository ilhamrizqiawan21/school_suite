import { test } from 'node:test';
import assert from 'node:assert/strict';
import fs from 'node:fs';
import ts from 'typescript';

const source = fs.readFileSync(new URL('../../resources/js/lib/appUrl.ts', import.meta.url), 'utf8');
const { outputText } = ts.transpileModule(source, { compilerOptions: { module: ts.ModuleKind.ESNext, target: ts.ScriptTarget.ES2022 } });
const { appUrl } = await import(`data:text/javascript;base64,${Buffer.from(outputText).toString('base64')}`);

test('requests retain subpaths, queries and hashes without changing external destinations', () => {
    globalThis.document = { querySelector: () => ({ content: '/school_suite/' }) };
    assert.equal(appUrl('/ganti-password/periksa'), '/school_suite/ganti-password/periksa');
    assert.equal(appUrl('/bk/kasus/cari-siswa?q=A%20B'), '/school_suite/bk/kasus/cari-siswa?q=A%20B');
    for (const path of ['/school_suite', '/school_suite/dashboard', '/school_suite?x=1', '/school_suite#main', 'https://other.test/logo.png', '//other.test/logo.png', '#main', 'relative']) {
        assert.equal(appUrl(path), path);
    }
    assert.equal(appUrl('/school_suite_extra'), '/school_suite/school_suite_extra');
    globalThis.document = { querySelector: () => ({ content: '/' }) };
    assert.equal(appUrl('/dashboard'), '/dashboard');
    delete globalThis.document;
    assert.equal(appUrl('/dashboard'), '/dashboard');
});
