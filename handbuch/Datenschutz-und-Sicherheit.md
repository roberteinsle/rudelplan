# Datenschutz und Sicherheit

## Welche Daten Rudelplan speichert

| Daten | Wozu |
|---|---|
| Name | sichtbar für die eigene Gruppe |
| E-Mail-Adresse | nur zum Anmelden, für Eingeladene freiwillig, für andere in der Gruppe nicht sichtbar |
| Ernährung | freiwillig, verschlüsselt gespeichert, sichtbar für die eigene Gruppe |
| Kochplan, Einkaufsliste, Ausgaben und Zahlungen | sichtbar für die eigene Gruppe |
| Änderungsprotokoll | wer wann was geändert hat, ohne Angaben zur Ernährung |

Cookies nutzt Rudelplan nur für die Sitzung und dafür, dass man angemeldet bleibt. Der Server kann Zugriffe protokollieren.

Schriften und Skripte liefert der eigene Server aus. Es gibt keine Telemetrie.

## Wie die Daten geschützt sind

- Jede Gruppe sieht nur ihre eigenen Daten.
- Angaben zur Ernährung können Gesundheitsdaten sein. Sie werden gelöscht, sobald jemand die Reise verlässt.
- Anmelde-Codes gelten 15 Minuten, nur einmal und nur für wenige Versuche. Gespeichert wird nur eine Prüfsumme.
- Der Einladungslink ist nicht zu erraten und lässt sich sperren oder erneuern. Wer ihn hat, kann beitreten.

## Daten löschen

- **Reise löschen:** entfernt alles, was zu ihr gehört. Das kann, wer sie verwaltet.
- **Reise verlassen oder Konto löschen:** entfernt die Person. Hat sie etwas bezahlt oder eine Zahlung eingetragen, bleibt ihr Name in den Kosten der Gruppe stehen, damit die Abrechnung stimmt.
- Konten ohne E-Mail-Adresse löscht Rudelplan selbst, sobald sie zu keiner Reise mehr gehören.

Wer Rudelplan für andere betreibt, ist selbst für den Datenschutz verantwortlich, zum Beispiel für die Datenschutzhinweise. Impressum und Datenschutzerklärung lassen sich unten auf der Startseite verlinken, siehe [Konfiguration](Konfiguration.md).

## Admin-Bereich schützen

Ist die App öffentlich erreichbar, lohnt sich für `/admin` eine zusätzliche Schutzschicht, zum Beispiel Cloudflare Access. Rudelplan prüft die Rechte trotzdem immer selbst.

## Sicherheitslücken melden

Bitte **nicht** als öffentliches Issue. Der Weg steht in der [Sicherheitsrichtlinie](https://github.com/roberteinsle/rudelplan/security/policy).
