# ECLIPSE Tabacaria e Acessórios

Site institucional e painel administrativo da **ECLIPSE Tabacaria e Acessórios** (Cidade Ocidental – GO).
Produção: <https://eclipsetabacaria.com.br>

- **Back-end:** Laravel 13 (PHP 8.3+), Eloquent, MySQL/MariaDB
- **Front-end:** Inertia.js 3 + React 19 + TypeScript, Tailwind CSS 4, Vite
- **Hospedagem:** Hostinger (compartilhada), deploy via SSH

O projeto foi migrado do Lovable (TanStack Start + Supabase) e não depende mais de nenhum serviço do Lovable ou do Supabase.

## Funcionalidades

| Área | Recursos |
|---|---|
| Site público | Início (eclipse 3D com fallback em CSS), Sobre, Catálogo com busca e filtro por categoria, Detalhe do produto, Atendimento (endereço, horários, mapa, regiões de entrega), Contato (WhatsApp e formulário), Privacidade (LGPD), Termos |
| Conformidade | Confirmação de maioridade (somente `sessionStorage`), produtos publicados apenas com classificação jurídica **aprovada** |
| Painel `/admin` | Informações institucionais, categorias, produtos com imagem, regiões de entrega, mensagens, registro de atividades e usuários |
| Perfis | **Administrador**: tudo. **Editor**: conteúdo e mensagens, sem excluir mensagens, ver auditoria ou gerenciar usuários |

## Requisitos

- PHP 8.3+ com as extensões `pdo_mysql`, `mbstring`, `gd` (com WebP), `fileinfo`, `zip` e `intl`
- Composer 2
- Node.js 20+ e npm (só para o build do front-end)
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

Edite o `.env` para desenvolvimento:

```dotenv
APP_ENV=local
APP_DEBUG=true
APP_URL=http://localhost:8000
SESSION_SECURE_COOKIE=false
DB_CONNECTION=sqlite        # ou mysql com DB_* preenchidos
```

```bash
touch database/database.sqlite     # se usar SQLite
php artisan migrate
php artisan eclipse:create-admin voce@exemplo.com   # exibe uma senha gerada; troque-a no painel
npm run dev                        # terminal 1 (Vite com hot reload)
php artisan serve                  # terminal 2 -> http://localhost:8000
```

## Comandos úteis

| Comando | Para que serve |
|---|---|
| `php artisan test` | Testes automatizados (PHPUnit) |
| `npm run typecheck` | Checagem de tipos TypeScript |
| `npm run build` | Build de produção (`public/build`) |
| `php artisan eclipse:create-admin email [--password-stdin]` | Cria ou promove um administrador |
| `./deploy.sh` | Deploy na Hostinger via SSH (ver [docs/DEPLOY.md](docs/DEPLOY.md)) |

## Documentação

- [docs/ARQUITETURA.md](docs/ARQUITETURA.md): arquitetura, decisões técnicas e segurança
- [docs/BANCO-DE-DADOS.md](docs/BANCO-DE-DADOS.md): esquema, regras de integridade e backups
- [docs/DEPLOY.md](docs/DEPLOY.md): publicação, configuração da Hostinger e manutenção

## Segurança

Nunca versione o `.env`. As credenciais de produção existem apenas no `.env` do servidor.
Para relatar uma vulnerabilidade, fale diretamente com o responsável pelo projeto.
