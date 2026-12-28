# Design

## Farben

| Farbe | Verwendung |
|---|---|
| `#E6F0EE` | Hintergrund |
| `#12302F` | Text |
| `#0F5C5C` | Petrol: Navigation und Häkchen, mit weißer Schrift |
| `#FFC145` | Sonnengelb: Hauptbutton, mit dunkler Schrift `#12302F` |
| `#FFFFFF` | Karten |
| `#4F6664` | Nebentext |
| `#166534` | „du bekommst“ |
| `#B42318` | „du schuldest“ und Fehler |
| `#DCE7E5` | Linien und Rahmen |
| `#DDEBE9` | Flächen hinter Symbolen und dem aktiven Menüpunkt |

## Schrift und Form

- Überschriften: Plus Jakarta Sans 800. Text und Beträge: Inter. Beide lokal ausliefern.
- Abgerundete weiße Karten, pillenförmige Buttons, ein Hauptbutton pro Bildschirm.

## App-Icon

Drei Wölfe als Rudel, der vordere in Sonnengelb auf Petrol. Vorlage ist `public/favicon.svg`; daraus entstehen `public/favicon.ico`, `public/apple-touch-icon.png` (180 × 180, ohne runde Ecken) und das Zeichen in `.github/social-preview.png` und `public/og-image.png` (Vorschaubild für geteilte Links). Wer das Icon ändert, erneuert alle fünf und erhöht `?v=` in `resources/views/components/layout.blade.php`, damit Browser und Cloudflare das neue Bild laden. Die neue Adresse erst aufrufen, wenn die neue Version läuft, sonst bleibt dort das alte Bild im Cache.

## Startseite

Nur die Startseite nutzt die volle Breite: Petrol oben und unten, dazwischen helle Flächen, gelb ist allein **Reise anlegen**. Beworben wird nur, was es schon gibt, ohne erfundene Kundenstimmen oder Zahlen.

Die Handybilder in `resources/images/start` sind echte Bilder der App mit der Beispielreise. Ändert sich die Oberfläche sichtbar, erzeugt `node scripts/start-images.cjs` sie neu (Voraussetzungen stehen in der Datei). Beträge und Namen in den Bildern stehen auch in den Bildbeschreibungen in `lang/de/start.php`.

## Entwurfsbilder

Bilder, keine lauffähige App. Alle Namen und Beträge sind erfunden.

| Start | Essen | Listen | Kosten |
|---|---|---|---|
| ![Start](entwurf/rudelplan-start.png) | ![Essen](entwurf/rudelplan-essen.png) | ![Listen](entwurf/rudelplan-listen.png) | ![Kosten](entwurf/rudelplan-kosten.png) |

[Alle Ansichten in einem Bild](entwurf/rudelplan-uebersicht.png)
