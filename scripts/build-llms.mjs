import { readFile, writeFile } from 'node:fs/promises';
import { ROOT, RAW, loadCatalog } from '../mcp/catalog.mjs';

const catalog = await loadCatalog();
const index = [
  '# MVO Panel — Desenvolvimento de extensões', '',
  '> Exemplos públicos e contratos para criar addons, módulos servers e hooks do MVO Panel com auxílio de IA.', '',
  'A documentação descreve a API de extensões demonstrada nestes exemplos. O runtime do painel é fornecido pela instalação licenciada.',
  'Leia o guia para IA e os contratos; preserve localização, escapes, permissões e credenciais no servidor. Valide no ambiente local.', '',
  '## Guias', '',
  ...catalog.filter(entry => entry.group === 'guide').map(entry => `- [${entry.title}](${entry.url}): ${entry.path}`), '',
  '## Exemplos completos', '',
  ...catalog.filter(entry => entry.group === 'example').map(entry => `- [${entry.title}](${entry.url}): ${entry.path}`), '',
  '## Leitura integral', '',
  `- [llms-full.txt](${RAW}llms-full.txt): Guias e código dos exemplos reunidos em um único arquivo.`, '',
].join('\n');

const full = [
  '# MVO Panel — Documentação integral para IA', '',
  '> Gerado por npm run docs:build a partir de fontes públicas versionadas. Não editar manualmente.', '',
  'Os links relativos de cada trecho são relativos ao arquivo de origem indicado. Use llms.txt para acesso individual.', '',
  ...catalog.flatMap(entry => [
    '---', '', `# ${entry.title}`, '', `Fonte: ${entry.url}`, '',
    entry.group === 'example' ? `~~~~${entry.path.endsWith('.php') ? 'php' : 'smarty'}\n${entry.text.trimEnd()}\n~~~~` : entry.text.trimEnd(), '',
  ]),
].join('\n');

let stale = false;
for (const [path, text] of [['llms.txt', index], ['llms-full.txt', full]]) {
  const file = new URL(path, ROOT);
  if (process.argv.includes('--check')) {
    const current = await readFile(file, 'utf8').catch(error => { if (error.code === 'ENOENT') return null; throw error; });
    if (current !== text) { console.error(`${path} desatualizado. Execute npm run docs:build.`); stale = true; }
  } else {
    await writeFile(file, text, 'utf8');
  }
}
if (stale) process.exitCode = 1;
else console.log(`${catalog.length} fontes públicas; documentos ${process.argv.includes('--check') ? 'validados' : 'gerados'}.`);
