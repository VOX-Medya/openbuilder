#!/usr/bin/env node
// Writes info.json for OpenBuilder's update server (see docs/developers.md, "Updates").
// Usage: node tools/update-info.mjs <release zip> [base URL] > info.json
// The zip must be named openbuilder-<version>.zip, and the openbuilder.php inside it and in this checkout must say that version.
import { execFileSync } from 'node:child_process';
import { createHash } from 'node:crypto';
import { readFileSync } from 'node:fs';
import { basename, dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';

const [zip, base = 'https://mehmetaksoy.dev/updates/openbuilder/'] = process.argv.slice(2);
if (!zip) {
  console.error('Usage: node tools/update-info.mjs <openbuilder-<version>.zip> [base URL]');
  process.exit(1);
}
const root = join(dirname(fileURLToPath(import.meta.url)), '..');
const header = readFileSync(join(root, 'openbuilder.php'), 'utf8');
const field = (name) => (header.match(new RegExp(`^\\s*\\*\\s*${name}:\\s*(.+)$`, 'm')) || [])[1]?.trim() || '';
const version = field('Version');
const name = basename(zip);
if (name !== `openbuilder-${version}.zip`) {
  console.error(`The zip is ${name}, but openbuilder.php says ${version}: expected openbuilder-${version}.zip`);
  process.exit(1);
}
// The version WordPress will see after installing must be the one info.json offers.
const zipped = execFileSync('unzip', ['-p', zip, 'openbuilder/openbuilder.php'], { encoding: 'utf8' });
const zippedVersion = (zipped.match(/^\s*\*\s*Version:\s*(.+)$/m) || [])[1]?.trim();
if (zippedVersion !== version) {
  console.error(`openbuilder/openbuilder.php in the zip says ${zippedVersion || 'no version'}, not ${version}: rebuild the zip.`);
  process.exit(1);
}
const readme = readFileSync(join(root, 'readme.txt'), 'utf8');
const tested = (readme.match(/^Tested up to:\s*(.+)$/m) || [])[1]?.trim() || '';

// The CHANGELOG.md section of this version, as a simple HTML list.
const esc = (s) => s.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
const log = readFileSync(join(root, 'CHANGELOG.md'), 'utf8').split(/^## /m).find((s) => s.split('\n')[0].split(' ')[0] === version);
const items = (log || '').split('\n').filter((l) => /^- /.test(l)).map((l) => `<li>${esc(l.slice(2))}</li>`);
const changelog = `<h4>${esc(version)}</h4>` + (items.length ? `<ul>${items.join('')}</ul>` : '');

const info = {
  name: 'OpenBuilder',
  slug: 'openbuilder',
  version,
  download_url: new URL(name, base.endsWith('/') ? base : `${base}/`).href,
  sha256: createHash('sha256').update(readFileSync(zip)).digest('hex'),
  homepage: 'https://mehmetaksoy.dev/',
  author: field('Author'),
  requires: field('Requires at least'),
  tested,
  requires_php: field('Requires PHP'),
  last_updated: new Date().toISOString().slice(0, 10),
  sections: {
    description: `<p>${esc(field('Description'))}</p>`,
    changelog,
  },
};
process.stdout.write(JSON.stringify(info, null, 2) + '\n');
