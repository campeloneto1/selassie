# Requisitos

> Status: **em definição**. Itens marcados como "A definir" dependem da discussão com o usuário.

## Contexto

Representantes comerciais visitam clientes (empresas) para tentar realizar vendas. O sistema apoia esse trabalho em campo e permite registrar as vendas no local, pelo celular.

O sistema é **multissegmento**: atende representação comercial de qualquer tipo de produto. **Pneus são o primeiro segmento atendido**, mas nada no modelo pode ficar preso a pneus. Outros segmentos previstos incluem, por exemplo, outras peças e acessórios automotivos.

## Modelo de produto

- O sistema é um **SaaS multi-tenant**: várias contas independentes usam a mesma aplicação, cada uma com seus dados isolados.
- **A conta (tenant) é o representante comercial ou o escritório de representação.** A fábrica ou distribuidora representada não é a conta.
- Uma conta pode representar **várias empresas (representadas)**.
- O **primeiro cliente** é um representante comercial do segmento de pneus (uso real que valida o MVP).

### Cenário do primeiro cliente

- Representa **uma fábrica de pneus** com distribuição nacional.
- Atua em **duas praças: Recife (PE) e Fortaleza (CE)**.
- Trabalha **sozinho** no início, mas pode ter equipe no futuro.
- Está **iniciando a representação** e ainda não tem uma rotina estabelecida.

### Abordagem de evolução

- Como ainda não há rotina real para observar, o **MVP é enxuto** e focado no núcleo: clientes, produtos, catálogo, pedidos e comissão.
- Os fluxos e telas definidos agora são **hipóteses a validar** com o uso real.
- O produto evolui de forma **iterativa**, a partir do uso pelo primeiro cliente.

## Usuários e perfis

- Uma conta pode ter **vários usuários**. No MVP, haverá um único usuário com perfil de **dono**.
- Perfis padrão: **dono, gestor, vendas e financeiro**. A matriz de permissões está em [seguranca.md](seguranca.md).
- Todo pedido registra **qual usuário o criou**.

## Requisitos funcionais

### Representadas
- RF01: Cadastrar as empresas representadas pela conta, incluindo o **e-mail de pedidos da fábrica** (usado pela ação "Enviar à fábrica").
- RF02: Quando a conta tiver uma única representada, a interface não deve pedir que o usuário a escolha.

### Clientes
- RF03: Cadastrar clientes (empresas) com razão social, nome fantasia, CNPJ e inscrição estadual.
- RF04: Endereço estruturado: CEP, logradouro, número, complemento, bairro, cidade e UF. Cidade e UF são obrigatórios, porque a comissão depende deles.
- RF05: Cadastrar um ou mais contatos por cliente (nome, cargo, telefone/WhatsApp, e-mail).
- RF06: Preencher o endereço automaticamente a partir do CEP e os dados da empresa a partir do CNPJ, usando APIs públicas.
- RF07: Associar o cliente a uma praça de atuação (por exemplo, Recife ou Fortaleza).
- RF38: Cada cliente tem **um vendedor responsável**. O perfil vendas vê apenas os clientes da própria carteira; dono, gestor e financeiro veem todos.
- RF39: **CNPJ único por conta.** Ao tentar cadastrar um cliente que já está na carteira de outro vendedor, o sistema avisa e orienta a falar com o gestor, sem revelar os dados do cliente nem o outro vendedor.
- RF40: **Dono e gestor transferem clientes** entre vendedores: um cliente específico ou a carteira inteira de um vendedor.
- RF41: O novo responsável vê o **histórico completo de pedidos** do cliente, inclusive os feitos por vendedores anteriores, sem poder editá-los. Os pedidos antigos continuam em nome de quem os registrou, e **a comissão deles continua sendo de quem vendeu**.

### Tipos de produto
- RF31: Cada produto pertence a um **tipo de produto** (por exemplo, Pneu, Bateria, Pastilha de freio). O tipo funciona como **molde**: define quais atributos específicos os produtos daquele tipo têm.
- RF32: Cada atributo de um tipo define: nome, tipo de dado (texto, número, lista de opções ou sim/não), se é obrigatório, se é usado como **filtro** na busca e no catálogo, se aparece no **catálogo público** e a ordem de exibição.
- RF33: O sistema vem com o tipo **"Pneu"** pré-configurado, com os atributos: largura (mm), perfil/série (%), construção (radial/diagonal), aro (pol.), índice de carga, índice de velocidade, categoria (passeio, SUV/caminhonete, carga, moto, agrícola etc.) e aplicação/terreno (estrada, misto, off-road etc.). Exemplo de medida: 205/55 R16 91V.
- RF34: **No MVP, os tipos de produto são criados apenas pela equipe do sistema**, diretamente no sistema. Não há tela para o usuário criar ou editar tipos no MVP.

