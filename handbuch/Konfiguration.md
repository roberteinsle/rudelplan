# Konfiguration

Alle Einstellungen laufen über Umgebungsvariablen, in Coolify unter **Environment Variables**.

| Variable | Beschreibung |
|---|---|
| `APP_IMAGE` | Docker-Image: `ghcr.io/roberteinsle/rudelplan` |
| `APP_TAG` | Version des Images, Standard `latest` |
| `APP_NAME` | Name, der in der App erscheint |
| `APP_KEY` | Schlüssel für Sitzungen und verschlüsselte Daten. Einmal erzeugen, nie ändern, sicher aufbewahren. |
| `APP_URL` | Öffentliche Adresse mit `https://` |
| `APP_LOCALE` | Sprache der Oberfläche, Standard `de`. Andere Sprachen gibt es noch nicht, fehlende Texte erscheinen immer auf Deutsch. |
| `SEARCH_INDEXING` | Ob Suchmaschinen die Startseite aufnehmen dürfen, Standard `true`. Siehe [Suchmaschinen](Suchmaschinen.md). |
| `LEGAL_NOTICE_URL`, `PRIVACY_URL` | Nur nötig, wenn Impressum und Datenschutzerklärung schon woanders stehen: ihre Adressen mit `https://`. Sonst erzeugst du beide Seiten in Rudelplan, siehe [Impressum und Datenschutz](Impressum-und-Datenschutz.md). |
| `ADMIN_EMAIL` | E-Mail-Adresse der Person, die sich unter `/verwaltung` anmelden darf. An sie gehen auch die [Anfragen für Einladungen](Einladungen.md). Leer: Niemand kommt hinein. Siehe [Verwaltung](Verwaltung.md). |
| `DB_HOST`, `DB_PORT` | Adresse der PostgreSQL-Datenbank, Port standardmäßig `5432` |
| `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | Name und Zugang der Datenbank |
| `MAIL_MAILER`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS` | SMTP-Zugang für Anmelde-Codes und Einladungen. Ob er stimmt, zeigt **Test-E-Mail senden** in der [Verwaltung](Verwaltung.md). Der Port ist standardmäßig `587`. |
| `TRUSTED_PROXY` | Woher Rudelplan die Adresse der Besucher nimmt, Standard `local`. Siehe [Besucher-IP](#besucher-ip). |

Wer ein Konto bekommt, stellst du nicht hier ein, sondern in der Verwaltung unter [Einladungen](Einladungen.md).

## Besucher-IP

Rudelplan begrenzt Anmeldeversuche pro IP-Adresse. Damit nicht alle Besucher als einer gelten, muss `TRUSTED_PROXY` zum Aufbau passen:

| Wert | Wann |
|---|---|
| `local` | Nur der eigene Proxy steht davor, zum Beispiel der von Coolify. |
| `cloudflare` | Die Domain läuft über Cloudflare. Der Server darf dann nur über Cloudflare erreichbar sein, sonst lässt sich die Adresse fälschen. |
| `off` | Kein Proxy davor. |
