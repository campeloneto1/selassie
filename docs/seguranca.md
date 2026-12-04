# Segurança

> Status: **definido**, exceto os itens em "A definir".

## Definido

- **Isolamento entre tenants é requisito crítico.** Uma conta nunca pode ler, alterar ou excluir dados de outra conta.
- O isolamento é garantido por escopo global no Laravel (ver [arquitetura.md](arquitetura.md)), e não por filtros manuais.
- Deve haver **testes automatizados** que garantam o isolamento entre contas em todos os recursos que contêm dados de tenant.
- **Catálogo (modo apresentação e link público) nunca expõe comissão nem dados internos.** Isso deve ser garantido pelo backend, que retorna apenas os campos públicos, e não apenas escondido na interface.
- **Link público do catálogo:** usa token aleatório e impossível de adivinhar, dá acesso somente leitura apenas ao catálogo daquele link, respeita a escolha de mostrar ou ocultar preço e pode ser revogado. Deve ter rate limiting.
- **A URL do link público contém apenas o token** (exemplo: `/c/{token}`). Nenhum identificador de conta, representada ou representante aparece na URL.
- **O escopo do link é validado no servidor:** cada token está amarrado a uma conta, uma representada e ao usuário que o gerou. O backend recusa qualquer requisição a dados fora desse escopo, mesmo que o cliente manipule identificadores na requisição.
- **Nenhum identificador sequencial é exposto publicamente:** produtos e fotos usam UUID em URLs e respostas públicas.
- **Fotos entregues por URLs assinadas e temporárias**, emitidas apenas para quem tem um link de catálogo válido. As fotos não ficam na pasta pública do storage. Revogar o link também corta o acesso às fotos.
- Deve haver **testes automatizados** garantindo que um link público não acessa dados de outro escopo (outra conta, outra representada ou outro vendedor).

### Documentos e e-mails do pedido
- **PDFs e e-mails do pedido nunca contêm comissão** nem dados internos.
- E-mails são enviados apenas para endereços cadastrados (contato do cliente e e-mail de pedidos da representada), sempre por ação do usuário.
- O remetente é o sistema; o **responder para** é o e-mail do vendedor.

### Upload de fotos
- **Validação do tipo real do arquivo** (conteúdo, não apenas a extensão): só imagens JPG, PNG, WebP e HEIC são aceitas.
- **Limite de tamanho** (10 MB por foto) e de quantidade (10 fotos por produto), aplicados no backend.
- **Remoção obrigatória dos metadados (EXIF)**, que podem conter a localização GPS de onde a foto foi tirada. Nenhuma foto é exibida antes de ser processada.
- As fotos são regravadas pelo processamento (convertidas para WebP); o arquivo original enviado é descartado após o processamento.

### Autenticação e exposição de dados
- **Autenticação por Laravel Sanctum em modo SPA (cookie de sessão HttpOnly)**. Tokens de autenticação não são guardados em `localStorage`.
- **API Resources são obrigatórios** em todas as respostas da API. Nenhum endpoint devolve um Model diretamente. Isso controla explicitamente quais campos são expostos.
- O catálogo público usa **Resources próprios**, que contêm apenas campos públicos.

## Senhas e autenticação

- Autenticação com **Laravel Fortify** (login, recuperação de senha, MFA) sobre o Sanctum em modo SPA.
- **Senha com no mínimo 8 caracteres.** Não há exigência obrigatória de combinações (maiúscula, símbolo etc.), seguindo as recomendações atuais (NIST).
- **Senhas vazadas são bloqueadas** (`Password::uncompromised`, verificação sem enviar a senha).
- **Recuperação de senha por e-mail**, com link de uso único que expira em pouco tempo.
- **MFA opcional** por aplicativo autenticador (TOTP), com **códigos de recuperação**.

## Perfis e permissões (RBAC)

