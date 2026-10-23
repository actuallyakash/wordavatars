#!/usr/bin/env bash
#
# Builds an installable release zip at release/wordavatars-<version>.zip.
#
# Only runtime files go in: no dev tooling, JS sources or composer vendor/
# (there are no runtime composer dependencies). The version must agree across
# the plugin header, WORDAVATARS_VERSION, the readme Stable tag and
# package.json, or the build stops.
#
# Usage: npm run zip

set -euo pipefail

cd "$( dirname "$0" )/.."

header_version=$( sed -n 's/^ \* Version: *//p' wordavatars.php )
constant_version=$( sed -n "s/^define( 'WORDAVATARS_VERSION', '\(.*\)' );$/\1/p" wordavatars.php )
readme_version=$( sed -n 's/^Stable tag: *//p' readme.txt )
package_version=$( node -p "require( './package.json' ).version" )

if [ -z "$header_version" ]; then
	echo "Could not read Version from the wordavatars.php header." >&2
	exit 1
fi

for pair in "WORDAVATARS_VERSION:$constant_version" "readme.txt Stable tag:$readme_version" "package.json:$package_version"; do
	if [ "${pair##*:}" != "$header_version" ]; then
		echo "Version mismatch: plugin header is $header_version but ${pair%:*} is '${pair##*:}'." >&2
		exit 1
	fi
done

npm run build

stage=$( mktemp -d )
trap 'rm -rf "$stage"' EXIT

mkdir "$stage/wordavatars"
cp -R wordavatars.php uninstall.php readme.txt CREDITS.md src assets dist "$stage/wordavatars/"
find "$stage/wordavatars" -name .DS_Store -delete

mkdir -p release
zip_path="$PWD/release/wordavatars-$header_version.zip"
rm -f "$zip_path"
( cd "$stage" && zip -rq "$zip_path" wordavatars )

echo "Built $zip_path"
