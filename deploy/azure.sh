#!/usr/bin/env bash
set -Eeuo pipefail

NAME="pazarcik"
REPO="mirhanayd/pazarcik"
DISK_GB="${DISK_GB:-64}"
REGIONS="${REGIONS:-}"
FALLBACK_REGIONS="italynorth polandcentral germanywestcentral francecentral swedencentral spaincentral norwayeast switzerlandnorth austriaeast northeurope westeurope uksouth uaenorth"
SIZES="${SIZES:-Standard_B2als_v2:server Standard_B2s:server Standard_B2pls_v2:server-arm64}"
WORK="$HOME/pazarcik-azure"

say() { printf '\n\033[1;33m>> %s\033[0m\n' "$*"; }
die() { printf '\n\033[1;31mHATA: %s\033[0m\n' "$*" >&2; exit 1; }

show_result() {
    say "Tamam! Sunucu çalışıyor: $1"
    echo "Kurulum kendiliğinden devam ediyor, 15-20 dakika sürer."
    echo "Site adresi: https://${1//./-}.sslip.io"
    echo "Admin paneli: https://${1//./-}.sslip.io/admin"
    echo "Bu IP adresini Claude'a gönder: $1"
}

open_ports() {
    az vm open-port --resource-group "$1" --name "$NAME" --port 80,443 --priority 1010 --output none
}

command -v az > /dev/null || die "Bu komutu Azure Cloud Shell içinde çalıştır (Bash)"
az account show --output none 2> /dev/null || die "Azure aboneliği bulunamadı. Önce Azure for Students kaydını bitir"
[ -n "${ADMIN_EMAIL:-}" ] || read -rp "Yönetici e-postası: " ADMIN_EMAIL
[ -n "${ADMIN_PASSWORD:-}" ] || { read -rsp "Yönetici şifresi (en az 8 karakter): " ADMIN_PASSWORD; echo; }
[ -n "$ADMIN_EMAIL" ] || die "E-posta boş olamaz"
[ "${#ADMIN_PASSWORD}" -ge 8 ] || die "Şifre en az 8 karakter olmalı"
GIT_TERMINAL_PROMPT=0 git ls-remote "https://${GITHUB_TOKEN:+mirhanayd:$GITHUB_TOKEN@}github.com/$REPO.git" HEAD > /dev/null 2>&1 \
    || die "Depoya erişilemedi. Depo gizliyse komutun başına GITHUB_TOKEN=... ekle"

mkdir -p "$WORK"
chmod 700 "$WORK"
cd "$WORK"

existing="$(az vm list --query "[?name=='$NAME'].resourceGroup | [0]" --output tsv)"
if [ -n "$existing" ]; then
    say "Sunucu zaten var, portlar kontrol ediliyor"
    open_ports "$existing"
    show_result "$(az vm show -d --resource-group "$existing" --name "$NAME" --query publicIps --output tsv)"
    exit 0
fi

say "Azure servisleri açılıyor"
for provider in Microsoft.Compute Microsoft.Network Microsoft.Storage; do
    az provider register --namespace "$provider" --wait --output none
done

if [ -z "$REGIONS" ]; then
    REGIONS="$(az policy assignment list --query "[].parameters.listOfAllowedLocations.value[]" --output tsv 2> /dev/null | tr '\n' ' ' || true)"
fi
[ -n "${REGIONS// /}" ] || REGIONS="$FALLBACK_REGIONS"
echo "Denenecek bölgeler: $REGIONS"

[ -f "$WORK/ssh-key" ] || ssh-keygen -q -t ed25519 -N "" -f "$WORK/ssh-key" -C "$NAME"

(
    umask 077
    {
        echo '#!/bin/bash'
        printf 'export GITHUB_TOKEN=%q\n' "${GITHUB_TOKEN:-}"
        printf 'export ADMIN_EMAIL=%q\n' "$ADMIN_EMAIL"
        printf 'export ADMIN_PASSWORD=%q\n' "$ADMIN_PASSWORD"
        printf 'export DOMAIN=%q\n' "${DOMAIN:-}"
        cat << EOF
command -v git > /dev/null || { apt-get update -y && apt-get install -y git; }
for _ in \$(seq 1 20); do
    [ -d /opt/pazarcik/.git ] && break
    git clone "https://\${GITHUB_TOKEN:+mirhanayd:\$GITHUB_TOKEN@}github.com/$REPO.git" /opt/pazarcik && break
    sleep 15
done
for _ in 1 2 3; do
    /opt/pazarcik/deploy/pazarcik install && break
    sleep 60
done
EOF
    } > "$WORK/cloud-init.sh"
)

for region in $REGIONS; do
    group="$NAME-$region"
    [ "$(az group exists --name "$group")" = "false" ] || group="$group-$(date +%H%M%S)"
    if ! az group create --name "$group" --location "$region" --output none 2> "$WORK/error.log"; then
        echo "$region: kullanılamıyor"
        continue
    fi
    for entry in $SIZES; do
        size="${entry%%:*}"
        echo "Deneniyor: $region / $size"
        if az vm create --resource-group "$group" --name "$NAME" --location "$region" \
            --size "$size" --image "Canonical:ubuntu-24_04-lts:${entry##*:}:latest" \
            --admin-username ubuntu --ssh-key-values "$WORK/ssh-key.pub" \
            --os-disk-size-gb "$DISK_GB" --storage-sku Premium_LRS \
            --public-ip-sku Standard --public-ip-address-allocation static \
            --custom-data "$WORK/cloud-init.sh" --output none 2> "$WORK/error.log"; then
            open_ports "$group"
            rm -f "$WORK/cloud-init.sh"
            show_result "$(az vm show -d --resource-group "$group" --name "$NAME" --query publicIps --output tsv)"
            exit 0
        fi
        grep -oE '"?code"?: *"?[A-Za-z]+' "$WORK/error.log" | tail -n 1 || tail -n 2 "$WORK/error.log"
    done
    az group delete --name "$group" --yes --no-wait --output none || true
done

tail -n 20 "$WORK/error.log"
die "Hiçbir bölgede sunucu açılamadı (bu ekranın görüntüsünü Claude'a gönder)"
