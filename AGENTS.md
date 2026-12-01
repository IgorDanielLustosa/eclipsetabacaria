# Regras do projeto ECLIPSE

- Stack: Laravel 13 + Inertia 3 + React 19/TypeScript + Tailwind 4. Hospedagem compartilhada Hostinger (sem Node em produção; `proc_open`, `exec` e `symlink` desativados no PHP).
- **Catálogo privado:** produtos, preços, categorias e imagens nunca aparecem em rotas públicas. Catálogo, carrinho e compras exigem o middleware `customer` (login + conta `active` + e-mail verificado + 18 anos recalculados + permissão).
- **Maioridade:** use somente `App\Support\Age` e `App\Rules\Adult` (cálculo por data; 29/02 → 01/03). Nunca confie em idade ou em caixa de confirmação vinda do navegador.
- **RBAC:** permissões definidas em `App\Support\PermissionCatalog` (rode o `RolesAndPermissionsSeeder` após alterar). Autorização sempre no servidor (`permission:` nas rotas + `requirePermission`/`hasPermission`). Regras anti-escalada ficam em `UserAdministration`.
- **Multi-loja:** controllers do painel estendem `AdminController` e usam `scoped()`/`ensureInStore()`; registro de outra loja responde 404. Nunca use `store_id` vindo do navegador.
- **Valores de pedido** são calculados em `CartService`/`OrderService`; status e totais só mudam via `forceFill` em serviços (sem mass assignment).
- **Auditoria:** models com o trait `Auditable` e a constante `AUDIT_MODULE`; eventos explícitos via `AuditLogger::log()`. Nunca registre segredos. `audit_logs` é append-only (sem rotas de edição/exclusão).
- Os dados do negócio (endereço, telefone, horários, regiões, textos) ficam em `site_settings`/`stores`/`delivery_zones` e são editados no painel. Nunca escreva esses dados fixos nos componentes.
- Só se publica um produto com `legal_status = approved` (CHECK constraint + model + validação).
- Imagens: disco privado, re-codificadas em WebP, servidas por `ProductImageController` com `Cache-Control: private`.
- Não guarde models Eloquent no cache (o Laravel 13 não desserializa objetos): guarde arrays. Listeners de eventos de model não podem retornar `false`.
- Antes de concluir uma alteração: `php artisan test`, `npm run typecheck`, `npm run build`, `vendor/bin/pint`. Deploy: `./deploy.sh` (veja `docs/DEPLOY.md`).
