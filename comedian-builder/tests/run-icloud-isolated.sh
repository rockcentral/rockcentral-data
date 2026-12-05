#!/usr/bin/env bash
# Safe runner for the hosting-side Backstage iCloud test suite.
# Invoke: bash run-isolated.sh /absolute/path/to/staged-project
set -euo pipefail
umask 077
if [[ $# -ne 1 ]]; then echo 'Usage: run-isolated.sh STAGED_PROJECT_ROOT' >&2; exit 2; fi
stage="$(cd "$1" && pwd)"
[[ -f "$stage/tests/icloud-feed.php" && -f "$stage/src/bootstrap.php" ]] || { echo 'Missing staged iCloud test suite' >&2; exit 2; }
scratch="$(mktemp -d /tmp/rc-icloud-test.XXXXXXXX)"
trap 'rm -rf "$scratch"' EXIT
mkdir -p "$scratch/src" "$scratch/tests"
for file in "$stage"/src/*.php; do
  [[ "$(basename "$file")" == config.local.php ]] && continue
  cp "$file" "$scratch/src/"
done
cp "$stage/tests/icloud-feed.php" "$scratch/tests/icloud-feed.php"
[[ ! -e "$scratch/src/config.local.php" ]] || { echo 'Test cannot load production config' >&2; exit 3; }
env -u COMEDIAN_PRIVATE_ROOT php84 "$scratch/tests/icloud-feed.php"
