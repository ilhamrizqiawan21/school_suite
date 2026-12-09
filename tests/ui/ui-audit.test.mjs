import { test } from 'node:test';
import assert from 'node:assert/strict';
import fs from 'node:fs';
import os from 'node:os';
import path from 'node:path';
import { spawnSync } from 'node:child_process';

const script = path.resolve('scripts/ui-audit.mjs');
test('audit distinguishes fallbacks, ignores comments and fails when a category increases', () => {
    const root = fs.mkdtempSync(path.join(os.tmpdir(), 'school-suite-ui-audit-'));
    try {
        for (const dir of ['resources/js/Pages', 'resources/js/components', 'resources/css', 'docs']) fs.mkdirSync(path.join(root, dir), { recursive: true });
        fs.writeFileSync(path.join(root, 'resources/css/app.css'), [
            "html[data-theme='dark'] .bg-blue-50 { background: var(--primary-soft); }",
            "html[data-theme='dark'] .text-blue-700 { color: var(--primary); }",
            "button.bg-blue-600 { color: #ffffff !important; }",
        ].join('\n'));
        const fixture = path.join(root, 'resources/js/components/Fixture.vue');
        fs.writeFileSync(fixture, `<template><div class="dark:hover:bg-slate-100">→</div></template>
<style>/* color: #fff; */ .badge { color: var(--ink, #fff); background: #123456; border-radius: 9px; }
.topbar { background: linear-gradient(red, blue); }
.card { background: linear-gradient(red, blue); }</style>`);
        const run = (...args) => spawnSync(process.execPath, [script, ...args], { cwd: root, encoding: 'utf8' });
        const baseline = run('--baseline');
        assert.equal(baseline.status, 0);
        const result = JSON.parse(baseline.stdout);
        assert.equal(result.totals.hex, 2);
        assert.equal(result.totals.hexFallback, 1);
        assert.equal(result.totals.tailwindPalette, 1);
        assert.equal(result.totals.gradient, 1);
        assert.equal(result.totals.arrowGlyph, 1);
        assert.equal(result.totals.radius, 1);
        assert.equal(result.totals.important, 1);
        assert.equal(run().status, 0);
        fs.appendFileSync(fixture, '<style>.extra { color: #abcdef; }</style>');
        const regression = run();
        assert.equal(regression.status, 1);
        assert.deepEqual(JSON.parse(regression.stdout).regressions, ['hex']);
    } finally {
        fs.rmSync(root, { recursive: true, force: true });
    }
});
