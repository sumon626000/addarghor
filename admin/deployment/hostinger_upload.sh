#!/usr/bin/env bash
set -euo pipefail
umask 077

host="$(printf '%s' "$FTP_HOST" | sed -E 's/^[[:space:]]+|[[:space:]]+$//g; s,^(ftp|ftps|sftp)://,,; s,/$,,')"
ssh_username="${HOSTINGER_SSH_USERNAME:-$FTP_USERNAME}"
export ADDA_SSH_PASSWORD="${HOSTINGER_SSH_PASSWORD:-$FTP_PASSWORD}"
[[ "$host" =~ ^[A-Za-z0-9][A-Za-z0-9.-]*$ && "$ssh_username" =~ ^[A-Za-z0-9_.@-]+$ &&
   -n "$ADDA_SSH_PASSWORD" && "$HOSTINGER_DB_DATABASE" =~ ^[A-Za-z0-9_]+$ &&
   "$HOSTINGER_DB_USERNAME" =~ ^[A-Za-z0-9_]+$ && -n "$HOSTINGER_DB_PASSWORD" ]] || {
  echo 'Hostinger connection or MySQL settings are incomplete.'
  exit 1
}
if [[ "$HOSTINGER_DB_PASSWORD" == *"'"* || "$HOSTINGER_DB_PASSWORD" == *$'\n'* || "$HOSTINGER_DB_PASSWORD" == *$'\r'* ]]; then
  echo 'The MySQL password contains a character unsupported by this dotenv writer.'
  exit 1
fi

firebase_key="${HOSTINGER_FIREBASE_API_KEY:-}"
if [[ -n "$firebase_key" && ! "$firebase_key" =~ ^AIza[A-Za-z0-9_-]{35}$ ]]; then
  echo 'Firebase API key format is invalid.'
  exit 1
fi

work="$(mktemp -d)"
trap 'rm -rf -- "$work"' EXIT
ssh-keyscan -T 10 -p 65002 -t ed25519 "$host" >"$work/known_hosts" 2>/dev/null
fingerprint="$(ssh-keygen -lf "$work/known_hosts" | awk '{print $2}' | sort -u)"
[[ "$fingerprint" == 'SHA256:MoubkFsG1ghohLIaWfewjR8K/3ixLD9lloHmn22w86A' ]] || {
  echo 'Hostinger SSH host key differs from the connection check.'
  exit 1
}
printf '%s\n' '#!/usr/bin/env bash' 'printf "%s\n" "$ADDA_SSH_PASSWORD"' >"$work/askpass"
chmod 700 "$work/askpass"
export SSH_ASKPASS="$work/askpass" SSH_ASKPASS_REQUIRE=force
ssh_command=(
  ssh -T -p 65002 -o StrictHostKeyChecking=yes
  -o "UserKnownHostsFile=$work/known_hosts" -o ConnectTimeout=15
  -o NumberOfPasswordPrompts=1 -o PubkeyAuthentication=no
  -o PreferredAuthentications=password,keyboard-interactive
  -l "$ssh_username" "$host"
)

if ! "${ssh_command[@]}" 'test -d "$HOME/domains/addarghor.com/public_html" && printf "%s\n" "SSH and addarghor.com web root verified."'; then
  echo 'Verify that SSH Access is enabled and these credentials belong to the main hosting account for addarghor.com.'
  exit 1
fi

