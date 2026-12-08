# Server · Provedor didático

Implementa `ProvisioningProviderInterface` usando POST JSON com autenticação Bearer e oferece um template na área do cliente por `ProvidesModuleOperations`. É uma referência para a sua integração; a API abaixo é didática.

| Arquivo | Responsabilidade |
| --- | --- |
| `module.php` | Manifesto do módulo. |
| `ExampleServer.php` | Provisionamento e operação adicional `renderClient`. |
| `clientarea.tpl` | Fragmento Smarty exibido no gerenciamento do serviço do cliente. |

## Instalação

Copie esta pasta para `modules/servers/example_server/`. Preserve destinos existentes. Em `/admin/servers`, cadastre um servidor com o módulo **Exemplo: servidor didático**. Informe `api_url`, `api_token` e `panel_url` na configuração do servidor. `panel_url` é a URL HTTPS do painel de destino, como `https://panel.example.test`, e é exigida pelo SSO. Configure o produto com o mesmo módulo, o servidor associado e `plan` nas opções do produto.

Execute o inventário de idiomas do painel após copiar. Aplique o mesmo cuidado com sintaxe, testes e logs descrito no [guia de testes](../../../docs/testing.md).

## Área do cliente

Copie também `clientarea.tpl`, mantendo-o ao lado de `ExampleServer.php` e `module.php`. Vincule o módulo ao produto/servidor e abra um **serviço ativo** em `/client/services/<id>`, com a conta do cliente proprietário. A aba **Gerenciamento** apresenta o resumo do exemplo.

A classe declara `renderClient`, `clientActions` e `clientSso` em `operations()` e implementa `invoke()`, que encaminha cada operação. Apenas criar um método com esse nome não o registra no gerenciador de módulos de servidor.

`renderClient()` retorna `['template' => 'clientarea', 'data' => ...]`. O controller resolve o nome curto para `servers/<id-do-modulo>/clientarea.tpl` e inclui o arquivo com os dados em **`$moduleData`**. Por isso o TPL é um fragmento: não contém `{extends file="layout.tpl"}` nem duplica a página inteira.

O resumo mostra o ID e a referência externa derivada do serviço. Domínio e plano aparecem quando informados. São dados locais recebidos pelo contexto, sem consulta à API nem confirmação de estado remoto. A classe seleciona somente os quatro campos de apresentação; tokens, senhas e o restante do contexto não são enviados ao TPL. Todos os valores são escapados, e os rótulos usam `|ui_text|escape`.

O painel controla autenticação, propriedade do serviço e a apresentação do módulo somente quando o serviço está ativo. Serviços suspensos continuam com sua página, sem esse bloco de gerenciamento. Para personalizar os rótulos, gere o catálogo e edite em `/admin/settings/localization`, inclusive em português.

## SSO: acessar o painel do provedor

O TPL inclui o botão **Acessar painel do provedor**. Ele envia um formulário **POST**, com o token CSRF, para a rota nativa `client.services.module-action`, operação `clientSso`. A lista retornada por `clientActions` libera somente essa ação para o cliente. O painel confirma autenticação, propriedade do serviço e status ativo antes de chamar o módulo.

Somente ao clicar no botão, o servidor envia `operation: sso` e a referência do serviço à API autenticada. O token administrativo da API permanece no servidor. A resposta didática deve confirmar a identidade do recurso e fornecer:

```json
{
  "ok": true,
  "data": {
    "remote_id": "demo-1",
    "external_reference": "mvo-service-42",
    "url": "https://panel.example.test/session/VALOR_EFEMERO",
    "expires_in": 60,
    "single_use": true
  }
}
```

O módulo exige HTTPS, host e porta correspondentes a `panel_url`, sem credenciais na URL nem fragmento, validade declarada de 1 a 300 segundos e `single_use: true`. O provedor real é responsável por garantir uso único, expiração e vínculo da sessão à conta correta. A fixture gera somente uma URL fictícia para testes, sem autenticar um painel comercial.

