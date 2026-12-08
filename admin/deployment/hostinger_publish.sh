#!/usr/bin/env bash
set -euo pipefail
umask 077

release="${1:?}"
[[ "$release" =~ ^[0-9]+-[0-9]+$ ]]
base="$HOME/.adda-releases/$release"
root="$HOME/domains/addarghor.com/public_html"
[[ -d "$base/admin/backend" && -d "$root" ]]

configure_firebase() {
  local backend="$base/admin/backend"
  local incoming="$backend/.firebase-deploy"
  [[ -f "$incoming" ]] || return 0
  sed -i '/^[[:space:]]*FIREBASE_API_KEY=/d' "$backend/.env"
  cat "$incoming" >>"$backend/.env"
  rm -f -- "$incoming"
}

shopt -s nullglob dotglob
# Upgrade only a web root that points to a previously verified Adda release.
active=""
if [[ -f "$root/index.php" && ! -L "$root/index.php" ]]; then
  for previous in "$HOME"/.adda-releases/*; do
    [[ "${previous##*/}" =~ ^[0-9]+-[0-9]+$ ]] || continue
    if cmp -s "$previous/public/index.php" "$root/index.php"; then
      active="$previous"
      break
    fi
  done
fi

if [[ -n "$active" ]]; then
  [[ -f "$active/admin/backend/.env" ]]
  backend="$base/admin/backend"
  # Keep the active application configuration and use the workflow's database credentials.
  db_config="$(grep -E '^DB_(DATABASE|USERNAME|PASSWORD)=' "$backend/.env")"
  sed -E '/^[[:space:]]*(export[[:space:]]+)?DB_(DATABASE|USERNAME|PASSWORD)[[:space:]]*=/d' \
    "$active/admin/backend/.env" >"$backend/.env"
  printf '\n%s\n' "$db_config" >>"$backend/.env"
  unset db_config
  sed -i -E '/^[[:space:]]*(export[[:space:]]+)?ADDA_(GROUP_CHAT_ENABLED|DIRECT_CHAT_ENABLED|DIRECT_CHAT_RETENTION_DAYS)[[:space:]]*=/d' "$backend/.env"
  printf '\n%s\n' 'ADDA_GROUP_CHAT_ENABLED=true' 'ADDA_DIRECT_CHAT_ENABLED=true' 'ADDA_DIRECT_CHAT_RETENTION_DAYS=30' >>"$backend/.env"
  configure_firebase
  web="$base/public"
  mkdir "$web"
  bash "$base/admin/deployment/ADMIN_STAGE_SETUP.sh" "$web" --navigation-upgrade
  cmp -s "$web/.htaccess" "$root/.htaccess"
  [[ -d "$root/css" && ! -L "$root/css" ]]

  # Prepare assets before switching the live entry point.
  for name in adda-admin.css adda-owner.css; do
    install -m 644 "$web/css/$name" "$root/css/.$name-$release"
    mv -fT -- "$root/css/.$name-$release" "$root/css/$name"
  done
  install -m 644 "$web/adda-admin-logo.png" "$root/.adda-admin-logo-$release"
  mv -fT -- "$root/.adda-admin-logo-$release" "$root/adda-admin-logo.png"
  pending="$(mktemp "$root/.adda-index.XXXXXXXX")"
  trap 'rm -f -- "$pending"' EXIT
  install -m 644 "$web/index.php" "$pending"
  mv -fT -- "$pending" "$root/index.php"
  verified=false
  for attempt in {1..8}; do
    if curl -fsS --max-time 10 "https://addarghor.com/admin/login?release=$release-$attempt" -o "$base/login-check.html" &&
       grep -q 'adda-language' "$base/login-check.html" &&
       curl -fsS --max-time 10 "https://addarghor.com/api/navigation?release=$release-$attempt" -o "$base/navigation-check.json" &&
       grep -q '"schema":1' "$base/navigation-check.json"; then
      verified=true
      break
    fi
    sleep 3
  done
  if [[ "$verified" != true ]]; then
    install -m 644 "$active/public/index.php" "$pending"
    mv -fT -- "$pending" "$root/index.php"
    echo 'The new login page failed verification. The previous entry point was restored.'
    exit 1
  fi
  echo 'Adda admin upgrade verified on addarghor.com.'
  exit 0
fi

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

configure_firebase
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