- Perfis padrão por conta: **dono, gestor, vendas e financeiro**.
- Implementação com `spatie/laravel-permission` usando **times** (o time é a conta), de modo que os perfis valem por conta.
- **As Policies verificam permissões, nunca o nome do perfil.** Alterar a matriz não exige mudar o código das Policies.

### Matriz de permissões

| Ação | Dono | Gestor | Vendas | Financeiro |
|---|:-:|:-:|:-:|:-:|
| Configurações da conta e usuários | ✅ | ✅ ¹ | ❌ | ❌ |
| Representadas e regras de comissão | ✅ | ✅ | ❌ | leitura |
| Produtos e fotos | ✅ | ✅ | leitura | leitura |
| Catálogo e links | ✅ | ✅ | ✅ | ❌ |
| Clientes | ✅ | ✅ | ✅ ² | leitura |
| Transferir clientes entre vendedores | ✅ | ✅ | ❌ | ❌ |
| Criar e editar pedidos (só em rascunho) | ✅ | ✅ | ✅ ³ | ❌ |
| Fechar, reabrir, enviar à fábrica e cancelar pedidos | ✅ | ✅ | ✅ ³ | ❌ |
| Registrar faturamento e cancelar saldo | ✅ | ✅ | ❌ | ✅ |
| Ver pedidos | ✅ | ✅ | ✅ ² | ✅ |
| Comissões | ✅ | ✅ | só a própria | ✅ |
| Registrar recebimento de comissão | ✅ | ✅ | ❌ | ✅ |
| Registrar e ver visitas | ✅ | ✅ | ✅ ² | ❌ |
| Relatórios | ✅ | ✅ | só os próprios dados ⁴ | leitura |
| Auditoria | ✅ | ✅ | ❌ | ❌ |
| Encerrar sessões e desativar usuários | ✅ | ✅ ¹ | ❌ | ❌ |

¹ O gestor não altera, desativa nem remove o dono.
² Vendas vê **apenas os clientes da própria carteira** e o histórico completo de pedidos desses clientes, inclusive pedidos feitos por vendedores anteriores.
³ Vendas atua apenas nos pedidos que ele mesmo registrou.
⁴ Vendas vê relatórios apenas da própria carteira e dos próprios pedidos e não vê o ranking de vendedores. O escopo é aplicado no backend.

### Carteira de clientes
- Cada cliente tem **um vendedor responsável**. A visibilidade de vendas é restrita à própria carteira e garantida no backend (Policies e consultas), não apenas na interface.
- Ao tentar cadastrar um CNPJ que já pertence à carteira de outro vendedor, o sistema informa apenas que o cliente já está na carteira de outro vendedor e orienta a falar com o gestor, **sem revelar dados do cliente nem quem é o outro vendedor**.
- Deve haver **testes automatizados** garantindo que vendas não acessa clientes e pedidos fora da própria carteira.

## Sessões

- Sessão com **validade renovada pelo uso**: expira após **7 dias sem uso**.
- Tela **"Segurança → Dispositivos conectados"**: lista as sessões (aparelho, navegador, local aproximado, último acesso) e permite **encerrar uma sessão** ou **encerrar todas as outras**.
- **Trocar a senha encerra as outras sessões.**
- **Dono e gestor** podem encerrar as sessões de um usuário e desativá-lo (por exemplo, em caso de perda do celular ou desligamento).
- Sessões armazenadas no servidor (driver de sessão em banco ou Redis), para permitir listar e encerrar.

## Limite de requisições (rate limiting)

Valores iniciais, ajustáveis com o uso:

| Rota | Limite |
|---|---|
| Login | 5 tentativas por minuto por e-mail + IP, com espera crescente após falhas seguidas |
| Recuperação de senha e MFA | 3 a 5 por minuto |
| Rotas autenticadas | 120 por minuto por usuário |
| Catálogo público (link) | 60 por minuto por IP |

## Auditoria

