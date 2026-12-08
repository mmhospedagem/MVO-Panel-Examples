import { after, before, test } from 'node:test';
import assert from 'node:assert/strict';
import { Client } from '@modelcontextprotocol/client';
import { StdioClientTransport } from '@modelcontextprotocol/client/stdio';
import { fileURLToPath } from 'node:url';
import { tmpdir } from 'node:os';
import { ROOT, loadCatalog } from '../../mcp/catalog.mjs';

let client;
let transport;
let stderr = '';

before(async () => {
  client = new Client({ name: 'mvo-public-tests', version: '1.0.0' }, { versionNegotiation: { mode: 'auto' } });
  transport = new StdioClientTransport({ command: process.execPath,
    args: [fileURLToPath(new URL('mcp/server.mjs', ROOT))], cwd: tmpdir(), stderr: 'pipe' });
  transport.stderr.on('data', data => { stderr += data; });
  await client.connect(transport);
});

after(async () => {
  await client?.close();
  assert.equal(stderr, '', 'O processo MCP não deve produzir erros.');
});

test('descobre ferramentas, recursos e prompt pelo protocolo real', async () => {
  const tools = await client.listTools();
  assert.deepEqual(tools.tools.map(tool => tool.name).sort(),
    ['get_example', 'read_guide', 'scaffold_extension', 'search_docs', 'validate_manifest']);
  for (const tool of tools.tools) {
    assert.equal(tool.annotations.readOnlyHint, true);
    assert.ok(tool.inputSchema);
    assert.ok(tool.outputSchema);
  }
  const resources = await client.listResources();
  assert.equal(resources.resources.length, 20);
  assert.ok(resources.resources.some(resource => resource.uri === 'mvo://docs/llms-full'));
  const prompts = await client.listPrompts();
  assert.equal(prompts.prompts[0].name, 'develop_customization');
});

test('busca sem acentos e permite ler a fonte completa', async () => {
  const result = await client.callTool({ name: 'search_docs', arguments: { query: 'localizacao', limit: 3 } });
  assert.ok(result.structuredContent.results.length > 0);
  assert.ok(result.structuredContent.results.length <= 3);
  const first = result.structuredContent.results[0];
  assert.ok(first.line >= 1);
  const guide = await client.callTool({ name: 'read_guide', arguments: { id: 'contracts' } });
  assert.match(guide.structuredContent.content, /ProvisioningProviderInterface/);
  const empty = await client.callTool({ name: 'search_docs', arguments: { query: 'zzzzzz_sem_resultado' } });
  assert.deepEqual(empty.structuredContent.results, []);
});

test('lê todos os recursos anunciados e o contexto integral', async () => {
  const resources = await client.listResources();
  for (const resource of resources.resources) {
    const result = await client.readResource({ uri: resource.uri });
    assert.ok(result.contents[0].text.length > 100);
  }
  const full = await client.readResource({ uri: 'mvo://docs/llms-full' });
  assert.match(full.contents[0].text, /final class HelloAddon/);
  assert.match(full.contents[0].text, /scaffold_extension/);
  const tool = await client.callTool({ name: 'read_guide', arguments: { id: 'llms-full' } });
  assert.equal(tool.structuredContent.content, full.contents[0].text);
});

test('entrega o código de referência sem alterações', async () => {
  const catalog = await loadCatalog();
  const addon = await client.callTool({ name: 'get_example', arguments: { kind: 'addon' } });
  assert.equal(addon.structuredContent.files.length, 3);
  assert.equal(addon.structuredContent.files[1].content, catalog.find(entry => entry.id === 'addon-class').text);
  for (const hook of ['invoice-paid', 'email-variables', 'service-lifecycle']) {
    const result = await client.callTool({ name: 'get_example', arguments: { kind: 'hook', hook } });
    assert.equal(result.structuredContent.files.length, 1);
  }
});

test('gera addon com identidades e caminhos correspondentes', async () => {
  const result = await client.callTool({ name: 'scaffold_extension', arguments: { kind: 'addon', id: 'acme_boas_vindas' } });
  assert.notEqual(result.isError, true);
  const files = result.structuredContent.files;
  assert.deepEqual(files.map(file => file.path), [
    'modules/addons/acme_boas_vindas/module.php',
    'modules/addons/acme_boas_vindas/AcmeBoasVindasAddon.php',
    'modules/addons/acme_boas_vindas/templates/site/hello.tpl',
  ]);
  assert.match(files[0].content, /MvoCustom\\AcmeBoasVindas\\AcmeBoasVindasAddon::class/);
  assert.match(files[1].content, /\/custom-acme-boas-vindas/);
  assert.match(files[1].content, /ui_text\('Personalização: acme_boas_vindas'\)/);
  assert.match(files[2].content, /\|escape/);
  assert.doesNotMatch(files.map(file => file.content).join(''), /example_hello|HelloAddon|MvoExamples/);
});

