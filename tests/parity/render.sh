#!/bin/bash
# Usage: render.sh <outdir>   (site: OB_SITE_URL or http://localhost:$WPPORT)
out=$1; mkdir -p "$out"
while read -r name path; do
  [ -z "$name" ] && continue
  curl -s -o "$out/$name.html" -w "$name %{http_code}\n" "${OB_SITE_URL:-http://localhost:${WPPORT:-8080}}$path"
done < urls.txt