### Produtos
- RF08: Cadastrar produtos vinculados a uma representada e a um tipo de produto.
- RF09: **Campos comuns** a todo produto: nome, código do produto na fábrica, EAN, marca, modelo/linha, descrição, unidade de venda (unidade, par, jogo, caixa etc.) e preço.
- RF10: **Atributos específicos** são preenchidos conforme o tipo do produto. O formulário de cadastro é gerado a partir do tipo, e os valores são validados conforme a definição de cada atributo.
- RF11: Buscar produtos rapidamente pelos atributos marcados como filtro (no caso de pneus, pela medida).
- RF35: **Duplicar produto:** criar um novo produto a partir de um existente, alterando apenas o necessário (por exemplo, o mesmo modelo de pneu em outra medida).
- RF20: Cadastrar **várias fotos por produto**, com uma foto principal. As fotos são **enviadas pelo próprio usuário** (upload):
  - pelo computador ou **direto do celular** (câmera ou galeria);
  - formatos aceitos: **JPG, PNG, WebP e HEIC** (padrão do iPhone);
  - limites: até **10 MB por foto** e até **10 fotos por produto** (valores ajustáveis);
  - gestão das fotos: definir a principal, reordenar e excluir;
  - quem envia: dono e gestor (vendas apenas visualiza).
- RF21: Processar as fotos automaticamente em segundo plano: conversão para **WebP**, geração de versões **miniatura** (listas), **média** (catálogo) e **grande** (tela cheia), e **remoção dos metadados** (EXIF, incluindo localização GPS).

### Catálogo
- RF22: **Modo apresentação:** tela visual e limpa para mostrar os produtos ao cliente no celular ou tablet, em grade com foto, nome e principais atributos (no caso de pneus, a medida).
- RF23: Filtros no catálogo gerados a partir dos atributos marcados como filtro em cada tipo de produto.
- RF24: Detalhe do produto com fotos em tela cheia e informações técnicas.
- RF25: O catálogo **nunca exibe comissão nem dados internos**.
- RF26: Opção para **mostrar ou ocultar o preço** no catálogo.
- RF27: **"Adicionar ao pedido"** direto do catálogo, que funciona como carrinho para montar o pedido do cliente.
- RF28: **Compartilhar o catálogo por link**, enviado ao cliente pelo WhatsApp, que o cliente abre sem precisar de login. Ao gerar o link, o representante escolhe se o preço aparece. O link **vale até ser revogado** (não expira).
- RF36: O link público mostra **sempre os dados atuais** da representada: mudanças de preço, produtos novos e produtos desativados se refletem automaticamente. (Diferente do pedido, que guarda o preço do momento da venda.)
- RF37: Ao ser colado no WhatsApp, o link exibe uma **pré-visualização** com imagem e nome do representante.
- RF29: O link público fica **vinculado ao representante que o gerou** e exibe o nome dele e um botão para falar com ele pelo WhatsApp.
- RF30: O catálogo público **nunca leva o cliente a outra conta nem a outro vendedor**: não há links, busca, listagens ou contatos de terceiros (ver "Proteção do representante" em [seguranca.md](seguranca.md)).

### Pedidos
- RF12: Registrar pedidos de um cliente para uma representada, com um ou mais itens (produto, quantidade, preço unitário).
- RF13: Status do pedido: **rascunho → fechado → enviado à fábrica → parcialmente faturado → faturado**, com possibilidade de **cancelado** até o status "enviado à fábrica".
- RF14: Cada item do pedido guarda o **preço e o percentual de comissão vigentes no momento da venda**. Mudanças posteriores em preços ou regras não alteram pedidos já registrados.
- RF61: O preço e a comissão do item são fixados **quando o item é adicionado ao pedido** (o valor mostrado ao cliente). Se o cadastro mudar enquanto o pedido está em rascunho, os itens já adicionados não mudam.

#### Descontos
- RF62: **Desconto no item**, em % ou em R$. O item guarda o preço de tabela, o desconto e o valor líquido.
- RF63: **Desconto no total do pedido**, em % ou em R$, **distribuído proporcionalmente entre os itens** (rateio), para manter corretos os relatórios por produto e a comissão por item.
- RF64: A **comissão é calculada sobre o valor líquido** do item (após os descontos do item e do rateio do pedido). Esse é o padrão; o modelo permite outra regra por representada no futuro.

#### Condições comerciais
- RF65: Todo pedido tem: **condição de pagamento**, **forma de pagamento** (boleto, PIX, transferência, cartão, outro), **frete** (CIF ou FOB), **previsão de entrega**, **nº do pedido do cliente** (opcional), **contato do cliente que fez o pedido** e **observações**.
- RF66: As **condições de pagamento são cadastradas por representada** (por exemplo, "à vista", "30/60/90 dias").

