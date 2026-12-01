# Acesso, maioridade, catálogo privado e auditoria

## 1. Fluxo do cliente

1. O visitante só vê o site institucional (início, sobre, atendimento, contato, termos e privacidade). Nenhuma rota pública devolve produtos, preços, categorias, imagens ou promoções.
2. **Cadastro** (`/cadastro`): nome, e-mail, telefone, data de nascimento, senha e confirmação, além de três caixas obrigatórias ("Confirmo que tenho 18 anos ou mais", Termos e Privacidade). O perfil **Cliente** é atribuído pelo servidor; qualquer `role`, `status` ou `permissions` enviado no formulário é ignorado.
3. O servidor valida a data e **calcula a idade** (ver seção 2). Menores de 18 anos são recusados com a mensagem: *"Você precisa ter 18 anos ou mais para criar uma conta nesta plataforma."*
4. A conta é criada como `pending_verification`, e um **link assinado** com validade de 60 minutos é enviado por e-mail.
5. O link marca o e-mail como verificado e muda o status para `active`. Ele **não inicia sessão**.
6. O cliente entra em `/entrar`. A cada requisição ao catálogo, ao carrinho e às compras, o servidor confere: login, conta `active`, e-mail verificado, **idade recalculada a partir da data salva** e permissão `catalog.view`/`shop.purchase`.

Status de conta: `pending_verification`, `active`, `suspended`, `blocked` e `disabled`. Se uma conta deixa de estar ativa, a sessão é encerrada na próxima requisição e as sessões salvas no banco são apagadas.

## 2. Regra de maioridade (`App\Support\Age`)

- A data é aceita somente no formato `AAAA-MM-DD`, existente no calendário (`checkdate`). Ficam de fora datas como 30/02, datas futuras e anos anteriores a 1900.
- A idade **não** é calculada pela diferença entre os anos. A pessoa é maior quando `data de nascimento + 18 anos ≤ hoje`, comparando dia, mês e ano.
- **Nascidos em 29/02:** como 18 não é múltiplo de 4, o 18º aniversário nunca cai em ano bissexto. Adota-se **01/03** (critério conservador: nunca libera antes de completar 18 anos inteiros).
- A verificação acontece na validação (`App\Rules\Adult`), de novo no controller e em **toda** requisição da área do cliente (`EnsureEligibleCustomer`) e do checkout (`OrderService`). A caixa de confirmação é complementar e nunca substitui o cálculo.
- O cliente não altera a própria data de nascimento. A correção é feita apenas pelo Super Administrador, com justificativa obrigatória, confirmação de senha, revalidação 18+ e registro crítico na auditoria (o valor da data não é gravado no log).
- A data de nascimento autodeclarada **não** é prova documental. O sistema já está preparado para integrar um provedor de verificação de identidade, e a idade também é conferida com documento na entrega ou na retirada.

## 3. Perfis (RBAC)

| Nível | Perfil | Escopo | Resumo |
|---|---|---|---|
| 100 | Super Administrador | Global | Tudo, inclusive lojas, funções, auditoria global e integridade. 2FA obrigatório. |
| 80 | Proprietário | Loja | Pedidos, cozinha, produtos, cupons, entregas, relatórios, financeiro, equipe e auditoria da loja |
| 60 | Gerente | Loja | Operação: pedidos, produtos (criar e editar), entregas, equipe de nível inferior, relatórios operacionais |
| 40 | Atendente | Loja | Pedidos (ver, criar e atualizar), consulta de clientes, mensagens |
| 30 | Cozinha | Loja | Fila de produção, sem dados pessoais nem valores |
| 20 | Entregador | Loja | Somente as entregas atribuídas a ele |
| 10 | Cliente | Global | Catálogo privado, carrinho, pedidos próprios, endereços |

As permissões são granulares (`orders.view`, `products.update`, `finance.refund`, `audit.export` etc.) e ficam definidas em um só lugar: `app/Support/PermissionCatalog.php`. A matriz completa aparece no painel, em **Funções e permissões**.

**Exceções individuais:** em **Usuários**, botão de chave, é possível conceder ou revogar permissões para um usuário na loja ativa. Para isso, é preciso ter `users.manage`, a permissão delegada (ninguém delega o que não possui) e informar um motivo.

