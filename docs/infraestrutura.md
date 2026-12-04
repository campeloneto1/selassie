# Infraestrutura

> Status: **definido**, exceto os itens em "A definir".

## Visão geral

| Parte | Hospedagem |
|---|---|
| Backend (Laravel), MySQL, Redis, filas e scheduler | **Laravel Forge + Laravel VPS** |
| Frontend (Next.js), incluindo o catálogo público | **Vercel (plano Pro)** |
| Código | **GitHub, monorepo** |

```
Usuário (celular)
   │
   ├── app.dominio ──→ Vercel (Next.js)
   │                     │
   └── api.dominio ──→ Laravel VPS (Forge)
                         ├── Nginx + PHP-FPM (Laravel)
                         ├── MySQL
                         ├── Redis (filas e cache)
                         ├── Horizon (worker das filas)
                         └── Scheduler
```

## Ambientes

| Ambiente | Onde |
|---|---|
| **Local** | Máquina do desenvolvedor: backend com Docker (Laravel Sail), frontend com `next dev` |
| **Produção** | Laravel VPS (backend) + Vercel (frontend) |

- **Por enquanto, só existe o ambiente local.** A produção será configurada no marco **"Publicação"** do [roadmap](roadmap.md), quando houver nome, domínio e uma etapa útil pronta.
- **Não há ambiente de homologação por enquanto.** Após a publicação, o fluxo é local → produção.
- Por isso o **CI é a principal proteção**: nada vai para a `main` sem lint e todos os testes passarem.

## Backend: Laravel Forge + Laravel VPS

### Servidor
- **Servidor único de produção** criado pelo Forge (Laravel VPS), na **região mais próxima do Nordeste** disponível.
- Tamanho de referência: **2 vCPUs e 2 a 4 GB de RAM** (sem o build do Next, que fica na Vercel). Ajustar conforme o uso.
- **Crescimento:** o primeiro passo é separar o MySQL em servidor próprio; depois, mais servidores de aplicação.

### O que o Forge faz automaticamente
- Provisiona o servidor: Nginx, PHP, MySQL, Redis, firewall e portas.
- Atualizações de segurança do sistema operacional.
- SSL com Let's Encrypt e renovação.
- Deploy sem downtime e integração com o GitHub.
- Monitoramento básico do servidor (CPU, memória, disco).

### Checklist de configuração no Forge
- [ ] **Site** `api.dominio` apontando para a pasta `backend/` do monorepo.
- [ ] **`.env`** de produção (nunca versionado no Git).
- [ ] **Imagick com suporte a HEIC (libheif):** extensão PHP necessária para processar fotos de iPhone. O Forge não instala por padrão.
- [ ] **Scheduler:** cron do `schedule:run`.
- [ ] **Worker:** daemon do **Horizon** (filas no Redis).
- [ ] **Script de deploy:** instalar dependências, rodar migrations, limpar e recriar caches, reiniciar o Horizon.
- [ ] **Deploy sem downtime** com a pasta `storage` persistente e compartilhada entre versões.
- [ ] **Deploy somente após o CI passar** no GitHub Actions.
- [ ] **SSL** do site.
- [ ] **CORS e Sanctum:** liberar `app.dominio` no CORS e nos domínios "stateful" do Sanctum; configurar o domínio do cookie de sessão para o domínio principal.

### Armazenamento de arquivos (fotos dos produtos)
- As fotos ficam no **storage do próprio Laravel**, no disco do VPS.
- Todo acesso a arquivos é feito pela camada de arquivos do Laravel (`Storage`), nunca por caminhos diretos. Assim, migrar para um armazenamento compatível com S3 no futuro é uma troca de configuração.
- As fotos ficam **separadas por conta** (pasta por `tenant_id`).
- As fotos **não ficam na pasta pública**. São entregues por URLs assinadas e temporárias (ver [seguranca.md](seguranca.md)).
- O Laravel gera as **versões reduzidas** das fotos (em Jobs na fila). O frontend usa essas versões diretamente.

## Frontend: Vercel

- **Plano Pro**, por ser uso comercial (confirmar nos termos atuais da Vercel).
- Projeto da Vercel conectado ao GitHub, com **diretório raiz `frontend/`** do monorepo.
- **Deploy em produção somente após o CI passar.**
- **Variáveis de ambiente** configuradas no painel da Vercel (por exemplo, URL da API).
- **Domínio** `app.dominio` configurado na Vercel.
- **Região das funções** (SSR do catálogo público) configurada **perto do servidor da API**.
- **Deploys de preview desativados**, ou apenas visuais sem acesso à API de produção, enquanto não houver homologação.
- **Não usar a otimização de imagens da Vercel:** as fotos já chegam reduzidas pelo Laravel.

## Domínio e SSL

- Estrutura: `app.dominio` (Vercel) e `api.dominio` (Forge), sob o **mesmo domínio principal**.
- **Domínio próprio é pré-requisito da produção:** a autenticação com Sanctum por cookie não funciona com o endereço padrão `*.vercel.app`.
- SSL automático nos dois lados (Let's Encrypt no Forge, certificado gerenciado na Vercel).

## Repositório e CI/CD

- **Monorepo no GitHub:**
  ```
  /
  ├── backend/    → Laravel
  ├── frontend/   → Next.js
  ├── docs/       → documentação do projeto
  └── CLAUDE.md
  ```
- **Fluxo de branches:** branch da funcionalidade → pull request → `main` → deploy em produção.
- **GitHub Actions** em todo pull request e na `main`:
  - Backend: Pint, Larastan, testes Pest (unitários e de integração).
  - Frontend: ESLint, verificação de tipos (TypeScript), testes Vitest, build.
  - E2E: Playwright.
- **Nada vai para a `main` sem o CI passar.** Forge e Vercel só fazem deploy de commits aprovados no CI.
- **Migrations seguras:** como não há homologação, nenhuma migration pode quebrar a versão em execução. Nunca apagar ou renomear colunas em uso num único deploy; fazer a mudança em etapas (adicionar → migrar dados e código → remover em deploy posterior).

## Backups

- **Banco de dados e pasta `storage` (fotos) diariamente**, com o pacote `spatie/laravel-backup`, agendado no scheduler.
- Backups enviados para **fora do servidor**, num armazenamento de objetos compatível com S3. Esse armazenamento é usado **só para cópias de segurança**; as fotos em uso continuam no storage do Laravel.
- **Retenção:** 7 diários, 4 semanais e 6 mensais.
- **Snapshot semanal** do servidor, se oferecido pelo Laravel VPS.
- **Teste de restauração periódico.**

## Monitoramento

| O quê | Ferramenta |
|---|---|
| Erros da aplicação (backend e frontend) | Sentry |
| Disponibilidade (site fora do ar) | Monitor externo (UptimeRobot ou Better Stack) |
| Servidor (CPU, memória, disco) | Forge |
| Filas | Horizon |
| Logs | Logs do Laravel com rotação diária; logs da Vercel |

## E-mail transacional

Necessário para recuperação de senha e avisos do sistema. Serviço a escolher (por exemplo, Resend, Amazon SES ou Postmark).

## A definir

- Nome do produto e domínio (**pré-requisito para a produção**).
- Região do servidor no Laravel VPS.
- Ambiente de homologação (futuro).
- Provedor de e-mail transacional.
- Destino dos backups externos (provedor de armazenamento compatível com S3).
- Entrega das fotos com cache ou CDN, se necessário.
