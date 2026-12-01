#!/usr/bin/env bash
# Backup do banco MySQL/MariaDB (executar no servidor). Mantém os 14 mais recentes.
# Lê as credenciais do .env da aplicação; a senha vai por arquivo temporário (não aparece no "ps").
set -euo pipefail
APP_DIR="$(cd "$(dirname "$0")/.." && pwd)"
DEST="${BACKUP_DIR:-$HOME/backups}"
mkdir -p "$DEST" && chmod 700 "$DEST"

env_get() { grep -E "^$1=" "$APP_DIR/.env" | tail -1 | cut -d= -f2- | sed -E "s/^['\"](.*)['\"]$/\1/"; }

CNF="$(mktemp)"; trap 'rm -f "$CNF"' EXIT; chmod 600 "$CNF"
printf '[client]\nhost=%s\nport=%s\nuser=%s\npassword="%s"\n' \
  "$(env_get DB_HOST)" "$(env_get DB_PORT)" "$(env_get DB_USERNAME)" "$(env_get DB_PASSWORD)" > "$CNF"

FILE="$DEST/eclipse-$(date +%Y%m%d-%H%M%S).sql.gz"
mysqldump --defaults-extra-file="$CNF" --single-transaction --quick --routines --no-tablespaces "$(env_get DB_DATABASE)" | gzip > "$FILE"
chmod 600 "$FILE"
ls -1t "$DEST"/eclipse-*.sql.gz | tail -n +15 | xargs -r rm -f
echo "Backup criado: $FILE"
