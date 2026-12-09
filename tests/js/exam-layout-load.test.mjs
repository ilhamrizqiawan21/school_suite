import test from 'node:test';
import assert from 'node:assert/strict';
import fs from 'node:fs';
import ts from 'typescript';

test('exam preview module loads before the optional Word exporter is requested', async () => {
    const format = fs.readFileSync(new URL('../../resources/js/lib/format.ts', import.meta.url), 'utf8');
    const compiled = ts.transpileModule(format, { compilerOptions: { module: ts.ModuleKind.ESNext, target: ts.ScriptTarget.ES2022 } }).outputText;
    const formatUrl = `data:text/javascript;base64,${Buffer.from(compiled).toString('base64')}`;
    const source = fs.readFileSync(new URL('../../resources/js/lib/reference/examLayout.js', import.meta.url), 'utf8').replace("'../format'", JSON.stringify(formatUrl));
    const module = await import(`data:text/javascript;base64,${Buffer.from(source).toString('base64')}`);
    assert.equal(typeof module.buildHtml, 'function');
    assert.equal(typeof module.buildDocx, 'function');
});
