#!/bin/bash

# base_setup.sh — installs runtime packages, creates the symfony user (UID 1000),
# and grants nginx the capability to bind privileged ports without root.
# Runs as root during the 'base' Docker stage.

set -eu

export DEBIAN_FRONTEND=noninteractive

apt-get update
apt-get upgrade -y
apt-get install -y --no-install-recommends \
    ca-certificates \
    curl

# --- PHP repository (steps from https://packages.sury.org/php/README.txt) ---
curl -fsSLo /tmp/debsuryorg-archive-keyring.deb https://packages.sury.org/debsuryorg-archive-keyring.deb
dpkg -i /tmp/debsuryorg-archive-keyring.deb
cat > /etc/apt/sources.list.d/php.sources <<EOF
Types: deb
URIs: https://packages.sury.org/php/
Suites: $(. /etc/os-release && echo "$VERSION_CODENAME")
Components: main
Signed-By: /usr/share/keyrings/debsuryorg-archive-keyring.gpg
EOF

apt-get update
apt-get install -y --no-install-recommends \
    tzdata \
    jq \
    netcat-openbsd \
    nginx-light \
    php8.5-apcu \
    php8.5-bcmath \
    php8.5-cli \
    php8.5-curl \
    php8.5-fpm \
    php8.5-gd \
    php8.5-imagick \
    php8.5-intl \
    php8.5-mbstring \
    php8.5-mysql \
    php8.5-pcov \
    php8.5-uuid \
    php8.5-xml \
    php8.5-zip \
    supervisor \
    unzip

# --- Minimum patched PHP ---
# Fail the build rather than ship a vulnerable PHP from a stale cached layer, or Ubuntu's
# own older PHP if the repository above stops being used.
PHP_MIN_VERSION=8.5.14
PHP_INSTALLED_VERSION=$(dpkg-query -W -f='${Version}' php8.5-fpm)
if ! dpkg --compare-versions "$PHP_INSTALLED_VERSION" ge "$PHP_MIN_VERSION"; then
    echo "php8.5 $PHP_INSTALLED_VERSION is older than $PHP_MIN_VERSION" >&2
    exit 1
fi

# --- symfony user (UID/GID 1000) ---
# Official ubuntu:26.04 images ship a built-in 'ubuntu' user/group at UID/GID 1000;
# rename it when present, otherwise create symfony explicitly.
if getent group ubuntu >/dev/null 2>&1; then
    groupmod -n symfony ubuntu
else
    groupadd -g 1000 symfony
fi

if getent passwd ubuntu >/dev/null 2>&1; then
    usermod -l symfony -d /app -s /bin/bash ubuntu
else
    useradd -u 1000 -g symfony -d /app -s /bin/bash -m symfony
fi

# --- App directory skeleton (only var/ writable by symfony) ---
mkdir -p /app/var/cache /app/var/log /app/var/sessions
chown -R symfony:symfony /app/var


# --- Allow nginx to bind port 80 without root ---
apt-get install -y --no-install-recommends libcap2-bin
setcap cap_net_bind_service=+ep /usr/sbin/nginx
apt-get purge -y libcap2-bin

apt-get -y autoremove
apt-get clean
rm -rf /var/lib/apt/lists/* /usr/share/man/* /tmp/*
