#!/usr/bin/env bash
set -euo pipefail

release="${1:?}"
[[ "$release" =~ ^[0-9]+-[0-9]+$ ]]
root="$HOME/domains/addarghor.com/public_html"
reference="$HOME/.adda-releases/$release/public"
for name in index.php .htaccess; do
  [[ -f "$root/$name" && ! -L "$root/$name" ]]
  cmp -s "$root/$name" "$reference/$name"
  chmod 644 "$root/$name"
done

if [[ -f "$reference/adda-admin-logo.png" ]]; then
  [[ -f "$root/adda-admin-logo.png" && ! -L "$root/adda-admin-logo.png" ]]
  cmp -s "$root/adda-admin-logo.png" "$reference/adda-admin-logo.png"
  chmod 644 "$root/adda-admin-logo.png"
fi

for assets in css fonts js; do
  [[ -d "$root/$assets" && ! -L "$root/$assets" && -d "$reference/$assets" ]]
  find "$reference/$assets" -type f -print0 |
    while IFS= read -r -d '' file; do
      published="$root/${file#"$reference/"}"
      [[ -f "$published" && ! -L "$published" ]]
      chmod 644 "$published"
    done
  find "$reference/$assets" -type d -print0 |
    while IFS= read -r -d '' directory; do
      published="$root/${directory#"$reference/"}"
      [[ -d "$published" && ! -L "$published" ]]
      chmod 755 "$published"
    done
done
echo 'Published entry point and static files have web-readable permissions.'
