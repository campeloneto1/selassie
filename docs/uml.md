# UML

> Status: **definido** (casos de uso, sequências dos fluxos críticos e modelo ER). Diagramas em **Mermaid**, versionados junto com a documentação. Nomes técnicos em inglês conforme o [glossário](glossario.md).

## 1. Casos de uso

```mermaid
flowchart LR
    Owner([Dono])
    Manager([Gestor])
    Sales([Vendas])
    Finance([Financeiro])
    Client([Cliente final<br/>via link público])

    subgraph Sistema
        UC1[Gerenciar conta, usuários e perfis]
        UC2[Gerenciar representadas e regras de comissão]
        UC3[Gerenciar produtos e fotos]
        UC4[Gerenciar clientes da carteira]
        UC5[Transferir clientes entre vendedores]
        UC6[Apresentar catálogo e gerar link]
        UC7[Registrar e fechar pedidos]
        UC8[Consultar pedidos]
        UC9[Consultar relatórios e comissões]
        UC10[Auditar ações]
        UC11[Gerenciar sessões próprias]
        UC12[Encerrar sessões e desativar usuários]
        UC13[Ver catálogo público]
        UC14[Falar com o vendedor pelo WhatsApp]
    end

    Owner --> UC1 & UC2 & UC3 & UC5 & UC10 & UC12
    Manager --> UC1 & UC2 & UC3 & UC5 & UC10 & UC12
    Owner & Manager & Sales --> UC4 & UC6 & UC7
    Owner & Manager & Sales & Finance --> UC8 & UC9 & UC11
    Client --> UC13 & UC14
```

- Vendas atua sempre dentro do escopo da **própria carteira**; financeiro atua em **leitura**. Detalhes na matriz de permissões em [seguranca.md](seguranca.md).

## 2. Diagramas de sequência

### 2.1 Montar e fechar pedido (com resolução de comissão)

```mermaid
sequenceDiagram
    actor S as Vendedor
    participant F as Frontend (Vercel)
    participant API as API Laravel
    participant OS as OrderService
    participant CS as CommissionService
    participant DB as MySQL

    S->>F: Novo pedido para o cliente
    F->>API: POST /api/v1/orders
    API->>API: FormRequest valida + Policy (cliente na carteira?)
    API->>OS: create(customer, representedCompany)
    OS->>DB: grava order (draft) + retrato do cliente (city, state, territory)
    API-->>F: OrderResource

    S->>F: Adiciona produto e quantidade
    F->>API: POST /api/v1/orders/{id}/items
    API->>API: FormRequest + Policy (pedido é do usuário e está em draft?)
    API->>OS: addItem(order, product, quantity)
    OS->>CS: resolveRate(representedCompany, product, city, state)
    CS->>DB: busca regras: product > product_type > city > state
    alt nenhuma regra encontrada
        CS->>DB: usa default_commission_rate da representada
    end
    CS-->>OS: rate
    OS->>DB: grava order_item com retrato (unit_price, commission_rate, product_name, product_attribute_values)
    Note over OS: descontos do item e do pedido (rateio) recalculam net_amount<br/>e commission_amount = net_amount × commission_rate
    API-->>F: OrderResource (totais atualizados)

    S->>F: Fechar pedido
    F->>API: POST /api/v1/orders/{id}/close
    API->>OS: close(order)
    OS->>OS: valida status = draft e ao menos 1 item
    OS->>DB: recalcula totais, status = closed
    OS-)OS: dispara evento OrderClosed
    Note over API,DB: Observer (Auditable) registra a ação em audit_logs
    API-->>F: OrderResource
```

- **Preço e comissão são fixados quando o item entra no pedido** (valor mostrado ao cliente). Mudanças no cadastro enquanto o pedido está em rascunho não alteram itens já adicionados.

### 2.2 Estados do pedido

```mermaid
stateDiagram-v2
    [*] --> draft : criar
    draft --> closed : fechar
    closed --> draft : reabrir (antes do envio)
    closed --> sent : enviar à fábrica
    draft --> cancelled : cancelar
    closed --> cancelled : cancelar
    sent --> cancelled : cancelar
    sent --> partially_invoiced : registrar faturamento parcial
    sent --> invoiced : registrar faturamento total
    partially_invoiced --> partially_invoiced : novo faturamento parcial
    partially_invoiced --> invoiced : faturar restante ou cancelar saldo
    invoiced --> [*]
    cancelled --> [*]
```

- Edição só em `draft`. Pedidos `partially_invoiced` e `invoiced` não são cancelados (devolução fica fora do MVP).

