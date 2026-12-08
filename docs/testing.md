# Executar e validar os exemplos

## Requisitos

Use uma instalação local de desenvolvimento/homologação, com banco acessível, PHP compatível, cURL e PHPUnit 11 disponível. No checkout de desenvolvimento do painel, o executável normalmente fica em `vendor/bin/phpunit`. Os testes precisam de `proc_open()` e permissão para abrir um servidor em loopback.

## Sintaxe

Na raiz deste repositório, em PowerShell:

```powershell
Get-ChildItem modules,hooks,tests -Recurse -Filter '*.php' | ForEach-Object {
    php -l $_.FullName
    if ($LASTEXITCODE -ne 0) { throw 'Falha no lint PHP' }
}
```

Em Linux/macOS:

```bash
find modules hooks tests -name '*.php' -print0 | xargs -0 -n 1 php -l
```

## Integração com os contratos reais

PowerShell:

```powershell
$env:MVO_PANEL_PATH = 'C:/xampp/htdocs/mvo-panel'
php "$env:MVO_PANEL_PATH/vendor/bin/phpunit" -c phpunit.xml --no-progress
```

Linux/macOS:

```bash
export MVO_PANEL_PATH=/caminho/da/instalacao/mvo-panel
php "$MVO_PANEL_PATH/vendor/bin/phpunit" -c phpunit.xml --no-progress
```

O bootstrap carrega a instalação apontada e suas configurações. **Não aponte para produção.** As classes dos exemplos são carregadas pela descoberta de manifestos com um caminho de módulos temporariamente configurado; não é necessário instalá-las para rodar essa suíte.

| Área | Comportamentos verificados |
| --- | --- |
| Addon | Descoberta, ciclo básico, página declarada, página desconhecida e HTML escapado. |
| Idiomas | Personalização em `pt_BR` aplicada ao texto padrão, preservando conteúdo cadastrado pela empresa. |
| Server | Conexão e ciclo completo por HTTP real, repetição de criação e preservação da identidade remota. |
| TPL do server | Descoberta de `renderClient`, compilação Smarty, escape de dados, campos opcionais, personalização em português e seleção de dados sem segredos. |
| SSO | Ação permitida ao cliente, chamada HTTP à API didática, destino HTTPS autorizado, uso único/expiração declarados e URL mascarada no histórico JSON. |
| Falhas | Entradas inválidas, autenticação, redirect, HTTP 503, JSON inválido, recusa e resposta de outro recurso. |
| Hooks | Carregamento, eventos tipados, filtro de email com array/objeto e ausência de dados. |

Cada teste abre uma transação de banco e faz rollback. O caminho dos logs é trocado por uma pasta temporária. A API de teste recebe token aleatório, usa uma porta livre e estado temporário, e seu processo é encerrado no final. HTTP 503 é provocado somente em um caso negativo da fixture; o teste exige que o módulo retorne falha.

## Verificação manual da instalação

Depois de copiar o addon, confirme no endereço real da sua instalação:

1. Ativo e configurado: GET `/exemplo-ola-mvo` retorna 200 e mostra a mensagem salva.
2. Mensagem com HTML: o conteúdo aparece como texto, sem executar tags.
3. Sem mensagem configurada: o texto padrão aparece.
4. Personalização em `/admin/settings/localization`: salve um texto diferente em português e confira a página. Restaure o valor de teste.
5. Inativo: a rota retorna 404. Reativado: a configuração continua disponível.
6. Logs da aplicação e do servidor web: nenhum erro novo relacionado aos exemplos.

Para o server, copie os três arquivos e abra um serviço ativo em `/client/services/<id>` com o cliente proprietário. Na aba Gerenciamento, confirme o bloco de resumo e os campos locais. Em um serviço suspenso, a página deve abrir sem o bloco; outro cliente não deve obter acesso ao serviço. Confira a personalização dos rótulos no editor de idiomas e restaure os valores de teste.

Para SSO, configure `panel_url` e a emissão de sessões da API do seu provedor em homologação. O botão envia POST com CSRF e deve redirecionar somente ao destino autorizado. Confirme que a ação é recusada sem CSRF, para serviço suspenso ou pertencente a outro cliente. O histórico JSON deve mostrar `[redacted]` no lugar da URL transitória. A API de teste da suíte não fornece uma sessão real de um painel comercial.

Use `curl` para conferir o HTTP, substituindo o endereço pelo configurado na sua instalação:

```bash
curl -sS -o /tmp/mvo-example.html -w '%{http_code}\n' http://mvo.test/exemplo-ola-mvo
```

Execute também, na raiz do painel:

```bash
php bin/localization-catalogue.php
php bin/localization-catalogue.php --check
```

## CI público e limites

O workflow `PHP syntax` executa lint em PHP 8.2, 8.3 e 8.4. O workflow `MCP and AI docs` executa a validação JavaScript, a atualização dos arquivos `llms` e os testes MCP em Node 22 e 24. Esses testes iniciam o servidor por stdio, fazem descoberta de ferramentas, leem recursos, chamam as ferramentas e validam o prompt. O PHP gerado pelo scaffold também passa por lint.

Na raiz do repositório, com Node 22+:

```bash
npm ci
npm run lint
npm run docs:check
npm test
```

Depois de alterar uma fonte dos documentos de IA, execute `npm run docs:build`, confira o diff e versione os arquivos gerados. A verificação de atualização é determinística e roda no CI.

Os workflows não executam a integração PHP com o painel, pois ele e seu ambiente não fazem parte deste repositório público. Não forneça credenciais de produção ao workflow.

Os testes não certificam uma API comercial, concorrência entre requisições ou a política de permissões de uma extensão futura. Ao adaptar, acrescente os cenários do seu provedor e teste a aplicação por HTTP.
