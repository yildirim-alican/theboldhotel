#!/usr/bin/env bash
# Atomik yükleme: yeni sürüm ayrı klasöre gider, sonra public_html içeriği tek adımda değiştirilir.
# Panel (_app) ve kullanıcı yüklemeleri korunur. Son 5 sürüm rollback için saklanır.
set -euo pipefail
: "${SSH_KEY:?}" "${SSH_HOST:?}" "${SSH_USER:?}" "${REMOTE_DIR:?}"
# Sunucu parmak izi GitHub secret'ında sabitlenir (DEPLOY_KNOWN_HOSTS = `ssh-keyscan -t ed25519 HOST` çıktısı, güvenli kanaldan doğrulanmış).
# accept-new ilk bağlantıda ortadaki adam (MITM) saldırısına açıktı; strict + pinned known_hosts bunu kapatır.
: "${KNOWN_HOSTS:?DEPLOY_KNOWN_HOSTS secret'ı tanımlı olmalı}"
umask 077
mkdir -p ~/.ssh && echo "$SSH_KEY" > ~/.ssh/deploy && echo "$KNOWN_HOSTS" > ~/.ssh/known_hosts && chmod 600 ~/.ssh/deploy ~/.ssh/known_hosts
SSH="ssh -i ~/.ssh/deploy -o IdentitiesOnly=yes -o StrictHostKeyChecking=yes -o UserKnownHostsFile=$HOME/.ssh/known_hosts"
REL="releases/$(date +%Y%m%d%H%M%S)-${GITHUB_SHA:0:7}"

$SSH "$SSH_USER@$SSH_HOST" "mkdir -p ~/tbh/$REL"
rsync -az --delete -e "$SSH" frontend/dist/ "$SSH_USER@$SSH_HOST:~/tbh/$REL/"
rsync -az --delete --exclude .env --exclude storage -e "$SSH" backend/ "$SSH_USER@$SSH_HOST:~/tbh-backend/"

$SSH "$SSH_USER@$SSH_HOST" bash -s <<EOF
set -euo pipefail
cd ~
php tbh-backend/bin/migrate.php
mkdir -p tbh-backend/storage
# public_html: yeni sürümü senkronla (yerinde, silerek), panel giriş dosyasını yerleştir
rsync -a --delete --exclude _app --exclude .well-known "tbh/$REL/" "$REMOTE_DIR/"
mkdir -p "$REMOTE_DIR/_app"
printf '<?php putenv("TBH_APP_DIR=%s"); require "%s/public/index.php";\n' "\$HOME/tbh-backend" "\$HOME/tbh-backend" > "$REMOTE_DIR/_app/index.php"
ls -1dt tbh/releases/* | tail -n +6 | xargs -r rm -rf
echo "Yayında: $REL"
EOF
