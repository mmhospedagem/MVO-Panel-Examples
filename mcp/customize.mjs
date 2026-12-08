import * as z from 'zod/v4';

export const kindSchema = z.enum(['addon', 'server', 'hook']);
export const hookSchema = z.enum(['invoice-paid', 'email-variables', 'service-lifecycle']);
export const idSchema = z.string().min(3).max(64).regex(/^[a-z][a-z0-9]*(?:_[a-z0-9]+)*$/,
  'Use letras minúsculas, números e underscores entre palavras.');

export const scaffoldSchema = z.object({
  kind: kindSchema,
  id: idSchema.describe('ID da nova extensão, como acme_boas_vindas.'),
  hook: hookSchema.optional().describe('Modelo usado somente quando kind é hook; padrão invoice-paid.'),
}).strict().superRefine((value, context) => {
  if (value.kind !== 'hook' && value.hook !== undefined) {
    context.addIssue({ code: 'custom', path: ['hook'], message: 'hook só se aplica ao tipo hook.' });
  }
  if (['example_hello', 'example_server'].includes(value.id)) {
    context.addIssue({ code: 'custom', path: ['id'], message: 'Escolha um ID próprio, diferente dos exemplos.' });
  }
});

const EXAMPLE_IDS = {
  addon: ['addon-manifest', 'addon-class', 'addon-template'],
  server: ['server-manifest', 'server-class', 'server-template'],
  'invoice-paid': ['hook-invoice'],
  'email-variables': ['hook-email'],
  'service-lifecycle': ['hook-service'],
};

export function getExample(catalog, kind, hook = 'invoice-paid') {
  const ids = EXAMPLE_IDS[kind === 'hook' ? hook : kind];
  if (!ids) throw new Error('Tipo de exemplo desconhecido.');
  return ids.map(id => {
    const entry = catalog.find(item => item.id === id);
    if (!entry) throw new Error(`Exemplo ausente no catálogo: ${id}`);
    return { path: entry.path, content: entry.text };
  });
}

export function scaffoldExtension(catalog, input) {
  const { kind, id, hook } = scaffoldSchema.parse(input);
  const pascal = id.split('_').map(part => part[0].toUpperCase() + part.slice(1)).join('');
  const namespace = `MvoCustom\\${pascal}`;
  const files = getExample(catalog, kind, hook).map(file => {
    let { path, content } = file;
    if (kind === 'addon') {
      path = path.replaceAll('example_hello', id).replace('HelloAddon.php', `${pascal}Addon.php`);
      content = content.replaceAll('MvoExamples\\Hello', namespace)
        .replaceAll('HelloAddon', `${pascal}Addon`).replaceAll('example_hello', id)
        .replaceAll('/exemplo-ola-mvo', `/custom-${id.replaceAll('_', '-')}`)
        .replaceAll('Exemplo: Olá MVO', `Personalização: ${id}`);
    } else if (kind === 'server') {
      path = path.replaceAll('example_server', id).replace('ExampleServer.php', `${pascal}Server.php`);
      content = content.replaceAll('MvoExamples\\Server', namespace)
        .replaceAll('ExampleServer', `${pascal}Server`).replaceAll('example_server', id)
        .replaceAll('Exemplo: servidor didático', `Servidor: ${id}`);
    } else {
      path = `hooks/${id}.php`;
      content = content.replaceAll('example_mvo', id);
    }
    return { path, content };
  });
  return { kind, id, files, next_steps: [
    'Revise os arquivos e verifique colisões de IDs, rotas e nomes antes de gravá-los.',
    'Adapte o comportamento ao pedido; o módulo server continua usando uma API didática.',
    'Execute lint PHP, testes, catálogo de idiomas, HTTP local e inspeção dos logs.',
  ] };
}

export function validateManifest(manifest, directoryId) {
  const errors = [];
  if (typeof manifest.id !== 'string' || !/^[a-zA-Z0-9_-]+$/.test(manifest.id)) {
    errors.push('id precisa ser uma string não vazia com letras, números, underscore ou hífen.');
  }
  if (!['addon', 'server'].includes(manifest.type)) {
    errors.push('Este validador cobre somente os tipos addon e server, no singular.');
  }
  if (typeof manifest.entry !== 'string'
    || !/^\\?[A-Za-z_][A-Za-z0-9_]*(?:\\[A-Za-z_][A-Za-z0-9_]*)*$/.test(manifest.entry)) {
    errors.push('entry precisa identificar uma classe PHP, com namespace quando aplicável.');
  }
  if (directoryId !== undefined && manifest.id !== directoryId) errors.push('O ID diverge do nome da pasta.');
  return { valid: errors.length === 0, errors,
    scope: 'Validação estrutural de JSON. A existência da classe, interfaces, metadados e runtime exige testes PHP no painel.' };
}