test('gera servidor e hooks sem mudar os exemplos originais', async () => {
  const before = await loadCatalog();
  const server = await client.callTool({ name: 'scaffold_extension', arguments: { kind: 'server', id: 'acme_cloud' } });
  assert.equal(server.structuredContent.files.length, 3);
  assert.equal(server.structuredContent.files[1].path, 'modules/servers/acme_cloud/AcmeCloudServer.php');
  assert.match(server.structuredContent.files[1].content, /namespace MvoCustom\\AcmeCloud;/);
  assert.equal(server.structuredContent.files[2].path, 'modules/servers/acme_cloud/clientarea.tpl');
  assert.match(server.structuredContent.files[2].content, /\$moduleData\.domain\|escape/);
  assert.match(server.structuredContent.files[1].content, /'clientActions' => \['clientSso'\]/);
  assert.match(server.structuredContent.files[2].content, /'operation'=>'clientSso'/);
  const hook = await client.callTool({ name: 'scaffold_extension', arguments: {
    kind: 'hook', id: 'acme_email', hook: 'email-variables',
  } });
  assert.equal(hook.structuredContent.files[0].path, 'hooks/acme_email.php');
  assert.match(hook.structuredContent.files[0].content, /\['acme_email' =>/);
  assert.deepEqual(await loadCatalog(), before);
});

test('valida manifesto e indica o limite da verificação estrutural', async () => {
  const valid = await client.callTool({ name: 'validate_manifest', arguments: {
    manifest: { id: 'acme_cloud', type: 'server', entry: 'MvoCustom\\AcmeCloud\\AcmeCloudServer' }, directory_id: 'acme_cloud',
  } });
  assert.equal(valid.structuredContent.valid, true);
  const invalid = await client.callTool({ name: 'validate_manifest', arguments: {
    manifest: { id: '../bad', type: 'unknown', entry: 'not a class' }, directory_id: 'other',
  } });
  assert.equal(invalid.structuredContent.valid, false);
  assert.equal(invalid.structuredContent.errors.length, 4);
  assert.match(invalid.structuredContent.scope, /testes PHP/);
});

test('rejeita argumentos inválidos e caminhos fora dos IDs publicados', async () => {
  for (const id of ['../escape', 'a/b', 'bad-name', "quote'", 'a'.repeat(65), 'example_hello', '']) {
    const result = await client.callTool({ name: 'scaffold_extension', arguments: { kind: 'addon', id } });
    assert.equal(result.isError, true, id);
  }
  for (const [name, args] of [
    ['read_guide', { id: '../../.env' }],
    ['scaffold_extension', { kind: 'server', id: 'acme_cloud', hook: 'invoice-paid' }],
    ['search_docs', { query: 'addon', limit: 99 }],
    ['get_example', { kind: 'gateway' }],
  ]) {
    const result = await client.callTool({ name, arguments: args });
    assert.equal(result.isError, true);
  }
  await assert.rejects(client.readResource({ uri: 'file:///not-published' }));
});

test('entrega prompt com o pedido e as validações do projeto', async () => {
  const result = await client.getPrompt({ name: 'develop_customization', arguments: {
    kind: 'addon', goal: 'Criar uma página de boas-vindas',
  } });
  assert.equal(result.messages[0].role, 'user');
  assert.match(result.messages[0].content.text, /Criar uma página de boas-vindas/);
  assert.match(result.messages[0].content.text, /ui_text/);
  await assert.rejects(client.getPrompt({ name: 'develop_customization', arguments: { kind: 'addon' } }));
});

test('aceita também a negociação padrão de clientes da geração anterior', async () => {
  const legacy = new Client({ name: 'mvo-legacy-test', version: '1.0.0' });
  const pipe = new StdioClientTransport({ command: process.execPath,
    args: [fileURLToPath(new URL('mcp/server.mjs', ROOT))], cwd: tmpdir(), stderr: 'pipe' });
  let errors = '';
  pipe.stderr.on('data', chunk => { errors += chunk; });
  try {
    await legacy.connect(pipe);
    const result = await legacy.callTool({ name: 'get_example', arguments: { kind: 'server' } });
    assert.equal(result.structuredContent.files.length, 3);
  } finally { await legacy.close(); }
  assert.equal(errors, '');
});
