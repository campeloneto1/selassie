# Design (UI/UX)

> Status: **em definição**. Fluxos e telas abaixo são **hipóteses a validar** com o uso real (ver [requisitos.md](requisitos.md)).

## Princípios definidos

- **Mobile-first:** as telas são projetadas primeiro para o celular e depois adaptadas a telas maiores.
- **Responsivo:** o sistema deve funcionar bem em celular, tablet e desktop.
- **Usabilidade em campo:** fluxos curtos, poucos toques para registrar uma venda, botões e campos fáceis de usar com uma mão.
- **Áreas de toque de no mínimo 44px** e ações principais ao alcance do polegar. No celular, **navegação inferior** (barra de abas).
- **Todo estado tem tratamento:** carregando (skeleton), vazio (com orientação do que fazer), erro (com opção de tentar de novo) e sucesso (toast).
- **Feedback imediato** em toda ação.
- **Acessibilidade:** bom contraste (uso ao sol), rótulos em todos os campos, navegação por teclado no desktop.
- **Consistência acima de criatividade:** a mesma ação tem sempre a mesma aparência e o mesmo lugar.
- **Visual limpo e consistente** com **shadcn/ui** e tema centralizado (tokens de cor, espaçamento e tipografia). Nenhuma cor ou estilo definido "na mão" em componentes.
- **Pedido rápido no celular, cadastros extensos no desktop:** cadastrar produtos, fotos e regras de comissão é feito com calma, provavelmente no computador. Montar e fechar o pedido precisa ser rápido no celular.

## Componentes compartilhados base

Existe **um único componente para cada padrão de interface**. Novos padrões viram componentes compartilhados (ver "Padrões do frontend" em [arquitetura.md](arquitetura.md)).

| Componente | Uso |
|---|---|
| `ResponsiveModal` | Único modal do sistema: bottom sheet no celular, janela central no desktop |
| `ShareFileButton` | Compartilhar arquivo (PDF) pelo menu nativo do celular (Web Share API); download no desktop |
| `ConfirmDialog` | Toda confirmação de ação |
| `FormDialog` | Modal com formulário, botões e estados de carregamento e erro padronizados |
| `ResponsiveList` | Cards no celular, tabela no desktop, com a mesma fonte de dados |
| `PageHeader`, `EmptyState`, `ErrorState`, `LoadingSkeleton` | Topo das telas e estados de vazio, erro e carregamento |
| `FormField`, `MoneyInput`, `CnpjInput`, `PhoneInput`, `SearchInput` | Campos com máscara e validação padronizados |
| `DynamicAttributeField` | Renderiza qualquer atributo de tipo de produto (formulário dinâmico) |
| `ImageUploader`, `ProductCard`, `StatusBadge` | Cadastro, catálogo interno e catálogo público |
| `KpiCard` | Indicador com valor e comparação com o período anterior |
| `ChartCard` | Gráfico com título, filtros e estados de carregamento e vazio |
| `ReportFilters` | Filtros padrão dos relatórios (período, representada, praça, vendedor, tipo de produto) |

## Fluxo principal (hipótese): pedido em campo

1. Abrir o app e tocar em **"Novo pedido"**, que fica em destaque na tela inicial.
2. Buscar o cliente pelo nome ou CNPJ. Se ele não existir, fazer um cadastro rápido pelo CNPJ, com os dados preenchidos automaticamente.
3. Adicionar itens buscando pela medida (por exemplo, "175 70 14") ou pelo catálogo, e informar a quantidade.
4. Informar descontos (se houver) e as condições comerciais (pagamento, frete, entrega, observações).
5. Revisar o total e a comissão prevista e **fechar o pedido**, com a opção de enviar a confirmação por e-mail ao cliente.
6. **Compartilhar** o PDF do pedido (WhatsApp, e-mail) e/ou **"Enviar à fábrica"**.

## Fluxo de catálogo (hipótese)

1. No cliente, abrir o **Catálogo em modo apresentação** e virar a tela para o cliente.
2. Filtrar por medida, categoria ou aplicação. Tocar no produto para ver as fotos em tela cheia.
3. Tocar em **"Adicionar ao pedido"** nos produtos de interesse. O catálogo funciona como carrinho.
4. Seguir para a revisão e fechar o pedido.

Alternativa: **compartilhar o catálogo por link no WhatsApp**, escolhendo se o preço aparece.

## Telas do MVP (hipótese)

- **Início:** botão "Novo pedido", **contatos para hoje e atrasados**, indicadores do período, pedidos recentes, comissão do mês e clientes inativos.
- **Visitas:** registrar visita (também pela ficha do cliente), lista de visitas e próximos contatos.
- **Relatórios:** visão geral, produtos mais vendidos, clientes que mais compram, clientes inativos e comissão, com filtros e exportação.
- **Catálogo:** modo apresentação, filtros, detalhe com fotos, opção de mostrar/ocultar preço, adicionar ao pedido e compartilhar link.
- **Catálogo público (link):** versão do catálogo aberta pelo cliente sem login, só com dados públicos.
- **Clientes:** lista com busca, cadastro e detalhe com o histórico de pedidos.
- **Produtos:** lista com busca por medida, cadastro e gestão de fotos.
- **Pedidos:** lista com filtro por status, período e praça, mais o detalhe de cada pedido.
- **Comissão:** prevista e sobre o faturado, por período e por representada; **registrar recebimento** e conferência (esperado × recebido).
- **Configurações:** representadas (com e-mail de pedidos e condições de pagamento), regras de comissão e praças.

## Catálogo interno × catálogo público

| | Catálogo interno (representante) | Catálogo público (link para o cliente) |
|---|---|---|
| Acesso | Logado no sistema | Link enviado pelo WhatsApp, sem login |
| Fotos e informações técnicas | Sim | Sim |
| Preço | Representante escolhe mostrar ou ocultar | Conforme definido ao gerar o link |
| Comissão e dados internos | Ocultos no modo apresentação | Nunca |
| Adicionar ao pedido | Sim (funciona como carrinho) | Não (somente visualização) |
| Contato | — | Nome e botão de WhatsApp do representante que enviou o link |
| Revogar | — | Sim |

O catálogo público não tem links, busca ou contatos que levem a outra conta ou a outro vendedor.

## Modo apresentação

- Visual limpo, fotos grandes, informações técnicas legíveis.
- Nunca exibe comissão nem dados internos.
- Preço visível ou oculto conforme escolha do representante.

## A definir

- Identidade visual (cores, tipografia, logotipo).
- Wireframes das telas.
- Valores do tema (paleta de cores, tipografia, espaçamentos).
