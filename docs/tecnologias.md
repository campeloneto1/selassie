# Tecnologias

> Status: **definido**, exceto os números exatos de versão.

## Política de versões

Usar a **última versão estável** de cada tecnologia no início do desenvolvimento e, quando existir, a versão **LTS** (suporte estendido). Os números exatos são confirmados e registrados aqui no dia em que o desenvolvimento começar.

## Versões adotadas

Registradas no início do desenvolvimento (dezembro de 2026):

| Tecnologia | Versão |
|---|---|
| PHP (runtime do Sail) | 8.5 |
| Laravel | 13.x (13.45 na criação) |
| MySQL | 8.4 LTS |
| Redis | 8.x |
| Node.js | 24 LTS |
| pnpm | 12.x |
| Next.js | 16.x (16.5 na criação) |
| React | 19.x |
| Tailwind CSS | 4.x |
| shadcn/ui | CLI 4.x, estilo `base-nova` |
| TypeScript | 5.x (modo estrito) |

## Visão geral

| Camada | Tecnologia |
|---|---|
| Backend | Laravel (PHP) |
| Frontend | Next.js (React) com TypeScript |
| Banco de dados | MySQL 8 ou superior (necessário pelo suporte a JSON e colunas geradas) |
| Filas e cache | Redis |
| Hospedagem do backend | Laravel Forge + Laravel VPS |
| Hospedagem do frontend | Vercel (plano Pro) |
| Repositório e CI | GitHub (monorepo) + GitHub Actions |

## Backend (Laravel)

| Item | Escolha | Motivo |
|---|---|---|
| API | REST em JSON, versionada (`/api/v1`) | Simples e bem suportada pelo Laravel e pelo Next.js |
| Autenticação | Laravel Sanctum em modo SPA (cookie) | Mais seguro que token salvo no navegador |
| Login, recuperação de senha e MFA | Laravel Fortify | Pacote oficial, funciona com Sanctum em modo SPA |
| Perfis e permissões | `spatie/laravel-permission` (com times) | RBAC por conta |
| Backups | `spatie/laravel-backup` | Banco e `storage` enviados para fora do servidor |
| Documentação da API | Scribe (OpenAPI) | Gerada a partir do código |
| Traduções | `laravel-lang` (pt_BR) | Mensagens de validação e erros em português |
| PDF | `barryvdh/laravel-dompdf` | Leve, sem navegador no servidor; suficiente para os PDFs do pedido |
| E-mail | Mailables do Laravel, enviados pela fila | Local: **Mailpit** (incluído no Sail) para visualizar os e-mails; produção: provedor transacional (a definir) |
| Respostas | API Resources | Controle explícito dos campos expostos |
| Validação | Form Requests + Rules próprias | Inclui a validação dos atributos do produto conforme o tipo |
| Multi-tenancy | Implementação própria (trait + global scope) | Com banco único é pouco código; evita dependência de pacote grande |
| Imagens | Intervention Image, processada em Jobs na fila | Redimensionamento das fotos em segundo plano |
| Filas e cache | Redis | Instalação simples pelo Forge |
| Valores monetários | Colunas `decimal` | Nunca `float` para dinheiro |
| Testes | Pest | Padrão atual do ecossistema Laravel |
| Formatação | Laravel Pint | |
| Análise estática | Larastan | |

## Frontend (Next.js)

| Item | Escolha | Motivo |
|---|---|---|
| Linguagem | TypeScript (modo estrito) | Pega erros antes de rodar; essencial com formulários dinâmicos |
| Roteamento | App Router | Padrão atual do Next.js |
| UI | Tailwind CSS + shadcn/ui | Visual limpo e consistente, componentes acessíveis, código no projeto |
| Tema | Tokens de design centralizados (variáveis CSS do Tailwind/shadcn) | Consistência visual; nenhuma cor ou estilo "na mão" |
| Formulários | React Hook Form + Zod | Bom suporte a formulários gerados a partir do tipo de produto |
| Dados da API | TanStack Query | Cache e estados de carregamento e erro prontos |
| Instalável no celular | PWA (manifesto) | Ícone na tela inicial e abertura em tela cheia |
| Gráficos | Componente de gráficos do shadcn/ui (Recharts) | Mesmo visual do restante do sistema |
| Tipos da API | `openapi-typescript` | Tipos gerados a partir do OpenAPI do backend |
| Testes | Vitest + Testing Library | |
| Qualidade | ESLint + Prettier | |

## Estratégia de testes

| Nível | Ferramenta | O que cobre |
|---|---|---|
| **Unitário** | Pest (backend), Vitest (frontend) | Services, regras isoladas, hooks e componentes. Ex.: resolução da comissão em todas as combinações de prioridade |
| **Integração** | Pest (testes de Feature, com banco) | Endpoints completos: validação, autorização, isolamento entre contas, escopo do link público |
| **E2E** | Playwright | Fluxos reais no navegador em tamanho de celular: criar pedido, catálogo, link público |

- **Nenhuma funcionalidade é considerada pronta sem testes.**
- Regras de negócio críticas (comissão, isolamento entre contas, catálogo público) exigem testes obrigatoriamente.
- Os testes rodam automaticamente no pipeline de deploy (definido em [infraestrutura.md](infraestrutura.md)).

## A definir

- Provedores das APIs de CEP e CNPJ.
