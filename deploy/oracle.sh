#!/usr/bin/env bash
set -Eeuo pipefail

NAME="pazarcik"
SHAPE="VM.Standard.A1.Flex"
OCPUS="${OCPUS:-2}"
MEMORY_GB="${MEMORY_GB:-12}"
BOOT_GB="${BOOT_GB:-100}"
REPO="mirhanayd/pazarcik"
WORK="$HOME/pazarcik-oracle"

say() { printf '\n\033[1;33m>> %s\033[0m\n' "$*"; }
die() { printf '\n\033[1;31mHATA: %s\033[0m\n' "$*" >&2; exit 1; }

command -v oci > /dev/null || die "Bu komutu Oracle Cloud Shell içinde çalıştır"
command -v jq > /dev/null || die "jq bulunamadı"
[ -n "${ADMIN_EMAIL:-}" ] || read -rp "Yönetici e-postası: " ADMIN_EMAIL
[ -n "${ADMIN_PASSWORD:-}" ] || { read -rsp "Yönetici şifresi (en az 8 karakter): " ADMIN_PASSWORD; echo; }
[ -n "$ADMIN_EMAIL" ] || die "E-posta boş olamaz"
[ "${#ADMIN_PASSWORD}" -ge 8 ] || die "Şifre en az 8 karakter olmalı"
GIT_TERMINAL_PROMPT=0 git ls-remote "https://${GITHUB_TOKEN:+mirhanayd:$GITHUB_TOKEN@}github.com/$REPO.git" HEAD > /dev/null 2>&1 \
    || die "Depoya erişilemedi. Depo gizliyse komutun başına GITHUB_TOKEN=... ekle"

mkdir -p "$WORK"
cd "$WORK"

say "Hesap bilgileri okunuyor"
COMPARTMENT="${OCI_TENANCY:-}"
if [ -z "$COMPARTMENT" ]; then
    COMPARTMENT="$(oci iam availability-domain list --query 'data[0]."compartment-id"' --raw-output)"
fi
mapfile -t ADS < <(oci iam availability-domain list --compartment-id "$COMPARTMENT" --query 'data[].name' --raw-output | jq -r '.[]')
[ "${#ADS[@]}" -gt 0 ] || die "Availability domain bulunamadı"

existing="$(oci compute instance list --compartment-id "$COMPARTMENT" --display-name "$NAME" --all \
    --query 'data[?"lifecycle-state"!=`TERMINATED`] | [0].id' --raw-output 2> /dev/null || true)"
if [ -n "$existing" ] && [ "$existing" != "null" ]; then
    ip="$(oci compute instance list-vnics --instance-id "$existing" --query 'data[0]."public-ip"' --raw-output)"
    say "Sunucu zaten var: $ip"
    echo "Site adresi: https://${ip//./-}.sslip.io"
    exit 0
fi

say "Ağ hazırlanıyor"
VCN="$(oci network vcn list --compartment-id "$COMPARTMENT" --display-name "$NAME-vcn" \
    --query 'data[?"lifecycle-state"==`AVAILABLE`] | [0].id' --raw-output 2> /dev/null || true)"
if [ -z "$VCN" ] || [ "$VCN" = "null" ]; then
    VCN="$(oci network vcn create --compartment-id "$COMPARTMENT" --display-name "$NAME-vcn" \
        --cidr-blocks '["10.0.0.0/16"]' --dns-label "$NAME" \
        --wait-for-state AVAILABLE --query data.id --raw-output)"
fi

IGW="$(oci network internet-gateway list --compartment-id "$COMPARTMENT" --vcn-id "$VCN" \
    --query 'data[0].id' --raw-output 2> /dev/null || true)"
if [ -z "$IGW" ] || [ "$IGW" = "null" ]; then
    IGW="$(oci network internet-gateway create --compartment-id "$COMPARTMENT" --vcn-id "$VCN" \
        --is-enabled true --display-name "$NAME-igw" \
        --wait-for-state AVAILABLE --query data.id --raw-output)"
fi

ROUTE_TABLE="$(oci network vcn get --vcn-id "$VCN" --query 'data."default-route-table-id"' --raw-output)"
oci network route-table update --rt-id "$ROUTE_TABLE" --force \
    --route-rules "[{\"destination\":\"0.0.0.0/0\",\"destinationType\":\"CIDR_BLOCK\",\"networkEntityId\":\"$IGW\"}]" > /dev/null

