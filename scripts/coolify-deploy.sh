#!/usr/bin/env bash
# Asks Coolify to pull the new image and restart the app. Called by .github/workflows/build.yml.
# Needs WEBHOOK (deploy webhook URL) and TOKEN (API token with the "deploy" permission).
# The workflow log is public, so neither the address nor Coolify's answer is ever printed.
set -euo pipefail

if [ -z "${WEBHOOK:-}" ] || [ -z "${TOKEN:-}" ]; then
  echo "::warning title=Coolify::Secret COOLIFY_WEBHOOK oder COOLIFY_TOKEN fehlt, es wurde nichts ausgerollt."
  exit 0
fi

body=$(mktemp)
trap 'rm -f "$body"' EXIT

# Redirects are not followed: a login page in front of Coolify must not count as success.
code=$(curl -s -o "$body" -w '%{http_code}' --max-time 60 -X POST "$WEBHOOK" \
  -H "Authorization: Bearer $TOKEN" -H "Accept: application/json" 2>/dev/null) || code=000

case "$code" in
  200) ;;
  000) hint="Coolify ist nicht erreichbar" ;;
  3??) hint="Umleitung, vermutlich eine Anmeldung vor Coolify (Ausnahme für /api/v1/deploy nötig)" ;;
  401) hint="COOLIFY_TOKEN ist ungültig oder abgelaufen" ;;
  403) hint="API in Coolify ausgeschaltet, IP nicht erlaubt oder dem Token fehlt die Berechtigung deploy" ;;
  404) hint="COOLIFY_WEBHOOK zeigt auf keinen Dienst, den das Token kennt" ;;
  *) hint="unerwartete Antwort" ;;
esac

# Coolify reports a missing right for one resource inside a 200 answer.
if [ "$code" = 200 ]; then
  if ! grep -q '"deployments"' "$body" || grep -q 'Unauthorized' "$body"; then
    hint="Coolify hat den Deploy nicht angenommen"
  fi
fi

if [ -n "${hint:-}" ]; then
  echo "::error title=Coolify::Deploy nicht ausgelöst (HTTP $code): $hint."
  exit 1
fi

echo "Coolify rollt den neuen Stand aus."
