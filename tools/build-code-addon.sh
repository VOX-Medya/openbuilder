#!/bin/sh
# Builds the "OpenBuilder Code" add-on zip from the committed HEAD: its main file (addons/openbuilder-code)
# plus the Custom Code module that tools/build-wporg.sh leaves out of the WordPress.org package.
# Needs WP-CLI for the translations. Usage: sh tools/build-code-addon.sh [output folder, default ~/Desktop]
set -eu
root=$(cd "$(dirname "$0")/.." && pwd)
out=$(cd "${1:-"$HOME/Desktop"}" && pwd)
work=$(mktemp -d)
trap 'rm -rf "$work"' EXIT
git -C "$root" archive --format=tar HEAD LICENSE languages addons/openbuilder-code src/Widgets/CustomCode \
	src/ThemeBuilder/Kit/Components/CustomCode src/Widgets/Effects | tar -x -C "$work"

addon="$work/openbuilder-code"
mv "$work/addons/openbuilder-code" "$addon"
mkdir -p "$addon/src/Widgets/Effects" "$addon/src/ThemeBuilder/Kit/Components" "$addon/languages"
mv "$work/LICENSE" "$addon/"
mv "$work/src/Widgets/CustomCode" "$addon/src/Widgets/"
mv "$work/src/ThemeBuilder/Kit/Components/CustomCode" "$addon/src/ThemeBuilder/Kit/Components/"
mv "$work"/src/Widgets/Effects/Custom_Code*.php "$addon/src/Widgets/Effects/"

# OpenBuilder's translations, cut down to the strings of these files.
wp i18n make-pot "$addon" "$work/addon.pot" --domain=openbuilder --skip-audit --quiet
for po in "$work"/languages/openbuilder-*.po; do
	locale=$(basename "$po" .po)
	locale=${locale#openbuilder-}
	cp "$po" "$addon/languages/openbuilder-code-$locale.po"
	wp i18n update-po "$work/addon.pot" "$addon/languages/openbuilder-code-$locale.po" --quiet
done
wp i18n make-mo "$addon/languages" --quiet
rm -f "$addon"/languages/*.po

version=$(sed -n "s/^ \* Version: *//p" "$addon/openbuilder-code.php" | tr -d '[:space:]')
zip_file="$out/openbuilder-code-$version.zip"
rm -f "$zip_file"
cd "$work" && zip -qr -X "$zip_file" openbuilder-code
echo "$zip_file: $(wc -c < "$zip_file" | tr -d ' ') bytes, $(unzip -l "$zip_file" | tail -1 | awk '{print $2}') files"
