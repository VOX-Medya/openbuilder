#!/bin/bash
# Usage: render-cases.sh <outdir> [urls file]   (site: OB_SITE_URL, or http://localhost:$WPPORT, default port 8080)
out=$1; list=${2:-$(dirname "$0")/cases-urls.txt}; mkdir -p "$out"
while read -r name path; do
  [ -z "$name" ] && continue
  curl -s -o "$out/$name.html" -w "$name %{http_code}\n" "${OB_SITE_URL:-http://localhost:${WPPORT:-8080}}$path"
done < "$list"
