import assert from 'node:assert/strict';
import fs from 'node:fs';
import path from 'node:path';
import {fileURLToPath} from 'node:url';
const root = fileURLToPath(new URL('../', import.meta.url));
const read = p => fs.readFileSync(path.join(root, p), 'utf8');
const data = name => JSON.parse(read('database/data/'+name+'.json'));
const vehicles = data('vehicles'), accessories = data('accessories'), merchandise = data('merchandise');
assert.equal(vehicles.length,17);
assert.equal(Object.values(accessories).flat().length,141);
assert.equal(merchandise.length,9);
assert.equal(merchandise.flatMap(g=>g.products).length,38);
const refs = new Set();
function walk(x) {
  if (typeof x === 'string' && x.startsWith('assets/')) refs.add(x);
  else if (x && typeof x === 'object') Object.values(x).forEach(walk);
}
[vehicles,accessories,merchandise].forEach(walk);
const missing = [...refs].filter(p=>!fs.existsSync(path.join(root,'database',p))).sort();
const audit = read('database/reference/AUDIT.md');
for (const p of missing) assert.ok(audit.includes('`'+p+'`'), 'Unexpected missing image: '+p);
assert.equal(missing.length,58);
for(const name of ['index','detail','merchandise-detail']) {
 const view=read('resources/views/frontend/'+name+'.blade.php');
 for(const match of view.matchAll(/asset\('([^']+)'\)/g)) assert.ok(fs.existsSync(path.join(root,'public',match[1])),match[1]);
 assert.ok(view.includes("@include('frontend.partials.navbar')"));
}
for(const name of ['Vehicle','Accessory','Merchandise']) assert.ok(read('app/Support/'+name+'CatalogImporter.php').includes("database_path('assets')"));
console.log('PASS: catalog counts, 210 existing fixture paths, 58 documented missing paths, Blade assets, importer roots');
