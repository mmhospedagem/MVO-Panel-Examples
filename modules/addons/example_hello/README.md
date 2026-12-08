# Addon · Olá MVO

Um exemplo completo de `AddonModuleInterface` com `ProvidesCustomPages`.

| Arquivo | Responsabilidade |
| --- | --- |
| `module.php` | Declara ID, tipo e classe de entrada. |
| `HelloAddon.php` | Metadados, configuração, ciclo de instalação e renderização. |
| `templates/site/hello.tpl` | Herda o layout público e escapa os dados exibidos. |

## Instalação e uso

Copie esta pasta para `modules/addons/example_hello/` na instalação do painel. Ative em `/admin/modules?type=addon`, salve **Mensagem pública** e visite `/exemplo-ola-mvo`. Veja os comandos de cópia no [README principal](../../../README.md#comece-pelo-addon).

`renderAdmin()` mostra a mensagem na área administrativa. `renderClient()` retorna título, HTML escapado e `requirelogin => true`. `customPages()` declara a página pública GET, e `handleCustomPage()` devolve seus dados. Uma página desconhecida gera `NotFoundException`.

## Textos e conteúdo

Rótulos, título, ajuda e mensagem padrão passam por `ui_text()`. Depois da cópia, execute `php bin/localization-catalogue.php` e `php bin/localization-catalogue.php --check` na raiz do painel. Personalize em `/admin/settings/localization`.

O campo `message` contém conteúdo cadastrado pela empresa: ele não passa pela tradução automática nem pelo catálogo. Os métodos de renderização usam `e()`, e o template usa `|escape`.

## Adaptação e remoção

Ao renomear, atualize a pasta, o manifesto, os metadados, o namespace/classe e o caminho do template. Escolha uma rota livre. Se uma nova página precisar de autenticação, declare a área e os requisitos adequados e mantenha a autorização no servidor.

Desative pelo painel antes de remover a pasta. A página pública deve responder 404 quando o addon estiver inativo. A desativação preserva sua configuração; não confunda isso com uma política de exclusão dos dados de uma extensão própria. Os métodos de ciclo deste exemplo não criam nem removem tabelas.