SECURITY_LIST="$(oci network vcn get --vcn-id "$VCN" --query 'data."default-security-list-id"' --raw-output)"
oci network security-list update --security-list-id "$SECURITY_LIST" --force \
    --egress-security-rules '[{"destination":"0.0.0.0/0","protocol":"all"}]' \
    --ingress-security-rules '[
        {"source":"0.0.0.0/0","protocol":"6","tcpOptions":{"destinationPortRange":{"min":22,"max":22}}},
        {"source":"0.0.0.0/0","protocol":"6","tcpOptions":{"destinationPortRange":{"min":80,"max":80}}},
        {"source":"0.0.0.0/0","protocol":"6","tcpOptions":{"destinationPortRange":{"min":443,"max":443}}},
        {"source":"0.0.0.0/0","protocol":"17","udpOptions":{"destinationPortRange":{"min":443,"max":443}}},
        {"source":"0.0.0.0/0","protocol":"1","icmpOptions":{"type":3,"code":4}}
    ]' > /dev/null

SUBNET="$(oci network subnet list --compartment-id "$COMPARTMENT" --vcn-id "$VCN" \
    --query 'data[?"lifecycle-state"==`AVAILABLE`] | [0].id' --raw-output 2> /dev/null || true)"
if [ -z "$SUBNET" ] || [ "$SUBNET" = "null" ]; then
    SUBNET="$(oci network subnet create --compartment-id "$COMPARTMENT" --vcn-id "$VCN" \
        --cidr-block 10.0.0.0/24 --display-name "$NAME-subnet" --dns-label web \
        --wait-for-state AVAILABLE --query data.id --raw-output)"
fi

say "Ubuntu 24.04 imajı aranıyor"
IMAGE="$(oci compute image list --compartment-id "$COMPARTMENT" \
    --operating-system "Canonical Ubuntu" --operating-system-version "24.04" --shape "$SHAPE" \
    --sort-by TIMECREATED --sort-order DESC --query 'data[0].id' --raw-output)"
[ -n "$IMAGE" ] && [ "$IMAGE" != "null" ] || die "Ubuntu 24.04 ARM imajı bulunamadı"

[ -f "$WORK/ssh-key" ] || ssh-keygen -q -t ed25519 -N "" -f "$WORK/ssh-key" -C "$NAME"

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
chmod 600 "$WORK/cloud-init.sh"

say "Sunucu oluşturuluyor (ARM, $OCPUS çekirdek, $MEMORY_GB GB)"
INSTANCE=""
for round in $(seq 1 30); do
    for ad in "${ADS[@]}"; do
        echo "Deneniyor: $ad (tur $round)"
        if output="$(oci compute instance launch --compartment-id "$COMPARTMENT" \
            --availability-domain "$ad" --shape "$SHAPE" \
            --shape-config "{\"ocpus\":$OCPUS,\"memoryInGBs\":$MEMORY_GB}" \
            --image-id "$IMAGE" --subnet-id "$SUBNET" --assign-public-ip true \
            --display-name "$NAME" --boot-volume-size-in-gbs "$BOOT_GB" \
            --ssh-authorized-keys-file "$WORK/ssh-key.pub" \
            --user-data-file "$WORK/cloud-init.sh" \
            --wait-for-state RUNNING --max-wait-seconds 900 2> "$WORK/launch.err")"; then
            INSTANCE="$(printf '%s' "$output" | jq -r '.data.id' 2> /dev/null || true)"
            break 2
        fi
        if grep -qi "capacity" "$WORK/launch.err"; then
            echo "Bu bölgede şu an boş ARM kapasitesi yok."
        else
            tail -n 20 "$WORK/launch.err"
            die "Sunucu oluşturulamadı (bu mesajın ekran görüntüsünü Claude'a gönder)"
        fi
    done
    echo "1 dakika sonra tekrar denenecek. Bu pencereyi kapatma."
    sleep 60
done
[ -n "$INSTANCE" ] && [ "$INSTANCE" != "null" ] || die "Kapasite bulunamadı, daha sonra aynı komutu tekrar çalıştır"
rm -f "$WORK/cloud-init.sh"

IP="$(oci compute instance list-vnics --instance-id "$INSTANCE" --query 'data[0]."public-ip"' --raw-output)"
say "Tamam! Sunucu çalışıyor: $IP"
echo "Kurulum kendiliğinden devam ediyor, 10-15 dakika sürer."
echo "Site adresi: https://${IP//./-}.sslip.io"
echo "Admin paneli: https://${IP//./-}.sslip.io/admin"
echo "Bu IP adresini Claude'a gönder: $IP"
