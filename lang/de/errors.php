<?php

return [
    'home' => 'Zur Startseite',
    '403' => ['title' => 'Das darfst du hier nicht', 'text' => 'Dafür fehlt dir die Berechtigung. Frag die Person, die die Reise verwaltet.'],
    '404' => [
        'title' => 'Seite nicht gefunden',
        'lost' => [
            'title' => 'Hier ist dein Rudel nicht',
            'guest' => 'Diese Seite gibt es nicht. Vielleicht ist der Link veraltet oder unterwegs ein Zeichen verloren gegangen.',
            'member' => 'Diese Seite gibt es nicht, oder sie gehört zu keiner deiner Reisen. Frag am besten in deiner Gruppe nach.',
        ],
        'found' => [
            'title' => 'Rudel komplett!',
            'guest' => 'Eine kocht, einer kauft ein, einer hat bezahlt. Und mit Rudelplan wissen es alle.',
            'member' => 'So ist es am schönsten. Deine Reisen findest du hier.',
        ],
        'trips' => 'Zu meinen Reisen',
        'hint' => 'Drei Wölfe sitzen noch im Dunkeln. Findest du sie?',
        'progress' => ':found von 3 gefunden',
        'eyes' => 'Augen im Dunkeln anleuchten',
        'wolves' => [
            ['name' => 'Kochplan', 'text' => 'Ich koche am Samstag Chili.'],
            ['name' => 'Einkaufsliste', 'text' => 'Die Kidneybohnen? Hab ich!'],
            ['name' => 'Kosten', 'text' => 'Ich hab 184,60 € bezahlt.'],
        ],
        'pitch' => [
            'title' => 'Wo du schon mal hier bist',
            'more' => 'Rudelplan kennenlernen',
        ],
    ],
    '419' => ['title' => 'Die Seite war zu lange offen', 'text' => 'Bitte lade sie neu und versuch es noch einmal.'],
    '429' => ['title' => 'Zu viele Versuche', 'text' => 'Bitte warte ein wenig und versuch es dann noch einmal.'],
    '500' => ['title' => 'Da ist etwas schiefgelaufen', 'text' => 'Der Fehler liegt bei uns. Bitte versuch es gleich noch einmal.'],
    '503' => ['title' => 'Kurze Wartungspause', 'text' => 'Rudelplan ist gleich wieder da.'],
];
