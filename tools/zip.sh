#!/usr/bin/env bash
# Builds the CSS and packs the theme as dist/ar-ascendancy.zip
# (upload it in WordPress under Appearance → Themes → Add New → Upload Theme).
set -euo pipefail
cd "$(dirname "$0")/.."
npx tailwindcss -i ar-ascendancy/src/theme.css -o ar-ascendancy/assets/css/theme.css --minify
npx esbuild ar-ascendancy/assets/js/theme.js --minify --target=es2017 --outfile=ar-ascendancy/assets/js/theme.min.js
mkdir -p dist
rm -f dist/ar-ascendancy.zip
zip -9 -rq dist/ar-ascendancy.zip ar-ascendancy -x '*.DS_Store' -x '*/node_modules/*' -x 'ar-ascendancy/src/*'
echo "dist/ar-ascendancy.zip ($(du -h dist/ar-ascendancy.zip | cut -f1))"
