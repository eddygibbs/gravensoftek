// Runs before and after the suite: removes e2e data and clears rate limits.
import { execFileSync } from 'node:child_process';
import { fileURLToPath } from 'node:url';
import path from 'node:path';

export const PHP = process.env.PHP_BIN || 'C:/wamp64/bin/php/php8.4.28/php.exe';
const root = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '../..');

export function cleanup() {
  return execFileSync(PHP, [path.join(root, 'tests/cleanup.php')], { encoding: 'utf8' });
}

export default async function () {
  cleanup();
}
