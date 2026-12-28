<div align="center">
<img src=".github/social-preview.png" width="800" alt="Rudelplan: Reisen und Treffen mit Freunden gemeinsam planen"/>

# Rudelplan
### Reisen und Treffen mit Freunden gemeinsam planen

[![Wiki](https://img.shields.io/badge/Doku-Wiki-0f5c5c)](https://github.com/roberteinsle/rudelplan/wiki)
[![Build](https://github.com/roberteinsle/rudelplan/actions/workflows/build.yml/badge.svg)](https://github.com/roberteinsle/rudelplan/actions/workflows/build.yml)
[![Lizenz](https://img.shields.io/badge/Lizenz-AGPL--3.0-blue)](LICENSE)
[![Stand](https://img.shields.io/badge/Stand-in%20Entwicklung-ffc145)](https://github.com/roberteinsle/rudelplan/wiki/Funktionen)

</div>

---

Rudelplan bringt die Planung einer gemeinsamen Reise an einen Ort: Wer kocht wann und was, was muss eingekauft werden, und wer schuldet wem wie viel? Für den Urlaub mit mehreren Familien, die Reise unter Singles oder den Spieleabend, auf dem eigenen Server und ohne Lizenzkosten. Die Oberfläche ist deutsch.

> **Rudelplan ist im Aufbau.** Bisher gibt es das technische Grundgerüst mit einer Startseite. Die Funktionen unten sind geplant, aber noch nicht benutzbar. Das Bild oben zeigt einen Entwurf mit erfundenen Daten.

## Fragen & Austausch

- **Fehler gefunden oder eine Idee?** → [Issue auf GitHub](https://github.com/roberteinsle/rudelplan/issues/new/choose)
- **Sicherheitslücke?** → bitte vertraulich, siehe [Sicherheitsrichtlinie](https://github.com/roberteinsle/rudelplan/security/policy)

## Installation & Schnellstart

Rudelplan läuft als Docker-Image (`ghcr.io/roberteinsle/rudelplan`) mit einer PostgreSQL-Datenbank. Gebraucht werden ein kleiner Server mit Docker, zum Beispiel mit Coolify, und eine Domain.

Die **[Anleitung im Wiki](https://github.com/roberteinsle/rudelplan/wiki/Installation)** führt durch die Schritte:

1. **PostgreSQL** anlegen.
2. **Rudelplan** mit der fertigen Compose-Datei anlegen und die Umgebungsvariablen eintragen ([Konfiguration](https://github.com/roberteinsle/rudelplan/wiki/Konfiguration)).
3. Domain eintragen und starten. Die Tabellen legt Rudelplan beim Start selbst an.

Für den Einsatz mit Freunden lohnt sich die Installation erst mit der ersten Version.

## So funktioniert's

1. Jemand legt eine Reise oder ein Treffen an und schickt den Einladungslink in die Gruppe.
2. Alle geben an, was sie nicht essen. Wer kocht, sieht das direkt im Kochplan.
3. Einzelne oder Paare tragen sich für Frühstück und Abendessen ein, füllen die Einkaufsliste und halten fest, was sie bezahlt haben.
4. Am Ende rechnet Rudelplan aus, wer wem wie viel zahlt.

- **Für das Handy gemacht:** Läuft im Browser, ohne App-Store.
- **Eigene Daten bleiben bei der Gruppe:** Betrieb auf dem eigenen Server, keine Weitergabe an Dritte.

## Funktionen

| Funktion | Wofür | Stand |
|---|---|---|
| Reise & Einladung | Reise oder Treffen anlegen, Gruppe per Link einladen | erste Version |
| Kochplan | Wer macht wann Frühstück oder Abendessen, was gibt es? Auch als Paar und nachträglich | erste Version |
| Ernährung | Unverträglichkeiten und Gewohnheiten pro Person, sichtbar für alle, die kochen | erste Version |
| Einkaufsliste | Was wird gebraucht, wer besorgt es? | erste Version |
| Kosten | Wer hat was bezahlt, wer schuldet wem wie viel? | erste Version |
| Mitbringliste | Wer bringt was mit? | danach |
| Anreise | Wer kommt wann, wer fährt mit wem, wo ist noch Platz im Auto? | danach |
| Aufgaben | Zuständigkeiten verteilen | danach |

Alles Weitere steht im **[Wiki](https://github.com/roberteinsle/rudelplan/wiki)**.

## Datenschutz & Sicherheit

Rudelplan läuft auf dem eigenen Server. Es gibt keine Telemetrie, und Schriften kommen vom eigenen Server statt von einem fremden Dienst. Angaben zu Unverträglichkeiten können Gesundheitsdaten sein. Sie werden deshalb verschlüsselt gespeichert und nur der eigenen Gruppe gezeigt, sobald es die Funktion gibt.

Jede Änderung am Code läuft durch Tests, statische Analyse und Prüfungen auf bekannte Schwachstellen.

## Mitmachen

Ideen und Wünsche sind willkommen, am besten als [Issue](https://github.com/roberteinsle/rudelplan/issues/new/choose) mit dem Ablauf, wie ihr eure Reisen heute plant.

**Für Entwickler:** PHP 8.5, Laravel 13, Livewire 4, Filament 5, Tailwind 4, PostgreSQL 18, Tests mit Pest. Das Repository öffnet sich fertig eingerichtet in GitHub Codespaces. `php artisan serve` startet die App, `vendor/bin/pest` die Tests. Hinweise zur Architektur stehen in [CLAUDE.md](CLAUDE.md), der geplante Umfang im [Konzept](docs/KONZEPT.md), Farben und Entwürfe unter [Design](docs/DESIGN.md). Das Wiki entsteht aus dem [Handbuch](handbuch/Home.md).

## Links

- **Wiki:** [Dokumentation und Installationsanleitung](https://github.com/roberteinsle/rudelplan/wiki)
- **Issues:** [Fehler und Ideen](https://github.com/roberteinsle/rudelplan/issues)

## Lizenz

Rudelplan ist freie Software unter der [GNU Affero General Public License v3.0](LICENSE). Jeder darf Rudelplan kostenlos nutzen, anpassen und weitergeben. Wer eine veränderte Version anderen über das Netz anbietet, muss deren Quelltext ebenfalls unter der AGPL-3.0 offenlegen.
