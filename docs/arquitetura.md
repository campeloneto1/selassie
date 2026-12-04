# Arquitetura

> Status: **em definição**.

## Definido

### Stack
- Backend em **Laravel**.
- Frontend em **Next.js**.
- Banco de dados **MySQL**.

### Multi-tenancy
- **SaaS multi-tenant com banco único:** um único banco MySQL compartilhado por todas as contas (tenants). As tabelas com dados de uma conta têm a coluna `tenant_id`.
- **Isolamento automático:** o Laravel aplica um escopo global (global scope) que filtra toda consulta pelo `tenant_id` da conta autenticada e preenche o `tenant_id` automaticamente ao criar registros. Nenhuma consulta a dados de uma conta pode depender de filtro manual.
- **A conta (tenant) é o representante ou escritório de representação.**
- **Conta atual (`TenantContext`):** serviço com escopo por requisição/job que guarda a conta atual. Em requisições, é definido pelo middleware `SetCurrentTenant` (alias `tenant`, após a autenticação) a partir do usuário logado. Em jobs, comandos e seeders, a conta é definida explicitamente com `app(TenantContext::class)->run($tenant, fn () => ...)`.
- **Falha quando a conta não está definida (fail-closed):** consultar ou gravar dados de conta sem conta atual lança `TenantNotResolvedException`. Nunca se retorna dado vazio nem dado de todas as contas.
- **Proteções de gravação:** o trait `BelongsToTenant` preenche o `tenant_id` na criação, recusa criar registro para outra conta e recusa mudar o `tenant_id` de um registro existente.
- **Remover o filtro de conta** só é permitido de forma explícita (`withoutGlobalScope(TenantScope::class)`), em casos justificados e revisados.
- **Exceção — `User`:** usuários pertencem a uma conta (`users.tenant_id`), mas **não** usam o filtro automático, porque o login busca o usuário pelo e-mail (único em todo o sistema) antes de a conta ser conhecida. Listagens de usuários partem sempre da conta (`$tenant->users()`), com testes que garantem o isolamento.

### Domínio
- **Representadas são modeladas como lista desde o início**, mesmo que o primeiro cliente tenha apenas uma.
- Uma conta tem vários usuários. O pedido referencia o usuário que o criou.
- **Retrato do momento da venda:** o item do pedido guarda o preço unitário, o percentual de comissão e também o **nome e os atributos do produto** aplicados na venda. O pedido guarda a **cidade, a UF e a praça do cliente** no momento da venda. O pedido não recalcula esses valores a partir do cadastro atual, para que relatórios e comissões do passado não mudem quando produtos ou clientes forem alterados ou excluídos.
- **Relatórios:**
  - No início, consultam o MySQL diretamente, com **índices** nas colunas de filtro (data, status, cliente, vendedor, representada, praça).
  - Quando o volume crescer, passam a usar **tabelas de resumo** atualizadas por Jobs na fila.
  - Lógica de relatórios em Services próprios (`ReportService`), aplicando o escopo do perfil (vendas só vê os próprios dados).
- **Descontos e valores do item:** `gross_amount = quantity × unit_price`; `net_amount = gross_amount − discount_amount − order_discount_amount`. O desconto do pedido é rateado entre os itens proporcionalmente ao valor após o desconto do item; a diferença de arredondamento vai para o item de maior valor. A **comissão é calculada sobre `net_amount`**. Todo cálculo fica no `OrderService`, com testes unitários.
- **Faturamento:** `order_invoices` e `order_invoice_items` registram as notas e as quantidades faturadas por item. O status (`partially_invoiced` / `invoiced`) é derivado das quantidades faturadas e canceladas. A comissão sobre o faturado é calculada a partir dos itens faturados, usando o `commission_rate` do item.
- **Documentos e e-mails:** PDFs gerados no backend (`OrderDocumentService`, dompdf), sob demanda, a partir dos dados do pedido (retrato). E-mails (`OrderConfirmationMail`, `OrderToManufacturerMail`) são enviados por **Jobs na fila**, com o PDF anexado.
- **Resolução da comissão:** ao adicionar um item, o backend procura a regra mais específica da representada na ordem **produto > tipo de produto > cidade > estado > geral**, usando a cidade e a UF do cliente, e grava o percentual encontrado no item.
- **Sistema multissegmento:** nenhuma estrutura do domínio pode ser específica de pneus. Pneu é um tipo de produto pré-configurado, não uma estrutura fixa.
- **Tipos de produto com atributos configuráveis:**
  - `ProductType` define os atributos (`ProductTypeAttribute`) dos produtos daquele tipo: tipo de dado, obrigatoriedade, uso como filtro, exibição no catálogo público e ordem.
  - Os valores dos atributos ficam numa **coluna JSON** em `Product` (`attribute_values`), sempre **validada no backend** pela definição do tipo. JSON livre, sem validação pelo tipo, não é permitido.
  - Quando um atributo filtrável precisar de desempenho, cria-se uma coluna gerada (generated column) com índice no MySQL a partir do JSON.
  - **Não usar o modelo EAV** (tabela atributo-valor): é flexível, mas deixa as consultas complexas e lentas.
  - Os tipos do sistema (como "Pneu") são globais, com `tenant_id` nulo, e servem a todas as contas. O modelo permite, no futuro, tipos próprios de cada conta (com `tenant_id`).
  - O formulário de cadastro e os filtros do catálogo são gerados a partir da definição do tipo.
