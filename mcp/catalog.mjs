import { readFile } from 'node:fs/promises';

export const ROOT = new URL('../', import.meta.url);
export const RAW = 'https://raw.githubusercontent.com/mmhospedagem/MVO-Panel-Examples/main/';
export const ENTRIES = Object.freeze([
  { id: 'overview', title: 'Visão geral e instalação', path: 'README.md', group: 'guide' },
  { id: 'ai-guide', title: 'Desenvolver personalizações com IA', path: 'docs/ai-development.md', group: 'guide' },
  { id: 'contracts', title: 'Referência dos contratos de extensão', path: 'docs/api-reference.md', group: 'guide' },
  { id: 'architecture', title: 'Arquitetura e localização', path: 'docs/architecture.md', group: 'guide' },
  { id: 'testing', title: 'Testar e validar', path: 'docs/testing.md', group: 'guide' },
  { id: 'mcp', title: 'Instalar e usar o servidor MCP', path: 'mcp/README.md', group: 'guide' },
  { id: 'addon-guide', title: 'Guia do addon', path: 'modules/addons/example_hello/README.md', group: 'guide' },
  { id: 'server-guide', title: 'Guia do módulo server', path: 'modules/servers/example_server/README.md', group: 'guide' },
  { id: 'hooks-guide', title: 'Guia de hooks', path: 'hooks/README.md', group: 'guide' },
  { id: 'addon-manifest', title: 'Manifesto do addon', path: 'modules/addons/example_hello/module.php', group: 'example' },
  { id: 'addon-class', title: 'Classe do addon', path: 'modules/addons/example_hello/HelloAddon.php', group: 'example' },
  { id: 'addon-template', title: 'Template público do addon', path: 'modules/addons/example_hello/templates/site/hello.tpl', group: 'example' },
  { id: 'server-manifest', title: 'Manifesto do server', path: 'modules/servers/example_server/module.php', group: 'example' },
  { id: 'server-class', title: 'Classe do server', path: 'modules/servers/example_server/ExampleServer.php', group: 'example' },
  { id: 'server-template', title: 'Template do server na área do cliente', path: 'modules/servers/example_server/clientarea.tpl', group: 'example' },
  { id: 'hook-invoice', title: 'Hook de fatura paga', path: 'hooks/10-invoice-paid.php', group: 'example' },
  { id: 'hook-email', title: 'Hook de variáveis de email', path: 'hooks/20-email-variables.php', group: 'example' },
  { id: 'hook-service', title: 'Hook de ciclo do serviço', path: 'hooks/30-service-lifecycle.php', group: 'example' },
]);

// Os caminhos vêm somente desta lista pública; nenhum caminho é recebido do cliente.
export async function loadCatalog() {
  return Promise.all(ENTRIES.map(async entry => ({
    ...entry,
    uri: `mvo://docs/${entry.id}`,
    url: RAW + entry.path,
    text: await readFile(new URL(entry.path, ROOT), 'utf8'),
  })));
}

export function searchCatalog(catalog, query, limit = 5) {
  const normalize = value => value.normalize('NFD').replace(/\p{M}/gu, '').toLowerCase();
  const terms = [...new Set(normalize(query).split(/[^\p{L}\p{N}_]+/u).filter(Boolean))];
  if (terms.length === 0) return [];
  return catalog.map(entry => {
    const lines = entry.text.split('\n');
    const title = normalize(entry.title);
    const matches = lines.map((line, index) => ({
      index, score: terms.filter(term => normalize(line).includes(term)).length,
    })).filter(match => match.score > 0).sort((a, b) => b.score - a.score || a.index - b.index);
    const score = terms.filter(term => title.includes(term)).length * 3 + (matches[0]?.score ?? 0);
    const line = matches[0]?.index ?? 0;
    return { id: entry.id, title: entry.title, path: entry.path, uri: entry.uri, url: entry.url,
      score, line: line + 1, excerpt: lines.slice(Math.max(0, line - 1), line + 5).join('\n').slice(0, 1800) };
  }).filter(entry => entry.score > 0).sort((a, b) => b.score - a.score || a.id.localeCompare(b.id)).slice(0, limit);
}
