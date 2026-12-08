# Hooks · Eventos e filtros

Cada arquivo retorna um `callable` que recebe `EventService`. O `HookLoader` registra os listeners no bootstrap; o evento os executa depois. Não execute a integração no momento do `require`.

## Instalação

Copie apenas os arquivos PHP desejados para a pasta `hooks/` da instalação, preservando nomes existentes. Eles são independentes dos módulos de exemplo. Os prefixos numéricos tornam a ordem de carregamento previsível; o argumento de prioridade pertence ao dispatcher do painel.

O carregamento é automático no próximo bootstrap. Para remover um exemplo, retire seu arquivo da pasta de hooks. Em processos persistentes, reinicie o worker conforme o procedimento da sua instalação.

## Exemplos

| Arquivo | Evento | Efeito |
| --- | --- | --- |
| `10-invoice-paid.php` | Classe `InvoicePaid` | Escreve o ID da fatura no canal `hooks`. |
| `20-email-variables.php` | Ação `EmailPreSend` | Para `InvoiceCreated`, acrescenta `example_mvo.reference`, como `FAT-42`. |
| `30-service-lifecycle.php` | Classe `ServiceChanged` | Registra ID e ação para `activated`, `suspended`, `resumed` e `terminated`. |

Os logs usam mensagens técnicas estáveis e não imprimem dados na interface. Nenhum exemplo envia emails ou altera o estado de uma fatura ou serviço.

Para usar a variável no editor próprio de modelos de email, depois de instalar o filtro:

```smarty
{$example_mvo.reference|escape}
```

O template precisa receber uma fatura válida em `data.invoice`. Sem fatura, com ID inválido ou em outro modelo, o filtro retorna um array vazio. O retorno acrescenta variáveis; ele não cancela o envio nem substitui o texto do email.

## Ao criar seu hook

Mantenha o listener curto. Enfileire integrações demoradas e deduplique seus efeitos com uma chave de negócio. Não dispare novamente a mesma operação que gerou o evento. Registre somente os identificadores necessários para diagnóstico e mantenha credenciais fora de logs.

Hooks globais são carregados independentemente do addon. Para distribuir um listener ligado ao estado de um addon, adapte-o para o `hooks.php` da pasta desse addon: o painel carrega esse arquivo somente quando o addon está registrado e ativo. Não instale as duas versões simultaneamente.

Os nomes de eventos, ações, chaves e status são contratos, portanto permanecem literais. Se você acrescentar mensagens de interface, use o sistema de idiomas do painel.
