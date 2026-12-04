# PDV (nome provisório)

Sistema SaaS para representantes comerciais. A documentação do projeto está em [`docs/`](docs/) e as regras de trabalho em [`CLAUDE.md`](CLAUDE.md).

## Estrutura

```
backend/   → API Laravel (Sail: MySQL, Redis, Mailpit)
frontend/  → Next.js (pnpm, shadcn/ui)
docs/      → documentação
```

## Pré-requisitos

- Docker com Docker Compose
- Node.js 24 LTS (`nvm install 24`)
- pnpm
- PHP 8.3+ e Composer (só para a instalação inicial; o backend roda dentro do Sail)

## Rodando localmente

### Backend

```bash
cd backend
cp .env.example .env          # apenas na primeira vez
composer install              # apenas na primeira vez
./vendor/bin/sail up -d
./vendor/bin/sail artisan key:generate   # apenas na primeira vez
./vendor/bin/sail artisan migrate
```

| Serviço | Endereço local |
|---|---|
| API | http://localhost:8100 |
| MySQL | localhost:3307 |
| Redis | localhost:6380 |
| Mailpit (e-mails de teste) | http://localhost:8026 |

As portas estão no `.env` (`APP_PORT`, `FORWARD_*`) e foram escolhidas para não conflitar com outros projetos.

### Frontend

```bash
cd frontend
pnpm install
pnpm dev
```

Acesse http://localhost:3100.
