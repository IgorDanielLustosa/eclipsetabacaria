# Banco de dados

MySQL 8.0.16+ ou MariaDB 10.4+ (produção: MariaDB 11.8 da Hostinger). O esquema é criado pelas migrations em `database/migrations`.

## Tabelas

| Tabela | Conteúdo | Destaques |
|---|---|---|
| `users` | Clientes e equipe | `email` único; `birthdate`; `status` (`pending_verification`, `active`, `suspended`, `blocked`, `disabled`); senha Argon2id; segredo 2FA criptografado |
| `site_settings` | Informações institucionais | Linha única (`CHECK id = 1`); `hours` em JSON |
| `categories` | Categorias de acessórios | UUID; `slug` único; índice `(sort_order, name)` |
| `products` | Produtos | UUID; FK `category_id` com `ON DELETE SET NULL`; `slug` único; índice `(published, legal_status, created_at)` |
| `delivery_zones` | Bairros, taxas e prazos | UUID; `CHECK fee >= 0`; índice `(active, sort_order)` |
| `contact_messages` | Mensagens do formulário | UUID; índices `(read, created_at)` e `created_at` |
| `stores` | Lojas (multi-tenant) | `slug` único; loja principal (`is_primary`) |
| `roles`, `permissions`, `permission_role` | RBAC | 7 perfis de sistema + perfis personalizados; permissões por módulo |
| `role_user` | Vínculo usuário–perfil–loja | `store_id` NULL = global (Super Admin, Cliente); único (usuário, perfil, loja) |
| `user_permissions` | Exceções individuais | `grant`/`revoke` por loja |
| `customer_addresses` | Endereços dos clientes | FK para o bairro atendido (`delivery_zone_id`) |
| `product_variations`, `product_addons` | Opções de produto | Preço próprio; estoque opcional por variação |
| `coupons` | Cupons | `code` único; percentual ou fixo; limite de usos e período |
| `carts`, `cart_items` | Carrinho persistente | Um por cliente; sobrevive à expiração da sessão |
| `orders`, `order_items`, `order_status_histories` | Pedidos | `public_id` UUID nas URLs; itens com snapshot de nome e preço; histórico de status |
| `deliveries`, `payments`, `order_reviews` | Entrega, pagamento, avaliação | Entregador atribuído; status do pagamento; nota de 1 a 5 |
| `audit_logs` | Auditoria append-only | Encadeamento `prev_hash`/`hash` (HMAC-SHA256), triggers que bloqueiam UPDATE/DELETE, índices por usuário, loja, ação, módulo e data |
| `sessions`, `cache`, `cache_locks`, `jobs`, `failed_jobs`, `password_reset_tokens` | Infraestrutura do Laravel | |

Os IDs em UUID mantêm a compatibilidade com o esquema original do Supabase.

## Regras de integridade

- **Status de conta, modalidade e totais de pedidos, preço e nota da avaliação** têm CHECK constraints no MySQL.
- **Pedidos e estoque:** criação e cancelamento em transação com `SELECT ... FOR UPDATE` no estoque e no cupom.
- **Publicação de produtos:** `CHECK (published = 0 OR legal_status = 'approved')` no MySQL. A mesma regra é reforçada no model (`Product::saving`) e na validação (`ProductRequest`).
- `legal_status` só aceita `pending`, `approved` ou `rejected` (CHECK + enum PHP).
- Limites de tamanho de texto aplicados nas colunas e nas Form Requests.
- A troca e a remoção de imagens de produto acontecem dentro de transação, e o arquivo antigo só é apagado depois que o banco confirma a alteração.

## Migração a partir do Supabase

Em 30/11/2026, as tabelas públicas do Supabase (`site_settings`, `categories`, `products` e `delivery_zones`) estavam vazias, então não havia conteúdo a migrar. As contas e as mensagens do Supabase não são acessíveis com a chave pública. Se for preciso recuperar mensagens antigas, exporte a tabela `contact_messages` pelo painel do Supabase (Table Editor > Export CSV) e importe pelo phpMyAdmin.

## Backups e recuperação

1. **Automático (Hostinger):** o hPanel mantém backups diários. Para restaurar: hPanel > Arquivos > Backups.
2. **Manual (recomendado antes de cada deploy com migrations):**
   ```bash
   ssh eclipse 'bash ~/domains/eclipsetabacaria.com.br/laravel/scripts/backup-db.sh'
   ```
   O script grava `~/backups/eclipse-AAAAMMDD-HHMMSS.sql.gz` e mantém os 14 mais recentes.
3. **Agendado:** no hPanel, em Avançado > Cron Jobs, crie uma tarefa diária com o comando:
   `bash /home/u626313648/domains/eclipsetabacaria.com.br/laravel/scripts/backup-db.sh`
4. **Restaurar um backup manual:**
   ```bash
   gunzip -c ~/backups/eclipse-XXXX.sql.gz | mysql -h 127.0.0.1 -u u626313648_eclipse -p u626313648_eclipse
   ```

As imagens dos produtos ficam em `laravel/storage/app/private/products` e entram no backup de arquivos da Hostinger.

## Crescimento

As consultas públicas usam índices compostos e cache. O painel limita a listagem de mensagens e de atividades às 200 mais recentes. Se o volume crescer muito, o próximo passo é paginação no painel.
