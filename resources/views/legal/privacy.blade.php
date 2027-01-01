{{-- Markdown. Describes what the app really does: change it together with the code. Values from $d->get() are escaped. --}}
@if ($d->has('privacy_intro'))
{!! $d->markdown('privacy_intro') !!}

@endif
## 1. Verantwortlicher

Verantwortlich für die Datenverarbeitung auf dieser Website und in der App ist:

{!! $d->lines('operator', 'street', 'postcode_city', 'country') !!}

@if ($d->has('phone'))
Telefon: {!! $d->phone() !!}\
@endif
E-Mail: {!! $d->email() !!}

@if ($d->has('dpo'))
**Datenschutzbeauftragte Person:**\
{!! $d->get('dpo') !!}

@endif
## 2. Überblick

Mit dieser App planen Gruppen gemeinsame Reisen und Treffen: wer kocht, was eingekauft wird und wer was bezahlt hat. Wir verarbeiten personenbezogene Daten nur, soweit das dafür nötig ist oder du eingewilligt hast. Es gibt keine Werbung, keine Analysedienste und keine Weitergabe zu Werbezwecken. Schriften, Skripte und Bilder kommen von unserer eigenen Adresse.

## 3. Hosting

@if ($d->has('hoster'))
Website und App werden bei folgendem Anbieter betrieben:

{!! $d->get('hoster') !!}

@else
Website und App werden auf einem Server unseres Hosting-Anbieters betrieben.

@endif
Der Anbieter verarbeitet die Daten in unserem Auftrag (Art. 28 DSGVO). Rechtsgrundlage ist unser berechtigtes Interesse an einem sicheren und zuverlässigen Betrieb (Art. 6 Abs. 1 lit. f DSGVO).

@if ($d->bool('cloudflare'))
Alle Aufrufe laufen über das Netzwerk von Cloudflare. Anbieter ist die Cloudflare, Inc., 101 Townsend St., San Francisco, CA 94107, USA. Cloudflare leitet die Aufrufe an unseren Server weiter und wehrt Angriffe ab. Dabei verarbeitet Cloudflare deine IP-Adresse, die aufgerufene Adresse sowie Angaben zu Browser und Gerät. Weil die verschlüsselte Verbindung bei Cloudflare endet und zu unserem Server neu aufgebaut wird, laufen auch die Inhalte der App durch dieses Netzwerk. Rechtsgrundlage ist unser berechtigtes Interesse an einem sicheren und schnellen Betrieb (Art. 6 Abs. 1 lit. f DSGVO), für Angaben zur Ernährung deine Einwilligung.

