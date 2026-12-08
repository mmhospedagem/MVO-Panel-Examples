import { McpServer } from '@modelcontextprotocol/server';
import { serveStdio } from '@modelcontextprotocol/server/stdio';
import * as z from 'zod/v4';
import { readFile } from 'node:fs/promises';
import { ROOT, RAW, loadCatalog, searchCatalog } from './catalog.mjs';
import { kindSchema, hookSchema, scaffoldSchema, getExample, scaffoldExtension, validateManifest } from './customize.mjs';

const annotations = { readOnlyHint: true, destructiveHint: false, idempotentHint: true, openWorldHint: false };
const fileSchema = z.object({ path: z.string(), content: z.string() });
const reply = value => ({ content: [{ type: 'text', text: JSON.stringify(value, null, 2) }], structuredContent: value });

export function createServer(catalog, generated) {
  const resources = [...catalog, ...generated];
  const server = new McpServer({ name: 'mvo-panel-development', version: '1.1.1' }, {
    instructions: 'Consulte ai-guide e contracts antes de criar personalizações. Use get_example e scaffold_extension como base. '
      + 'O MCP fornece somente conteúdo público e arquivos em memória. O cliente aplica e testa as mudanças no ambiente autorizado.',
  });
  for (const entry of resources) {
    server.registerResource(entry.id, entry.uri, {
      title: entry.title, description: `Fonte pública: ${entry.path}`, mimeType: 'text/plain',
    }, async uri => ({ contents: [{ uri: uri.href, mimeType: 'text/plain', text: entry.text }] }));
  }
  server.registerTool('search_docs', {
    description: 'Busca textual na documentação e nos exemplos públicos do MVO Panel. Retorna trechos, linhas e recursos para leitura completa.',
    inputSchema: z.object({ query: z.string().trim().min(1).max(300), limit: z.number().int().min(1).max(10).default(5) }).strict(),
    outputSchema: z.object({ results: z.array(z.object({ id: z.string(), title: z.string(), path: z.string(),
      uri: z.string(), url: z.string(), score: z.number(), line: z.number(), excerpt: z.string() })) }), annotations,
  }, ({ query, limit }) => reply({ results: searchCatalog(catalog, query, limit) }));

  server.registerTool('read_guide', {
    description: 'Lê uma fonte pública completa pelo ID retornado na busca ou em resources/list.',
    inputSchema: z.object({ id: z.enum(resources.map(entry => entry.id)) }).strict(),
    outputSchema: z.object({ id: z.string(), path: z.string(), url: z.string(), content: z.string() }), annotations,
  }, ({ id }) => { const entry = resources.find(item => item.id === id);
    return reply({ id, path: entry.path, url: entry.url, content: entry.text }); });

  server.registerTool('get_example', {
    description: 'Obtém os arquivos originais de addon, server ou de um dos três hooks.',
    inputSchema: z.object({ kind: kindSchema, hook: hookSchema.optional() }).strict(),
    outputSchema: z.object({ files: z.array(fileSchema) }), annotations,
  }, ({ kind, hook }) => reply({ files: getExample(catalog, kind, hook) }));

  server.registerTool('scaffold_extension', {
    description: 'Prepara arquivos-base em memória com ID, namespace, classe e caminhos ajustados. Retorna arquivos para revisão pelo cliente.',
    inputSchema: scaffoldSchema,
    outputSchema: z.object({ kind: kindSchema, id: z.string(), files: z.array(fileSchema), next_steps: z.array(z.string()) }), annotations,
  }, input => reply(scaffoldExtension(catalog, input)));

  server.registerTool('validate_manifest', {
    description: 'Valida a estrutura JSON de um manifesto addon/server e compara seu ID com a pasta opcional. Não executa PHP.',
    inputSchema: z.object({ manifest: z.record(z.string(), z.unknown()), directory_id: z.string().max(128).optional() }).strict(),
    outputSchema: z.object({ valid: z.boolean(), errors: z.array(z.string()), scope: z.string() }), annotations,
  }, ({ manifest, directory_id }) => reply(validateManifest(manifest, directory_id)));

  server.registerPrompt('develop_customization', {
    title: 'Desenvolver uma personalização do MVO Panel',
    description: 'Organiza um pedido de addon, server ou hook com contratos e validações.',
    argsSchema: z.object({ kind: kindSchema, goal: z.string().trim().min(1).max(4000) }),
  }, ({ kind, goal }) => ({ messages: [{ role: 'user', content: { type: 'text', text:
    `Desenvolva uma personalização do MVO Panel. Pedido: ${JSON.stringify({ kind, goal })}\n\n`
    + catalog.find(entry => entry.id === 'ai-guide').text
    + '\nConsulte read_guide(contracts) e get_example, prepare os arquivos com scaffold_extension e adapte o comportamento. '
    + 'Apresente os arquivos e execute as validações disponíveis antes de declarar conclusão.',
  } }] }));
  return server;
}

// A configuração é relativa ao módulo, independente do diretório do cliente.
const catalog = await loadCatalog();
const generated = await Promise.all(['llms.txt', 'llms-full.txt'].map(async path => ({
  id: path === 'llms.txt' ? 'llms-index' : 'llms-full', title: path, path, url: RAW + path,
  uri: path === 'llms.txt' ? 'mvo://docs/llms-index' : 'mvo://docs/llms-full',
  text: await readFile(new URL(path, ROOT), 'utf8'),
})));
const handle = serveStdio(() => createServer(catalog, generated));
for (const signal of ['SIGINT', 'SIGTERM']) process.on(signal, () => { void handle.close(); });
