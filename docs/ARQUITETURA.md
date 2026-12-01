# Arquitetura e decisões técnicas

## Antes e depois

| | Antes (Lovable) | Agora |
|---|---|---|
| Framework | TanStack Start (React SSR) em Cloudflare Workers via Lovable | Laravel 13 + Inertia.js 3 + React 19 |
| Banco | Supabase (PostgreSQL), acessado **direto do navegador**, protegido por RLS | MySQL/MariaDB da Hostinger, acessado **somente pelo servidor** |
| Autenticação | Supabase Auth, com cadastro público | Sessão do Laravel; contas criadas pelo administrador |
| Imagens | Bucket privado do Supabase com URLs assinadas | Disco privado (`storage/app/private`), servido por um controller com checagem de permissão |
| Assets da marca | CDN do Lovable (`/__l5e/assets-v1/...`) | `public/images` (WebP otimizado) |
| Telemetria | Scripts de erro e estatísticas do Lovable | Removida; logs do Laravel no servidor |
| Hospedagem | Lovable | Hostinger (compartilhada), deploy via SSH |

## ADR-001: Inertia.js + React como camada de interface

**Contexto.** O site original tem identidade visual rica (animações com framer-motion, cena 3D com three.js, componentes Radix) e um painel administrativo interativo. A migração precisava preservar o visual e rodar em hospedagem compartilhada, onde não há processo Node em produção.

**Opções avaliadas.**
- **Blade puro:** exigiria reescrever todas as animações e o painel em JS avulso, com alto risco de regressão visual.
- **Livewire:** bom para CRUD, mas reescreveria todo o front-end e não suporta bem a cena 3D nem as animações.
- **API REST + SPA separada:** duas aplicações, CORS e tokens; complexidade sem ganho para um site deste porte.
- **Inertia.js + React (escolhida):** reaproveita os componentes React originais quase sem mudanças, com roteamento, validação, autenticação e autorização 100% no Laravel. Não há API pública nem tokens no navegador, e o build é estático (Vite), o que é compatível com a Hostinger.

**Consequências.** As páginas são renderizadas no cliente. Para SEO, `title`, `description`, Open Graph, `canonical` e JSON-LD saem renderizados no servidor pelo Blade (`resources/views/app.blade.php`). O SSR do Inertia está desativado porque exigiria Node no servidor.

## ADR-002: sem camada de Repositories

Os controllers são finos e usam Eloquent com escopos (`Product::visible()`, `ordered()`), Form Requests para validação e um Service (`ProductImageService`) onde existe regra não trivial. Repositories acrescentariam indireção sem benefício neste domínio.

## ADR-003: contas criadas pelo administrador

O Supabase tinha cadastro público, e o primeiro usuário cadastrado virava administrador. Isso é arriscado em produção, porque qualquer pessoa poderia se cadastrar primeiro. Agora o primeiro administrador é criado por linha de comando (`php artisan eclipse:create-admin`) e os demais na aba **Usuários** do painel.

## Estrutura

```
app/
  Console/Commands/CreateAdmin.php      criação de administrador
  Enums/                                Role (admin, editor), LegalStatus
  Http/Controllers/                     PageController (site), ContactMessage, ProductImage, Auth/Login
  Http/Controllers/Admin/               Dashboard, Settings, Category, Product, DeliveryZone, Message, User
  Http/Middleware/                      HandleInertiaRequests (dados compartilhados), SecurityHeaders (CSP etc.)
  Http/Requests/                        validação (Form Requests)
  Models/ + Models/Concerns/            Eloquent + auditoria (LogsAdminActivity)
  Services/ProductImageService.php      upload seguro de imagens
resources/js/
  app.tsx                               bootstrap do Inertia (layout persistente)
  pages/                                uma página por rota
  components/site | admin | ui          componentes reutilizáveis
  layouts/SiteLayout.tsx                header, footer, age gate, toasts
routes/web.php                          todas as rotas
```

