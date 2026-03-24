#!/bin/bash
set -e

GPG_FILE="/docker-entrypoint-initdb.d/actifity.sql.gpg"
SQL_FILE="/docker-entrypoint-initdb.d/actifity.sql"

if [ -f "$GPG_FILE" ]; then
  if [ -z "${DB_DUMP_PASSPHRASE:-}" ]; then
    echo "No DB_DUMP_PASSPHRASE provided. Skipping DB import decryption"
  else
    echo "Decrypting database dump..."
    gpg --batch --yes --passphrase "$DB_DUMP_PASSPHRASE" -o "$SQL_FILE" -d "$GPG_FILE"
    echo "Dump decrypted. MySQL will import it automatically"
  fi
else
  echo "Encrypted dump not found: $GPG_FILE"
fi

(sleep 15 && rm -f /docker-entrypoint-initdb.d/actifity.sql && echo "Removed plain SQL after import") &


exec docker-entrypoint.sh "$@"