#### Documentos e envio
- RF67: Gerar **PDF do pedido para a fábrica** (dados completos do cliente, itens com código da fábrica, quantidades, preços, descontos, condições, frete, entrega e observações).
- RF68: Gerar **PDF do pedido para o cliente** (comprovante com itens, valores e condições).
- RF69: Os PDFs **nunca exibem comissão**.
- RF70: No celular, botão **"Compartilhar"** que envia o PDF direto pelo WhatsApp, e-mail ou outro app (Web Share API). No desktop, download.
- RF71: Ao fechar o pedido, se o contato do cliente tiver e-mail, opção **"Enviar confirmação ao cliente"** (marcada por padrão), com o PDF do cliente anexado. A resposta do e-mail vai para o vendedor.
- RF72: Ação **"Enviar à fábrica"**: envia o PDF da fábrica para o e-mail de pedidos da representada e muda o status para "enviado à fábrica".

#### Ciclo de vida do pedido
- RF73: O pedido só é **editado em rascunho**. Para corrigir um pedido fechado (antes do envio), ele é **reaberto** como rascunho; a reabertura fica na auditoria.
- RF74: Cancelamento permitido **até "enviado à fábrica"**. Pedido faturado (total ou parcialmente) não é cancelado.
- RF75: **Registrar faturamento**: um pedido pode ter **um ou mais faturamentos** (notas fiscais), com número da NF, data e **quantidade faturada de cada item**. Com faturamento parcial, o status é "parcialmente faturado"; quando todas as quantidades forem faturadas, "faturado".
- RF76: **Cancelar saldo**: o saldo não faturado de um pedido parcialmente faturado pode ser cancelado (por exemplo, falta de estoque na fábrica). O pedido passa a "faturado" com o que foi efetivamente faturado.
- RF77: Exibir a **comissão prevista** (sobre o pedido) e a **comissão sobre o faturado** (sobre as notas).

### Usuários e segurança
- RF42: Dono e gestor cadastram usuários e atribuem perfis (o gestor não altera o dono).
- RF43: **Desativar usuário:** ao desativar, dono ou gestor transfere a carteira de clientes e escolhe entre **transferir os links de catálogo** do usuário para outro vendedor (que passa a aparecer como contato) ou **revogá-los**.
- RF44: Login com e-mail e senha (no MVP, **o e-mail é único em todo o sistema**: um e-mail pertence a uma única conta); recuperação de senha por e-mail; **MFA opcional** por aplicativo autenticador, com códigos de recuperação.
- RF45: Tela **"Dispositivos conectados"**: listar sessões, encerrar uma sessão ou todas as outras.
- RF46: Dono e gestor podem encerrar as sessões de outro usuário.
- RF47: Tela de **auditoria** para dono e gestor, com filtros por usuário, período e tipo de ação.
- RF48: **Exportar os dados da conta** (necessário no encerramento da conta, conforme LGPD).
- RF49: Corrigir e excluir dados pessoais de contatos de clientes a pedido.

### Comissão
- RF15: Cada representada tem um **percentual de comissão geral** obrigatório.
- RF16: Podem existir exceções de percentual **por estado (UF)**, **por cidade**, **por tipo de produto** e **por produto**.
- RF17: Em caso de conflito, vale a regra mais específica: **produto > tipo de produto > cidade > estado > geral**.
- RF18: A comissão é calculada **por venda**, em cada item do pedido. A comissão do mês é a soma das comissões das vendas do período.
- RF19: Exibir a comissão prevista por pedido e por período.
- RF84: **A comissão oficial é a sobre o faturado** (calculada sobre as notas), porque é a que a fábrica paga. A comissão prevista (sobre o pedido) é uma estimativa.
- Nesta documentação, "comissão" é sempre a que a **fábrica paga à representação**. A comissão que a representação paga aos seus vendedores internos está fora do MVP.

### Comissão recebida
- RF85: **Registrar recebimento de comissão:** escolher a representada, informar data e valor recebido e marcar quais notas (faturamentos) o pagamento cobre. O sistema sugere as notas com comissão pendente, com o valor esperado de cada uma.
- RF86: **Conferência:** o sistema compara o valor esperado com o recebido e mostra a diferença. Cada nota fica **pendente**, **paga**, **paga parcialmente** ou **com divergência**.
- RF87: Quem registra recebimentos: dono, gestor e financeiro.