**Regras anti-escalada** (`App\Services\UserAdministration`):
- ninguém altera o próprio perfil, permissões ou status;
- só se gerencia quem tem nível inferior na mesma loja;
- só se atribui perfil de nível inferior ao próprio;
- o Super Administrador só é atribuído por outro Super Administrador (ou pelo comando no servidor);
- clientes (globais) só são geridos pelo Super Administrador;
- perfis de sistema não são editáveis pela interface; perfis personalizados ficam entre os níveis 11 e 79;
- alterar perfis, permissões, status, lojas e funções, ou registrar reembolsos, exige **senha confirmada nos últimos 15 minutos**. Todas essas mudanças encerram as sessões do usuário afetado e são auditadas como críticas.

### Como fazer

- **Primeiro Super Admin:** `php artisan eclipse:create-admin email@dominio` no servidor (via SSH). A configuração do 2FA é exigida no primeiro acesso.
- **Criar loja:** Painel → Lojas (Super Admin).
- **Vincular equipe a uma loja:** selecione a loja no topo do painel → Usuários → "Novo usuário da equipe" com o perfil desejado. Para adicionar ou trocar perfis de alguém, use o ícone de perfis.
- **Criar função:** Painel → Funções e permissões → "Nova função" (Super Admin).
- **Nova permissão/módulo:** inclua a chave em `PermissionCatalog::PERMISSIONS`, atribua aos perfis em `ROLES` e rode `php artisan db:seed --class=RolesAndPermissionsSeeder` (idempotente).

## 4. Isolamento por loja (multi-tenant)

- Os dados operacionais (`products`, `categories`, `delivery_zones`, `orders`, `coupons`) têm `store_id`.
- A loja ativa do painel vem da sessão, mas é **sempre revalidada** contra os vínculos do usuário em `role_user` (`StoreContext`). Nunca se confia em `store_id` vindo do navegador.
- Todos os controllers do painel herdam de `AdminController`. Toda consulta usa `scoped()`, e todo registro passa por `ensureInStore()`; um registro de outra loja responde **404**, sem revelar se existe.
- Pedidos usam `public_id` (UUID) nas URLs. O número sequencial não serve como identificador.
- O cliente só acessa os próprios pedidos, endereços e carrinho, sempre consultados pelo usuário autenticado.
- O entregador só vê e atualiza entregas com `courier_id` igual ao seu (exceto quem tem `deliveries.manage`).
- A cozinha recebe uma visão reduzida do pedido (`OrderResource::forKitchen`), sem nome, endereço, telefone ou valores.

## 5. Catálogo, imagens e cache

- As imagens ficam em `storage/app/private/products` (fora de `public/`), com nome UUID, **re-codificadas em WebP** (o que remove metadados e qualquer payload embutido).
- Elas são servidas por `/media/produtos/{uuid}` somente para clientes aptos (com o produto publicado) ou para a equipe com `products.view` na loja. Visitantes recebem redirecionamento para o login; quem não está autorizado recebe 404.
- Cabeçalhos: `Cache-Control: private` (a CDN da Hostinger não pode armazenar), `Vary: Cookie` e `X-Robots-Tag: noindex`. As páginas do catálogo e do painel usam `private, no-store` e `noindex, nofollow`.
- O `robots.txt` bloqueia as áreas privadas. Não há sitemap de produtos, e os metadados públicos (Open Graph) não citam produtos.
- A rota padrão do Laravel `storage/{path}`, que serve o disco privado, está **desativada** (`config/filesystems.php`).

## 6. Compra

- Somente clientes aptos (ver seção 1) acessam o carrinho e o checkout. Visitantes recebem 302 para o login ou 401 em JSON.
- O carrinho fica **no servidor** (`carts`/`cart_items`). Se a sessão expirar, ele é preservado e só pode ser finalizado depois de um novo login.
- O navegador envia apenas IDs e quantidades. **Preço, variação, adicionais, cupom, taxa de entrega e total são recalculados no servidor.** Campos como `price`, `total`, `user_id` e `status` enviados pelo navegador são ignorados.
- **Entrega:** o endereço precisa pertencer ao cliente e estar num bairro ativo da loja; a taxa e o prazo vêm do cadastro da região. **Retirada:** mostra o endereço, o horário e o tempo de preparo da loja, sem taxa.
- O pedido é criado numa transação com `lockForUpdate` no estoque e no cupom (evita vender acima do estoque). O cancelamento devolve o estoque e o uso do cupom.
- **Máquina de estados** (`OrderService::TRANSITIONS`), com validação por modalidade e por permissão:
  `pending → confirmed → preparing → ready_for_pickup → picked_up` (retirada) ou `preparing → awaiting_courier → courier_assigned → collected → in_transit → delivered` (entrega). O cancelamento é possível até `preparing`: pelo cliente apenas enquanto `pending`; pela equipe com `orders.cancel`, mediante motivo.
