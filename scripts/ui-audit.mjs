import fs from 'node:fs';
import path from 'node:path';

const roots = ['resources/js/Pages', 'resources/js/components', 'resources/css'];
const categories = ['hex', 'hexFallback', 'tailwindPalette', 'gradient', 'uppercase', 'heavyWeight', 'radius', 'arrowGlyph', 'important'];
const empty = () => Object.fromEntries(categories.map(key => [key, 0]));
function walk(dir) {
    return fs.readdirSync(dir, { withFileTypes: true }).flatMap(entry => {
        const name = `${dir}/${entry.name}`;
        return entry.isDirectory() ? walk(name) : /\.(vue|css|ts|js)$/.test(name) ? [name] : [];
    });
}
const files = {};
const totals = empty();
for (const file of roots.flatMap(walk).sort()) {
    const source = fs.readFileSync(file, 'utf8');
    // Keep offsets stable so every finding points at the original line.
    const code = source.replace(/\/\*[\s\S]*?\*\/|<!--[\s\S]*?-->/g, match => match.replace(/[^\n]/g, ' '));
    const paletteCode = file === 'resources/css/app.css'
        ? code
            .replace(/html\[data-theme='dark'\][^\n]*(?:\.(?:bg|text|border)-[^\s,{]+)/g, match => match.replace(/[^\n]/g, ' '))
            .replace(/button\.bg-(?:indigo-600|blue-600|emerald-600|rose-600|amber-500|slate-900)[\s\S]*?}/g, match => match.replace(/[^\n]/g, ' '))
        : code;
    const counts = empty();
    const locations = [];
    const add = (category, index, value) => {
        counts[category]++;
        locations.push({ category, line: code.slice(0, index).split('\n').length, value });
    };
    const fallbacks = [...code.matchAll(/var\(\s*--[\w-]+\s*,\s*(#[\da-f]{3,8})\s*\)/gi)];
    for (const match of code.matchAll(/#[\da-f]{8}\b|#[\da-f]{6}\b|#[\da-f]{4}\b|#[\da-f]{3}\b/gi)) {
        const fallback = fallbacks.some(item => match.index >= item.index && match.index < item.index + item[0].length);
        const declaration = code.slice(Math.max(code.lastIndexOf(';', match.index), code.lastIndexOf('{', match.index)) + 1, match.index);
        const allowed = file === 'resources/css/shell.css' || file === 'resources/css/theme.css' || /--brand-[\w-]+\s*:/.test(declaration);
        if (fallback) add('hexFallback', match.index, match[0]);
        else if (!allowed) add('hex', match.index, match[0]);
    }
    const patterns = {
        tailwindPalette: /\b(?:text|bg|border|divide|ring|from|via|to)-(?:slate|gray|zinc|neutral|stone|red|orange|amber|yellow|lime|green|emerald|teal|cyan|sky|blue|indigo|violet|purple|fuchsia|pink|rose)-(?:50|[1-9]00|950)\b/g,
        uppercase: /text-transform\s*:\s*uppercase\b/gi,
        heavyWeight: /font-weight\s*:\s*(?:800|900)\b/gi,
        important: /!important\b/gi,
    };
    for (const [category, pattern] of Object.entries(patterns)) {
        if (category === 'important' && !file.endsWith('.css')) continue;
        const scanCode = category === 'tailwindPalette' ? paletteCode : code;
        for (const match of scanCode.matchAll(pattern)) add(category, match.index, match[0]);
    }
    for (const match of code.matchAll(/border-radius\s*:\s*([^;{}]+)/gi)) {
        const value = match[1].replace(/var\([^)]*\)/g, '0').trim();
        if (!value.split(/\s+|\//).filter(Boolean).every(part => /^(?:0|6px|8px|12px|999px|50%)$/.test(part))) add('radius', match.index, match[0]);
    }
    const template = file.endsWith('.vue') ? code.match(/<template>[\s\S]*<\/template>/)?.[0] : undefined;
    if (template) for (const match of template.matchAll(/[↗→]/g)) add('arrowGlyph', code.indexOf(template) + match.index, match[0]);
    for (const match of code.matchAll(/(?:repeating-)?(?:linear|radial|conic)-gradient\s*\(/gi)) {
        const blockStart = code.lastIndexOf('{', match.index);
        const selector = code.slice(Math.max(code.lastIndexOf('}', blockStart), code.lastIndexOf('{', blockStart - 1)) + 1, blockStart).trim();
        if (!/topbar|(?:public.*hero|hero.*public)|skeleton|donut/i.test(selector)) add('gradient', match.index, `${selector}: ${match[0]}`);
    }
    files[file] = { counts, locations };
    for (const key of categories) totals[key] += counts[key];
}
const result = { version: 1, totals, files };
const baselinePath = path.resolve('docs/ui-audit-baseline.json');
if (process.argv.includes('--baseline')) {
    fs.writeFileSync(baselinePath, JSON.stringify(result, null, 2) + '\n');
} else if (fs.existsSync(baselinePath)) {
    const baseline = JSON.parse(fs.readFileSync(baselinePath, 'utf8'));
    result.delta = Object.fromEntries(categories.map(key => [key, totals[key] - baseline.totals[key]]));
    result.regressions = categories.filter(key => result.delta[key] > 0);
    if (result.regressions.length) process.exitCode = 1;
} else {
    result.error = 'Baseline belum tersedia. Jalankan node scripts/ui-audit.mjs --baseline.';
    process.exitCode = 1;
}
console.log(JSON.stringify(result, null, 2));
