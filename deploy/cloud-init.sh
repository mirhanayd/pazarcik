#!/bin/bash
export GITHUB_TOKEN="BURAYA_GITHUB_TOKEN"
export ADMIN_EMAIL="BURAYA_E_POSTA"
export ADMIN_PASSWORD="BURAYA_EN_AZ_8_KARAKTER_SIFRE"
export DOMAIN=""

command -v git > /dev/null || { apt-get update -y && apt-get install -y git; }
for _ in $(seq 1 20); do
    [ -d /opt/pazarcik/.git ] && break
    git clone "https://mirhanayd:${GITHUB_TOKEN}@github.com/mirhanayd/pazarcik.git" /opt/pazarcik && break
    sleep 15
done
for _ in 1 2 3; do
    /opt/pazarcik/deploy/pazarcik install && break
    sleep 60
done
