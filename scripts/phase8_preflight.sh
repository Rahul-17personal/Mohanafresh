#!/usr/bin/env bash
set -euo pipefail

PROJECT_DIR="${1:-}"
if [[ -z "$PROJECT_DIR" || ! -d "$PROJECT_DIR" ]]; then
  echo "Usage: $0 /path/to/assembled-mohanafresh-project" >&2
  exit 2
fi
PROJECT_DIR="$(cd "$PROJECT_DIR" && pwd)"

fail() { echo "FAIL: $*" >&2; exit 1; }
pass() { echo "OK: $*"; }

command -v php >/dev/null 2>&1 || fail "PHP CLI is not installed"
PHP_VERSION="$(php -r 'echo PHP_VERSION;')"
php -r 'exit(version_compare(PHP_VERSION, "8.2.0", ">=") ? 0 : 1);' || fail "PHP 8.2+ required (found $PHP_VERSION)"
pass "PHP $PHP_VERSION"

for ext in pdo pdo_mysql mbstring openssl fileinfo; do
  php -m | grep -ixq "$ext" || fail "Required PHP extension missing: $ext"
done
pass "Required PHP extensions"

for dir in public_html app database storage; do
  [[ -d "$PROJECT_DIR/$dir" ]] || fail "Expected project directory missing: $dir"
done
pass "Expected application directories"

if [[ -e "$PROJECT_DIR/public_html/.env" || -e "$PROJECT_DIR/public_html/app" || -e "$PROJECT_DIR/public_html/database" || -e "$PROJECT_DIR/public_html/storage" ]]; then
  fail "Private configuration/application/database/storage appears inside public_html"
fi
pass "Private paths are outside public document root"

ENV_FILE="$PROJECT_DIR/.env"
if [[ -f "$ENV_FILE" ]]; then
  mode="$(stat -c '%a' "$ENV_FILE" 2>/dev/null || stat -f '%Lp' "$ENV_FILE" 2>/dev/null || true)"
  if [[ -n "$mode" ]] && (( (8#$mode & 0077) != 0 )); then
    fail ".env permissions are too broad ($mode); restrict access to the deployment user"
  fi
  if grep -Eq '^[[:space:]]*APP_KEY[[:space:]]*=[[:space:]]*["'\'']?["'\'']?[[:space:]]*$' "$ENV_FILE"; then
    fail "APP_KEY is empty"
  fi
  pass ".env exists outside public_html and has restrictive permissions"
else
  echo "WARN: .env not found at project root; verify the deployment's private configuration location"
fi

mapfile -t php_files < <(find "$PROJECT_DIR" -type f -name '*.php' -not -path '*/vendor/*' -not -path '*/storage/*' -print)
(("${#php_files[@]}" > 0)) || fail "No PHP files found; pass the fully assembled application directory"
for file in "${php_files[@]}"; do
  php -l "$file" >/dev/null || fail "PHP syntax error: $file"
done
pass "PHP syntax checked (${#php_files[@]} files)"

echo "Preflight passed. This is not a substitute for staging integration, security and browser tests."
