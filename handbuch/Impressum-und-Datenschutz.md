# Impressum und Datenschutz

Wer Rudelplan öffentlich betreibt, braucht in der Regel ein Impressum und eine Datenschutzerklärung. Rudelplan erzeugt beide Seiten aus deinen Angaben.

> Die Vorlagen sind ein Ausgangspunkt und ersetzen keine Rechtsberatung. Lies die Seiten, bevor du andere einlädst.

## Seiten erzeugen

1. Im Admin-Bereich **Rechtliches** öffnen. Wer den Admin-Bereich öffnen darf, steht in der [Konfiguration](Konfiguration.md).
2. Die Angaben zum Betreiber eintragen: Name, Anschrift und E-Mail-Adresse sind Pflicht.
3. Unter **Datenschutz** den Hosting-Anbieter und den E-Mail-Versanddienst eintragen. Ob die Domain über Cloudflare läuft, erkennt Rudelplan selbst.
4. Auf **Impressum erzeugen** und **Datenschutzerklärung erzeugen** klicken.

Die Seiten sind sofort öffentlich unter `/impressum` und `/datenschutz`. Rudelplan verlinkt sie unten auf jeder Seite und nimmt sie in die [Sitemap](Suchmaschinen.md) auf.

## Was du prüfen solltest

- **Server-Protokolle:** Die eingetragene Frist muss zu deinem Server passen. Rudelplan stellt sie nicht ein.
- **Verträge:** Mit Hosting-Anbieter, Cloudflare und E-Mail-Dienst brauchst du einen Vertrag zur Auftragsverarbeitung.
- **Weitere Dienste:** Setzt du etwas ein, das Rudelplan nicht kennt, ergänze es unter **Eigener Text**.

## Seiten ändern

**Speichern** ändert nur deine Angaben, die Seiten bleiben, wie sie sind. Erst **neu erzeugen** ersetzt den Text und das Datum. Passt eine Seite nicht mehr zu deinen Angaben oder nach einem Update nicht mehr zur App, steht im Menü neben **Rechtliches** ein Ausrufezeichen.

## Eigene Seiten verwenden

Hast du beide Texte schon auf einer anderen Website, trage ihre Adressen als `LEGAL_NOTICE_URL` und `PRIVACY_URL` ein. Eine in Rudelplan erzeugte Seite hat Vorrang.
