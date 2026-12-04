# CLAUDE.md — Projeto PDV (nome provisório)

## Regra principal: nada é modificado sem autorização

- **Nenhum arquivo do projeto pode ser criado, alterado, movido ou removido sem autorização explícita do usuário.** Isso vale para código, documentação, configuração e dependências.
- Antes de qualquer modificação, descreva o que pretende mudar e por quê, e aguarde aprovação.
- **Na programação, a autorização é por plano de tarefa:** o plano lista o que será feito e quais arquivos serão criados, alterados ou removidos. A aprovação do plano autoriza **somente** essas mudanças. Qualquer mudança fora do plano exige nova autorização (ver [docs/processo.md](docs/processo.md)).
- Uma autorização vale apenas para a mudança aprovada. Ela não se estende a outras mudanças nem a sessões futuras.
- Na dúvida, pergunte.

## Fase atual do projeto

**Desenvolvimento — Etapa 0 (Fundação).** A documentação está definida. O código é escrito seguindo o [roadmap](docs/roadmap.md), uma etapa por vez, com autorização por plano de tarefa (ver [docs/processo.md](docs/processo.md)).

A ordem acordada é:
1. Discutir a ideia do produto.
2. Documentar requisitos, arquitetura, design, UML, tecnologias, infraestrutura e segurança.
3. Só depois disso começar a programar, seguindo o [roadmap](docs/roadmap.md).

## Roadmap

- O desenvolvimento segue as etapas de [docs/roadmap.md](docs/roadmap.md) **na ordem, uma de cada vez**. Uma etapa só começa quando a anterior cumprir o critério de pronto.
- **O nome do produto é provisório ("PDV")** e vem sempre da configuração (`APP_NAME` no backend e uma constante no frontend). Nunca escrever o nome fixo em telas ou no código.

## Visão geral do produto

Sistema SaaS para **representantes comerciais** que visitam clientes (empresas) para realizar vendas. É **multissegmento**: o primeiro segmento atendido é o de **pneus**, mas o sistema não pode ficar preso a ele (ver [docs/arquitetura.md](docs/arquitetura.md)). O representante usa o sistema principalmente **pelo celular, em campo**, para registrar as vendas nas empresas dos clientes. Por isso o sistema precisa ser **responsivo, mobile-first e muito fácil de usar**.

## Documentação obrigatória

Os documentos abaixo definem as especificações do projeto. **Eles devem ser seguidos em todo trabalho feito neste repositório.** Se uma tarefa entrar em conflito com algum deles, pare e consulte o usuário antes de seguir. Os documentos só são atualizados com autorização.

| Categoria | Documento |
|---|---|
| Requisitos | [docs/requisitos.md](docs/requisitos.md) |
| Arquitetura | [docs/arquitetura.md](docs/arquitetura.md) |
| Design (UI/UX) | [docs/design.md](docs/design.md) |
| UML | [docs/uml.md](docs/uml.md) |
| Tecnologias | [docs/tecnologias.md](docs/tecnologias.md) |
| Infraestrutura | [docs/infraestrutura.md](docs/infraestrutura.md) |
| Segurança | [docs/seguranca.md](docs/seguranca.md) |
| Glossário (nomes no código) | [docs/glossario.md](docs/glossario.md) |
| Roadmap (etapas do MVP) | [docs/roadmap.md](docs/roadmap.md) |
| Processo de desenvolvimento | [docs/processo.md](docs/processo.md) |

## Padrões de código

Os padrões completos estão em [docs/arquitetura.md](docs/arquitetura.md) ("Padrões do backend" e "Padrões do frontend") e [docs/design.md](docs/design.md). Regras que nunca podem ser quebradas:

- **Seguir a estrutura de pastas definida** (padrão do Laravel e do Next.js, conforme a arquitetura).
- **Backend:** Controller magro → FormRequest → Policy → Service → Resource. Regra de negócio fica nos Services.
- **Frontend:** **reutilizar antes de criar.** Verificar `components/shared/` antes de criar qualquer componente; um único componente por padrão de interface.
- **Nenhuma funcionalidade é considerada pronta sem testes** (unitários, de integração e E2E, conforme o caso).
- Alta coesão, baixo acoplamento e clean code.
- **Nada vai para a `main` sem o CI passar** (não há ambiente de homologação).
- **Migrations seguras:** nenhuma migration pode quebrar a versão em produção. Nunca apagar ou renomear colunas em uso num único deploy (ver [docs/infraestrutura.md](docs/infraestrutura.md)).

## Stack definida

- **Backend:** Laravel
- **Frontend:** Next.js
- **Banco de dados:** MySQL
- **Hospedagem do backend:** Laravel Forge + Laravel VPS
- **Hospedagem do frontend:** Vercel
- **Repositório:** monorepo no GitHub (`backend/`, `frontend/`, `docs/`)

Detalhes em [docs/tecnologias.md](docs/tecnologias.md) e [docs/infraestrutura.md](docs/infraestrutura.md).

## Idioma

- **Código 100% em inglês:** tabelas, colunas, atributos, funções, classes, arquivos, pastas e rotas.
- **Textos exibidos no site em português:** telas, botões, mensagens e e-mails enviados aos usuários.
- **Documentação e comunicação com o usuário em português do Brasil**, citando os nomes técnicos em inglês.
- Os nomes oficiais estão no [glossário](docs/glossario.md). Um termo novo do domínio deve ser adicionado ao glossário antes de ser usado no código.