- **Pagamento:** na entrega ou na retirada (Pix, dinheiro ou cartão). A equipe registra o pagamento recebido (`finance.manage`) e os reembolsos (`orders.refund`, com senha confirmada e motivo). Pagamento on-line exige contratar um gateway (pendência externa).

## 7. Auditoria (`audit_logs`)

**O que é registrado:**
- **Autenticação e segurança:** login, logout, falha de login, bloqueio por tentativas, cadastro, verificação de e-mail, recuperação e troca de senha, 2FA e reautenticação.
- **Acessos:** acessos negados (403) e atividade suspeita.
- **Alterações em entidades:** toda criação, edição e exclusão feita por usuário autenticado, com **valores anteriores e posteriores**. Isso cobre produtos, preços, estoque, categorias, cupons, regiões, pedidos, pagamentos, entregas, usuários, lojas e configurações.
- **Ações de gestão:** cancelamentos e reembolsos (com motivo), mudanças de perfis e permissões, consultas, detalhes e exportações da auditoria, e exportação de relatórios.

**Campos de cada registro:** usuário (ID, nome e perfil **no momento da ação**), "em nome de" (`on_behalf_of_id`, para pedidos registrados pela equipe), loja, ação, módulo, entidade e ID, descrição, valores antes e depois, resultado (`success`/`failure`/`denied`), indicação de ação crítica, motivo, IP, user-agent, metadados, `prev_hash` e `hash`.

**O que nunca é registrado:** senhas, tokens, segredos de 2FA, códigos de recuperação e cookies. A data de nascimento aparece apenas como `[protegido]`, e e-mails de logins com falha são guardados como hash SHA-256.

**Proteção contra adulteração:**
1. O model `AuditLog` lança exceção em `update` e `delete`, e não existe rota de edição ou exclusão.
2. **Triggers no banco** bloqueiam `UPDATE` e `DELETE` na tabela (MariaDB/MySQL e SQLite).
3. **Encadeamento HMAC-SHA256:** cada registro guarda o hash do anterior, e a chave deriva da `APP_KEY`. `php artisan audit:verify` (agendado diariamente) e o botão "Verificar integridade" do painel recalculam a cadeia e apontam o primeiro registro alterado ou removido.

**Limites (sem promessa de imutabilidade absoluta):** quem tem acesso administrativo ao banco **e** à `APP_KEY` pode remover os triggers e reescrever a cadeia inteira. Para imutabilidade forte, exporte periodicamente a auditoria (CSV) ou o hash do último registro para um armazenamento externo WORM/append-only (por exemplo, S3 Object Lock). A arquitetura está pronta para isso, mas o serviço externo precisa ser contratado. Os backups diários (`scripts/backup-db.sh`) também preservam o histórico.

**Painel** (`/admin/auditoria`):
- indicadores: total de registros, últimas 24 h, usuários ativos, logins com falha, acessos negados, ações críticas, alterações de permissões e financeiras, atividades suspeitas;
- filtros: usuário, perfil, loja, módulo, ação, resultado, período, IP, ID da entidade e somente críticas;
- detalhe com comparação lado a lado dos valores anteriores e posteriores;
- exportação em CSV, Excel (.xls) e PDF (página de impressão), com controle por `audit.export` e auditoria de cada exportação (formato, filtros e quantidade).

O Super Administrador vê tudo, inclusive as próprias ações; o Proprietário vê apenas os registros da sua loja.

## 8. Comportamento suspeito

- **Login:** 5 tentativas por e-mail e IP a cada 15 minutos; 10 por minuto e 100 por hora por IP. Os bloqueios são registrados como críticos.
- **Acessos negados:** 20 negativas do mesmo IP em 10 minutos geram **bloqueio temporário de 15 minutos** (HTTP 429) e o evento crítico `security.suspicious_activity`, exibido em destaque no painel. Não há bloqueio permanente automático, para evitar negação de serviço contra usuários legítimos.
- **Limites por área:** cadastro, recuperação de senha, verificação de e-mail, 2FA, contato, checkout, painel e exportações têm rate limit próprio.