- O modelo de domínio está em [uml.md](uml.md).

### Comunicação e renderização
- **API REST em JSON**, versionada (`/api/v1/...`), consumida pelo Next.js.
- **Autenticação com Laravel Sanctum em modo SPA (cookie de sessão)**. Frontend e API ficam sob o mesmo domínio principal (por exemplo, `app.dominio` e `api.dominio`).
- **Área logada:** renderização no cliente (CSR) com TanStack Query.
- **Catálogo público:** renderizado no servidor (SSR) na Vercel, para abrir rápido no celular do cliente e gerar a pré-visualização do link no WhatsApp (Open Graph). As funções da Vercel rodam na região mais próxima do servidor da API.
- **Hospedagem separada:** frontend na **Vercel** (`app.dominio`) e API no **Forge/Laravel VPS** (`api.dominio`), sob o mesmo domínio principal, exigência do Sanctum em modo SPA. A API libera `app.dominio` no CORS e nos domínios "stateful" do Sanctum.
- **Imagens:** o frontend usa as versões reduzidas geradas pelo Laravel, sem a otimização de imagens da Vercel.
- **Fluxo de upload de fotos:**
  1. O usuário envia a foto; o backend valida tipo real, tamanho e quantidade e guarda o **original temporariamente** no storage.
  2. Um **Job na fila** (`ProcessProductPhoto`) converte para WebP, gera as versões miniatura, média e grande e **remove os metadados EXIF**.
  3. Ao concluir, a foto fica disponível e o **original é apagado**. Até lá, a interface mostra a foto como "processando".
  4. Suporte a HEIC depende da extensão de imagem do servidor (Imagick com libheif), a configurar no provisionamento.
- **Filas no Redis** para trabalhos pesados, como o processamento das fotos. Redis também é usado para cache.

### Contrato da API
- **Documentação automática** com **Scribe** (formato OpenAPI), gerada a partir dos FormRequests e Resources.
- **Tipos TypeScript do frontend gerados a partir do OpenAPI** (`openapi-typescript`). O CI falha se os tipos estiverem desatualizados.
- **Formato de erros:**
  - validação: padrão do Laravel (`422`, com `message` e `errors` por campo);
  - regras de negócio: `message` e um `code` estável (ex.: `ORDER_ALREADY_CLOSED`), usado pelo frontend para decidir o que exibir.
- **Mensagens exibidas ao usuário em português** (`laravel-lang`, pt_BR).
- **Paginação** no padrão dos Resources do Laravel (`data`, `links`, `meta`).

### Datas, moeda e números
- Data e hora gravadas em **UTC**. Exibição no **fuso da conta** (`tenants.timezone`, padrão `America/Sao_Paulo`).
- Campos que são só data (previsão de entrega, emissão da NF) usam o tipo `date`.
- **Valores monetários e percentuais trafegam na API como texto** (ex.: `"1234.50"`), nunca como número de ponto flutuante.
- Formatação de moeda (R$), números e datas em **pt-BR**, centralizada em `lib/` no frontend.

### Comissão recebida
- `CommissionPayment` registra cada pagamento da fábrica; `CommissionPaymentItem` liga o pagamento às notas (`OrderInvoice`) com o valor esperado e o recebido.
- O status de comissão de cada nota (pendente, paga, paga parcialmente, divergência) é derivado dos itens de pagamento. Lógica no `CommissionPaymentService`.

### Criação de contas
- Sem cadastro self-service no MVP. Contas são criadas pelo comando **`php artisan tenant:create`**, que pede o nome da conta e o nome e e-mail do dono e envia ao dono um e-mail para definir a senha. Nenhuma senha é gerada ou exibida no terminal.

### Conectividade
- MVP **apenas online**. O frontend salva o rascunho do pedido localmente (por exemplo, em `localStorage` ou IndexedDB) para não perdê-lo em caso de queda de conexão.
- Modo offline completo com sincronização fica fora do MVP.

## Princípios gerais de código

- **Alta coesão e baixo acoplamento:** cada classe ou componente tem uma responsabilidade clara e depende o mínimo possível de outros.
- **Clean code:** nomes claros, funções pequenas, sem duplicação, sem código morto.
- **Seguir a estrutura de pastas definida** neste documento, que segue os padrões do Laravel e do Next.js.
- **Código 100% em inglês** (tabelas, colunas, atributos, funções, classes, arquivos, pastas e rotas). Apenas os textos exibidos no site são em português. Nomes oficiais no [glossário](glossario.md).
- **Nenhuma funcionalidade é considerada pronta sem testes** (ver [tecnologias.md](tecnologias.md)).

## Padrões do backend (Laravel)

