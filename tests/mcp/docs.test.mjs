import { test } from 'node:test';
import assert from 'node:assert/strict';
import { readFile, mkdtemp, writeFile, rm } from 'node:fs/promises';
import { tmpdir } from 'node:os';
import { join } from 'node:path';
import { spawnSync } from 'node:child_process';
import { fileURLToPath } from 'node:url';
import { ROOT, loadCatalog } from '../../mcp/catalog.mjs';
import { scaffoldExtension } from '../../mcp/customize.mjs';

test('llms aponta para todas as fontes e llms-full inclui todo o código', async () => {
  const catalog = await loadCatalog();
  const index = await readFile(new URL('llms.txt', ROOT), 'utf8');
  const full = await readFile(new URL('llms-full.txt', ROOT), 'utf8');
  assert.match(index, /^# MVO Panel/);
  assert.match(index, /\n> /);
  for (const entry of catalog) {
    assert.ok(index.includes(entry.url), entry.id);
    assert.ok(full.includes(entry.text.trimEnd()), entry.id);
  }
  const check = spawnSync(process.execPath, ['scripts/build-llms.mjs', '--check'], {
    cwd: fileURLToPath(ROOT), encoding: 'utf8',
  });
  assert.equal(check.status, 0, check.stderr);
});

test('PHP gerado passa no lint quando PHP está disponível', async context => {
  const php = process.env.PHP_BINARY || 'php';
  const available = spawnSync(php, ['--version'], { encoding: 'utf8' });
  if (available.error?.code === 'ENOENT') { context.skip('PHP não está instalado neste ambiente.'); return; }
  assert.equal(available.status, 0);
  const directory = await mkdtemp(join(tmpdir(), 'mvo-scaffold-lint-'));
  try {
    const catalog = await loadCatalog();
    for (const [kind, id, hook] of [
      ['addon', 'acme_boas_vindas'], ['server', 'acme_cloud'],
      ['hook', 'acme_fatura', 'invoice-paid'], ['hook', 'acme_email', 'email-variables'],
      ['hook', 'acme_servico', 'service-lifecycle'],
    ]) {
      const generated = scaffoldExtension(catalog, { kind, id, ...(hook ? { hook } : {}) });
      for (const [index, file] of generated.files.entries()) {
        if (!file.path.endsWith('.php')) continue;
        const path = join(directory, `${id}-${index}.php`);
        await writeFile(path, file.content);
        const result = spawnSync(php, ['-l', path], { encoding: 'utf8' });
        assert.equal(result.status, 0, result.stdout + result.stderr);
      }
    }
  } finally {
    await rm(directory, { recursive: true, force: true });
  }
});
