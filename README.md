# ECLIPSE Tabacaria e Acessórios — site e delivery

Site institucional, loja virtual com catálogo privado e painel de gestão da **ECLIPSE Tabacaria e Acessórios** (Cidade Ocidental – GO).
Produção: <https://eclipsetabacaria.com.br>

- **Back-end:** Laravel 13 (PHP 8.3+), Eloquent, MySQL/MariaDB
- **Front-end:** Inertia.js 3 + React 19 + TypeScript, Tailwind CSS 4, Vite
- **Hospedagem:** Hostinger (compartilhada), deploy via SSH

O projeto foi migrado do Lovable (TanStack Start + Supabase) e não depende mais do Lovable nem do Supabase.

## Funcionalidades

| Área | Recursos |
|---|---|
| Site público | Início, Sobre, Atendimento (endereço, horários, mapa, regiões de entrega), Contato (WhatsApp e formulário), Termos e Privacidade. **Sem produtos nem preços.** |
| Contas | Cadastro de clientes **somente 18+** (idade calculada no servidor), verificação de e-mail, login com mostrar/ocultar senha, "lembrar-me", recuperação de senha, 2FA para a equipe |
| Loja (clientes aptos) | Catálogo privado com busca e categorias, variações e adicionais, carrinho no servidor, cupons, **entrega** (taxa por bairro) ou **retirada no local**, pagamento na entrega/retirada, acompanhamento, cancelamento e avaliação |
| Painel `/admin` | Visão geral, pedidos (máquina de estados), cozinha, entregas, produtos/estoque, cupons, regiões, relatórios, mensagens, usuários, funções e permissões, lojas, auditoria, configurações |
| Segurança | 7 perfis + RBAC granular, isolamento por loja, auditoria encadeada (HMAC), CSP, rate limiting e bloqueio temporário de abuso |

Detalhes em [docs/ACESSO-E-AUDITORIA.md](docs/ACESSO-E-AUDITORIA.md) e [docs/SEGURANCA.md](docs/SEGURANCA.md).

## Requisitos

- PHP 8.3+ com `pdo_mysql`, `mbstring`, `gd` (WebP), `fileinfo`, `zip`, `intl`, `sodium` (Argon2id)
- Composer 2 e Node.js 20+ (Node só é necessário para o build)
- MySQL 8.0.16+ ou MariaDB 10.4+ (em desenvolvimento, pode ser SQLite)

## Instalação local

```bash
git clone https://github.com/IgorDanielLustosa/eclipsetabacaria.git
cd eclipsetabacaria
composer install
npm ci
cp .env.example .env
php artisan key:generate
```

Ajuste o `.env` para desenvolvimento: `APP_ENV=local`, `APP_DEBUG=true`, `APP_URL=http://localhost:8000`, `SESSION_SECURE_COOKIE=false` e `DB_CONNECTION=sqlite` (ou MySQL). Com `MAIL_MAILER=log`, os e-mails (inclusive os links de verificação) aparecem em `storage/logs/laravel.log`.

```bash
touch database/database.sqlite        # se usar SQLite
php artisan migrate --seed            # cria tabelas, perfis e permissões
php artisan eclipse:create-admin voce@exemplo.com   # primeiro Super Admin (senha exibida uma vez)
npm run dev                           # terminal 1
php artisan serve                     # terminal 2 -> http://localhost:8000
```

## Testes e qualidade

```bash
php artisan test                      # 112 testes (autenticação, maioridade, RBAC, loja, auditoria, intrusão)
npm run typecheck                     # TypeScript
vendor/bin/pint --test                # padronização do código
vendor/bin/phpstan analyse            # análise estática (Larastan)
composer audit && npm audit           # vulnerabilidades em dependências
```

## Documentação

- [docs/ACESSO-E-AUDITORIA.md](docs/ACESSO-E-AUDITORIA.md): cadastro 18+, perfis e permissões, isolamento por loja, catálogo privado, compra, auditoria, como criar usuários, funções e lojas
- [docs/SEGURANCA.md](docs/SEGURANCA.md): relatório de segurança, testes de intrusão e riscos residuais
- [docs/ARQUITETURA.md](docs/ARQUITETURA.md): arquitetura e decisões técnicas
- [docs/BANCO-DE-DADOS.md](docs/BANCO-DE-DADOS.md): esquema, integridade e backups
- [docs/DEPLOY.md](docs/DEPLOY.md): publicação na Hostinger, e-mail, cron e manutenção

Nunca versione o `.env`. As credenciais de produção existem apenas no `.env` do servidor.