### Visitas
- RF78: **Registrar visita** a um cliente: data e hora (preenchidas automaticamente), quem visitou, **resultado** (gerou pedido, sem compra, retornar depois, cliente ausente, outro), **motivo de não compra** quando for o caso (preço, tem estoque, comprou do concorrente, sem necessidade no momento, outro), observações e **data do próximo contato**.
- RF79: Botão **"Registrar visita"** na ficha do cliente, em poucos toques.
- RF80: Ao fechar um pedido, opção **"Registrar como visita"** (marcada por padrão), que cria a visita com resultado "gerou pedido" vinculada ao pedido.
- RF81: Na tela inicial, lista **"Contatos para hoje e atrasados"**, a partir da data de próximo contato das visitas.
- RF82: Histórico de visitas na ficha do cliente.
- RF83: Visibilidade segue a carteira: vendas vê as próprias visitas e as dos clientes da sua carteira; dono e gestor veem todas.

### Relatórios

Relatórios são um **ponto forte do sistema**.

- RF50: **O que conta como venda:** pedidos com status **fechado, enviado, parcialmente faturado ou faturado**. Rascunhos e cancelados não entram nos relatórios de venda.
- RF51: Filtros comuns: **período, representada, praça, vendedor e tipo de produto**.
- RF52: **Gráficos** no painel inicial e nos relatórios.
- RF53: **Exportar** relatórios para Excel/CSV.
- RF54: **Escopo por perfil:** vendas vê relatórios apenas com os próprios dados (própria carteira e próprios pedidos) e não vê o ranking de vendedores; dono e gestor veem todos; financeiro vê todos, em leitura.
- RF55: **Dias para cliente inativo** configurável pela conta (padrão: **60 dias** sem comprar).

**Relatórios do MVP:**
- RF56: **Painel / visão geral do período:** total vendido, número de pedidos, ticket médio e comparação com o período anterior.
- RF57: **Produtos mais vendidos:** por quantidade e por valor, com filtro por tipo de produto e por atributos (por exemplo, medidas de pneu mais vendidas).
- RF58: **Clientes que mais compram** (ranking).
- RF59: **Clientes inativos:** clientes sem compra há mais dias que o configurado, com data da última compra.
- RF60: **Comissão** por período, por vendedor e por representada, prevista e sobre o faturado.
- RF88: **Comissão a receber, recebida e divergências**, por período e por representada.

**Relatórios previstos para depois do MVP:**
- Ranking de vendedores (total vendido, pedidos, ticket médio, clientes atendidos).
- Curva ABC de clientes.
- Vendas por praça, cidade e UF.
- Vendas por representada.
- Última compra e frequência de compra por cliente.
- Clientes novos no período.

## Requisitos não funcionais

- RNF01: O sistema deve ser responsivo e utilizável em celulares, tablets e desktops.
- RNF02: O uso pelo celular é o cenário principal (mobile-first).
- RNF03: A interface deve ter alta usabilidade para uso rápido em campo.
- RNF04: No MVP, o sistema funciona **apenas online**. As praças iniciais (Recife e Fortaleza) têm boa cobertura de rede.
- RNF05: O rascunho do pedido é **salvo automaticamente no aparelho** enquanto é preenchido, para não se perder em caso de queda de conexão.
- RNF06: O sistema pode ser **instalado no celular como PWA** (ícone na tela inicial e abertura em tela cheia).
- RNF07: Toda regra de negócio crítica (comissão, isolamento entre contas, catálogo público) deve ter testes automatizados.

## Fora do escopo do MVP

- Cadastro self-service de novas contas.
- Planos e assinaturas.
- Cobrança e pagamentos.
- Painel de administração de contas do SaaS.
- Integração automática com sistemas das fábricas (no MVP, o envio à fábrica é por e-mail com o PDF do pedido).
- Devoluções (pedido já faturado).
- Controle de estoque e disponibilidade de produtos.
- Check-in de visitas com localização (GPS).
- Relatório de taxa de conversão (visitas → pedidos).
- Comissão do vendedor interno (o que a representação paga aos seus vendedores).
- Modo offline completo com sincronização.
- Catálogo em PDF.
- Importação em massa de produtos (por exemplo, a partir de planilha fornecida pela fábrica).
- Tela para o usuário criar e editar tipos de produto e seus atributos.
- Clientes compartilhados entre vários vendedores ao mesmo tempo (no MVP, um responsável por cliente).

A arquitetura deve permitir adicionar esses itens depois, mas eles não serão construídos no MVP.

## A definir

- Atributos finais do tipo "Pneu" (a lista atual é inicial).
- Tabela de preço única ou por estado (PE e CE podem ter preços diferentes por causa de ICMS e substituição tributária).
- Comissão por faixas de volume mensal, se houver.
- Tratamento de cancelamentos e devoluções na comissão (inclusive após o fechamento do mês).
- Limite máximo de desconto (por representada e/ou por perfil).