Cloudflare ist für uns als Auftragsverarbeiter tätig (Art. 28 DSGVO) und kann Daten in den USA verarbeiten. Grundlage dafür sind die Zertifizierung nach dem EU-US Data Privacy Framework und die Standardvertragsklauseln der EU-Kommission. Mehr dazu steht in der [Datenschutzerklärung von Cloudflare](https://www.cloudflare.com/privacypolicy/).

@endif
## 4. Server-Protokolle

Beim Aufruf einer Seite verarbeitet der Server technisch notwendige Daten: IP-Adresse, Datum und Uhrzeit, aufgerufene Adresse, Statuscode, übertragene Datenmenge, die zuvor besuchte Seite sowie Browser und Betriebssystem. Sie dienen dazu, die Seiten auszuliefern und Angriffe abzuwehren (Art. 6 Abs. 1 lit. f DSGVO). Wir löschen sie nach spätestens {!! $d->get('log_retention_days') !!} Tagen, sofern wir sie nicht zur Aufklärung eines Sicherheitsvorfalls brauchen.

Damit niemand Anmeldecodes oder Einladungslinks durchprobiert, zählen wir Anfragen je IP-Adresse und je E-Mail-Adresse. Diese Zähler gelten höchstens eine Stunde.

## 5. Cookies

Wir setzen nur technisch notwendige Cookies (§ 25 Abs. 2 Nr. 2 TDDDG):

- **Sitzung:** hält deine Sitzung und läuft {{ $sessionMinutes }} Minuten nach der letzten Aktivität ab.
- **Formularschutz:** schützt Formulare vor Missbrauch, gleiche Laufzeit.
- **Angemeldet bleiben:** wird gesetzt, wenn du dich anmeldest oder einer Reise beitrittst, damit du auf diesem Gerät dabei bleibst. Es gilt bis zu 400 Tage und wird beim Abmelden gelöscht.

Rechtsgrundlage für die Verarbeitung ist die Bereitstellung der App (Art. 6 Abs. 1 lit. b DSGVO).

## 6. Konto und Anmeldung

Wer eine Reise anlegt, gibt Name und E-Mail-Adresse an. Wer über den Link einer Reise dazukommt, braucht nur einen Namen, die E-Mail-Adresse ist dann freiwillig. Passwörter gibt es für Teilnehmende nicht.

Zur Anmeldung schicken wir einen Code an deine E-Mail-Adresse. Er gilt {{ $codeMinutes }} Minuten und nur einmal. Wir speichern davon nur eine Prüfsumme, die E-Mail-Adresse, die Zeitpunkte und die Zahl der Versuche. Abgelaufene Einträge löscht die App bei späteren Anmeldungen.

Deine E-Mail-Adresse sehen andere in der Gruppe nicht. Wer diese App betreibt, sieht in einem geschützten Bereich Namen und Zeiträume der Reisen sowie Name, E-Mail-Adresse und Anlagedatum der Konten und kann beides löschen. Rechtsgrundlage ist die Bereitstellung der App (Art. 6 Abs. 1 lit. b DSGVO).

@if ($byInvitation)
**Einladung anfragen:** Ein Konto für eigene Reisen gibt es hier nur mit Einladung. Im Formular fragen wir nach Vorname, Nachname, E-Mail-Adresse und danach, woher wir uns kennen. Die Telefonnummer ist freiwillig und dient nur für Rückfragen. Telefonnummer und Antwort speichern wir verschlüsselt. Damit niemand eine fremde Adresse angibt, bestätigst du sie zuerst über einen Link, den wir dir per E-Mail schicken. Danach bekommst du eine E-Mail, dass die Anfrage da ist. Wir nutzen die Angaben nur, um über die Einladung zu entscheiden und sie zu verschicken. Rechtsgrundlage ist die Bearbeitung deiner Anfrage (Art. 6 Abs. 1 lit. b DSGVO).

@endif
## 7. E-Mails

@if ($d->has('mail_provider'))
Anmeldecodes und E-Mails zu Einladungen verschicken wir über folgenden Dienst, der deine E-Mail-Adresse und den Inhalt der Nachricht in unserem Auftrag verarbeitet:

{!! $d->get('mail_provider') !!}
@else
Anmeldecodes und E-Mails zu Einladungen verschicken wir über den E-Mail-Server unseres Anbieters. Er verarbeitet dabei deine E-Mail-Adresse und den Inhalt der Nachricht.
@endif

## 8. Reisen und Treffen

Zu einer Reise speichern wir Name, Ort und Zeitraum, die Namen der Teilnehmenden, wer als Paar oder Familie zusammengehört, welche Kinder mitkommen, dazu Kochplan, Einkaufsliste, Ausgaben und Zahlungen. Ein Änderungsprotokoll hält fest, wer wann was geändert hat. Damit die App dir Neues markieren kann, merkt sie sich, bis zu welcher Änderung du die Neuigkeiten schon gesehen hast. Zahlungen führt die App nicht aus, sie rechnet nur aus, wer wem wie viel zahlt.

Diese Daten sehen alle in der jeweiligen Reise. Wer den Einladungslink hat, sieht Name, Ort und Zeitraum der Reise sowie Namen aus der Gruppe und kann beitreten. Rechtsgrundlage ist die Bereitstellung der App (Art. 6 Abs. 1 lit. b DSGVO).

Andere können deinen Namen oder die Namen deiner Kinder eintragen, bevor du selbst beitrittst. Wir haben die Angaben dann von der Person, die sie eingetragen hat, und verarbeiten sie aufgrund des berechtigten Interesses der Gruppe an der gemeinsamen Planung (Art. 6 Abs. 1 lit. f DSGVO).

## 9. Angaben zur Ernährung

Du kannst angeben, wie du dich ernährst und was du nicht isst oder nicht verträgst. Solche Angaben können Gesundheitsdaten oder andere besonders geschützte Daten sein. Sie sind freiwillig, werden verschlüsselt gespeichert und sind für alle in der jeweiligen Reise sichtbar, damit beim Kochen nichts schiefgeht.

Rechtsgrundlage ist deine ausdrückliche Einwilligung (Art. 6 Abs. 1 lit. a und Art. 9 Abs. 2 lit. a DSGVO). Du widerrufst sie, indem du die Angaben in der App löschst. Wer Angaben für andere einträgt, braucht deren Einverständnis, bei Kindern das der Eltern.

## 10. Einladung über WhatsApp oder E-Mail

Der Einladungslink lässt sich mit einem Knopf über WhatsApp oder das eigene E-Mail-Programm verschicken. Daten gehen erst an diese Dienste, wenn du den Knopf benutzt. Dann gelten deren Datenschutzbestimmungen.

## 11. Wie lange wir Daten speichern

- **Reise:** bis die Person, die sie verwaltet, sie löscht. Damit verschwindet alles, was zu ihr gehört.
- **Reise verlassen:** Deine Angaben zur Ernährung werden sofort gelöscht. Hast du etwas bezahlt oder eine Zahlung eingetragen, bleibt dein Name in den Kosten der Gruppe stehen, damit die Abrechnung stimmt.
- **Konto:** bis du es in der App unter „Konto“ löschst. Konten ohne E-Mail-Adresse löscht die App selbst, sobald sie zu keiner Reise mehr gehören.
@if ($byInvitation)
- **Anfrage einer Einladung:** bis {{ $keepDays }} Tage nach unserer Entscheidung, auch wenn wir ablehnen. Bestätigst du deine E-Mail-Adresse nicht, löschen wir die Anfrage nach {{ $confirmDays }} Tagen.
@endif

In Sicherungskopien können gelöschte Daten noch enthalten sein, bis die Kopien überschrieben werden.

## 12. Kontakt per E-Mail

Wenn du uns schreibst, verarbeiten wir deine Angaben, um die Anfrage zu beantworten (Art. 6 Abs. 1 lit. b oder f DSGVO). Wir löschen sie, sobald sie dafür nicht mehr nötig sind und keine gesetzliche Pflicht zur Aufbewahrung besteht.

## 13. Deine Rechte

Du hast das Recht auf Auskunft (Art. 15 DSGVO), Berichtigung (Art. 16), Löschung (Art. 17), Einschränkung der Verarbeitung (Art. 18) und Datenübertragbarkeit (Art. 20). Eine Einwilligung kannst du jederzeit mit Wirkung für die Zukunft widerrufen (Art. 7 Abs. 3). Eine formlose E-Mail an die oben genannte Adresse genügt.

**Widerspruchsrecht (Art. 21 DSGVO): Verarbeiten wir Daten auf Grundlage eines berechtigten Interesses (Art. 6 Abs. 1 lit. f DSGVO), kannst du dem aus Gründen, die sich aus deiner besonderen Situation ergeben, jederzeit widersprechen.**

Entscheidungen, die ausschließlich automatisiert getroffen werden und dir gegenüber rechtliche Wirkung haben (Art. 22 DSGVO), treffen wir nicht.

Du kannst dich außerdem bei einer Datenschutz-Aufsichtsbehörde beschweren (Art. 77 DSGVO), insbesondere in dem Bundesland deines Wohnorts oder unseres Sitzes.

@if ($d->has('privacy_extra'))
{!! $d->markdown('privacy_extra') !!}

@endif
Stand: {{ $date }}