release="${HOSTINGER_REPAIR_RELEASE:-${GITHUB_RUN_ID:?}-${GITHUB_RUN_ATTEMPT:?}}"
[[ "$release" =~ ^[0-9]+-[0-9]+$ ]]
if [[ "${HOSTINGER_RESET_OWNER_PASSWORD:-false}" == true ]]; then
  [[ -n "${HOSTINGER_REPAIR_RELEASE:-}" && "${#HOSTINGER_OWNER_NEW_PASSWORD}" -ge 24 ]]
  owner_script="$(base64 -w0 admin/deployment/hostinger_reset_owner.php)"
  printf '%s' "$HOSTINGER_OWNER_NEW_PASSWORD" |
    "${ssh_command[@]}" "set -e; umask 077; base=\"\$HOME/.adda-releases/$release\"; cmp -s \"\$base/public/index.php\" \"\$HOME/domains/addarghor.com/public_html/index.php\"; cd \"\$base/admin/backend\"; script=\$(mktemp \"\$base/reset-owner-XXXXXXXX.php\"); trap 'rm -f -- \"\$script\"' EXIT; printf '%s' '$owner_script' | base64 -d >\"\$script\"; php \"\$script\""
  exit 0
fi
if [[ "${HOSTINGER_CREATE_OWNER:-false}" == true ]]; then
  [[ -n "${HOSTINGER_REPAIR_RELEASE:-}" && "${#HOSTINGER_OWNER_BOOTSTRAP_PASSWORD}" -ge 16 ]]
  owner_script="$(base64 -w0 admin/deployment/hostinger_owner.php)"
  printf '%s' "$HOSTINGER_OWNER_BOOTSTRAP_PASSWORD" |
    "${ssh_command[@]}" "set -e; umask 077; base=\"\$HOME/.adda-releases/$release\"; cmp -s \"\$base/public/index.php\" \"\$HOME/domains/addarghor.com/public_html/index.php\"; cd \"\$base/admin/backend\"; script=\$(mktemp \"\$base/owner-XXXXXXXX.php\"); trap 'rm -f -- \"\$script\"' EXIT; printf '%s' '$owner_script' | base64 -d >\"\$script\"; php \"\$script\""
  exit 0
fi
if [[ -z "${HOSTINGER_REPAIR_RELEASE:-}" ]]; then
  git archive HEAD admin | tar -x -C "$work"
  {
    printf '%s\n' 'APP_ENV=staging' 'APP_DEBUG=false' 'APP_URL=https://addarghor.com'
    printf '%s\n' 'APP_KEY=' 'DB_HOST=127.0.0.1' 'DB_PORT=3306'
    printf 'DB_DATABASE=%s\nDB_USERNAME=%s\n' "$HOSTINGER_DB_DATABASE" "$HOSTINGER_DB_USERNAME"
    printf "DB_PASSWORD='%s'\n" "$HOSTINGER_DB_PASSWORD"
    printf '%s\n' 'ADDA_ADMIN_ENABLED=true' 'ADDA_DEMO_ENABLED=false'
    printf '%s\n' 'ADDA_LIBRARY_ENABLED=true' 'ADDA_MEMBERSHIP_ENABLED=true'
  } >"$work/admin/backend/.env"

  if [[ -n "$firebase_key" ]]; then
    printf 'FIREBASE_API_KEY=%s\n' "$firebase_key" >"$work/admin/backend/.firebase-deploy"
  fi
  tar -C "$work" -czf - admin |
    "${ssh_command[@]}" "umask 077; mkdir -p \"\$HOME/.adda-releases\" && mkdir \"\$HOME/.adda-releases/$release\" && tar -xzf - -C \"\$HOME/.adda-releases/$release\""
  "${ssh_command[@]}" "bash -s -- $release" <admin/deployment/hostinger_publish.sh
fi
"${ssh_command[@]}" "bash -s -- $release" <admin/deployment/hostinger_public_permissions.sh

curl --fail --silent --show-error --retry 2 --max-time 25 \
  "https://addarghor.com/admin/login?deploy_check=$GITHUB_RUN_ID" -o "$work/login.html"
grep -qi 'filament' "$work/login.html"
curl --fail --silent --show-error --max-time 25 \
  "https://addarghor.com/css/filament/filament/app.css?deploy_check=$GITHUB_RUN_ID" -o /dev/null
echo 'Adda Er Ghor Admin responds at https://addarghor.com/admin/login.'
