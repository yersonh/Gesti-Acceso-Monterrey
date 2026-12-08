#!/bin/sh
# Repite un script PHP cada N segundos. Lo usa supervisord en lugar de cron.
# Uso: tarea_periodica.sh <segundos> <script.php>
while true; do
    php "$2" || true
    sleep "$1"
done
