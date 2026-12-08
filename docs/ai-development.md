# Desenvolver personalizações com IA

Este guia serve como contexto para assistentes de programação. O objetivo é produzir extensões compatíveis com os exemplos públicos e validar o resultado no MVO Panel instalado pelo desenvolvedor.

## Escolha como fornecer o contexto

- **Índice:** entregue à IA o [llms.txt](https://raw.githubusercontent.com/mmhospedagem/MVO-Panel-Examples/main/llms.txt), com links diretos para as fontes relevantes.
- **Contexto completo:** use [llms-full.txt](https://raw.githubusercontent.com/mmhospedagem/MVO-Panel-Examples/main/llms-full.txt), com guias e código reunidos.
- **Ferramentas:** conecte o [servidor MCP](../mcp/README.md) ao seu cliente de IA. Ele oferece documentação, exemplos e geração de arquivos-base.

Os arquivos `llms` são convenções para facilitar a leitura. Eles não executam código nem garantem que um serviço de IA irá descobri-los automaticamente. O MCP oferece conteúdo ao cliente; o modelo de IA e a edição dos arquivos pertencem ao cliente escolhido.

## Fluxo de trabalho para o assistente

1. Entenda o pedido e examine o ambiente autorizado. Identifique versão do painel, diretório de instalação, PHP e endereço local. Solicite somente as informações que faltarem.
2. Leia a [referência dos contratos](api-reference.md) e o exemplo da categoria: addon para páginas/configuração; server para provisionamento; hook para eventos/filtros.
3. Escolha um ID e namespace próprios. Preserve código existente e verifique colisões antes de gravar arquivos. No MCP, `scaffold_extension` prepara arquivos em memória para revisão.
4. Adapte a lógica ao comportamento pedido. No server, consulte a documentação real do provedor: o contrato HTTP do exemplo é didático.
5. Use os contratos, DTOs e helpers fornecidos pelo painel. Valide dados de entrada e confirme respostas externas antes de declarar sucesso.
6. Aplique localização, escapes e controle de acesso. Documente instalação, configuração e remoção.
7. Execute lint, testes e requisições reais ao ambiente local. Confira HTTP, conteúdo da resposta e logs. Corrija e repita quando houver falha.
8. Informe arquivos alterados, validações executadas e limites que continuem pendentes. Declare como testado somente o comportamento observado.

## Regras para o código gerado

### Contratos

- PHP com `declare(strict_types=1)` e namespace próprio.
- Manifesto, nome da pasta e `metadata()->id` consistentes.
- `ModuleContext` separa configuração dos atributos; não suponha que credenciais de servidor estejam no produto.
- `ModuleResult::success()` e `failure()` representam o resultado confirmado da operação.
- Não invente tabelas, colunas, rotas, métodos do núcleo ou eventos. Consulte a instalação quando o contrato público não cobrir o caso.
- O PHP do painel carrega o manifesto e a classe. Não copie implementações do núcleo para a extensão.
- Para incluir um TPL na área do cliente de um server, implemente `ProvidesModuleOperations`, declare `renderClient` em `operations()` e retorne template/dados por `invoke()`. Inclua `clientarea.tpl` na pasta do módulo e use `$moduleData`, sem duplicar o layout. O MCP já gera esses três arquivos.
- Para SSO, siga `clientActions`/`clientSso`, POST com CSRF, destino HTTPS autorizado e sessão curta emitida pelo provedor. Preserve o `TransientSsoUrl` do exemplo para mascarar o endereço na serialização de hooks e histórico; não gere sessões ao renderizar o TPL.

### Textos e HTML

- Todo texto novo de interface, inclusive em português, deve passar pelo sistema de idiomas: `ui_text()`, `trans()`, pré-filtro Smarty ou `|ui_text` conforme o ponto de apresentação.
- Use marcadores nomeados para variáveis e escape HTML com `e()` ou `|escape`.
- JavaScript de interface usa `globalThis.MvoI18n?.text()` e `escape()` para fragmentos HTML, com fallback quando necessário.
- Execute o gerador oficial do catálogo e `--check` após instalar ou alterar textos. Teste uma personalização em `/admin/settings/localization` e restaure os valores de teste.
- Preserve conteúdo cadastrado pela empresa no editor próprio; não envie dados de clientes para tradução automática.
- IDs, status, eventos, rotas, SQL e valores de protocolo permanecem literais.

### Operações e dados

- Credenciais ficam exclusivamente no servidor, fora de código, prompts, logs e commits.
- Preserve autenticação, permissões e CSRF. Operações administrativas precisam de autorização no servidor.
- Hooks registram listeners e mantêm efeitos curtos. Integrações demoradas devem ser enfileiradas e idempotentes.
- Regras, cálculos, políticas e execução permanecem determinísticos no código. Adicione serviços de IA somente onde a interpretação semântica fizer parte do recurso solicitado.
- Antes de modificar banco, confirme a estrutura real e avalie a reversibilidade da mudança.

## Exemplo de pedido

```text
Quero um addon acme_boas_vindas com uma página pública de boas-vindas
e uma mensagem configurável no painel. Use os contratos dos exemplos.
Mantenha textos editáveis pelo sistema de idiomas, escape o conteúdo,
documente a instalação e valide no meu ambiente local antes de concluir.
```

Com MCP, o assistente pode começar por `read_guide` com `id: ai-guide`, ler `contracts`, usar `get_example` com `kind: addon` e chamar `scaffold_extension` com `kind: addon` e `id: acme_boas_vindas`. A saída contém os arquivos a revisar e aplicar no ambiente autorizado.

## Manutenção do contexto

Depois de atualizar os guias ou exemplos, execute na raiz deste repositório:

```bash
npm run docs:build
npm run docs:check
```

Versione os dois arquivos gerados. O CI verifica se correspondem às fontes. O catálogo MCP lê uma lista explícita de arquivos públicos do checkout; alterações nas fontes ficam disponíveis ao reiniciar o servidor.
