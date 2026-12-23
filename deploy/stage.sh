#!/bin/sh
# Assembles the Railway build folder outside the repo: our theme and plugin, uploads, the database.
# Third-party plugins are downloaded by the Dockerfile at pinned versions.
# Usage: sh deploy/stage.sh <out-dir> <public-host>   e.g. com.techfieldsolution.com
set -eu
OUT=$1; PUBLIC_HOST=$2
ROOT=$(cd "$(dirname "$0")/.." && pwd)
SITE="$ROOT/app/public"
WP="${WP_CLI:-wp}"

rm -rf "$OUT"; mkdir -p "$OUT/wp-content/plugins" "$OUT/wp-content/themes" "$OUT/setup"
cp -r "$SITE/wp-content/plugins/com-core" "$OUT/wp-content/plugins/"
cp -r "$SITE/wp-content/themes/com-theme" "$OUT/wp-content/themes/"
cp -r "$SITE/wp-content/uploads" "$OUT/wp-content/"
rm -rf "$OUT/wp-content/uploads/elementor/css" "$OUT/wp-content/uploads/wc-logs"
cp "$SITE/.htaccess" "$OUT/"
cp "$ROOT/deploy/Dockerfile" "$ROOT/deploy/import.php" "$ROOT/deploy/start.sh" "$OUT/"
cp "$ROOT/setup/step8-performance.php" "$OUT/setup/"
printf '{"build":{"builder":"DOCKERFILE","dockerfilePath":"Dockerfile"}}\n' > "$OUT/railway.json"

# Database with the local host name replaced (serialization-safe); start.sh enforces HTTPS.
$WP search-replace 'concept-of-mathematics.local' "$PUBLIC_HOST" --all-tables-with-prefix --export="$OUT/site.sql" --quiet
echo "Staged $(du -sh "$OUT" | cut -f1) in $OUT"
