<?php

return [
    'title' => 'Zusammen planen, zusammen los',
    'tagline' => 'Die kostenlose Web-App für Reisen mit Freunden und Familien: Kochplan, Einkaufsliste und Kosten an einem Ort.',
    'create' => 'Reise anlegen',
    'login' => 'Anmelden',
    'how' => 'So funktioniert’s',
    'invited' => 'Du wurdest eingeladen? Dann öffne einfach den Link aus der Nachricht.',
    'menu' => [
        'label' => 'Auf dieser Seite',
        'features' => 'Funktionen',
        'steps' => 'So funktioniert’s',
        'ways' => 'Loslegen',
        'questions' => 'Fragen',
    ],
    'facts' => [
        'Kostenlos und ohne Werbung',
        'Läuft im Browser, ohne App-Store',
        'Eingeladene brauchen kein Passwort',
    ],
    'problem' => [
        'statement' => [
            'Ein Chat für die Fragen,',
            'ein Zettel für den Einkauf,',
            'eine Tabelle fürs Geld.',
            'Und keiner weiß,',
            'wer heute kocht.',
        ],
        'label' => 'Typische Nachrichten vor einer gemeinsamen Reise',
        'messages' => [
            ['name' => 'Kim', 'text' => 'Wer kocht eigentlich am Samstag?'],
            ['name' => 'Tom', 'text' => 'War das Lena, die kein Fleisch isst?'],
            ['name' => 'Max', 'text' => 'Kidneybohnen fehlen noch. Oder hat die schon jemand?'],
            ['name' => 'Lena', 'text' => 'Ich hab 184,60 € im Supermarkt bezahlt. Wer schreibt das auf?'],
        ],
    ],
    'features_title' => 'Alles für eure Gruppenreise an einem Ort',
    'features' => [
        'meals' => [
            'title' => 'Kochplan',
            'text' => 'Wer kocht wann, was gibt es, und wer isst was nicht?',
            'points' => [
                'Einzelne oder Paare tragen sich für Frühstück und Abendessen ein.',
                'Das Gericht lässt sich auch später noch nachtragen.',
                'Unverträglichkeiten, vegetarisch oder vegan: Wer kocht, sieht alles direkt über dem Plan.',
            ],
            'alt' => 'Kochplan in Rudelplan: oben, was die Gruppe nicht isst, darunter wer an welchem Tag Frühstück und Abendessen macht',
        ],
        'shopping' => [
            'title' => 'Einkaufsliste',
            'text' => 'Was fehlt noch, und wer besorgt es?',
            'detail' => 'Artikel lassen sich einem Gericht zuordnen. Mit „Ich mach’s“ sehen alle, dass sich jemand kümmert, und nichts landet doppelt im Wagen.',
            'alt' => 'Einkaufsliste in Rudelplan: Zutaten für Chili sin Carne, eine ist abgehakt, bei einer steht, wer sie besorgt',
        ],
        'costs' => [
            'title' => 'Kosten',
            'text' => 'Wer hat was bezahlt, und wer schuldet wem wie viel?',
            'detail' => 'Jede Ausgabe wird gleichmäßig pro Person aufgeteilt. Am Ende schlägt Rudelplan möglichst wenige Überweisungen vor.',
            'alt' => 'Kosten in Rudelplan: Du bekommst 719,08 Euro, darunter wer dir wie viel zahlt',
        ],
    ],
    'hero_alt' => 'Startseite einer Reise in Rudelplan: Heute macht Lena Frühstück, Erika und Max kochen Chili sin Carne',
    'sample' => 'Bilder aus der App mit erfundenen Beispieldaten',
    'steps' => [
        'title' => 'In drei Schritten zur gemeinsamen Planung',
        'items' => [
            ['title' => 'Reise anlegen', 'text' => 'Name, Ort und Zeitraum eintragen. Zum Anmelden reicht ein Code per E-Mail, ein Passwort gibt es nicht.'],
            ['title' => 'Link in die Gruppe schicken', 'text' => 'WhatsApp öffnet sich mit fertigem Text. Die anderen tippen auf den Link, wählen ihren Namen und sind dabei.'],
            ['title' => 'Gemeinsam planen', 'text' => 'Alle tragen sich zum Kochen ein, haken Einkäufe ab und halten fest, was sie bezahlt haben.'],
        ],
    ],
    'uses' => [
        'title' => 'Vom Familienurlaub bis zum Hüttenwochenende',
        'items' => [
            ['title' => 'Urlaub mit mehreren Familien', 'text' => 'Paare und Familien stehen zusammen in der Gruppe. Kinder zahlen erst mal nicht mit, das lässt sich pro Kind ändern.'],
            ['title' => 'Reise mit Freunden', 'text' => 'Einer zahlt das Haus, die Nächste den Einkauf. Jede Person gleicht nur ihren eigenen Anteil aus.'],
            ['title' => 'Hüttenwochenende oder Spieleabend', 'text' => 'Auch für kurze Treffen: Ein einziger Tag reicht, um Essen, Einkauf und Kosten zu planen.'],
        ],
    ],
    'ways' => [
        'title' => 'Zwei Wege zu Rudelplan',
        'title_host' => 'So kommst du zu Rudelplan',
        'open' => [
            'text' => 'Mit deiner E-Mail-Adresse legst du hier direkt die erste Reise an. Um Server und Updates musst du dich nicht kümmern.',
            'button' => 'Reise anlegen',
        ],
        'invite' => [
            'text' => 'Du planst direkt auf dieser Seite, ohne eigenen Server. Füll das kurze Formular aus, der Link kommt dann per E-Mail.',
            'button' => 'Einladung anfragen',
        ],
        'host' => [
            'title' => 'Selbst hosten',
            'text' => 'Rudelplan ist freie Software. Mit Docker und PostgreSQL läuft es auf deinem eigenen Server, und alle Daten bleiben bei dir.',
            'guide' => 'Server einrichten',
            'manual' => 'Rudelplan installieren',
            'source' => 'Quellcode auf GitHub',
        ],
    ],
    'faq' => [
        'title' => 'Häufige Fragen',
        'access' => [
            'question' => 'Wie komme ich an einen Zugang?',
            'open' => 'Wähle „Reise anlegen“ und bestätige deine E-Mail-Adresse mit einem Code. Oder du betreibst Rudelplan selbst.',
            'invite' => 'Frag über das Formular eine Einladung an und bestätige deine E-Mail-Adresse. Passt alles, bekommst du einen Link per E-Mail, der einmal und 7 Tage lang gilt. Oder du betreibst Rudelplan selbst. Wer nur bei einer Reise mitmacht, braucht das nicht: Dafür reicht der Link aus der Gruppe.',
            'closed' => 'Auf dieser Seite gibt es zurzeit keine neuen Zugänge, du kannst Rudelplan aber selbst betreiben. Wer nur bei einer Reise mitmacht, öffnet den Link aus der Gruppe.',
        ],
        'items' => [
            ['question' => 'Was ist Rudelplan?', 'answer' => 'Rudelplan ist eine kostenlose Web-App, mit der Gruppen gemeinsame Reisen und Treffen organisieren. Sie verbindet einen Kochplan mit Unverträglichkeiten, eine gemeinsame Einkaufsliste und die Abrechnung der Kosten.'],
            ['question' => 'Was kostet Rudelplan?', 'answer' => 'Nichts. Es gibt kein Abo und keine Werbung, und du gibst keine Zahlungsdaten ein.'],
            ['question' => 'Müssen sich alle registrieren?', 'answer' => 'Nein. Nur wer die Reise anlegt, braucht eine E-Mail-Adresse. Alle anderen öffnen den Einladungslink und wählen ihren Namen. Eine E-Mail-Adresse ist für sie freiwillig und hilft, auf einem anderen Gerät wieder hineinzukommen.'],
            ['question' => 'Muss ich eine App installieren?', 'answer' => 'Nein. Rudelplan läuft im Browser, auf dem Handy genauso wie am Computer.'],
            ['question' => 'Wer sieht meine Unverträglichkeiten?', 'answer' => 'Nur deine eigene Gruppe. Die Angaben sind freiwillig, werden verschlüsselt gespeichert und gelöscht, sobald du die Reise verlässt.'],
            ['question' => 'Wie werden die Kosten aufgeteilt?', 'answer' => 'Jede Ausgabe wird gleichmäßig auf alle verteilt, die mitzahlen. Jede Person gleicht für sich aus, auch bei Paaren. Kinder zahlen erst mal nicht mit, das lässt sich pro Kind umstellen. Rudelplan rechnet nur aus, wer wem wie viel zahlt, und überweist selbst nichts.'],
            ['question' => 'Kann ich eine Reise wieder löschen?', 'answer' => 'Ja. Wer die Reise verwaltet, kann sie jederzeit löschen. Damit verschwindet alles, was zu ihr gehört.'],
            ['question' => 'Kann ich Rudelplan selbst betreiben?', 'answer' => 'Ja. Rudelplan ist freie Software unter der AGPL-3.0 und läuft als Docker-Image auf dem eigenen Server.'],
        ],
    ],
    'closing' => [
        'title' => 'Wohin geht es mit deinem Rudel?',
        'text' => [
            'open' => 'Leg die Reise an und schick den Link in die Gruppe.',
            'invite' => 'Frag eine Einladung an, leg die Reise an und schick den Link in die Gruppe.',
            'closed' => 'Richte Rudelplan auf deinem Server ein und schick den Link in die Gruppe.',
        ],
    ],
];
