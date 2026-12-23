#!/bin/sh
# Builds a release zip of the committed HEAD without the .distignore entries.
# Default: the WordPress.org zip, which also leaves out the GitHub-only pages
# (README.md and docs/), the translation files and the Custom Code module. With "github" as the second argument: the GitHub
# release zip, which keeps them.
# Usage: sh tools/build-wporg.sh [output folder, default ~/Desktop] [wporg|github]
set -eu
root=$(cd "$(dirname "$0")/.." && pwd)
out=${1:-"$HOME/Desktop"}
kind=${2:-wporg}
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
if [ "$kind" != github ]; then
	rm -rf README.md docs
	# WordPress.org delivers translations as language packs; only the template stays.
	find languages -type f ! -name '*.pot' -exec rm -f {} +
	# The directory takes no plugins that let users insert scripts, so the Custom Code module stays out.
	# Modules::has_custom_code() sees that it is missing.
	rm -rf src/Widgets/CustomCode src/ThemeBuilder/Kit/Components/CustomCode
	rm -f src/Widgets/Effects/Custom_Code.php src/Widgets/Effects/Custom_Code_*.php
	# The header keeps WordPress.org updates away from the GitHub package; the directory's own package needs them.
	sed '/^ \* Update URI:/d' openbuilder.php > openbuilder.tmp && mv openbuilder.tmp openbuilder.php
	if grep -q 'Update URI' openbuilder.php; then echo "Update URI is still in the package" >&2; exit 1; fi
	if grep -rqE 'class Custom_Code|_elementor_code' src; then echo "Custom Code is still in the package" >&2; exit 1; fi
fi

if [ "$kind" = github ] && ! grep -q '^ \* Update URI: .*github.com/VOX-Medya/openbuilder$' openbuilder.php; then
	echo "The GitHub package has no Update URI: WordPress.org updates would remove Custom Code" >&2
	exit 1
fi

stable=$(sed -n 's/^Stable tag: *//p' readme.txt | tr -d '[:space:]')
[ "$stable" = "$version" ] || { echo "readme.txt Stable tag $stable is not the plugin version $version" >&2; exit 1; }

if [ "$kind" = github ]; then zip_file="$out/openbuilder-$version.zip"; else zip_file="$out/openbuilder-$version-wporg.zip"; fi
rm -f "$zip_file"
cd "$work" && zip -qr -X "$zip_file" openbuilder
size=$(wc -c < "$zip_file" | tr -d ' ')
echo "$zip_file: $size bytes, $(unzip -l "$zip_file" | tail -1 | awk '{print $2}') files"
[ "$kind" = github ] || [ "$size" -lt 10485760 ] || { echo "Over the 10 MB WordPress.org upload limit" >&2; exit 1; }
