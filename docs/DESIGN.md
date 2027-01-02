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

## Meldungen

- Erfolg: Petrol, unten über der Navigation, blendet nach 5 Sekunden aus. Die Meldung liegt über der Seite, damit beim Verschwinden nichts verrutscht. Was danach noch wichtig ist, gehört zusätzlich in die Seite.
- Fehler: Rot, oben, bleibt stehen, bis jemand ihn schließt oder weitermacht.

## Ladezustände

- Knöpfe zeigen sofort einen Ladekreis und, wo Platz ist, einen Text wie „Wird gespeichert …“. Sie sind so lange gesperrt. Beim Abhaken wird das Kästchen selbst zum Ladekreis.
- Dauert ein Seitenwechsel länger als 0,4 Sekunden, läuft oben ein schmaler Balken. Er nennt keinen Prozentwert, weil niemand weiß, wie lange es noch dauert.
- Ohne Verbindung bietet die Fehlermeldung **Erneut versuchen** an, die Eingaben bleiben stehen.
- Keine grauen Platzhalter und keine Ladeseite beim Start: Die Seiten kommen fertig vom Server, beides würde nur flackern oder aufhalten.
- Bei reduzierter Bewegung blenden Ladekreis und Balken langsam, statt sich zu drehen oder zu laufen.

## App-Icon

Drei Wölfe als Rudel, der vordere in Sonnengelb auf Petrol. Vorlage ist `public/favicon.svg`; daraus entstehen `public/favicon.ico`, `public/apple-touch-icon.png` (180 × 180, ohne runde Ecken) und das Zeichen in `.github/social-preview.png` und `public/og-image.png` (Vorschaubild für geteilte Links). Wer das Icon ändert, erneuert alle fünf und erhöht `?v=` in `resources/views/components/layout.blade.php`, damit Browser und Cloudflare das neue Bild laden. Die neue Adresse erst aufrufen, wenn die neue Version läuft, sonst bleibt dort das alte Bild im Cache.

## Startseite

Nur die Startseite nutzt die volle Breite: Petrol oben und unten, dazwischen helle Flächen, gelb ist allein der Weg zum eigenen Konto, je nach Einstellung **Einladung anfragen** oder **Reise anlegen**. Beworben wird nur, was es schon gibt, ohne erfundene Kundenstimmen oder Zahlen.

Die Handybilder in `resources/images/start` sind echte Bilder der App mit der Beispielreise. Ändert sich die Oberfläche sichtbar, erzeugt `node scripts/start-images.cjs` sie neu (Voraussetzungen stehen in der Datei). Beträge und Namen in den Bildern stehen auch in den Bildbeschreibungen in `lang/de/start.php`.

## 404-Seite

Nachts im Wald: Die Null ist der Mond, im Dunkeln leuchten drei Augenpaare. Eine Taschenlampe folgt Maus oder Finger. Sind alle drei Wölfe gefunden, wird es Tag, und sie finden sich wie im App-Icon zusammen. Fremde sehen darunter Kochplan, Einkaufsliste und Kosten mit den Bildern und Texten der Startseite, Angemeldete nur den Weg zu ihren Reisen.

- Die Seite bleibt bei Status 404 und `noindex` und verrät nie, ob es eine Reise gibt: gleicher Text für gelöscht, fremd und nie vorhanden.
- Alles geht auch mit der Tastatur. Ohne JavaScript und bei reduzierter Bewegung sind alle Wege weiter erreichbar.
- Dateien: `resources/views/errors/404.blade.php`, `resources/js/not-found.js`, Klassen `lost-…` in `resources/css/app.css`. Die übrigen Fehlerseiten bleiben schlicht, damit sie auch bei Störungen funktionieren.

## Entwurfsbilder

Bilder, keine lauffähige App. Alle Namen und Beträge sind erfunden.

| Start | Essen | Listen | Kosten |
|---|---|---|---|
| ![Start](entwurf/rudelplan-start.png) | ![Essen](entwurf/rudelplan-essen.png) | ![Listen](entwurf/rudelplan-listen.png) | ![Kosten](entwurf/rudelplan-kosten.png) |

[Alle Ansichten in einem Bild](entwurf/rudelplan-uebersicht.png)
