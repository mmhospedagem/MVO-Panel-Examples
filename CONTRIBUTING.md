# Contribuir com os exemplos

Abra uma issue para relatar um comportamento reproduzível ou propor um novo exemplo. Em um pull request, explique o objetivo, os arquivos afetados e os comandos de validação executados.

- Preserve os contratos de extensão e as assinaturas públicas do MVO Panel.
- Prefira exemplos pequenos, com uma responsabilidade clara e documentação em português.
- Use `declare(strict_types=1)`, namespace próprio e dados fictícios.
- Mantenha textos de interface no sistema de idiomas e escape HTML na saída.
- Execute o lint e, com uma instalação local, a suíte descrita em [docs/testing.md](docs/testing.md).
- Inclua testes de comportamento quando houver nova lógica ou novos efeitos.
- Para mudanças no MCP, execute `npm ci`, `npm run lint` e `npm test`. Depois de alterar guias ou exemplos, execute `npm run docs:build` e `npm run docs:check`, versionando os dois arquivos `llms`.
- Envie somente arquivos dos exemplos. Não envie instalação, dependências do painel, credenciais ou dados de clientes.

A licença MIT aplica-se às contribuições aceitas neste repositório. Respeite os termos do painel e de qualquer dependência usada em sua extensão. Para relatar vulnerabilidades, use um canal privado de suporte da MVO; não exponha informações sensíveis em issues públicas.
