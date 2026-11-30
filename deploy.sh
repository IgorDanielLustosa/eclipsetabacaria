#!/usr/bin/env bash
# =============================================================================
# Deploy do site ECLIPSE (Laravel + Inertia) na Hostinger, somente via SSH.
#
# Estrutura no servidor:
#   ~/domains/eclipsetabacaria.com.br/laravel/        -> clone do repositório (+ .env)
#   ~/domains/eclipsetabacaria.com.br/public_html     -> symlink para laravel/public
#   ~/domains/eclipsetabacaria.com.br/public_html_bak -> public_html original (1º deploy)
#
# O código Laravel fica fora do document root; só laravel/public é servido.
#
# Pré-requisitos:
#   - Host "eclipse" em ~/.ssh/config (chave ~/.ssh/hostinger_eclipse)
#   - laravel/.env no servidor. No 1º deploy, se não existir, é copiado de
#     ~/eclipse-app/.env (se houver). O .env do servidor NUNCA é sobrescrito.
#   - Node.js/npm localmente (build do Vite), ssh e scp.
#
# Uso: ./deploy.sh
# =============================================================================
set -euo pipefail

SSH_HOST="eclipse"
REPO_URL="https://github.com/IgorDanielLustosa/eclipsetabacaria.git"
BRANCH="main"
DOMAIN_DIR="domains/eclipsetabacaria.com.br"   # relativo ao $HOME remoto
APP_DIR="$DOMAIN_DIR/laravel"

cd "$(dirname "$0")"
log() { printf '\n\033[1;33m==> %s\033[0m\n' "$*"; }

# Avisa se há alterações locais não publicadas (o servidor usa o que está no GitHub).
if [[ -n "$(git status --porcelain)" ]] || [[ "$(git rev-parse HEAD)" != "$(git rev-parse "origin/$BRANCH" 2>/dev/null)" ]]; then
  echo "AVISO: há alterações locais não enviadas ao GitHub; o servidor receberá a versão de origin/$BRANCH."
fi

# --- a) Build local do front-end (Vite) ----------------------------------------
if [[ -f vite.config.js || -f vite.config.ts ]]; then
  log "Build do front-end (npm ci && npm run build)"
  npm ci
  npm run build
  [[ -f public/build/manifest.json ]] || { echo "ERRO: public/build/manifest.json não gerado."; exit 1; }
fi

# --- b) Clone (1ª vez) ou pull -----------------------------------------------
log "Atualizando código no servidor"
ssh "$SSH_HOST" REPO_URL="$REPO_URL" BRANCH="$BRANCH" APP_DIR="$APP_DIR" bash -s <<'REMOTE'
set -euo pipefail
cd ~
if [[ -d "$APP_DIR/.git" ]]; then
  git -C "$APP_DIR" fetch --quiet origin "$BRANCH"
  git -C "$APP_DIR" checkout --quiet "$BRANCH"
  git -C "$APP_DIR" pull --ff-only --quiet origin "$BRANCH"
else
  git clone --quiet --branch "$BRANCH" "$REPO_URL" "$APP_DIR"
fi
git -C "$APP_DIR" log -1 --oneline
REMOTE

# --- c) Envio do build ----------------------------------------------------------
if [[ -d public/build ]]; then
  log "Enviando public/build"
  ssh "$SSH_HOST" "rm -rf ~/$APP_DIR/public/build"
  scp -q -r public/build "$SSH_HOST:$APP_DIR/public/build"
fi

# --- d/e/f) Passos no servidor --------------------------------------------------
log "Instalação e otimização no servidor"
ssh "$SSH_HOST" DOMAIN_DIR="$DOMAIN_DIR" APP_DIR="$APP_DIR" bash -s <<'REMOTE'
set -euo pipefail
cd ~/"$APP_DIR"

# f) .env do servidor: nunca sobrescrito.
if [[ ! -f .env ]]; then
  if [[ -f ~/eclipse-app/.env ]]; then
    cp -n ~/eclipse-app/.env .env
    echo ".env copiado de ~/eclipse-app/.env"
  else
    echo "ERRO: crie ~/$APP_DIR/.env (baseado em .env.example) antes do deploy."; exit 1
  fi
fi
chmod 600 .env

mkdir -p storage/app/private/products storage/app/public storage/framework/{cache/data,sessions,views} storage/logs bootstrap/cache
chmod -R u+rwX storage bootstrap/cache

# d) Dependências, banco e caches
# A Hostinger desativa proc_open/exec/symlink no PHP. O Composer instala os pacotes
# (extração interna de zip), mas não consegue executar os scripts pós-instalação;
# por isso --no-scripts + package:discover executado diretamente.
composer install --no-dev --optimize-autoloader --no-interaction --no-progress --no-scripts
php artisan package:discover --ansi
php artisan migrate --force
php artisan config:cache
php artisan route:cache
php artisan view:cache
# Equivalente a "php artisan storage:link" (a função symlink() do PHP está desativada).
[[ -L public/storage ]] || ln -s ../storage/app/public public/storage

# e) 1º deploy: public_html passa a ser um link para laravel/public
cd ~/"$DOMAIN_DIR"
if [[ ! -L public_html ]]; then
  if [[ -e public_html_bak ]]; then
    echo "ERRO: public_html_bak já existe; verifique manualmente antes de continuar."; exit 1
  fi
  mv public_html public_html_bak
  ln -s laravel/public public_html
  echo "public_html -> laravel/public (original em public_html_bak)"
fi
echo "Deploy concluído."
REMOTE

log "Pronto: https://eclipsetabacaria.com.br"
