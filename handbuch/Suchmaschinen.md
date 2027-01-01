# Suchmaschinen

Suchmaschinen dürfen nur die öffentliche Startseite, das Impressum und die Datenschutzerklärung aufnehmen. Reisen, Einladungen, Anmeldung, Konto und Verwaltung sind immer mit `noindex` gekennzeichnet und stehen in keiner der Dateien unten.

## Was Rudelplan bereitstellt

| Adresse | Inhalt |
|---|---|
| `/robots.txt` | erlaubt das Lesen und nennt die Sitemap |
| `/sitemap.xml` | die Startseite, dazu Impressum und Datenschutzerklärung, sobald es sie gibt |
| `/llms.txt` | kurze Beschreibung und häufige Fragen für KI-Dienste |

Die Startseite erklärt Rudelplan mit Bildern aus der App, drei Schritten, den Wegen zu einem Zugang und häufigen Fragen. Sie enthält außerdem eine Beschreibung, Angaben für die Vorschau geteilter Links (Open Graph) und strukturierte Daten nach Schema.org, auch zu den häufigen Fragen.

Alle Adressen kommen aus `APP_URL`. Die Variable muss deshalb genau die öffentliche Adresse enthalten.

Private Pfade sperrt die `robots.txt` absichtlich nicht: Eine Suchmaschine muss eine Seite lesen dürfen, um `noindex` zu sehen.

## Bei Suchmaschinen anmelden

1. Die Domain bei [Bing Webmaster Tools](https://www.bing.com/webmasters) oder in der [Google Search Console](https://search.google.com/search-console) hinzufügen und bestätigen, am einfachsten über einen DNS-Eintrag.
2. Als Sitemap `https://rudelplan.example.com/sitemap.xml` einreichen.

Bis die Seite erscheint, können Tage bis Wochen vergehen.

## Nicht gefunden werden

Mit `SEARCH_INDEXING=false` tragen auch diese Seiten `noindex`, und `/sitemap.xml` und `/llms.txt` gibt es nicht mehr. Das passt, wenn du Rudelplan nur für die eigene Gruppe betreibst. Danach neu deployen. Fehlt die Variable in deiner Compose-Datei, ergänze sie dort nach der [aktuellen Vorlage](../deploy/docker-compose.coolify.yml).
