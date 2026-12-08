<div align="center">

# MVO Panel · Exemplos de extensões

**Seu primeiro addon. Sua próxima integração.**

Exemplos em PHP para criar páginas, provisionar serviços e reagir aos eventos do MVO Panel.

[![PHP syntax](https://github.com/mmhospedagem/MVO-Panel-Examples/actions/workflows/php.yml/badge.svg)](https://github.com/mmhospedagem/MVO-Panel-Examples/actions/workflows/php.yml)
![PHP 8.2+](https://img.shields.io/badge/PHP-8.2%2B-777BB4?logo=php&logoColor=white)
[![MIT](https://img.shields.io/badge/licença-MIT-22c55e)](LICENSE)

[Usar com IA](#desenvolva-com-ia) · [Começar](#comece-pelo-addon) · [Addons](modules/addons/example_hello/README.md) · [Servers](modules/servers/example_server/README.md) · [Hooks](hooks/README.md) · [MCP](mcp/README.md)

</div>

---

## O que você encontra aqui

| Quero… | Comece por | O que o exemplo demonstra |
| --- | --- | --- |
| Criar um addon | [`example_hello`](modules/addons/example_hello/) | Manifesto, configuração, área administrativa, área do cliente e página pública com Smarty. |
| Integrar um provedor | [`example_server`](modules/servers/example_server/) | Provisionamento via HTTP/JSON, `clientarea.tpl` e botão de SSO com sessão temporária. |
| Reagir a uma fatura paga | [`10-invoice-paid.php`](hooks/10-invoice-paid.php) | Listener tipado de `InvoicePaid` e registro mínimo no log. |
| Acrescentar variáveis a um email | [`20-email-variables.php`](hooks/20-email-variables.php) | Filtro `EmailPreSend`, seleção de template e retorno de variáveis. |
| Acompanhar serviços | [`30-service-lifecycle.php`](hooks/30-service-lifecycle.php) | Listener de `ServiceChanged` com seleção das ações relevantes. |

Os arquivos são pequenos para facilitar a leitura e a adaptação. O servidor usa um **contrato de API didático**: ele não integra automaticamente um provedor comercial. A API temporária dos testes não cria contas, máquinas, cobranças nem envia emails.

## Desenvolva com IA

Forneça o contexto do MVO Panel ao seu assistente antes de pedir uma personalização:

| Opção | Como usar |
| --- | --- |
| [llms.txt](https://raw.githubusercontent.com/mmhospedagem/MVO-Panel-Examples/main/llms.txt) | Índice com links diretos para guias, contratos e código de referência. |
| [llms-full.txt](https://raw.githubusercontent.com/mmhospedagem/MVO-Panel-Examples/main/llms-full.txt) | Documentação e exemplos completos em um arquivo para anexar ou fornecer à IA. |
| [Servidor MCP](mcp/README.md) | Busca, leitura dos exemplos, geração de arquivos-base e validação estrutural de manifestos no seu cliente de IA. |

O MCP roda localmente com Node.js 22+ e transporte stdio. No checkout deste repositório, execute `npm ci` e configure o cliente para iniciar `node` com o caminho absoluto de `mcp/server.mjs`. O [guia de conexão](mcp/README.md#conectar-ao-cliente-de-ia) inclui a configuração JSON pronta para adaptar.

Experimente pedir: **“Crie um addon `acme_boas_vindas` com página pública e mensagem configurável, seguindo os contratos, o sistema de idiomas e os testes do MVO Panel.”** O MCP prepara contexto e arquivos em memória; seu assistente implementa o pedido e valida no ambiente autorizado. Leia o [fluxo de desenvolvimento com IA](docs/ai-development.md).

## Antes de começar

- Uma instalação de desenvolvimento ou homologação do **MVO Panel**, com banco configurado.
- PHP **8.2 ou superior**, compatível com a versão exigida pela sua instalação.
- Extensão **cURL** para o exemplo de servidor.
- Acesso administrativo para ativar e configurar os módulos.

As classes `App\…`, os DTOs, o gerenciador de módulos, os eventos e os helpers de localização são fornecidos pelo painel. Este repositório contém extensões e testes; ele não é uma instalação independente do MVO Panel.

## Comece pelo addon

**1. Clone este repositório fora da pasta pública do seu site.**

```bash
git clone https://github.com/mmhospedagem/MVO-Panel-Examples.git
cd MVO-Panel-Examples
```

**2. Copie somente o addon para sua instalação.** No PowerShell, ajuste `$panel`:

```powershell
$panel = 'C:/xampp/htdocs/mvo-panel'
$destination = Join-Path $panel 'modules/addons/example_hello'
if (Test-Path -LiteralPath $destination) {
    throw 'O destino já existe. Preserve seu código antes de instalar.'
}
Copy-Item -LiteralPath './modules/addons/example_hello' -Destination $destination -Recurse
```

Em Linux/macOS, na raiz deste repositório:

```bash
panel=/caminho/da/instalacao/mvo-panel
test ! -e "$panel/modules/addons/example_hello" && \
  cp -R modules/addons/example_hello "$panel/modules/addons/example_hello"
```

**3. Ative e configure.** Abra `/admin/modules?type=addon`, localize **Exemplo: Olá MVO**, ative e salve o campo **Mensagem pública**.

**4. Abra `/exemplo-ola-mvo` no endereço da sua instalação.** A página deve mostrar a mensagem salva. Sem mensagem configurada, o addon usa o texto localizável `Olá, MVO!`.

**5. Atualize o inventário de idiomas**, na raiz do painel:

```bash
php bin/localization-catalogue.php
php bin/localization-catalogue.php --check
```

Os textos de interface ficam editáveis em `/admin/settings/localization`, inclusive em português. O conteúdo do campo **Mensagem pública** continua sendo editado na configuração do addon.

> Para instalar o servidor ou um hook, siga os guias próprios. Copiar o repositório inteiro para o painel não é necessário.

## Como uma extensão se encaixa no painel

```text
Manifesto module.php
       │
       ▼
Gerenciador do MVO Panel
       │
       ├── AddonModuleInterface ───────► páginas e configurações
       └── ProvisioningProviderInterface ─► operações no provedor

Arquivo hooks/*.php
       │
       ▼
Registrador(EventService) ──► listener ──► evento ou filtro
```

Um módulo recebe os dados por `ModuleContext` e devolve resultados por `ModuleResult`. Os IDs de pasta, manifesto e metadados precisam coincidir. O [guia de arquitetura](docs/architecture.md) explica os contratos e os pontos de adaptação.

## Estrutura

```text
modules/
├── addons/example_hello/
│   ├── module.php
│   ├── HelloAddon.php
│   └── templates/site/hello.tpl
└── servers/example_server/
    ├── module.php
    ├── ExampleServer.php
    └── clientarea.tpl
hooks/
├── 10-invoice-paid.php
├── 20-email-variables.php
└── 30-service-lifecycle.php
docs/                     # Arquitetura e execução dos testes
tests/                    # Testes de integração e API temporária
resources/lang/            # Inventário somente dos textos destes exemplos
mcp/                       # Servidor MCP por stdio e instruções de conexão
scripts/                   # Geração e verificação dos documentos para IA
llms.txt                   # Índice para assistentes de programação
llms-full.txt              # Guias e exemplos completos
.github/workflows/         # PHP, testes MCP e verificação dos documentos
```

## Testar antes de adaptar

Os testes usam os contratos reais da sua instalação local e uma API em `127.0.0.1`, iniciada automaticamente em uma porta livre. O banco é acessado em transações com rollback; o logger dos exemplos usa um diretório temporário.

```powershell
$env:MVO_PANEL_PATH = 'C:/xampp/htdocs/mvo-panel'
php "$env:MVO_PANEL_PATH/vendor/bin/phpunit" -c phpunit.xml --no-progress
```

Não é preciso copiar os módulos para executar essa suíte. Consulte [requisitos, comandos e limitações](docs/testing.md). Os testes PHP de integração exigem uma instalação local e não recebem código ou credenciais do painel pelo CI público.

Para validar o MCP e os documentos de IA, com Node.js 22+:

```bash
npm ci
npm run lint
npm run docs:check
npm test
```

Ao alterar guias ou exemplos, execute `npm run docs:build` e versione `llms.txt` e `llms-full.txt`. O GitHub Actions verifica os documentos e o protocolo MCP em Node 22/24, além do lint PHP 8.2/8.3/8.4.

## Faça o exemplo virar sua extensão

1. Troque o ID da pasta, o ID do manifesto e o ID dos metadados em conjunto.
2. Adote um namespace próprio e atualize a classe de entrada e os caminhos de templates.
3. Defina suas configurações e valide os dados antes de executar operações.
4. No servidor, adapte o protocolo HTTP para a API documentada do seu provedor e confirme a identidade do recurso retornado.
5. Mantenha rótulos e mensagens em `ui_text()`, escape HTML com `e()` ou `|escape` e atualize o catálogo do painel.
6. Execute os testes, faça uma requisição real à instalação local e consulte os logs.

Tokens ficam na configuração de servidor, nunca no código, no produto ou nos logs. Operações remotas precisam de uma estratégia de idempotência definida com o provedor. O campo `external_reference` deste exemplo demonstra a correlação; ele não cria uma garantia de idempotência para qualquer API.

## Contribuir

Ideias, exemplos menores e melhorias na documentação são bem-vindos. Leia [CONTRIBUTING.md](CONTRIBUTING.md) e abra uma [issue](https://github.com/mmhospedagem/MVO-Panel-Examples/issues) ou um pull request com um exemplo reproduzível, usando apenas dados fictícios.

## Licença

Os **arquivos deste repositório** são disponibilizados sob a [licença MIT](LICENSE). O MVO Panel, suas marcas e sua distribuição seguem seus próprios termos. Esta licença não concede acesso nem direitos sobre o código proprietário do painel.
