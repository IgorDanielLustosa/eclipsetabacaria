#!/usr/bin/env bash
# =============================================================================
# Deploy do site ECLIPSE (Laravel + Inertia) para a Hostinger (hospedagem compartilhada).
#
# Estrutura no servidor (o código Laravel NUNCA fica exposto na web):
#   ~/eclipse-app/                                   -> aplicação Laravel (+ .env de produção)
#   ~/domains/eclipsetabacaria.com.br/public_html/   -> apenas o conteúdo de public/
#
# Pré-requisitos:
#   - Host "eclipse" configurado em ~/.ssh/config (chave ~/.ssh/hostinger_eclipse)
#   - ~/eclipse-app/.env já criado no servidor (não é enviado por este script)
#   - Node.js + npm/pnpm/yarn localmente; tar e ssh (Git Bash no Windows já possui)
#
# Uso:
#   ./deploy.sh              # build + envio + otimização (não altera o banco)
#   ./deploy.sh --migrate    # idem, e também roda "php artisan migrate --force"
# =============================================================================
set -euo pipefail

SSH_HOST="eclipse"
REMOTE_APP="eclipse-app"                                     # relativo ao $HOME remoto
REMOTE_PUBLIC="domains/eclipsetabacaria.com.br/public_html"  # relativo ao $HOME remoto
RUN_MIGRATIONS=false
[[ "${1:-}" == "--migrate" ]] && RUN_MIGRATIONS=true

cd "$(dirname "$0")"
log() { printf '\n\033[1;33m==> %s\033[0m\n' "$*"; }

# --- 1. Gerenciador de pacotes -----------------------------------------------
if [[ -f pnpm-lock.yaml ]]; then PM=pnpm; INSTALL="pnpm install --frozen-lockfile"
elif [[ -f yarn.lock ]]; then PM=yarn; INSTALL="yarn install --frozen-lockfile"
else PM=npm; INSTALL="npm ci"; fi
log "Gerenciador detectado: $PM"

# --- 2. Build do front-end ----------------------------------------------------
log "Instalando dependências e gerando build"
$INSTALL
$PM run build

# Laravel + Vite gera em public/build (não dist/ nem build/ na raiz).
BUILD_DIR="public/build"
[[ -f "$BUILD_DIR/manifest.json" ]] || { echo "Build não encontrado em $BUILD_DIR"; exit 1; }
log "Build gerado em $BUILD_DIR"

# --- 3. Envio (tar via SSH; rsync não está disponível no servidor) -----------
log "Enviando aplicação para ~/$REMOTE_APP"
tar -czf - \
  --exclude='./.git' --exclude='./.env' --exclude='./.env.*' \
  --exclude='./node_modules' --exclude='./vendor' --exclude='./.legacy-lovable' \
  --exclude='./storage' --exclude='./tests' --exclude='./public/hot' \
  --exclude='./database/*.sqlite' --exclude='./deploy.sh' \
  . | ssh "$SSH_HOST" "mkdir -p ~/$REMOTE_APP && tar -xzf - -C ~/$REMOTE_APP"

# --- 4. Passos no servidor ----------------------------------------------------
log "Configurando no servidor"
ssh "$SSH_HOST" RUN_MIGRATIONS="$RUN_MIGRATIONS" REMOTE_APP="$REMOTE_APP" REMOTE_PUBLIC="$REMOTE_PUBLIC" bash -s <<'REMOTE'
set -euo pipefail
APP=~/"$REMOTE_APP"
PUB=~/"$REMOTE_PUBLIC"
cd "$APP"
[[ -f .env ]] || { echo "ERRO: $APP/.env não existe. Crie-o antes do deploy."; exit 1; }

# Estrutura de storage (persistente entre deploys)
mkdir -p storage/app/private/products storage/framework/{cache/data,sessions,views} storage/logs bootstrap/cache
chmod -R u+rwX,go-rwx storage bootstrap/cache
chmod 600 .env

composer install --no-dev --optimize-autoloader --no-interaction --no-progress

php artisan down --retry=30 || true

# Publica somente public/ no document root
mkdir -p "$PUB"
rm -rf "$PUB/build"
cp -R public/. "$PUB/"
# index.php apontando para a aplicação fora do document root
sed -e "s#__DIR__.'/../#__DIR__.'/../../../$REMOTE_APP/#g" \
    -e 's#^\$app->handleRequest#$app->usePublicPath(__DIR__);\n$app->handleRequest#' \
    public/index.php > "$PUB/index.php"
rm -f "$PUB/default.php"   # página padrão da Hostinger

if [[ "$RUN_MIGRATIONS" == "true" ]]; then
  php artisan migrate --force
fi

php artisan optimize:clear
php artisan optimize          # config, rotas, views e eventos em cache

php artisan up
echo "Deploy concluído."
REMOTE

log "Pronto: https://eclipsetabacaria.com.br"