## Segurança implementada

| Ameaça | Medida |
|---|---|
| SQL Injection | Eloquent/Query Builder com bindings; nenhuma SQL concatenada com entrada do usuário |
| XSS | React escapa toda saída; sem `dangerouslySetInnerHTML`; JSON da página com `JSON_HEX_TAG`; CSP com nonce em `script-src` |
| CSRF | Token CSRF do Laravel (cookie `XSRF-TOKEN` enviado pelo Inertia) em todas as requisições que alteram dados |
| Força bruta | Login bloqueado após 5 tentativas por e-mail+IP (5 min) e 10 req/min por IP |
| Rate limiting | Contato: 3/min e 20/dia por IP. Painel: 120 req/min por usuário |
| Spam | Honeypot no formulário de contato |
| Autorização | Gates `staff` e `admin` aplicados nas rotas e nas Form Requests, sempre no servidor |
| Sessão | Cookies `HttpOnly`, `Secure`, `SameSite=Lax`, sessão criptografada e regenerada no login |
| Senhas | Bcrypt; mínimo de 10 caracteres com letras e números |
| Uploads | Somente JPG/PNG/WEBP de até 5 MB. A imagem é **re-codificada em WebP pelo GD**, o que remove EXIF/GPS e qualquer payload embutido. Fica em disco privado com nome UUID |
| Dados sensíveis | `.env` fora do Git e com `chmod 600`; código fora do document root; `.htaccess` bloqueia arquivos ocultos; `APP_DEBUG=false` |
| Cabeçalhos | CSP, HSTS, `X-Frame-Options: DENY`, `X-Content-Type-Options`, `Referrer-Policy`, `Permissions-Policy`, `COOP` |
| Erros | Páginas de erro amigáveis, sem stack trace em produção; logs diários em `storage/logs` |
| Auditoria | Toda criação, edição e exclusão feita por usuário logado é registrada em `admin_activities` |
| CORS | Não há API pública; as requisições são same-origin e nenhuma origem externa é liberada |

## Performance

- Catálogo público e informações institucionais ficam em cache (10 min / 1 h) e são invalidados automaticamente ao salvar.
- O painel carrega só os dados da aba ativa (partial reloads do Inertia).
- Code splitting por página. three.js fica num chunk separado, carregado sob demanda, com fallback em CSS em aparelhos fracos ou com `prefers-reduced-motion`.
- Imagens convertidas para WebP: logo de 2 MB → 150 KB; imagens de produtos limitadas a 1600 px.
- Assets do Vite com `Cache-Control: immutable` de 1 ano e compressão `deflate`.
- Índices compostos para as consultas públicas, `Model::shouldBeStrict()` em desenvolvimento (detecta N+1) e caches de config, rotas e views em produção.

## ADR-004: plataforma de delivery com catálogo privado

**Contexto.** O site passou a vender on-line, com a exigência de que somente clientes maiores de 18 anos, com e-mail verificado e login ativo, vejam produtos e comprem.

**Decisão.** Manter o monólito Laravel + Inertia (sem API pública separada) e acrescentar:
- RBAC próprio com perfis por loja (`role_user.store_id`) e exceções individuais, sem pacote externo, para deixar as regras de hierarquia e anti-escalada explícitas no código;
- isolamento por loja na camada de controllers (`AdminController`) e de serviços;
- máquina de estados de pedidos em `OrderService`;
- carrinho persistido no servidor;
- auditoria append-only com cadeia HMAC.

**Consequências.** Todas as regras ficam no servidor e são cobertas por testes (`tests/Feature`). Detalhes em [ACESSO-E-AUDITORIA.md](ACESSO-E-AUDITORIA.md) e [SEGURANCA.md](SEGURANCA.md). O ADR-003 foi substituído: agora existe cadastro público, mas **somente de clientes 18+**; a equipe continua sendo criada pelo painel ou pela linha de comando.
