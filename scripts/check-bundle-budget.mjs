// Anggaran JavaScript awal HALAMAN PESERTA (doc/ops/04-mobile-standards.md): entri app + halaman + seluruh import
// statisnya (chunk dinamis/lazy, mis. editor Tiptap, tidak dihitung) harus < 200 KB gzip. Halaman admin/builder
// (desktop-first) tidak dibatasi. Jalankan setelah `npm run build`. Tambahkan halaman peserta baru ke daftar di bawah.
import { readFileSync } from 'node:fs';
import { gzipSync } from 'node:zlib';
import { join } from 'node:path';

const BUDGET_KB = Number(process.env.JS_BUDGET_KB ?? 200);
const build = 'public/build';
const manifest = JSON.parse(readFileSync(join(build, 'manifest.json'), 'utf8'));
const gz = (file) => gzipSync(readFileSync(join(build, file))).length;

function initialFiles(key, seen = new Set()) {
    const chunk = manifest[key];
    if (!chunk || seen.has(key)) return seen;
    seen.add(key);
    (chunk.imports ?? []).forEach((dep) => initialFiles(dep, seen));
    return seen;
}

const PARTICIPANT_PAGES = [/modules\/auth\/pages\//, /modules\/learner\/pages\//, /modules\/my-grade\/pages\//, /modules\/my-progress\/pages\//, /modules\/my-progress\/pages\//, /modules\/submission\/pages\/Mine\//, /modules\/attempt\/pages\/(Mine\/|Take\.tsx)/, /modules\/learning\/pages\/(Outline|Lesson|Material)\/Show\.tsx$/];
const pages = Object.keys(manifest).filter((key) => PARTICIPANT_PAGES.some((pattern) => pattern.test(key)));
const base = [...initialFiles('resources/js/app.tsx')];
let worst = { key: '', kb: 0 };

for (const page of pages) {
    const keys = new Set([...base, ...initialFiles(page)]);
    const bytes = [...keys].reduce((sum, key) => sum + gz(manifest[key].file), 0);
    const kb = bytes / 1024;
    if (kb > worst.kb) worst = { key: page, kb };
}

console.log(`JS awal terbesar: ${worst.kb.toFixed(1)} KB gzip (${worst.key}); anggaran ${BUDGET_KB} KB`);
if (worst.kb > BUDGET_KB) {
    console.error('Melebihi anggaran JavaScript awal.');
    process.exit(1);
}
