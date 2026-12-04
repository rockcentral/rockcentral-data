#!/usr/bin/env bash
set -euo pipefail
repo="$(cd "$(dirname "$0")/../.." && pwd -P)"
src="$repo/site-packages/belfry-2026/public"
base="$(mktemp -d)"
trap 'rm -rf "$base"' EXIT
mkdir -p "$base/public_html/belfry/details"
cp "$src/index.php" "$base/public_html/belfry/index.php"
cp "$src/details/index.php" "$base/public_html/belfry/details/index.php"
form="$base/public_html/belfry/details/index.php"
briefing="$base/public_html/belfry/index.php"

php -l "$form"
php -l "$briefing"
php -r '$_SERVER["REQUEST_METHOD"]="GET"; require $argv[1];' "$form" > "$base/form.html"
grep -q 'Tell us about your evening' "$base/form.html"
grep -q 'Christmas at The Belfry' "$base/form.html"
grep -q 'action="/belfry/details/"' "$base/form.html"
! grep -q 'not configured yet' "$base/form.html"
! grep -q 'private editing link' "$base/form.html"

php -r '$_SERVER["REQUEST_METHOD"]="POST"; $_POST=["room"=>"The Christmas Room", "day_contact"=>"Private Person 07700 900000", "numbers"=>"40 guests", "avoid"=>"No office joke"]; require $argv[1];' "$form" > "$base/post.html"
test -f "$base/private/belfry-2026/details.json"
grep -q 'The Christmas Room' "$base/private/belfry-2026/details.json"
grep -q 'Private Person 07700 900000' "$base/private/belfry-2026/details.json"
php -r '$_SERVER["REQUEST_METHOD"]="GET"; require $argv[1];' "$briefing" > "$base/public.html"
grep -q 'The Christmas Room' "$base/public.html"
grep -q '40 guests' "$base/public.html"
! grep -q 'Private Person 07700 900000' "$base/public.html"
! grep -q 'No office joke' "$base/public.html"

php -r '$_SERVER["REQUEST_METHOD"]="GET"; require $argv[1];' "$form" > "$base/reopened.html"
grep -q 'The Christmas Room' "$base/reopened.html"
echo 'PASS: Belfry anonymous form GET, save, persistence, public-only briefing and repeat visit'
