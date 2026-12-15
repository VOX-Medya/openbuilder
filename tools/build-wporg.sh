#!/bin/sh
# Builds the WordPress.org zip of the committed HEAD: .distignore plus the
# GitHub-only pages (README.md and docs/), which WordPress.org does not need.
# Usage: sh tools/build-wporg.sh [output folder, default ~/Desktop]
set -eu
root=$(cd "$(dirname "$0")/.." && pwd)
out=${1:-"$HOME/Desktop"}
version=$(sed -n "s/^ \* Version: *//p" "$root/openbuilder.php" | tr -d '[:space:]')
work=$(mktemp -d)
trap 'rm -rf "$work"' EXIT

git -C "$root" archive --format=tar --prefix=openbuilder/ HEAD | tar -x -C "$work"
cd "$work/openbuilder"
# .distignore entries: "/x" is relative to the plugin root, anything else is a name pattern.
grep -v '^#' "$root/.distignore" | grep -v '^[[:space:]]*$' | while IFS= read -r entry; do
	case "$entry" in
		/*) rm -rf ".$entry" ;;
		*) find . -name "$entry" -exec rm -rf {} + ;;
	esac
done
rm -rf README.md docs

stable=$(sed -n 's/^Stable tag: *//p' readme.txt | tr -d '[:space:]')
[ "$stable" = "$version" ] || { echo "readme.txt Stable tag $stable is not the plugin version $version" >&2; exit 1; }

zip_file="$out/openbuilder-$version-wporg.zip"
rm -f "$zip_file"
cd "$work" && zip -qr -X "$zip_file" openbuilder
size=$(wc -c < "$zip_file" | tr -d ' ')
echo "$zip_file: $size bytes, $(unzip -l "$zip_file" | tail -1 | awk '{print $2}') files"
[ "$size" -lt 10485760 ] || { echo "Over the 10 MB WordPress.org upload limit" >&2; exit 1; }
