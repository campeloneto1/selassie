# Roadmap do MVP

> Status: **definido**. O desenvolvimento segue as etapas **na ordem**, **uma de cada vez**. Uma etapa só começa quando a anterior estiver pronta (ver "Critério de pronto").

Nome do produto: **PDV (provisório)**. O nome vem sempre da configuração (`APP_NAME` no backend e uma constante no frontend), nunca fixo nas telas ou no código.

## Critério de pronto (vale para todas as etapas)

- Testes escritos e passando (unitários, de integração e E2E, conforme o caso — ver [tecnologias.md](tecnologias.md)).
- CI verde no GitHub Actions.
- Seguindo a documentação obrigatória (requisitos, arquitetura, design, segurança, glossário).
- **Validado pelo primeiro cliente** no uso real. Antes da publicação, a validação é feita no ambiente local (no computador do desenvolvedor ou pelo celular na mesma rede Wi-Fi).

## Etapa 0 — Fundação

Base técnica. Ainda não é útil para o usuário final.

- Monorepo (`backend/`, `frontend/`, `docs/`) com Laravel e Next.js configurados.
- Ambiente local (Laravel Sail e `next dev`).
- CI no GitHub Actions (lint, análise estática, testes). **Sem deploy.**
- Multi-tenancy: `Tenant`, trait `BelongsToTenant`, `TenantScope`, testes de isolamento.
- Autenticação: login, logout e recuperação de senha (Fortify + Sanctum SPA).
- Perfis padrão (`owner`, `manager`, `sales`, `finance`) e permissões (`spatie/laravel-permission`).
- Registro de auditoria (`audit_logs`, trait `Auditable`) — apenas a gravação; a tela vem na etapa 7.
- Comando `tenant:create`, contrato da API (Scribe, tipos gerados, formato de erros) e `DemoSeeder`.
- Estrutura do frontend: layout, navegação inferior no celular, tema, componentes compartilhados base (ver [design.md](design.md)) e PWA.

## Etapa 1 — Cadastros base

O primeiro cliente começa a montar a carteira.

- Representadas, com comissão geral.
- Praças.
- Clientes: dados da empresa, endereço estruturado, preenchimento automático por CNPJ e CEP, contatos, vendedor responsável, CNPJ único por conta.

## Etapa 2 — Produtos

- Tipo de produto "Pneu" pré-configurado (seeder).
- Cadastro de produtos com formulário dinâmico gerado pelo tipo e validação dos atributos.
- Busca por atributos filtráveis (medida do pneu).
- Duplicar produto.
- Upload e processamento das fotos (`ProcessProductPhoto`).

## Etapa 3 — Pedidos e comissão

O coração do sistema.

- Condições de pagamento por representada.
- Pedido com itens, descontos (item e total, com rateio) e condições comerciais.
- Retrato da venda (preço, comissão, dados do produto e do cliente).
- Salvamento automático do rascunho no aparelho.
- Regras de comissão (estado, cidade, tipo de produto, produto), resolução automática e cálculo sobre o valor líquido.
- Ciclo de vida: rascunho → fechado → enviado → parcialmente faturado → faturado; reabrir; cancelar; cancelar saldo.
- PDFs do pedido (fábrica e cliente), compartilhamento, e-mail de confirmação ao cliente e "Enviar à fábrica".
- Registro de faturamento (notas, faturamento parcial) e comissão prevista e sobre o faturado.

## Etapa 4 — Visitas e comissão recebida

- Registro de visitas (resultado, motivo de não compra, observações, próximo contato).
- "Registrar como visita" ao fechar pedido.
- "Contatos para hoje e atrasados" na tela inicial e histórico de visitas na ficha do cliente.
- Registro de recebimento de comissão, vínculo com as notas e conferência (esperado × recebido).

## Etapa 5 — Catálogo

- Catálogo interno em modo apresentação, com filtros, detalhe com fotos, mostrar/ocultar preço e **"adicionar ao pedido"**.
- Link público para o WhatsApp: token, preço opcional, revogação, contato do vendedor, pré-visualização (Open Graph), `noindex`, URLs assinadas das fotos.

## Etapa 6 — Relatórios

- Painel do período (total, pedidos, ticket médio, comparação com o período anterior).
- Produtos mais vendidos, clientes que mais compram, clientes inativos e comissão.
- Comissão a receber, recebida e divergências.
- Filtros comuns, gráficos e exportação para Excel/CSV.
- Escopo por perfil.

## Etapa 7 — Equipe e segurança complementar

Necessária quando entrar o primeiro usuário além do dono.

- Cadastro de usuários e atribuição de perfis.
- Transferência de carteira e desativação de usuário com transferência ou revogação dos links.
- MFA opcional, tela de dispositivos conectados e encerramento de sessões.
- Tela de auditoria.
- Exportação dos dados da conta (LGPD).

## Marco — Publicação

Colocar o sistema em produção. Pode acontecer depois de qualquer etapa útil (recomendado: a partir da etapa 3).

Pré-requisitos:
- **Nome do produto e domínio** definidos.
- Servidor criado no Forge (Laravel VPS) e projeto na Vercel, conforme as checklists de [infraestrutura.md](infraestrutura.md).
- Backups externos e monitoramento configurados.
- Deploy automático após o CI.
- Termos de Uso e Política de Privacidade (obrigatórios antes de abrir para outras contas; ver [seguranca.md](seguranca.md)).

## Depois do MVP

Itens listados em "Fora do escopo do MVP" e "Relatórios previstos para depois do MVP" em [requisitos.md](requisitos.md).