- Tabela **`audit_logs`** com: `tenant_id`, usuário, ação, entidade e id, **valores antes e depois** (JSON), IP, aparelho (user agent) e data.
- **Imutável:** o sistema nunca altera nem apaga registros de auditoria.
- Visível apenas para **dono e gestor**, numa tela com filtros por usuário, período e tipo de ação. Isolada por conta como todos os dados de tenant.
- **Eventos registrados:**
  - login, logout e falhas de login;
  - pedidos criados, alterados, mudanças de status e cancelamentos;
  - mudanças de preço de produtos e de regras de comissão;
  - usuários, perfis, desativações e sessões encerradas;
  - transferências de clientes entre vendedores;
  - links de catálogo gerados, transferidos e revogados.
- Implementação com trait `Auditable` e **Observers** (efeito colateral, sem regra de negócio).

## LGPD

- **A LGPD não define um prazo fixo de guarda.** Os dados são mantidos pelo tempo necessário à finalidade ou enquanto uma obrigação legal exigir (por exemplo, registros fiscais e tributários).
- **Conta ativa:** os dados são mantidos enquanto a conta existir.
- **Encerramento da conta:** a conta pode **exportar seus dados**. Após um período de carência (proposta: 90 dias), os dados são excluídos, exceto o que a lei obrigar a manter.
- **Contatos dos clientes** (nome, telefone, e-mail de pessoas) são dados pessoais: o sistema permite **corrigi-los e excluí-los** a pedido.
- **Papéis:** a conta (representante) é a **controladora** dos dados dos seus clientes; o SaaS é o **operador**. Isso deve constar nos **Termos de Uso e na Política de Privacidade**.
- **Prazos e termos devem ser validados com advogado ou contador** antes de abrir o SaaS para outras contas. Não bloqueia o uso pelo primeiro cliente.

## Gestão de segredos

Segredos são as senhas e chaves usadas pelo próprio sistema (senha do banco, `APP_KEY`, chaves do Sentry, do e-mail transacional, do armazenamento de backups etc.).

- Ficam **somente** no `.env` do servidor (Forge) e nas variáveis de ambiente da Vercel. **Nunca no Git.** O repositório tem apenas um `.env.example` sem valores.
- No CI, ficam nos **GitHub Secrets**.
- **No Next.js, apenas variáveis com prefixo `NEXT_PUBLIC_` chegam ao navegador. Nenhum segredo pode usar esse prefixo.**
- Ambiente local e produção usam **chaves diferentes**.
- Chave vazada é **trocada imediatamente**.

## Comunicação

- Comunicação **somente via HTTPS** (SSL no Forge e na Vercel), com redirecionamento de HTTP para HTTPS.
- CORS restrito ao domínio do frontend.

## Proteção do representante

O sistema não pode, em hipótese alguma, levar o cliente de um representante a um concorrente ou a outro vendedor.

### Entre contas (concorrentes)
- O link público só dá acesso aos dados da conta que o gerou.
- O catálogo público **não tem links, busca ou listagem** que levem a outras contas. Não existe vitrine geral do SaaS.
- **Catálogos públicos não são indexados por buscadores** (`noindex` e `robots.txt`), para que um cliente não chegue ao catálogo de um concorrente pelo Google.
- **Produtos e fotos pertencem a cada conta** e não são compartilhados entre contas, mesmo que duas contas representem a mesma fábrica.

### Entre vendedores da mesma conta
- Cada link é amarrado ao **vendedor que o gerou**. Não é possível alterar o link para chegar ao link de outro vendedor.
- O catálogo público exibe **apenas o nome e o contato de quem gerou o link**, sem listar outros vendedores da conta.

## A definir

- Período de carência para exclusão de dados após encerramento da conta (proposta: 90 dias) e prazos legais de guarda (validar com advogado ou contador).
- Termos de Uso e Política de Privacidade.
- Cabeçalhos de segurança HTTP (CSP, HSTS etc.) — detalhar na implementação.
