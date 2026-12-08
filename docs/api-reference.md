# Referência dos contratos de extensão

Referência da superfície demonstrada pelos exemplos, validada com MVO Panel 1.0.27. Consulte a sua instalação ao usar capacidades adicionais. As classes abaixo são fornecidas pelo painel; este documento não distribui o núcleo.

## Manifesto

`module.php` retorna um array PHP com três chaves:

| Chave | Valor |
| --- | --- |
| `id` | Nome do módulo, consistente com a pasta e os metadados. |
| `type` | `addon` ou `server`, no singular nos exemplos. |
| `entry` | Classe de entrada, preferencialmente como `MinhaClasse::class`. |

O gerenciador procura a classe em um arquivo com o mesmo nome, na pasta do manifesto, quando ela ainda não foi carregada. O namespace pode ser próprio. Use IDs com letras minúsculas, números e underscores entre palavras para novos projetos. O MCP adota esse padrão para gerar nomes de classes PHP válidos.

## ModuleInterface

`App\Modules\Contracts\ModuleInterface` define:

| Método | Retorno |
| --- | --- |
| `metadata()` | `ModuleMetadata` |
| `settings()` | `array` de definições de campos |
| `install()` | `ModuleResult` |
| `uninstall()` | `ModuleResult` |
| `upgrade(string $fromVersion)` | `ModuleResult` |

Os exemplos retornam sucesso no ciclo básico porque não precisam criar estruturas próprias. Uma extensão com persistência deve implementar e documentar seu ciclo e sua política de dados.

## DTOs

Todos ficam em `App\Modules\DTO`.

| Tipo | Superfície usada |
| --- | --- |
| `ModuleMetadata` | Construtor `(string $id, string $name, string $version, string $type, string $author = 'MVO', string $description = '')`. |
| `ModuleContext` | Construtor `(array $configuration = [], array $attributes = [])`; propriedades de leitura `configuration` e `attributes`; `get(string $key, mixed $default = null): mixed`. |
| `ModuleResult` | Propriedades `successful`, `message`, `data`; fábricas `success(string $message = '', array $data = [])` e `failure(string $message, array $data = [])`. |

`get()` lê um atributo de primeiro nível; não interpreta uma string pontuada como caminho aninhado. `successful` é a propriedade do objeto; não confunda com uma chave `success` de uma resposta serializada.

## Addons e páginas

`AddonModuleInterface` estende `ModuleInterface` com:

- `renderAdmin(ModuleContext $context): string`
- `renderClient(ModuleContext $context): string|array`

O array do exemplo de cliente usa `pagetitle`, `requirelogin` e `output`. HTML preparado deve ser escapado no ponto de apresentação.

`ProvidesCustomPages` declara `customPages(): array` e `handleCustomPage(string $page, ModuleContext $context): array|Response`, com `Response` em `App\Core`.

Cada página do exemplo tem `name`, `path`, `methods`, `area`, `title`, `require_login` e `template`. A área pública usa `site`. O template fica dentro da pasta do addon. O handler retorna os dados, e o painel renderiza o template com seu layout e recursos de localização. A página é registrada apenas quando o addon está ativo.

## Servidores

`ProvisioningProviderInterface` estende `ModuleInterface`. Cada método abaixo recebe `ModuleContext` e retorna `ModuleResult`:

- `testConnection`
- `createService`
- `suspendService`
- `resumeService`
- `terminateService`
- `changePackage`
- `changePassword`

No exemplo, URL e token vêm de `get('server')['config']`; plano vem de `get('module_config')['plan']`; o ID vem de `get('service_id')`; a nova senha vem de `get('password')`. O fallback `configuration` permite chamadas diretas do exemplo quando não há configuração de servidor nos atributos.

As opções da classe usam campos `friendly_name` e `type`; `secret` identifica o campo de token. Veja o [protocolo didático](../modules/servers/example_server/README.md) para os payloads e confirmações esperadas. Um provedor comercial tem seu próprio protocolo e precisa de adaptação.

### Template na área do cliente

Operações adicionais de servidor usam `App\Modules\Contracts\ProvidesModuleOperations`, com `operations(): array` e `invoke(string $operation, ModuleContext $context): mixed`. O exemplo declara `renderClient` na lista e o encaminha ao método correspondente.

O retorno dessa operação é `['template' => 'clientarea', 'data' => $dados]`. Na visualização de um serviço ativo, o controller completa o nome curto como `servers/<modulo>/clientarea.tpl`. O TPL fica na própria pasta do módulo, recebe `$moduleData` e é incluído no layout existente. Ele não precisa herdar outro layout.

Os campos selecionados pelo exemplo são `service_id`, `external_reference`, `domain` e `plan`. A referência é derivada do ID local, e o plano vem de `module_config`. Esses dados não representam uma consulta em tempo real ao provedor. O controller valida o cliente proprietário antes de executar a operação, e o template escapa os valores recebidos.

### SSO por ação do cliente

O exemplo registra `clientActions` e `clientSso` em `operations()`. `clientActions` retorna `['clientSso']`; o formulário do TPL envia POST com CSRF à rota `client.services.module-action`, com parâmetros `id` e `operation: clientSso`.

`invoke('clientSso', $context)` solicita uma sessão à API e retorna `ModuleResult`. O destino deve corresponder ao host e à porta HTTPS configurados em `panel_url`, com identidade do recurso confirmada, expiração curta e indicação de uso único. O provedor deve garantir essas propriedades na emissão e no consumo da sessão.

No resultado, `data.url` contém um `TransientSsoUrl`: ele implementa `Stringable` para o controller efetuar o redirect e `JsonSerializable` para mascarar o valor em hooks e no histórico de provisionamento. Os dados do TPL não incluem essa URL. Veja o [fluxo e contrato didático de SSO](../modules/servers/example_server/README.md#sso-acessar-o-painel-do-provedor).

## Hooks e EventService

Cada `hooks/*.php` retorna uma função de registro que recebe `App\Services\EventService`.

| Método do serviço | Uso |
| --- | --- |
| `listen(string $event, callable $listener, int $priority = 0)` | Registra listener para uma classe de evento. |
| `listenAction(string $name, callable $listener, int $priority = 0)` | Registra listener/filtro por nome de ação. |
| `dispatch(object $event)` | Dispara um evento tipado. |
| `runAction(string $name, array $vars = []): array` | Executa uma ação e reúne os retornos dos listeners. |

Eventos usados, em `App\Events`:

- `InvoicePaid`: `invoice` é um objeto; `meta` é um array.
- `ServiceChanged`: `service` é um objeto; `action` é string; `context` é array. O hook seleciona `activated`, `suspended`, `resumed` e `terminated`.
- A ação `EmailPreSend` recebe `template` e `data`. O exemplo seleciona `InvoiceCreated`, lê `data.invoice` como objeto ou array e retorna variáveis adicionais.

Não replique a operação que originou o evento. Os hooks de log usam `App\Core\Logger::info($message, $context, 'hooks')` e somente identificadores para diagnóstico.

## Limite da validação MCP

`validate_manifest` verifica estrutura JSON, padrão de classe, tipo e correspondência opcional com a pasta. Ele não carrega PHP, não confirma interfaces nem substitui a descoberta e os testes no painel. O MCP entrega arquivos-base; a execução PHP continua no ambiente do desenvolvedor.
