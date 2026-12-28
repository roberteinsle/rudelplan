# Installation

Diese Anleitung beschreibt den Betrieb mit **Coolify**, einer freien Oberfläche für Apps und Datenbanken auf dem eigenen Server. Die Beispiele verwenden die Adresse `rudelplan.example.com`.

Rudelplan ist noch im Aufbau, siehe [Funktionen](Funktionen.md). Bisher zeigt eine Installation nur die Startseite.

## 1. Voraussetzungen

- ein Server mit Docker und [Coolify](https://coolify.io)
- eine Domain, deren DNS-Eintrag auf den Server zeigt
- für die spätere Anmeldung per E-Mail ein Postfach mit SMTP-Zugang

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
   ```

   Den `APP_KEY` einmal erzeugen und danach **nie mehr ändern**:

   ```bash
   echo "base64:$(openssl rand -base64 32)"
   ```

3. Beim Dienst `app` die Domain mit dem Port der App eintragen: `https://rudelplan.example.com:8080`. Von außen bleibt die Adresse ohne Port erreichbar.
4. **Deploy** klicken. Beim Start legt Rudelplan die Tabellen an. Ob die App läuft, zeigt `https://rudelplan.example.com/up`.

## 4. Updates einspielen

1. Die Datenbank sichern.
2. In Coolify **Redeploy** klicken. Mit `APP_TAG=latest` holt Coolify den neuesten Stand.

Änderungen an der Datenbank laufen beim Start automatisch. Für einen festen Stand in `APP_TAG` einen Tag der Form `sha-…` eintragen.

## 5. Sicherungen

Wichtig sind drei Dinge: die Datenbank, das Volume `app-storage` und der `APP_KEY`. Ohne denselben `APP_KEY` lassen sich verschlüsselte Daten nicht mehr lesen. Bewahre ihn deshalb zusätzlich außerhalb des Servers auf.
