@docs/STANDARDS.md

# Rudelplan

Orga-App für Reisen und Treffen mit Freunden (Familien, Paare, Singles): Essen, Einkauf, Mitbringliste, Ausgaben, Aufgaben und Anreise. Umfang des MVP: `docs/KONZEPT.md`, Design: `docs/DESIGN.md`.

Die gemeinsamen Standards oben gelten vollständig. Hier steht nur, was für dieses Projekt dazukommt oder bewusst abweicht.

## Projekt

- Sichtbarkeit: privat
- Stand: Konzept. `bin/init-laravel.sh` ist noch nicht gelaufen, Web-App noch nicht bestätigt.
- Sprache der Oberfläche: Deutsch, alle Texte in Sprachdateien
- Erreichbarkeit: noch offen; geplant öffentlich, damit Gruppen per Link beitreten können → Admin-Bereich `/admin` hinter Cloudflare Access
- Deploy: noch nicht eingerichtet; vorgesehen automatisch per Webhook (`AUTO_DEPLOY=true`)
- Queue und Scheduler: keine (`QUEUE_CONNECTION=sync`)

## Befehle

```bash
bin/init-laravel.sh        # nur einmal: Laravel 13, Filament 5, Pest, Larastan in die Vorlage installieren
php artisan serve          # App (plus: npm run dev)
vendor/bin/pest            # Tests (PostgreSQL, Datenbank app_test)
vendor/bin/pint            # Code-Stil
vendor/bin/phpstan analyse # statische Analyse
```

Slash-Commands: `/login-audit` prüft und härtet den Login-Flow.

## Architektur

Noch kein Code. Feste Regeln:

- Jede Abfrage ist auf die eigene Gruppe begrenzt; Rechte serverseitig prüfen und testen.
- Angaben zur Ernährung können Gesundheitsdaten sein: sparsam speichern, `encrypted`-Cast, nur für die eigene Gruppe sichtbar, nie in Logs.
- Was nicht in `docs/KONZEPT.md` unter „Funktionen im MVP“ steht, kommt auf die Ideenliste dort.

## Abweichungen von den Standards

Keine.