O resultado usa `ModuleResult::success()` com `data.url`. A URL é um objeto `TransientSsoUrl`, definido no mesmo arquivo: a conversão explícita para string entrega o endereço ao redirect do controller, enquanto JSON e diagnóstico devolvem `[redacted]`. Isso preserva a URL transitória fora do `last_result` e da serialização dos hooks. Não converta esse valor em string para logs, histórico ou templates. A página inicial recebe somente dados locais; ela não contém uma sessão SSO pré-gerada.

Em falhas, o módulo retorna `ModuleResult::failure()` e o painel volta ao serviço com a mensagem correspondente. Não há redirect para um host não autorizado. Ao integrar seu provedor, adapte a emissão da sessão ao contrato real e mantenha a validação do destino.

## Contexto recebido

| Dado | Origem no `ModuleContext` |
| --- | --- |
| URL e token | `$context->get('server')['config']`; `configuration` é fallback para chamadas diretas. |
| Plano | `$context->get('module_config')['plan']` |
| ID local | `$context->get('service_id')`, inteiro positivo |
| Nova senha | `$context->get('password')`, mínimo de 12 bytes no exemplo |
| Origem HTTPS autorizada para o SSO | `panel_url` na configuração do servidor |

`api_token` usa o tipo de campo `secret`. Não coloque credenciais em `module_config`. O servidor deriva `external_reference` como `mvo-service-<service_id>` e exige que a resposta confirme essa mesma referência.

## Protocolo da API didática

Todas as operações enviam `Content-Type: application/json`, `Accept: application/json` e `Authorization: Bearer <token>`. O endpoint é a própria `api_url` configurada.

```json
{
  "operation": "create",
  "payload": {
    "external_reference": "mvo-service-42",
    "plan": "starter"
  }
}
```

Resposta de criação:

```json
{
  "ok": true,
  "data": {
    "remote_id": "demo-1",
    "external_reference": "mvo-service-42",
    "status": "active"
  }
}
```

| Método PHP | `operation` | Confirmação esperada em `data` |
| --- | --- | --- |
| `testConnection` | `ping` | `connected: true` |
| `createService` | `create` | `status: active` |
| `suspendService` | `suspend` | `status: suspended` |
| `resumeService` | `resume` | `status: active` |
| `terminateService` | `terminate` | `status: terminated` |
| `changePackage` | `package` | `plan` igual ao plano enviado |
| `changePassword` | `password` | `password_changed: true` |
| `clientSso` via `invoke()` | `sso` | URL de destino autorizada, `expires_in` e `single_use` |

Toda operação de serviço exige `remote_id` não vazio e `external_reference` correspondente. Criação e troca de plano incluem `plan`; troca de senha inclui `password`. O `ping` envia payload vazio. Falhas retornam `ModuleResult::failure()` com mensagem localizável; sucesso de provisionamento devolve os identificadores confirmados. O SSO devolve o destino transitório e a validade, conforme a seção própria.

## Comportamento HTTP

- HTTPS é obrigatório fora do endereço literal `127.0.0.1`. HTTP em loopback serve aos testes locais.
- TLS é verificado; redirecionamentos não são seguidos.
- Timeout de conexão: 5 segundos. Timeout total: 15 segundos.
- HTTP fora de 2xx, JSON inválido, `ok` diferente de `true` ou recurso divergente são falhas.
- Não há repetição automática de operações. Em timeout, consulte o estado remoto antes de tentar novamente.

## Testar e adaptar

A suíte sobe `tests/fixtures/provider.php` automaticamente, escolhe uma porta livre, cria um token aleatório e remove processo, estado e logs temporários no final. **Não instale essa fixture como endpoint público.**

Antes de integrar um provedor real, adapte endpoint, autenticação, payloads e validação das respostas. Defina idempotência, conciliação de operações incertas e armazenamento da identidade remota. A API temporária reutiliza a referência para demonstrar repetição de criação sem duplicação; esse comportamento precisa ser implementado pelo provedor real.

Ao gerar um server pelo MCP, `get_example` e `scaffold_extension` incluem os três arquivos, com o TPL na pasta do novo módulo. Adapte os dados selecionados no PHP e os campos apresentados no template em conjunto.