### 2.3 Transferência de carteira

```mermaid
sequenceDiagram
    actor M as Gestor
    participant F as Frontend
    participant API as API Laravel
    participant PS as PortfolioService
    participant DB as MySQL

    M->>F: Transferir carteira de A para B
    F->>API: POST /api/v1/portfolios/transfer {from, to, customers?}
    API->>API: FormRequest (B ativo, mesma conta) + Policy (permissão de transferir)
    API->>PS: transfer(from, to, customers)
    PS->>DB: BEGIN
    PS->>DB: atualiza customers.salesperson_id
    Note over PS,DB: Pedidos antigos não mudam: continuam<br/>em nome de A, com a comissão de A
    PS->>DB: registra uma transferência por cliente em audit_logs
    PS->>DB: COMMIT
    API-->>F: resumo da transferência
```

### 2.4 Acesso ao catálogo público

```mermaid
sequenceDiagram
    actor C as Cliente final
    participant N as Next.js (SSR, Vercel)
    participant API as API Laravel
    participant DB as MySQL
    participant ST as Storage Laravel

    C->>N: abre app.dominio/c/{token} (vindo do WhatsApp)
    N->>API: GET /api/v1/public/catalogs/{token}
    API->>API: rate limit por IP
    API->>DB: busca shared_catalog pelo token (revoked_at nulo)
    alt token inválido ou revogado
        API-->>N: 404
        N-->>C: página "catálogo indisponível"
    else válido
        API->>DB: produtos ativos da representada do link (escopo: tenant + representada)
        API->>API: PublicProductResource (sem comissão; preço só se show_prices)
        API->>API: gera URLs assinadas e temporárias das fotos
        API-->>N: catálogo + contato do vendedor do link
        N-->>C: HTML com noindex + Open Graph
    end
    C->>API: GET foto (URL assinada)
    API->>API: valida assinatura e validade
    API->>ST: lê versão reduzida da foto
    API-->>C: imagem
```

## 3. Modelo ER (MySQL)

Convenções:
- Dinheiro em `decimal(12,2)`; percentuais em `decimal(5,2)`; quantidades em `decimal(12,3)`.
- `tenant_id` em todas as tabelas de dados da conta (exceção: `product_types` e `product_type_attributes` do sistema, com `tenant_id` nulo).
- `created_at` e `updated_at` em todas as tabelas (omitidos no diagrama).

