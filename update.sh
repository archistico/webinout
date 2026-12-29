#!/usr/bin/env bash
# Stops at the first error. Wrapped in a function because "git pull" may replace this file.
set -euo pipefail

main() {
    cd /home/sites/inout/

    git pull --ff-only

    # Production settings live only on the server.
    if [ -f .env.local.php ]; then
        echo "ERRORE: .env.local.php ha la precedenza sui file .env: spostane i valori in .env.local e cancellalo." >&2
        exit 1
    fi
    if [ ! -f .env.local ]; then
        printf 'APP_ENV=prod\nAPP_SECRET=%s\n' "$(php -r 'echo bin2hex(random_bytes(32));')" > .env.local
        echo "Creato .env.local con APP_ENV=prod e un nuovo APP_SECRET."
    fi
    if ! grep -q '^APP_ENV=prod' .env.local || ! grep -Eq '^APP_SECRET=.+' .env.local; then
        echo "ERRORE: .env.local deve contenere APP_ENV=prod e un APP_SECRET non vuoto." >&2
        exit 1
    fi

    if ! grep -Eq '^CRON_TOKEN=.+' .env.local; then
        printf '\nCRON_TOKEN=%s\n' "$(php -r 'echo bin2hex(random_bytes(32));')" >> .env.local
        echo "Aggiunto CRON_TOKEN a .env.local."
    fi

    # Consistent copy of the database, before any migration. The last 10 are kept.
    if [ -f var/inout.db ]; then
        mkdir -p var/backup
        php -r '(new PDO("sqlite:var/inout.db", null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]))->exec("VACUUM INTO \x27".$argv[1]."\x27");' \
            "var/backup/inout-$(date +%Y%m%d-%H%M%S).db"
        ls -1t var/backup/inout-*.db | tail -n +11 | xargs -r rm --
    fi

    rm -rf var/cache
    APP_ENV=prod composer install --no-dev --optimize-autoloader --no-interaction
    APP_ENV=prod php bin/console doctrine:migrations:migrate --no-interaction --allow-no-migration
    APP_ENV=prod php bin/console asset-map:compile

    echo "Indirizzo da chiamare ogni giorno per i ricorrenti:"
    echo "  https://inout.supercat.dev/cron/ricorrenti/$(sed -n 's/^CRON_TOKEN=//p' .env.local | tail -n 1)"
}

main "$@"
exit
