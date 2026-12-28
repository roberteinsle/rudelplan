@docs/STANDARDS.md

# Rudelplan

Orga-App für Reisen und Treffen mit Freunden (Familien, Paare, Singles): Essen, Einkauf, Mitbringliste, Ausgaben, Aufgaben und Anreise. Umfang des MVP: `docs/KONZEPT.md`, Design: `docs/DESIGN.md`.

Die gemeinsamen Standards oben gelten vollständig. Hier steht nur, was für dieses Projekt dazukommt oder bewusst abweicht.

## Projekt

- Sichtbarkeit: öffentlich, Open Source unter AGPL-3.0. Jeder soll Rudelplan selbst hosten können.
- Stand: Grundgerüst (Laravel, Filament, Startseite). Anmeldung und Funktionen fehlen noch.
- Sprache der Oberfläche: Deutsch, alle Texte in Sprachdateien
- Erreichbarkeit: öffentlich, Gruppen treten per Einladungslink bei
- Deploy: noch nicht eingerichtet; vorgesehen automatisch per Webhook (`AUTO_DEPLOY=true`)
- Queue und Scheduler: keine (`QUEUE_CONNECTION=sync`)

## Befehle

```bash
php artisan serve          # App (plus: npm run dev)
vendor/bin/pest            # Tests (PostgreSQL, Datenbank app_test)
vendor/bin/pint            # Code-Stil
vendor/bin/phpstan analyse # statische Analyse
python3 scripts/build-wiki.py # Wiki nach build/wiki bauen, prüft alle Links
```

Slash-Commands: `/login-audit` prüft und härtet den Login-Flow.

## Architektur

Feste Regeln:

- Jede Abfrage ist auf die eigene Gruppe begrenzt; Rechte serverseitig prüfen und testen.
- Angaben zur Ernährung können Gesundheitsdaten sein: sparsam speichern, `encrypted`-Cast, nur für die eigene Gruppe sichtbar, nie in Logs.
- Was nicht in `docs/KONZEPT.md` unter „Erste Version“ oder „Danach“ steht, kommt auf die Ideenliste dort.
- Farben und Schriften stehen als Tokens in `resources/css/app.css` (Quelle: `docs/DESIGN.md`), keine Farbwerte in Blade-Dateien. Schriften kommen aus npm-Paketen (`@fontsource-variable`), nie von einem fremden Server.
- UI-Texte liegen in `lang/de/<bereich>.php` und werden mit `__()` geladen.
- Den Admin-Bereich `/admin` darf nur das Konto mit `ADMIN_EMAIL` öffnen (`User::canAccessPanel`). Das Panel hat bewusst kein `->login()`: Filaments Passwort-Login widerspricht den Standards. Kommt die Anmeldung dazu, `redirectGuestsTo` in `bootstrap/app.php` auf die Anmeldeseite umstellen.
- Bei Arbeiten an der Oberfläche zuerst den Skill `app-design-regeln` laden.

## README und Wiki

Beides wird bei jeder Änderung, die Benutzer oder Betreiber betrifft, im selben Commit mitgepflegt, ohne dass jemand danach fragt.

- **`handbuch/`** ist die Quelle des Wikis, eine Datei je Seite, der Dateiname ist der Seitenname. Dort stehen alle Details. Neue Seiten in `handbuch/Home.md` verlinken, denn daraus entsteht die Seitenleiste. Jede fertige Funktion bekommt eine eigene Seite, neue Umgebungsvariablen kommen in `Konfiguration.md`.
- **Wiki** nie von Hand bearbeiten: `.github/workflows/wiki.yml` baut es nach jedem Push auf `main` neu. Vorher `python3 scripts/build-wiki.py` ausführen, das bricht bei toten Links ab.
- **`README.md`** ist der kurze Überblick für Neue und folgt dem Aufbau von `roberteinsle/openwehr`: Bild und Badges, Kurzbeschreibung, Fragen & Austausch, Installation & Schnellstart, So funktioniert's, Funktionen als Tabelle mit Links ins Wiki, Datenschutz & Sicherheit, Mitmachen, Links, Lizenz. Nur bei neuen Funktionen, geänderter Installation oder geändertem Gesamtbild anpassen, nie für Details.
- Nichts als fertig beschreiben, was es noch nicht gibt. Wird eine Funktion fertig: Spalte „Stand“ in der README, `Funktionen.md` und den Hinweis „im Aufbau“ anpassen.
- Bilder zeigen nur erfundene Personen. Das Social-Preview-Bild liegt in `.github/social-preview.png`.

## Abweichungen von den Standards

- **Anmeldung:** 6-stelliger Code per E-Mail statt Magic Link, Eingeladene kommen auch ohne E-Mail über den Einladungslink hinein (Ablauf und Grund in `docs/KONZEPT.md`). Ein Code ist kürzer als ein Link-Token, deshalb zusätzlich zu den Standards: wenige Versuche je Code, danach ungültig. Sonst gelten die Regeln für Magic Links sinngemäß (nur gehasht speichern, höchstens 15 Minuten, einmalig, gleiche Antwort für unbekannte Adressen, Rate-Limits).
- **Cloudflare Access** ist nicht vorausgesetzt, weil andere Rudelplan selbst betreiben. Das Handbuch empfiehlt es für `/admin`.