```mermaid
erDiagram
    tenants ||--o{ users : has
    tenants ||--o{ represented_companies : has
    tenants ||--o{ territories : has
    tenants ||--o{ customers : has
    users ||--o{ customers : "salesperson of"
    territories ||--o{ customers : groups
    customers ||--o{ contacts : has
    represented_companies ||--o{ products : supplies
    product_types ||--o{ product_type_attributes : defines
    product_types ||--o{ products : classifies
    products ||--o{ product_photos : has
    represented_companies ||--o{ commission_rules : has
    represented_companies ||--o{ shared_catalogs : "shown in"
    users ||--o{ shared_catalogs : created
    customers ||--o{ orders : places
    represented_companies ||--o{ orders : receives
    users ||--o{ orders : registered
    orders ||--|{ order_items : contains
    products ||--o{ order_items : "sold in"
    represented_companies ||--o{ payment_terms : offers
    payment_terms ||--o{ orders : "used in"
    contacts ||--o{ orders : "requested"
    orders ||--o{ order_invoices : "invoiced by"
    order_invoices ||--|{ order_invoice_items : contains
    order_items ||--o{ order_invoice_items : "invoiced in"
    users ||--o{ audit_logs : performed
    customers ||--o{ visits : receives
    users ||--o{ visits : made
    orders |o--o| visits : "originated from"
    represented_companies ||--o{ commission_payments : pays
    commission_payments ||--|{ commission_payment_items : contains
    order_invoices ||--o{ commission_payment_items : "paid by"

    tenants {
        bigint id PK
        string name
        int inactive_customer_days "default 60"
        string timezone "default America/Sao_Paulo"
    }
    visits {
        bigint id PK
        bigint tenant_id FK
        bigint customer_id FK
        bigint user_id FK "quem visitou"
        bigint order_id FK "nulo se não gerou pedido"
        timestamp visited_at
        string outcome "order_placed|no_purchase|follow_up|customer_absent|other"
        string no_purchase_reason "price|has_stock|competitor|no_need|other"
        text notes
        date next_contact_on
    }
    commission_payments {
        bigint id PK
        bigint tenant_id FK
        bigint represented_company_id FK
        bigint user_id FK "quem registrou"
        date received_on
        decimal amount
        text notes
    }
    commission_payment_items {
        bigint id PK
        bigint tenant_id FK
        bigint commission_payment_id FK
        bigint order_invoice_id FK
        decimal expected_amount
        decimal received_amount
    }
    users {
        bigint id PK
        bigint tenant_id FK
        string name
        string email UK "único global"
        string password
        string whatsapp_phone
        boolean is_active
        text two_factor_secret "nulo se MFA desligado"
        text two_factor_recovery_codes
    }
    represented_companies {
        bigint id PK
        bigint tenant_id FK
        string legal_name
        string trade_name
        string cnpj "UK (tenant_id, cnpj)"
        decimal default_commission_rate
        string order_email "e-mail de pedidos da fábrica"
    }
    payment_terms {
        bigint id PK
        bigint tenant_id FK
        bigint represented_company_id FK
        string name "ex.: 30/60/90 dias"
        boolean is_active
        int sort_order
    }
    territories {
        bigint id PK
        bigint tenant_id FK
        string name "UK (tenant_id, name)"
    }
    customers {
        bigint id PK
        bigint tenant_id FK
        bigint salesperson_id FK
        bigint territory_id FK
        string legal_name
        string trade_name
        string cnpj "UK (tenant_id, cnpj)"
        string state_registration
        string zip_code
        string street
        string number
        string complement
        string district
        string city
        char state
        timestamp deleted_at "soft delete"
    }
    contacts {
        bigint id PK
        bigint tenant_id FK
        bigint customer_id FK
        string name
        string role_title
        string phone
        string email
    }
    product_types {
        bigint id PK
        bigint tenant_id FK "nulo = tipo do sistema"
        string name
    }
    product_type_attributes {
        bigint id PK
        bigint product_type_id FK
        string slug "UK (product_type_id, slug)"
        string label
        string data_type "text|number|list|boolean"
        json options
        boolean is_required
        boolean is_filterable
        boolean is_public
        int sort_order
    }
    products {
        bigint id PK
        uuid uuid UK
        bigint tenant_id FK
        bigint represented_company_id FK
        bigint product_type_id FK
        string name
        string manufacturer_code "UK (tenant_id, represented_company_id, manufacturer_code)"
        string ean
        string brand
        string model
        text description
        string unit
        decimal price
        json attribute_values
        boolean is_active
        timestamp deleted_at "soft delete"
    }
    product_photos {
        bigint id PK
        uuid uuid UK
        bigint tenant_id FK
        bigint product_id FK
        string path
        boolean is_primary
        int sort_order
    }
    commission_rules {
        bigint id PK
        bigint tenant_id FK
        bigint represented_company_id FK
        string type "state|city|product_type|product"
        char state
        string city
        bigint product_type_id FK
        bigint product_id FK
        decimal rate
    }
    shared_catalogs {
        bigint id PK
        bigint tenant_id FK
        bigint represented_company_id FK
        bigint user_id FK
        string token UK
        boolean show_prices
        timestamp revoked_at
    }
    orders {
        bigint id PK
        bigint tenant_id FK
        int number "UK (tenant_id, number)"
        bigint customer_id FK
        bigint represented_company_id FK
        bigint user_id FK "quem registrou"
        bigint contact_id FK "quem pediu"
        bigint payment_term_id FK
        string status "draft|closed|sent|partially_invoiced|invoiced|cancelled"
        timestamp ordered_at
        string payment_method "boleto|pix|bank_transfer|credit_card|other"
        string freight_type "cif|fob"
        date expected_delivery_date
        string customer_po_number
        text notes
        decimal subtotal_amount "soma dos itens após desconto do item"
        decimal discount_percent "desconto do pedido (%)"
        decimal discount_amount "desconto do pedido (R$)"
        decimal total_amount
        decimal total_commission
        string customer_city "retrato"
        char customer_state "retrato"
        bigint territory_id "retrato"
    }
    order_items {
        bigint id PK
        bigint tenant_id FK
        bigint order_id FK
        bigint product_id FK
        string product_name "retrato"
        json product_attribute_values "retrato"
        decimal quantity
        decimal cancelled_quantity "saldo cancelado"
        decimal unit_price "preço de tabela"
        decimal gross_amount
        decimal discount_percent
        decimal discount_amount
        decimal order_discount_amount "rateio do desconto do pedido"
        decimal net_amount
        decimal commission_rate
        decimal commission_amount "sobre net_amount"
    }
    order_invoices {
        bigint id PK
        bigint tenant_id FK
        bigint order_id FK
        string invoice_number "nº da NF"
        date issued_at
        decimal total_amount
        decimal total_commission
    }
    order_invoice_items {
        bigint id PK
        bigint tenant_id FK
        bigint order_invoice_id FK
        bigint order_item_id FK
        decimal quantity
        decimal net_amount
        decimal commission_amount
    }
    audit_logs {
        bigint id PK
        bigint tenant_id FK
        bigint user_id FK "nulo em ações sem login"
        string action
        string auditable_type
        bigint auditable_id
        json old_values
        json new_values
        string ip_address
        string user_agent
        timestamp created_at
    }
```

