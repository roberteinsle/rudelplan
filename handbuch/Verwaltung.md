# Verwaltung

Unter `/verwaltung` gibt es einen Bereich für die Person, die Rudelplan betreibt. Er hat ein eigenes Konto: Wer sich für Reisen anmeldet, kommt damit nicht hinein, auch nicht mit derselben E-Mail-Adresse.

Bist du als Reisender mit der Adresse aus `ADMIN_EMAIL` angemeldet, findest du unter **Konto** den Knopf **Verwaltung öffnen**. Andere sehen ihn nicht.

## Zum ersten Mal anmelden

1. In den Umgebungsvariablen `ADMIN_EMAIL` auf deine Adresse setzen und neu deployen.
2. `/verwaltung` öffnen, die Adresse unter **Link per E-Mail** eintragen und auf **Link senden** klicken.
3. Den Link aus der E-Mail öffnen und auf **Jetzt anmelden** klicken. Dabei entsteht dein Konto.
4. Unter **Anmeldung** einen Passkey hinzufügen. Damit geht es künftig am schnellsten.

**Es kommt keine E-Mail an?** Auf dem Server gibt ein Befehl den Link direkt aus, in Coolify beim Dienst `app` unter **Terminal**:

```bash
php artisan admin:link
```

Prüfe danach mit **Test-E-Mail senden** in der Übersicht, woran es liegt.

## Wege zur Anmeldung

| Weg | So funktioniert er |
|---|---|
| Passkey | Fingerabdruck, Gesicht oder PIN des Geräts. Unter **Anmeldung** beliebig viele hinzufügen oder entfernen. |
| Link per E-Mail | Geht nur an `ADMIN_EMAIL`, gilt 15 Minuten und einmal. Ein neuer Link macht ältere ungültig. |
| Benutzername und Passwort | Gilt nur zusammen mit dem Code aus einer Authenticator-App. Unter **Anmeldung** zuerst das Passwort festlegen, dann die App verbinden. Ohne App bleibt dieser Weg gesperrt. |

Beim Verbinden der App zeigt Rudelplan Wiederherstellungscodes. Jeder ersetzt einmal den Code der App, falls das Handy weg ist. Bewahre sie sicher auf.

Passkeys gelten für die Adresse aus `APP_URL`. Ändert sich die Domain, musst du sie neu anlegen.

## Was du dort tun kannst

- **Übersicht:** Zahl der Reisen, Personen und Konten, laufende Version, Test-E-Mail senden
- **Einladungen:** Anfragen annehmen oder ablehnen, selbst einladen und festlegen, wer ein Konto bekommt, siehe [Einladungen und Registrierung](Einladungen.md)
- **Reisen:** Name, Zeitraum und Zahl der Personen sehen, Reisen löschen
- **Konten:** Name, E-Mail-Adresse, Zahl der Reisen und das Recht zum Anlegen von Reisen sehen, Konten löschen. Wer noch eine Reise verwaltet, lässt sich erst löschen, wenn die Reise gelöscht ist.
- **Rechtliches:** [Impressum und Datenschutzerklärung](Impressum-und-Datenschutz.md) erzeugen
- **Anmeldung:** Passkeys, Passwort und Authenticator-App

Kochplan, Einkaufslisten, Kosten und Angaben zur Ernährung zeigt die Verwaltung nicht. Sie gehören der jeweiligen Gruppe.

## Admin wechseln

`ADMIN_EMAIL` ändern und neu deployen. Das bisherige Konto ist sofort gesperrt. Meldet sich die neue Person zum ersten Mal an, werden Passkeys und Passwort des alten Kontos gelöscht.

## Zusätzlich schützen

Ist Rudelplan öffentlich erreichbar, lohnt sich für `/verwaltung` eine zweite Schutzschicht, zum Beispiel Cloudflare Access. Alles, was zur Anmeldung gehört, liegt unter diesem Pfad. Rudelplan prüft die Rechte trotzdem immer selbst.
