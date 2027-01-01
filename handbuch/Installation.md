# Installation

Diese Anleitung beschreibt den Betrieb mit **Coolify**, einer freien Oberfläche für Apps und Datenbanken auf dem eigenen Server. Die Beispiele verwenden die Adresse `rudelplan.example.com`.

Rudelplan ist eine frühe Testversion, siehe [Funktionen](Funktionen.md).

## 1. Voraussetzungen

- ein Server mit Docker und [Coolify](https://coolify.io)
- eine Domain, deren DNS-Eintrag auf den Server zeigt
- ein Postfach mit SMTP-Zugang. Ohne E-Mail-Versand kann sich niemand anmelden und keine Reise anlegen.

## 2. Datenbank anlegen

In Coolify im Projekt eine neue Ressource **PostgreSQL** mit dem Image `postgres:18-alpine` anlegen:

- Datenbank und Benutzer zum Beispiel `rudelplan`, das Passwort von Coolify erzeugen lassen
- **keinen** öffentlichen Port freigeben
- starten und den internen Hostnamen notieren
- unter **Backups** eine tägliche Sicherung einrichten

## 3. Rudelplan anlegen

1. Eine neue Ressource **Docker Compose Empty** anlegen und den Inhalt von [`deploy/docker-compose.coolify.yml`](../deploy/docker-compose.coolify.yml) einfügen.
2. Die Umgebungsvariablen eintragen. Alle Werte erklärt die [Konfiguration](Konfiguration.md).

   ```env
   APP_IMAGE=ghcr.io/roberteinsle/rudelplan
   APP_TAG=latest
   APP_NAME=Rudelplan
   APP_KEY=base64:...
   APP_URL=https://rudelplan.example.com
   ADMIN_EMAIL=admin@example.com
   DB_HOST=<interner Hostname der Datenbank>
   DB_DATABASE=rudelplan
   DB_USERNAME=rudelplan
   DB_PASSWORD=<Passwort der Datenbank>
   MAIL_HOST=smtp.example.com
   MAIL_PORT=587
   MAIL_USERNAME=rudelplan@example.com
   MAIL_PASSWORD=<Passwort des Postfachs>
   MAIL_FROM_ADDRESS=rudelplan@example.com
   TRUSTED_PROXY=local
   ```

   Läuft die Domain über Cloudflare, `TRUSTED_PROXY=cloudflare` eintragen (siehe [Besucher-IP](Konfiguration.md#besucher-ip)).

   Den `APP_KEY` einmal erzeugen und danach **nie mehr ändern**:

   ```bash
   echo "base64:$(openssl rand -base64 32)"
   ```

3. Beim Dienst `app` die Domain mit dem Port der App eintragen: `https://rudelplan.example.com:8080`. Von außen bleibt die Adresse ohne Port erreichbar.
4. **Deploy** klicken. Beim Start legt Rudelplan die Tabellen an. Ob die App läuft, zeigt `https://rudelplan.example.com/up`.

5. Unter `/verwaltung` mit der Adresse aus `ADMIN_EMAIL` anmelden, siehe [Verwaltung](Verwaltung.md). Mit **Test-E-Mail senden** prüfen, ob E-Mails ankommen.

6. Unter **Einladungen** festlegen, wer ein Konto bekommt. Voreingestellt ist „Nur mit Einladung“. Mit **Jemanden einladen** schickst du dir selbst den ersten Link und legst danach eine Reise an. Mehr dazu unter [Einladungen und Registrierung](Einladungen.md).

7. Ist deine Installation öffentlich, unter **Rechtliches** Impressum und Datenschutzerklärung erzeugen, siehe [Impressum und Datenschutz](Impressum-und-Datenschutz.md).

## 4. Updates einspielen

1. Die Datenbank sichern.
2. In Coolify **Redeploy** klicken. Mit `APP_TAG=latest` holt Coolify den neuesten Stand.

Änderungen an der Datenbank laufen beim Start automatisch. Für einen festen Stand in `APP_TAG` einen Tag der Form `sha-…` eintragen.

### Automatisch aktualisieren

Wer Rudelplan aus einem eigenen GitHub-Repository (Fork) betreibt, kann Updates automatisch einspielen lassen. Dann stößt GitHub Coolify nach jeder Änderung auf `main` an, sobald alle Prüfungen grün sind und das neue Image fertig ist. Dafür muss `APP_IMAGE` auf das Image des eigenen Repositorys zeigen und `APP_TAG` auf `latest` stehen.

1. In Coolify unter **Settings → Advanced** den **API access** einschalten.
2. In Coolify unter **Keys & Tokens → API tokens** ein Token erzeugen, das nur die Berechtigung `deploy` hat.
3. In Coolify beim Dienst Rudelplan unter **Webhooks** die **Deploy webhook URL** kopieren.
4. In GitHub unter **Settings → Secrets and variables → Actions** eintragen:

   | Art | Name | Wert |
   |---|---|---|
   | Secret | `COOLIFY_WEBHOOK` | die Deploy webhook URL |
   | Secret | `COOLIFY_TOKEN` | das Token |
   | Variable | `AUTO_DEPLOY` | `true` |

GitHub muss Coolify über das Internet erreichen. Steht eine Anmeldung wie Cloudflare Access davor, braucht der Pfad `/api/v1/deploy` eine Ausnahme. Er bleibt durch das Token geschützt. Zum Abschalten `AUTO_DEPLOY` löschen.

Die Datenbank wird vor einem automatischen Update nicht eigens gesichert. Richte deshalb vorher die tägliche Sicherung aus Schritt 2 ein.

## 5. Sicherungen

Wichtig sind drei Dinge: die Datenbank, das Volume `app-storage` und der `APP_KEY`. Ohne denselben `APP_KEY` lassen sich verschlüsselte Daten nicht mehr lesen. Bewahre ihn deshalb zusätzlich außerhalb des Servers auf.