### Tabelas de pacotes (fora do diagrama)
- `spatie/laravel-permission`: `roles`, `permissions`, `model_has_roles`, `model_has_permissions`, `role_has_permissions`, com `team_id` = `tenant_id`.
- Laravel: `sessions` (driver de sessão em banco: usuário, IP, user agent, último acesso), `jobs`, `failed_jobs`, `password_reset_tokens`.

### Índices
- `orders (tenant_id, status, ordered_at)`
- `orders (tenant_id, user_id, ordered_at)`
- `orders (tenant_id, customer_id, ordered_at)`
- `order_invoices (tenant_id, issued_at)`
- `visits (tenant_id, user_id, next_contact_on)`
- `visits (tenant_id, customer_id, visited_at)`
- `commission_payments (tenant_id, represented_company_id, received_on)`
- `order_items (tenant_id, product_id)`
- `customers (tenant_id, salesperson_id)`
- `products (tenant_id, represented_company_id, is_active)`
- `commission_rules (represented_company_id, type)`
- `audit_logs (tenant_id, created_at)`
- Atributos filtráveis muito consultados: coluna gerada a partir de `attribute_values` com índice, quando necessário.

### Regras do modelo
- **Isolamento:** toda tabela com `tenant_id` usa o trait `BelongsToTenant` (escopo global e preenchimento automático).
- **Comissão:** `represented_companies.default_commission_rate` é o percentual geral; as exceções ficam em `commission_rules`. Prioridade: **product > product_type > city > state > geral**.
- **Retrato:** campos marcados "retrato" guardam o estado do momento da venda. `order_items.unit_price` e `order_items.commission_rate` são fixados **quando o item entra no pedido** e não mudam quando o cadastro muda.
- **Carteira:** `customers.salesperson_id` define a carteira; o perfil vendas só acessa clientes em que é o responsável. `orders.user_id` é quem registrou o pedido, e a comissão pertence a ele, mesmo após a transferência do cliente.
- **Descontos:** `gross_amount = quantity × unit_price`; `net_amount = gross_amount − discount_amount − order_discount_amount`. O desconto do pedido é rateado entre os itens; a comissão é calculada sobre `net_amount`.
- **Faturamento:** a soma de `order_invoice_items.quantity` + `order_items.cancelled_quantity` de um item nunca ultrapassa `order_items.quantity`. O status `partially_invoiced`/`invoiced` é derivado dessas quantidades. A comissão sobre o faturado vem de `order_invoice_items.commission_amount`.
- **Soft delete** em `customers` e `products`: nunca são apagados de fato, pois pedidos antigos os referenciam.
- `orders.number` é sequencial **por conta**, de uso interno; nunca aparece em URL pública.
- `users.email` é **único global**: no MVP, um e-mail pertence a uma única conta.
- `shared_catalogs.token` é aleatório e impossível de adivinhar; o link vale até `revoked_at` ser preenchido e sempre exibe os dados atuais. O escopo do link é a conta, a representada (`represented_company_id`) e o vendedor (`user_id`).
- `products.uuid` e `product_photos.uuid` são os identificadores usados em URLs e respostas públicas; o `id` numérico nunca é exposto publicamente.
- `attribute_values` segue sempre o formato definido em `product_type_attributes` do tipo do produto. Exemplo (tipo "Pneu"): `{"width": 205, "aspect_ratio": 55, "construction": "R", "rim": 16, "load_index": "91", "speed_rating": "V", "category": "passenger", "application": "highway"}`.
- `audit_logs` é imutável.
- **Comissão recebida:** o status de comissão de uma nota é derivado de `commission_payment_items`: sem itens = pendente; soma recebida = esperada → paga; menor → paga parcialmente; diferença registrada como divergência quando o usuário confirmar o valor menor ou maior como final.
- **Datas:** `timestamp` sempre em UTC; exibição no `tenants.timezone`. `date` para campos sem hora.

## A definir

- Diagrama de componentes e implantação (a infraestrutura já está descrita em [infraestrutura.md](infraestrutura.md)).