### Fluxo de uma requisição

```
Rota → Controller → FormRequest (valida) → Policy (autoriza)
     → Service (regra de negócio) → Model
     → Resource (formata a resposta)
```

| Camada | Responsabilidade |
|---|---|
| **Controller** | Magro: só orquestra. Recebe a requisição, chama o Service e devolve o Resource. Nenhuma regra de negócio. |
| **FormRequest** | Valida a entrada (inclusive os atributos JSON do produto conforme o tipo). |
| **Policy** | Decide se o usuário pode executar a ação. |
| **Service** | Concentra a regra de negócio (por exemplo, `CommissionService`, `OrderService`). |
| **Model** | Eloquent: relacionamentos, casts e scopes. Sem regra de negócio complexa. |
| **Resource** | Controla exatamente quais campos saem na resposta. API interna e catálogo público têm Resources diferentes. |
| **Observer** | Apenas quando necessário, para efeitos colaterais simples (por exemplo, auditoria). **Regra de negócio importante não fica em Observer.** |
| **Job** | Apenas quando necessário, para trabalho pesado ou demorado (por exemplo, processar fotos). Executado na fila. |

### Componentes complementares

| Item | Uso |
|---|---|
| **Enums** | Status do pedido, tipo de dado do atributo, tipo de regra de comissão. Sem strings soltas no código. |
| **Rules** | Regras de validação próprias (CNPJ, atributos do produto conforme o tipo). |
| **Middleware** | Identificação da conta (tenant) do usuário autenticado. |
| **Scopes e Concerns** | `TenantScope` e trait `BelongsToTenant`, que aplicam o isolamento por conta automaticamente. |
| **Events e Listeners** | Efeitos desacoplados de uma ação (por exemplo, pedido fechado → futuro envio à fábrica). |
| **DTOs** | Objetos simples para passar dados do Controller ao Service, em vez de arrays soltos. |
| **Exceptions** | Exceções de domínio (por exemplo, `OrderAlreadyClosedException`). |
| **Factories e Seeders** | Dados de teste e seeder do tipo de produto "Pneu" pré-configurado. |

**Não usar o padrão Repository** sobre o Eloquent: ele duplica o que o Eloquent já faz e adiciona uma camada sem benefício real. A coesão fica nos Services.

### Estrutura de pastas

```
app/
├── DTOs/
├── Enums/
├── Events/
├── Exceptions/
├── Http/
│   ├── Controllers/Api/V1/
│   ├── Middleware/
│   ├── Requests/
│   └── Resources/
├── Jobs/
├── Listeners/
├── Models/
│   ├── Concerns/    (BelongsToTenant)
│   └── Scopes/      (TenantScope)
├── Observers/
├── Policies/
├── Rules/
└── Services/
database/
├── factories/
├── migrations/
└── seeders/
tests/
├── Unit/
└── Feature/
```

## Padrões do frontend (Next.js)

### Camadas de componentes

| Camada | Pasta | Conteúdo |
|---|---|---|
| Base | `components/ui/` | Componentes do shadcn/ui. Ajustados apenas pelo tema. |
| Compartilhada | `components/shared/` | Componentes do sistema, montados a partir da camada base e reutilizados em todo o app. |
| Domínio | `features/<domínio>/components/` | Componentes específicos de um domínio, montados com os compartilhados. |

**Regras de reutilização:**
- Antes de criar um componente, verificar se já existe um em `components/shared/`.
- Se um padrão aparece em **dois lugares**, ele vira um componente compartilhado.
- Existe **um único componente para cada padrão de interface** (um modal, uma confirmação, uma lista responsiva etc.). A lista base está em [design.md](design.md).

### Princípios de código
- **Componentes não chamam a API diretamente.** Usam hooks do domínio (TanStack Query), que usam a camada `api` do domínio.
- **Lógica separada da apresentação:** componentes visuais recebem dados por props; a lógica fica nos hooks.
- **Sem estilos soltos:** cores, espaçamentos e fontes vêm do tema (tokens do Tailwind/shadcn).
- **Formatação centralizada** em `lib/`: moeda, CNPJ, telefone e datas.
- **TypeScript estrito**, sem `any`.
- A pasta `app/` contém apenas rotas e layouts, sem lógica de negócio.

### Estrutura de pastas

```
src/
├── app/                     → só rotas e layouts
│   ├── (app)/               → área logada
│   └── (public)/c/[token]/  → catálogo público
├── components/
│   ├── ui/                  → shadcn/ui
│   └── shared/              → componentes do sistema
├── features/
│   └── <domínio>/           → orders, products, customers, catalog, commissions, reports...
│       ├── components/
│       ├── hooks/
│       ├── api/
│       ├── schemas/         → Zod
│       └── types/
├── lib/                     → cliente HTTP, formatadores, utilitários
└── hooks/                   → hooks genéricos
```

## A definir

- Integrações externas: APIs de CEP e CNPJ (provedores a escolher) e envio de pedidos às fábricas (futuro).
- Diagrama de componentes e implantação (ver [uml.md](uml.md)).
