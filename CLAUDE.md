@docs/STANDARDS.md

# Rudelplan

Orga-App für Reisen und Treffen mit Freunden (Familien, Paare, Singles): Essen, Einkauf, Mitbringliste, Ausgaben, Aufgaben und Anreise. Umfang des MVP: `docs/KONZEPT.md`, Design: `docs/DESIGN.md`.

Die gemeinsamen Standards oben gelten vollständig. Hier steht nur, was für dieses Projekt dazukommt oder bewusst abweicht.

## Projekt

- Sichtbarkeit: öffentlich, Open Source unter AGPL-3.0. Jeder soll Rudelplan selbst hosten können.
- Stand: erste Version zum Testen (Anmeldung, Reise und Einladung, Kochplan mit Ernährung, Einkaufsliste, Kosten). Mitbringliste, Anreise und Aufgaben fehlen noch.
- Sprache der Oberfläche: Deutsch, alle Texte in Sprachdateien
- Erreichbarkeit: öffentlich, Gruppen treten per Einladungslink bei
- Deploy: automatisch nach jedem grünen Lauf auf `main` (`scripts/coolify-deploy.sh`), sobald `AUTO_DEPLOY=true` und die Secrets gesetzt sind. Releases lösen keinen Deploy aus.
- Queue und Scheduler: keine (`QUEUE_CONNECTION=sync`). Regelmäßiges Löschen hängt am Healthcheck `/up` (`InvitationService::pruneDaily()`).

## Befehle

```bash
php artisan serve          # App (plus: npm run dev)
vendor/bin/pest            # Tests (PostgreSQL, Datenbank app_test)
php artisan migrate:fresh --seed # Beispielreise, Anmeldung als erika@example.com, Code steht im Log
php artisan admin:link     # Anmeldelink für /verwaltung ausgeben, auch ohne E-Mail-Versand
vendor/bin/pint            # Code-Stil
vendor/bin/phpstan analyse # statische Analyse
python3 scripts/build-wiki.py # Wiki nach build/wiki bauen, prüft alle Links
```

Slash-Commands: `/login-audit` prüft und härtet den Login-Flow.

## Architektur

Aufbau: Controller prüfen Eingaben und Rechte, geändert wird nur über `app/Services`. Die Oberfläche besteht aus Blade-Seiten mit normalen Formularen, `resources/js/app.js` macht sie nur schneller.

- **`User` und `Member`:** `User` ist, wer sich anmeldet (E-Mail freiwillig, nie ein Passwort). `Member` ist eine Person in einer Reise, auch ohne `User` (Kinder, noch nicht Beigetretene). Rechte hängen am `Member`: in Controllern `$this->authorizeMember()`, nicht `$this->authorize()`.
- **Registrierung:** `App\Services\Registration` kennt die Einstellung (offen, nur mit Einladung, geschlossen) und den Vornamen des Betreibers, beides steht in `settings`. Konten mit E-Mail entstehen nur in `AccountService`. `InvitationService` (`/einladung-anfragen`, `/zugang/{token}`) ist die Einladung zu einem Konto, `InviteService` der Link einer Reise. Wer nur über den Link einer Reise kam, hat `can_create_trips = false`; geprüft wird mit `TripPolicy::create`.
- **`EnsureTripMember`** schützt alles unter `/reisen/{trip}` und stellt `$trip` und `$me` in den Views bereit. Jede Controller-Methode dort braucht den Parameter `Trip $trip`, sonst wird die Reise nicht geladen (404). Unterobjekte sind mit `scopeBindings()` an die Reise gebunden.
- **Adressen** enthalten nie den Primärschlüssel, weil er die Anzahl verrät. Models, die in einer Route stehen, nutzen `App\Models\Concerns\HasPublicId` (Spalte `public_id`), Links entstehen über `route()` mit dem Model.
- **Module:** Kochplan, Einkauf und Kosten hängen über `App\Modules\TripModule` an der Navigation und der Startseite. Neue Bereiche dort anlegen und in `AppServiceProvider` registrieren.
- **Kosten** rechnet nur `CostCalculator`, in Cent. Die Regeln stehen in `docs/KONZEPT.md`.
- **Aktivitätsprotokoll:** Jede Änderung über `ActivityLog::add()`, neue Typen in `lang/de/activity.php`.

Feste Regeln:

- Content-Security-Policy ohne `unsafe-inline`: keine Inline-Skripte, kein `style="…"` in Blade (außer in E-Mails).
- `User::getAuthPassword()` muss einen leeren String liefern. Mit `null` ignoriert Laravel das Remember-Cookie, und Eingeladene ohne E-Mail wären nach der Sitzung ausgesperrt.
- Suchmaschinen sehen nur die Startseite, Impressum und Datenschutzerklärung. Jede Seite trägt `noindex`, außer sie füllt den Slot `head` des Layouts. Sitemap, `robots.txt`, `llms.txt` und Schema.org kommen aus `App\Services\PublicSite`, Adressen dort nur aus `APP_URL`. Private Pfade nie in diese Dateien schreiben. JSON-LD ist die einzige Ausnahme von „keine Inline-Skripte“, weil der Browser es nicht ausführt.
- Der Name des Betreibers steht nie im Code und nicht auf der Startseite, nur im Formular für Anfragen.
- Die Startseite (`start.blade.php`) nutzt `<x-layout landing>`. Die häufigen Fragen stehen nur in `lang/de/start.php` und gehen von dort auch in Schema.org und `llms.txt`. Ändert sich eine Funktion, Texte und Bilder dort mitziehen, siehe `docs/DESIGN.md`.
- Impressum und Datenschutzerklärung erzeugt `App\Services\LegalPages` aus den Vorlagen in `resources/views/legal`, die Angaben kommen aus dem Admin-Bereich (`ManageLegal`), nie aus dem Repo. Die Vorlage `privacy.blade.php` beschreibt, was die App wirklich tut: Wer Daten, Cookies, Fristen oder Dienste ändert, passt sie im selben Commit an.
- Symbole kommen aus `<x-symbol>` (Lucide). `<x-icon>` gehört zu Filament.
- Jede Abfrage ist auf die eigene Gruppe begrenzt; Rechte serverseitig prüfen und testen.
- Angaben zur Ernährung können Gesundheitsdaten sein: sparsam speichern, `encrypted`-Cast, nur für die eigene Gruppe sichtbar, nie in Logs.
- Was nicht in `docs/KONZEPT.md` unter „Erste Version“ oder „Danach“ steht, kommt auf die Ideenliste dort.
- Farben und Schriften stehen als Tokens in `resources/css/app.css` (Quelle: `docs/DESIGN.md`), keine Farbwerte in Blade-Dateien. Schriften kommen aus npm-Paketen (`@fontsource-variable`), nie von einem fremden Server.
- UI-Texte liegen in `lang/de/<bereich>.php` und werden mit `__()` geladen.
- Die Verwaltung (Filament-Panel `admin`) liegt unter `/verwaltung` und hat ein eigenes Model `Admin` mit eigenem Guard `admin`. `User` kommt dort nie hinein. Wer Admin ist, entscheidet allein `ADMIN_EMAIL`, das Konto entsteht mit dem ersten Anmeldelink. Alles zur Anmeldung läuft über `AdminAccountService`.
- Drei Wege: Passkey (`laravel/passkeys`, nur dessen Actions, die Routen sind abgeschaltet), Link per E-Mail, Passwort nur mit Authenticator-App (`Admin::canUsePassword()`). Ohne App scheitert das richtige Passwort wie ein falsches.
- Die Verwaltung zeigt weder Kochplan, Einkauf und Kosten noch Ernährung. Neue Resources und Seiten brauchen eine Policy oder `canAccess()` für `Admin`, Tests melden sich mit `actingAs(Admin::factory()->create(), 'admin')` an.
- Bei Arbeiten an der Oberfläche zuerst den Skill `app-design-regeln` laden.

## README und Wiki

Beides wird bei jeder Änderung, die Benutzer oder Betreiber betrifft, im selben Commit mitgepflegt, ohne dass jemand danach fragt.

- **`handbuch/`** ist die Quelle des Wikis, eine Datei je Seite, der Dateiname ist der Seitenname. Dort stehen alle Details. Neue Seiten in `handbuch/Home.md` verlinken, denn daraus entsteht die Seitenleiste. Jede fertige Funktion bekommt eine eigene Seite, neue Umgebungsvariablen kommen in `Konfiguration.md`.
- **Wiki** nie von Hand bearbeiten: `.github/workflows/wiki.yml` baut es nach jedem Push auf `main` neu. Vorher `python3 scripts/build-wiki.py` ausführen, das bricht bei toten Links ab.
- **`README.md`** ist der kurze Überblick für Neue und folgt dem Aufbau von `roberteinsle/openwehr`: Bild und Badges, Kurzbeschreibung, Fragen & Austausch, Installation & Schnellstart, So funktioniert's, Funktionen als Tabelle mit Links ins Wiki, Datenschutz & Sicherheit, Mitmachen, Links, Lizenz. Nur bei neuen Funktionen, geänderter Installation oder geändertem Gesamtbild anpassen, nie für Details.
- Nichts als fertig beschreiben, was es noch nicht gibt. Wird eine Funktion fertig: Spalte „Stand“ in der README, `Funktionen.md` und den Hinweis „im Aufbau“ anpassen.
- Bilder zeigen nur erfundene Personen. Das Social-Preview-Bild liegt in `.github/social-preview.png`.

## Pull Requests und Releases

- **Pull Requests** führt Claude selbst zusammen, auch die von Dependabot, sobald alle Prüfungen grün sind. Bei Rot zuerst die Ursache beheben, nie eine Prüfung überspringen.
- **Releases** (Git-Tags `vX.Y.Z`) macht nur der Maintainer.
- Die Node-Version steht an drei Stellen und wird gemeinsam geändert: `Dockerfile`, `.github/workflows/build.yml`, `.devcontainer/devcontainer.json`. Dependabot ändert nur das `Dockerfile`, der Rest gehört in denselben Pull Request.

## Abweichungen von den Standards

- **Anmeldung:** 6-stelliger Code per E-Mail statt Magic Link, Eingeladene kommen auch ohne E-Mail über den Einladungslink hinein (Ablauf und Grund in `docs/KONZEPT.md`). Ein Code ist kürzer als ein Link-Token, deshalb zusätzlich zu den Standards: wenige Versuche je Code, danach ungültig. Sonst gelten die Regeln für Magic Links sinngemäß (nur gehasht speichern, höchstens 15 Minuten, einmalig, gleiche Antwort für unbekannte Adressen, Rate-Limits).
- **Passkeys** gibt es bisher nur für die Verwaltung, für Reisende stehen sie auf der Ideenliste.
- **Cloudflare Access** ist nicht vorausgesetzt, weil andere Rudelplan selbst betreiben. Das Handbuch empfiehlt es für `/verwaltung`.
