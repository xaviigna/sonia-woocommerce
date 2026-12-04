import { readFile, writeFile } from 'node:fs/promises';
import { fileURLToPath } from 'node:url';
import { dirname, resolve } from 'node:path';

const root = resolve(dirname(fileURLToPath(import.meta.url)), '..');
const source = process.argv[2];

if (!source) {
	console.error('Usage: node bin/sv-geo.mjs <path to Sonia shared/elSalvador.ts>');
	process.exit(1);
}

const text = await readFile(source, 'utf8');
const start = text.indexOf('export const SV_GEO: SvDepartment[] = [');
const end = text.indexOf('\n];', start);

if (start < 0 || end < 0) {
	console.error('SV_GEO not found in ' + source);
	process.exit(1);
}

const block = text.slice(start, end);
const departments = [];

for (const line of block.split('\n')) {
	const department = line.match(/^ {4}name: "([^"]+)",$/);
	if (department) {
		departments.push({ name: department[1], municipios: [] });
		continue;
	}
	const municipio = line.match(/^ {6}\{ name: "([^"]+)", c807Id: "[^"]*" \},$/);
	if (municipio) {
		departments[departments.length - 1].municipios.push(municipio[1]);
	}
}

const municipios = departments.reduce((sum, department) => sum + department.municipios.length, 0);
const declared = (block.match(/\{ name: "/g) || []).length;

if (departments.length !== 14 || municipios !== declared) {
	console.error(`Parse mismatch: ${departments.length} departments, ${municipios}/${declared} municipios`);
	process.exit(1);
}

await writeFile(resolve(root, 'assets/data/sv-geo.json'), JSON.stringify(departments) + '\n');
console.log(`Wrote assets/data/sv-geo.json: ${departments.length} departments, ${municipios} municipios`);
