# Glossário (português → código)

> **Regra de idioma:** todo o código é em **inglês** (tabelas, colunas, atributos, funções, classes, arquivos, pastas e rotas). Apenas os **textos exibidos no site** (telas, botões, mensagens, e-mails enviados aos usuários) são em **português**. A documentação é em português, citando os nomes técnicos em inglês.
>
> Este glossário é a referência oficial de nomes. Novos termos do domínio devem ser adicionados aqui antes de serem usados no código.

## Entidades

| Português (domínio e telas) | Classe / Model | Tabela |
|---|---|---|
| Conta | `Tenant` | `tenants` |
| Usuário | `User` | `users` |
| Perfil / Permissão | `Role` / `Permission` | tabelas do `spatie/laravel-permission` |
| Representada | `RepresentedCompany` | `represented_companies` |
| Praça | `Territory` | `territories` |
| Cliente | `Customer` | `customers` |
| Contato | `Contact` | `contacts` |
| Tipo de produto | `ProductType` | `product_types` |
| Atributo do tipo de produto | `ProductTypeAttribute` | `product_type_attributes` |
| Produto | `Product` | `products` |
| Foto do produto | `ProductPhoto` | `product_photos` |
| Regra de comissão | `CommissionRule` | `commission_rules` |
| Catálogo compartilhado (link público) | `SharedCatalog` | `shared_catalogs` |
| Pedido | `Order` | `orders` |
| Item do pedido | `OrderItem` | `order_items` |
| Log de auditoria | `AuditLog` | `audit_logs` |
| Condição de pagamento | `PaymentTerm` | `payment_terms` |
| Faturamento (nota fiscal do pedido) | `OrderInvoice` | `order_invoices` |
| Item faturado | `OrderInvoiceItem` | `order_invoice_items` |
| Visita | `Visit` | `visits` |
| Recebimento de comissão | `CommissionPayment` | `commission_payments` |
| Item do recebimento (nota coberta) | `CommissionPaymentItem` | `commission_payment_items` |
| Sessão | — | `sessions` (Laravel) |
| Carteira de clientes | conceito (`PortfolioService`) | — |

> "Representada" em inglês técnico seria *principal*, mas o termo se confunde com "principal" de segurança. Por isso: `RepresentedCompany`.

## Valores (enums)

| Conceito | Valores (código) | Português (telas) |
|---|---|---|
| Status do pedido (`OrderStatus`) | `draft`, `closed`, `sent`, `partially_invoiced`, `invoiced`, `cancelled` | rascunho, fechado, enviado à fábrica, parcialmente faturado, faturado, cancelado |
| Forma de pagamento (`PaymentMethod`) | `boleto`, `pix`, `bank_transfer`, `credit_card`, `other` | boleto, PIX, transferência, cartão, outro |
| Frete (`FreightType`) | `cif`, `fob` | CIF (fábrica paga), FOB (cliente paga) |
| Resultado da visita (`VisitOutcome`) | `order_placed`, `no_purchase`, `follow_up`, `customer_absent`, `other` | gerou pedido, sem compra, retornar depois, cliente ausente, outro |
| Motivo de não compra (`NoPurchaseReason`) | `price`, `has_stock`, `competitor`, `no_need`, `other` | preço, tem estoque, comprou do concorrente, sem necessidade no momento, outro |
| Status da comissão da nota (`CommissionStatus`) | `pending`, `paid`, `partially_paid`, `divergent` | pendente, paga, paga parcialmente, com divergência |
| Perfil (`Role`) | `owner`, `manager`, `sales`, `finance` | dono, gestor, vendas, financeiro |
| Tipo de regra de comissão (`CommissionRuleType`) | `state`, `city`, `product_type`, `product` | estado, cidade, tipo de produto, produto |
| Tipo de dado do atributo (`AttributeDataType`) | `text`, `number`, `list`, `boolean` | texto, número, lista de opções, sim/não |

## Campos

