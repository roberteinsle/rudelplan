# Rudelplan

Orga-App für Reisen und Treffen mit Freunden: Essen, Einkauf, Mitbringliste, Ausgaben, Aufgaben und Anreise an einem Ort.

**Stand:** Konzept und Entwurf. Die Laravel-App ist noch nicht installiert. „Rudelplan“ ist ein Arbeitstitel.

- [Konzept und Umfang des MVP](docs/KONZEPT.md)
- [Design und Entwurfsbilder](docs/DESIGN.md)

## Schnellstart

1. Codespace öffnen (Code → Codespaces → Create codespace on main).
2. Nur beim ersten Mal: `bin/init-laravel.sh`
3. `php artisan serve` und in einem zweiten Terminal `npm run dev`

Details stehen im Handbuch (`handbuch/`, Quelle des Wikis).

## Betrieb

GitHub Actions baut das Image und schiebt es nach GHCR, Coolify holt es nur (`deploy/docker-compose.coolify.yml`). PostgreSQL ist eine eigene Coolify-Ressource.
