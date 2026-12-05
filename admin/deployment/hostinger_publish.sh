#!/usr/bin/env bash
set -euo pipefail
umask 077

release="${1:?}"
[[ "$release" =~ ^[0-9]+-[0-9]+$ ]]
base="$HOME/.adda-releases/$release"
root="$HOME/domains/addarghor.com/public_html"
[[ -d "$base/admin/backend" && -d "$root" ]]

shopt -s nullglob dotglob
placeholders=()
for file in "$root"/*; do
  case "${file##*/}" in
    .well-known) continue ;;
    default.php|index.html|index.php)
      if [[ -f "$file" && ! -L "$file" ]] && grep -qi 'coming soon' "$file" && grep -qi 'hostinger' "$file"; then
        placeholders+=("$file")
        continue
      fi
      ;;
  esac
  echo 'The web root contains existing site files. They were preserved.'
  exit 1
done

web="$base/public"
mkdir "$web"
bash "$base/admin/deployment/ADMIN_STAGE_SETUP.sh" "$web" --imported-schema

mkdir "$base/hostinger-placeholder"
for file in "${placeholders[@]}"; do
  mv -- "$file" "$base/hostinger-placeholder/"
done
if ! cp -R "$web/." "$root/"; then
  echo 'Public file publishing failed. The original placeholder is backed up in the private release directory.'
  exit 1
fi
echo 'Public admin files uploaded. The application and .env are in the private release directory.'
