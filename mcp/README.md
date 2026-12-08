# MCP · Desenvolvimento de personalizações

Servidor local de documentação e exemplos para clientes de IA compatíveis com MCP por **stdio**. Usa o SDK oficial `@modelcontextprotocol/server` v2 e funciona sem acesso ao painel, banco, credenciais ou provedor de IA.

## Instalar

Instale Node.js **22 ou superior** e npm. Na raiz do checkout público:

```bash
git clone https://github.com/mmhospedagem/MVO-Panel-Examples.git
cd MVO-Panel-Examples
npm ci
```

Se você já clonou, faça `git pull --ff-only` e `npm ci`. O lockfile fixa as dependências. O pacote é usado pelo checkout Git; não há publicação deste projeto no npm.

## Conectar ao cliente de IA

Em um cliente com configuração `mcpServers`, mescle esta entrada à configuração existente, ajustando o caminho absoluto:

```json
{
  "mcpServers": {
    "mvo-panel": {
      "command": "node",
      "args": ["/caminho/absoluto/MVO-Panel-Examples/mcp/server.mjs"]
    }
  }
}
```

No Windows, use por exemplo `C:/projetos/MVO-Panel-Examples/mcp/server.mjs`. Se o cliente não localizar Node no PATH, informe o caminho absoluto do executável em `command`. O servidor resolve seus arquivos pela localização do próprio script, portanto o diretório de trabalho do cliente pode ser diferente.

Para clientes com outra interface de configuração, escolha transporte **stdio**, comando **node** e o caminho absoluto de `mcp/server.mjs` como argumento. Reinicie ou reconecte o cliente após salvar.

Use o comando `node` diretamente na configuração: banners de `npm run` podem interferir no canal JSON-RPC. Para iniciar pelo terminal, `npm run mcp` também está disponível; o processo aguarda mensagens do cliente e não abre uma página web. Esta edição oferece um processo local, sem URL de servidor remoto hospedado.

## Ferramentas

| Ferramenta | Entrada | Resultado |
| --- | --- | --- |
| `search_docs` | `query`, `limit` opcional de 1 a 10 | Busca textual em guias e exemplos; trechos com linha, URI e URL de origem. |
| `read_guide` | `id`, obtido na busca ou recursos | Fonte pública completa. |
| `get_example` | `kind`: `addon`, `server` ou `hook`; `hook` opcional | Arquivos originais de referência. |
| `scaffold_extension` | `kind`, `id` e `hook` opcional | Arquivos-base com nomes e caminhos adaptados, em memória. |
| `validate_manifest` | `manifest` como objeto JSON; `directory_id` opcional | Diagnóstico estrutural de um manifesto addon/server. |

Os valores de `hook` são `invoice-paid`, `email-variables` e `service-lifecycle`. O padrão é `invoice-paid`. Na geração, `hook` só se aplica a `kind: hook`. IDs novos têm de 3 a 64 caracteres, começam com letra minúscula e aceitam números e underscores entre palavras, como `acme_boas_vindas`.

Exemplo de argumentos para `scaffold_extension`:

```json
{ "kind": "addon", "id": "acme_boas_vindas" }
```

Ele retorna manifesto, classe e template, com namespace próprio, paths ajustados e rota `/custom-acme-boas-vindas`. A IA pode revisar e aplicar esses arquivos usando as ferramentas de edição do cliente. A geração prepara uma base: o comportamento específico do pedido ainda precisa ser implementado e validado.

Para `kind: server`, a saída também contém três arquivos: manifesto, classe e `clientarea.tpl`. A classe registra `renderClient`, `clientActions` e `clientSso` por `ProvidesModuleOperations`. O template é incluído no gerenciamento do serviço ativo, recebe os campos locais em `$moduleData` e inclui o botão POST de SSO. A emissão da sessão usa a API didática e deve ser adaptada ao provedor real.

Exemplo para validar o manifesto gerado:

```json
{
  "manifest": {
    "id": "acme_boas_vindas",
    "type": "addon",
    "entry": "MvoCustom\\AcmeBoasVindas\\AcmeBoasVindasAddon"
  },
  "directory_id": "acme_boas_vindas"
}
```

O validador não executa o PHP. Use o nome resolvido da classe como string JSON, sem `::class`.

## Recursos e prompt

`resources/list` expõe as fontes em URIs `mvo://docs/<id>`. Comece por `mvo://docs/ai-guide` e `mvo://docs/contracts`. Os arquivos gerados estão disponíveis como `mvo://docs/llms-index` e `mvo://docs/llms-full`.

O prompt **`develop_customization`** recebe `kind` e `goal` e organiza o pedido com o guia de desenvolvimento e suas validações. O cliente decide como apresentar e executar o prompt.

## Escopo de acesso

As ferramentas leem uma lista explícita de documentação e exemplos públicos do checkout. A geração retorna texto, sem gravar arquivos. Nenhuma ferramenta recebe caminhos de leitura, executa shell/PHP, acessa banco, instala extensões ou publica mudanças. Não é necessário definir `MVO_PANEL_PATH` para usar o MCP.

Metadados, descrições e o prompt são contratos de desenvolvimento para agentes. Eles não acrescentam textos à interface web do painel. O código PHP gerado preserva `ui_text()` e escapes; após instalar uma personalização, o desenvolvedor gera o catálogo de idiomas normalmente.

## Verificar e diagnosticar

Na raiz do repositório:

```bash
npm run lint
npm run docs:check
npm test
```

Os testes iniciam o servidor como processo filho e usam o protocolo MCP real, incluindo descoberta, leitura, ferramentas, validação de argumentos e prompt. Também verificam que a geração de nomes não altera os exemplos originais.

Se o cliente não conectar, confira Node 22+, `npm ci`, caminho absoluto e a saída de erro do processo. O stdout é reservado ao protocolo; mensagens de diagnóstico pertencem ao stderr. Para carregar documentação atualizada, faça pull, instale pelo lockfile e reconecte.

Referências de implementação: [SDK oficial e ferramentas](https://ts.sdk.modelcontextprotocol.io/v2/servers/tools), [transporte stdio](https://ts.sdk.modelcontextprotocol.io/v2/serving/stdio) e [servidores MCP](https://modelcontextprotocol.io/docs/2026-07-28/develop/build-server).
