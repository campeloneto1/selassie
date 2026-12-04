# Processo de desenvolvimento

> Status: **definido**.

## Autorização por plano de tarefa

A regra do projeto é que **nada é modificado sem autorização** (ver [CLAUDE.md](../CLAUDE.md)). Na programação, ela funciona assim:

1. Antes de cada tarefa, é apresentado um **plano** com:
   - o que será feito e por quê;
   - a lista de arquivos que serão **criados, alterados ou removidos**;
   - os testes que serão escritos;
   - os documentos que precisarão ser atualizados, se houver.
2. O usuário aprova (ou ajusta) o plano.
3. A aprovação autoriza **somente** as mudanças do plano.
4. Se durante a execução surgir a necessidade de algo fora do plano (outro arquivo, nova dependência, mudança de decisão documentada), a execução para e uma **nova autorização** é pedida.
5. Ao final, é apresentado um resumo do que foi feito, com o resultado dos testes.

## Git

### Commits
- Em **inglês**, no padrão **Conventional Commits**, com escopo:
  - `feat(orders): add order discount allocation`
  - `fix(customers): validate cnpj check digits`
  - `docs: update roadmap`
  - Tipos: `feat`, `fix`, `refactor`, `test`, `docs`, `chore`, `ci`, `perf`, `style`.
- Commits pequenos e com um propósito cada.

### Branches
- `main` é protegida: só recebe código por pull request, com CI verde.
- Nomes: `feat/<descricao>`, `fix/<descricao>`, `docs/<descricao>`, `chore/<descricao>` (em inglês, com hífens). Ex.: `feat/order-discounts`.

### Pull requests
- **Descrição em português**, usando o modelo:

```markdown
## O que muda
<resumo da mudança>

## Por quê
<motivo; link para o requisito ou etapa do roadmap>

## Como testar
<passos para validar localmente>

## Checklist
- [ ] Testes escritos e passando (unitários, integração, E2E conforme o caso)
- [ ] Segue a arquitetura, o design e a segurança documentados
- [ ] Documentação e glossário atualizados (se aplicável)
- [ ] Migrations seguras (não quebram a versão em produção)
- [ ] Nenhum segredo no código
- [ ] Textos do site em português; código em inglês
```

- **Merge com squash** na `main`.

## Dados de demonstração

- `DemoSeeder`, **somente para ambiente local**, com proteção que impede a execução em produção.
- Cria: uma conta demo, o usuário dono, uma representada (com condições de pagamento e regras de comissão), as praças Recife e Fortaleza, cerca de 50 clientes, cerca de 100 pneus, **6 meses de pedidos** em vários status, visitas, faturamentos e recebimentos de comissão.
- Usado para validar cada etapa com dados realistas, inclusive os relatórios.
- As factories usadas pelo `DemoSeeder` são as mesmas dos testes.

## Validação de cada etapa

Segue o critério de pronto do [roadmap](roadmap.md). Antes da publicação, a validação com o primeiro cliente é feita no ambiente local (computador do desenvolvedor ou celular na mesma rede Wi-Fi), usando os dados de demonstração e/ou dados reais cadastrados por ele.
