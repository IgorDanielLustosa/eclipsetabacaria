# Publicação e manutenção (Hostinger)

## Estrutura no servidor

```
~/domains/eclipsetabacaria.com.br/
├── laravel/            clone do repositório + .env de produção (fora da web)
├── public_html  ->     symlink para laravel/public (único diretório servido)
└── public_html_bak/    conteúdo original do public_html
```

- **SSH:** host `eclipse` em `~/.ssh/config` (185.211.7.71, porta 65002, chave `~/.ssh/hostinger_eclipse`)
- **PHP:** selecione **8.3** no hPanel (Avançado > Configuração do PHP)
- **SSL/HTTPS:** ative o SSL gratuito no hPanel (Segurança > SSL). O `.htaccess` redireciona HTTP para HTTPS e remove o `www`

## Limitações da Hostinger e como foram contornadas

| Limitação | Solução |
|---|---|
| `proc_open`/`exec` desativados, inclusive no PHP via SSH | `composer install --no-scripts` seguido de `php artisan package:discover` |
| `symlink()` do PHP desativado | Links criados com `ln -s` no shell em vez de `php artisan storage:link` |
| Sem Node em produção | Build do Vite feito localmente e enviado por `scp` (`public/build` não é versionado) |
| Ferramenta Git do hPanel falha no Composer | Não use. Deploy somente pelo `deploy.sh` via SSH |
| Sem worker de fila persistente | O projeto não usa jobs assíncronos; `QUEUE_CONNECTION=database` fica disponível para uso futuro com cron |

## Deploy de uma nova versão

1. Faça commit e push para `main`.
2. Rode localmente, no Git Bash:
   ```bash
   ./deploy.sh
   ```
   O script faz o build, o `git pull` no servidor, envia `public/build`, roda `composer install`, `migrate --force` e os caches de config, rotas e views. O `.env` do servidor nunca é sobrescrito.
3. Confira: `curl -I https://eclipsetabacaria.com.br`

Antes de deploys com migrations, faça um backup manual (veja [BANCO-DE-DADOS.md](BANCO-DE-DADOS.md)).

## Variáveis de ambiente de produção

Use o `.env.example` como base. As obrigatórias são `APP_KEY` (gerada com `php artisan key:generate`), `APP_URL`, `DB_PASSWORD` e `APP_ENV=production` com `APP_DEBUG=false`. Depois de editar o `.env` do servidor:

```bash
ssh eclipse 'cd ~/domains/eclipsetabacaria.com.br/laravel && php artisan config:cache'
```

## E-mail (obrigatório para o cadastro de clientes)

Sem SMTP, os links de verificação e de recuperação de senha não chegam. No hPanel, em **E-mails**, crie uma caixa (por exemplo, `nao-responda@eclipsetabacaria.com.br`) e preencha no `.env` do servidor:

```dotenv
MAIL_MAILER=smtp
MAIL_SCHEME=smtps
MAIL_HOST=smtp.hostinger.com
MAIL_PORT=465
SMTP_USER=nao-responda@eclipsetabacaria.com.br
SMTP_PASS='senha-da-caixa'
MAIL_FROM_ADDRESS=nao-responda@eclipsetabacaria.com.br
MAIL_FROM_NAME="Eclipse Tabacaria"
STORE_NOTIFY_EMAIL=            # opcional: cópia dos novos pedidos e mensagens
```

Depois rode `php artisan config:cache`.

**E-mails automáticos** (template com a identidade da ECLIPSE, `resources/views/emails/message.blade.php`):

| Quando | Para quem |
|---|---|
| Cadastro | Cliente: link de confirmação do e-mail |
| Cadastro com e-mail já existente | Dono do e-mail: aviso (sem revelar a terceiros que a conta existe) |
| Esqueci minha senha | Cliente: link de redefinição (uso único) |
| Pedido feito (pelo site ou pela equipe) | Cliente: "Recebemos seu pedido #N" com itens, total e link de acompanhamento + cópia para `STORE_NOTIFY_EMAIL` |
| Formulário de contato | Remetente: confirmação com cópia da mensagem + cópia para `STORE_NOTIFY_EMAIL` (responder vai direto ao cliente) |

Os e-mails de pedido e de contato são enviados **depois** que a página responde ao cliente: falha ou lentidão do SMTP nunca travam o site. Toda falha fica em `storage/logs/laravel-AAAA-MM-DD.log` como `mail.failed` (sem conteúdo nem destinatário em claro).

## Tarefas agendadas (cron)

No hPanel, em **Avançado > Cron Jobs**, crie uma tarefa **a cada minuto**:

```
/usr/bin/php /home/u626313648/domains/eclipsetabacaria.com.br/laravel/artisan schedule:run
```

Ela executa diariamente a verificação de integridade da auditoria (`audit:verify`) e, a cada hora, a limpeza de tokens de senha expirados. Crie também a tarefa diária de backup (veja [BANCO-DE-DADOS.md](BANCO-DE-DADOS.md)).

## Primeiro acesso ao painel

```bash
ssh eclipse 'cd ~/domains/eclipsetabacaria.com.br/laravel && php artisan eclipse:create-admin seu-email@dominio.com'
```

O comando exibe uma senha aleatória **uma única vez**. Entre em `/entrar`, configure a verificação em duas etapas (obrigatória para o Super Administrador) com um aplicativo autenticador e troque a senha em **Minha conta**.

## Permissões

- `.env`: `600`
- `storage/` e `bootstrap/cache/`: graváveis pelo usuário (o `deploy.sh` ajusta)
- Nada além de `laravel/public` fica acessível pela web

## Logs e diagnóstico

- Logs da aplicação: `laravel/storage/logs/laravel-AAAA-MM-DD.log` (diários, 30 dias, nível `warning`)
- Ver as últimas linhas: `ssh eclipse 'tail -50 ~/domains/eclipsetabacaria.com.br/laravel/storage/logs/laravel-$(date +%F).log'`
- Modo de manutenção: `php artisan down` / `php artisan up`

## Reverter

- **Código:** no servidor, `git -C laravel checkout <commit>` e depois rode os caches novamente.
- **Site anterior:** `rm public_html && mv public_html_bak public_html`
