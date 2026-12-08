# Contratos e pontos de extensão

## Manifesto e descoberta

Um módulo fica em `modules/<categoria>/<id>/`. O arquivo `module.php` retorna `id`, `type` e `entry`. Os tipos usados aqui são `addon` e `server`; as pastas são `addons` e `servers`.

A classe implementa o contrato do painel e fornece `metadata()`, `settings()`, `install()`, `uninstall()` e `upgrade()`. Mantenha os IDs do manifesto, da pasta e dos metadados iguais. Neste formato, o arquivo da classe tem o mesmo nome da classe de entrada.

## Dados de entrada e saída

`ModuleContext` separa `configuration` dos atributos disponíveis por `get()`. Campos de servidor, produto e serviço têm origens diferentes; confira o [exemplo de servidor](../modules/servers/example_server/README.md).

`ModuleResult` possui `successful`, `message` e `data`. Use as fábricas `success()` e `failure()`. Valide a resposta externa antes de declarar sucesso; o status HTTP sozinho não confirma que o recurso correto foi modificado.

## Páginas e permissões

O addon implementa `ProvidesCustomPages`, declara a rota em `customPages()` e prepara seus dados em `handleCustomPage()`. A página de boas-vindas é pública de propósito. A área genérica do cliente exige login. Em novas páginas, aplique autenticação, autorização, validação de entrada e proteção CSRF quando houver escrita.

## Localização

Use `ui_text('Texto de origem')` para textos da interface. Para variáveis, use marcadores, como `ui_text('A API recusou a operação (HTTP :status).', ['status' => $http])`. O escape ocorre ao apresentar HTML.

O template usa dados já preparados e `|escape`; textos literais em novos templates devem passar pelo pré-filtro do painel ou por `|ui_text`/`{trans}`. JavaScript novo deve consumir `globalThis.MvoI18n?.text()` e escapar fragmentos HTML.

Depois de instalar ou modificar os exemplos, execute o gerador oficial de catálogo no painel. `resources/lang/ui-source.json` deste repositório contém somente o inventário dos exemplos: não substitua o catálogo inteiro da instalação por esse arquivo. O gerador descobre os PHP copiados para `modules/`.

IDs, nomes de eventos, status persistidos, rotas, cabeçalhos e valores de protocolo não são traduzidos. Conteúdo criado pela empresa mantém seu editor próprio. A mensagem configurável do addon exemplifica essa distinção.

## Distribuição

Distribua somente os arquivos da sua extensão, sua documentação e as dependências necessárias. Não inclua `.env`, banco, uploads, sessões, caches, logs, cópias da instalação ou o código proprietário do painel. Este repositório nasce com histórico próprio e não depende do histórico do produto.
