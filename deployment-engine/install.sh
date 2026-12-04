#!/usr/bin/env bash
set -euo pipefail
umask 077
src="$(cd "$(dirname "$0")" && pwd -P)"
base="$(pwd -P)"
if [[ ! -d "$base/public_html" ]]; then
  echo 'Run from the account directory containing public_html' >&2
  exit 1
fi
private="$base/rockcentral-ops/engine"
public="$base/public_html/rc-ops"
mkdir -p "$private" "$private/queue" "$private/processed" "$private/failed" "$private/logs" "$private/staging" "$private/backups" "$public"
chmod 700 "$private" "$private/queue" "$private/processed" "$private/failed" "$private/logs" "$private/staging" "$private/backups"
# Apache needs directory traversal for the public entrypoints; keep private dirs 0700.
chmod 755 "$public"
cp "$src/lib.php" "$private/lib.php"
cp "$src/multiproject.php" "$private/multiproject.php"
cp "$src/worker.php" "$private/worker.php"
cp "$src/simulate-hook.php" "$private/simulate-hook.php"
cp "$src/public/hook.php" "$public/hook.php"
cp "$src/public/status.php" "$public/status.php"
cp "$src/public/.htaccess" "$public/.htaccess"
chmod 600 "$private/lib.php" "$private/multiproject.php" "$private/worker.php" "$private/simulate-hook.php"
chmod 644 "$public/hook.php" "$public/status.php" "$public/.htaccess"
if [[ ! -f "$private/config.php" ]]; then
  secret="$(/usr/bin/php -r 'echo bin2hex(random_bytes(32));')"
  cat > "$private/config.php" <<EOC
<?php
declare(strict_types=1);
return [
    'webhook_secret' => '$secret',
    'repository' => 'https://github.com/rockcentral/rockcentral-data.git',
    'source_branch' => 'feat/rewards-pre-registration-20261203',
    'document_root' => '$base/public_html',
];
EOC
  chmod 600 "$private/config.php"
  echo 'Created private webhook secret; never put it in GitHub or chat'
else
  echo 'Existing webhook secret preserved'
fi
/usr/bin/php -l "$private/multiproject.php"
/usr/bin/php -l "$private/lib.php"
/usr/bin/php -l "$private/worker.php"
/usr/bin/php -l "$private/simulate-hook.php"
/usr/bin/php -l "$public/hook.php"
/usr/bin/php -l "$public/status.php"
echo 'Installed; webhook still requires GitHub configuration'