| Português | Código |
|---|---|
| razão social | `legal_name` |
| nome fantasia | `trade_name` |
| CNPJ | `cnpj` (identificador brasileiro, sem tradução) |
| inscrição estadual | `state_registration` |
| CEP | `zip_code` |
| logradouro | `street` |
| número (endereço) | `number` |
| complemento | `complement` |
| bairro | `district` |
| cidade | `city` |
| UF | `state` |
| vendedor responsável | `salesperson_id` |
| comissão geral (%) | `default_commission_rate` |
| percentual (regra de comissão) | `rate` |
| dias para cliente inativo | `inactive_customer_days` |
| código na fábrica | `manufacturer_code` |
| marca / modelo | `brand` / `model` |
| unidade de venda | `unit` |
| preço | `price` |
| valores dos atributos do produto | `attribute_values` (JSON) |
| chave do atributo | `slug` |
| ordem de exibição | `sort_order` |
| filtrável / público | `is_filterable` / `is_public` |
| foto principal | `is_primary` |
| ativo | `is_active` |
| mostrar preço | `show_prices` |
| revogado em | `revoked_at` |
| número do pedido | `number` |
| data do pedido | `ordered_at` |
| valor total / comissão total | `total_amount` / `total_commission` |
| quantidade / preço unitário (tabela) | `quantity` / `unit_price` |
| valor bruto do item | `gross_amount` |
| desconto (%) / desconto (R$) | `discount_percent` / `discount_amount` |
| desconto do pedido rateado no item | `order_discount_amount` |
| valor líquido do item | `net_amount` |
| quantidade cancelada (saldo) | `cancelled_quantity` |
| subtotal / total do pedido | `subtotal_amount` / `total_amount` |
| condição / forma de pagamento | `payment_term_id` / `payment_method` |
| frete / previsão de entrega | `freight_type` / `expected_delivery_date` |
| nº do pedido do cliente | `customer_po_number` |
| observações | `notes` |
| e-mail de pedidos da fábrica | `order_email` |
| número da NF / data de emissão | `invoice_number` / `issued_at` |
| data da visita / próximo contato | `visited_at` / `next_contact_on` |
| resultado / motivo de não compra | `outcome` / `no_purchase_reason` |
| data do recebimento / valor | `received_on` / `amount` |
| valor esperado / recebido | `expected_amount` / `received_amount` |
| fuso horário da conta | `timezone` |
| percentual e valor da comissão do item | `commission_rate` / `commission_amount` |
| retrato do cliente no pedido | `customer_city`, `customer_state`, `territory_id` |
| retrato do produto no item | `product_name`, `product_attribute_values` |

> **Observações de nomes:** a coluna de atributos do produto é `attribute_values`, e não `attributes`, porque `attributes` é uma propriedade interna do Eloquent. A chave do atributo é `slug` e a ordem é `sort_order`, porque `key` e `order` são palavras reservadas do MySQL.

## Services, exceções e eventos

| Português | Código |
|---|---|
| Serviço de pedidos | `OrderService` |
| Serviço de comissão | `CommissionService` |
| Serviço de carteira (transferências) | `PortfolioService` |
| Serviço de relatórios | `ReportService` |
| Serviço de catálogo | `CatalogService` |
| Pedido já fechado (exceção) | `OrderAlreadyClosedException` |
| Documentos do pedido (PDF) | `OrderDocumentService` |
| E-mail de confirmação ao cliente | `OrderConfirmationMail` |
| E-mail do pedido para a fábrica | `OrderToManufacturerMail` |
| Serviço de visitas | `VisitService` |
| Serviço de recebimento de comissão | `CommissionPaymentService` |
| Criar conta (comando) | `php artisan tenant:create` |
| Dados de demonstração | `DemoSeeder` |
| Pedido fechado (evento) | `OrderClosed` |
| Processar foto do produto (job) | `ProcessProductPhoto` |
| Isolamento por conta | trait `BelongsToTenant`, scope `TenantScope` |
| Conta atual | `TenantContext` (serviço) |
| Middleware que define a conta atual | `SetCurrentTenant` (alias `tenant`) |
| Conta não definida (exceção) | `TenantNotResolvedException` |
| Auditoria | trait `Auditable` |

## Rotas e pastas

| Português | Código |
|---|---|
| API | `/api/v1/orders`, `/api/v1/customers`, `/api/v1/products`, `/api/v1/portfolios/transfer`… |
| API do catálogo público | `/api/v1/public/catalogs/{token}` |
| Link público do catálogo (site) | `/c/{token}` |
| Telas do site | `/orders`, `/customers`, `/products`, `/catalog`, `/reports`, `/settings`… |
| Domínios do frontend (`features/`) | `orders`, `customers`, `products`, `catalog`, `visits`, `commissions`, `reports`, `users`, `settings` |
