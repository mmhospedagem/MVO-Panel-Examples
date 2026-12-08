# Server · Provedor didático

Implementa `ProvisioningProviderInterface` usando POST JSON com autenticação Bearer. É uma referência para a sua integração; a API abaixo é didática.

## Instalação

Copie esta pasta para `modules/servers/example_server/`. Preserve destinos existentes. Em `/admin/servers`, cadastre um servidor com o módulo **Exemplo: servidor didático**. Informe `api_url` e `api_token` na configuração do servidor. Configure o produto com o mesmo módulo, o servidor associado e `plan` nas opções do produto.

Execute o inventário de idiomas do painel após copiar. Aplique o mesmo cuidado com sintaxe, testes e logs descrito no [guia de testes](../../../docs/testing.md).

## Contexto recebido

| Dado | Origem no `ModuleContext` |
| --- | --- |
| URL e token | `$context->get('server')['config']`; `configuration` é fallback para chamadas diretas. |
| Plano | `$context->get('module_config')['plan']` |
| ID local | `$context->get('service_id')`, inteiro positivo |
| Nova senha | `$context->get('password')`, mínimo de 12 bytes no exemplo |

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

Toda operação de serviço exige `remote_id` não vazio e `external_reference` correspondente. Criação e troca de plano incluem `plan`; troca de senha inclui `password`. O `ping` envia payload vazio. Falhas retornam `ModuleResult::failure()` com mensagem localizável; sucesso de serviço devolve somente os identificadores confirmados.

## Comportamento HTTP

- HTTPS é obrigatório fora do endereço literal `127.0.0.1`. HTTP em loopback serve aos testes locais.
- TLS é verificado; redirecionamentos não são seguidos.
- Timeout de conexão: 5 segundos. Timeout total: 15 segundos.
- HTTP fora de 2xx, JSON inválido, `ok` diferente de `true` ou recurso divergente são falhas.
- Não há repetição automática de operações. Em timeout, consulte o estado remoto antes de tentar novamente.

## Testar e adaptar

A suíte sobe `tests/fixtures/provider.php` automaticamente, escolhe uma porta livre, cria um token aleatório e remove processo, estado e logs temporários no final. **Não instale essa fixture como endpoint público.**

Antes de integrar um provedor real, adapte endpoint, autenticação, payloads e validação das respostas. Defina idempotência, conciliação de operações incertas e armazenamento da identidade remota. A API temporária reutiliza a referência para demonstrar repetição de criação sem duplicação; esse comportamento precisa ser implementado pelo provedor real.
