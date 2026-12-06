<?php
declare(strict_types=1);

$write = static function (string $prompt, array $answers, string $why, array $errors, ?string $retry = null): array {
    return [
        'stage' => 'Samostatný pokus', 'type' => 'translate', 'prompt' => $prompt,
        'answer' => $answers, 'options' => [], 'why' => $why, 'errors' => $errors,
        'transfer' => true, 'retry' => $retry,
    ];
};

return [
    'now' => [
        // A confirmed school outcome can be referenced here once the ŠVP is available.
        'curriculumOutcome' => null,
        'title' => 'Zvyk, nebo zpráva z místa?',
        'goal' => 'Umíš anglicky rozlišit pravidelnou činnost od toho, co někdo dělá právě teď.',
        'scene' => 'Kamarád se ptá, co děláš každou sobotu. O chvíli později mu posíláš živou zprávu přímo ze hřiště.',
        'examples' => [
            ['I play football every Saturday.', 'Každou sobotu. Mluvíš o zvyku, proto použiješ I play.'],
            ['I’m playing football right now.', 'Přímo teď na hřišti. Použiješ I am + playing.'],
        ],
        'steps' => ['now-guide', 'now-transfer'],
        'items' => [
            'now-guide' => [
                'stage' => 'Pokus s nápovědou', 'type' => 'choice',
                'prompt' => 'Právě vaříš večeři a kamarád ti volá. Co mu řekneš?',
                'hint' => 'Je to živá zpráva. Po I přidej am a sloveso zakonči na -ing.',
                'answer' => 'I’m cooking dinner.',
                'options' => ['I cook dinner.', 'I cooking dinner.', 'I’m cooking dinner.'],
                'why' => 'Mluvíš o večeři, kterou připravuješ teď. Ve větě potřebuješ I am cooking.',
                'errors' => [
                    'I cook dinner.' => 'I cook dinner se hodí, když vyprávíš, co děláš obvykle. Kamarád se ptá na to, co se děje během hovoru.',
                    'I cooking dinner.' => 'Cooking vyjadřuje probíhající děj, ale ve větě chybí am. I am můžeš zkrátit na I’m.',
                ],
                'retry' => 'now-guide-retry',
            ],
            'now-guide-retry' => [
                'stage' => 'Nový pokus s nápovědou', 'type' => 'choice',
                'prompt' => 'Vyprávíš o svém zvyku. Každý pátek hraješ basketbal. Která věta to říká?',
                'hint' => 'Every Friday znamená každý pátek. Vyber tvar pro činnost, která se opakuje.',
                'answer' => 'I play basketball every Friday.',
                'options' => ['I’m playing basketball every Friday.', 'I play basketball every Friday.'],
                'why' => 'U pravidelné činnosti použiješ po I základní tvar play.',
                'errors' => ['I’m playing basketball every Friday.' => 'I’m playing se v této lekci hodí pro probíhající děj. Tady říkáš, co děláš každý pátek.'],
            ],
            'now-transfer' => $write(
                'Telefonuješ z parku a právě čteš knihu. Napiš kamarádovi anglicky celou větu o tom, co děláš.',
                ['I am reading a book.', 'I’m reading a book.', 'I am reading a book now.', 'I’m reading a book now.', 'I am reading a book right now.', 'I’m reading a book right now.'],
                'Popisuješ, co se děje teď v parku. Funguje I am reading i zkrácené I’m reading.',
                ['I read a book.' => 'I read a book vyjadřuje zvyk nebo pravidelnou činnost. V parku právě čteš, proto potřebuješ am reading.',
                    'I reading a book.' => 'Reading už má správnou koncovku. Mezi I a reading přidej am.'],
                'now-transfer-retry',
            ),
            'now-transfer-retry' => $write(
                'Jsi doma a právě sleduješ televizi. Napiš anglicky celou větu o tom, co děláš.',
                ['I am watching TV.', 'I’m watching TV.', 'I am watching TV now.', 'I’m watching TV now.', 'I am watching TV right now.', 'I’m watching TV right now.', 'I am watching television.', 'I’m watching television.'],
                'Tahle věta popisuje živou scénu. I am watching TV říká, co právě děláš.',
                ['I watch TV.' => 'Tohle je věta o zvyku. Pro děj právě teď potřebuješ am watching.',
                    'I watching TV.' => 'Mezi I a watching patří am.'],
            ),
        ],
    ],
    'places' => [
        'curriculumOutcome' => null,
        'title' => 'Připomenutí z mise Co se děje právě teď',
        'goal' => 'Použiješ stejnou dovednost při popisu někoho jiného.',
        'steps' => ['places-now-recall'],
        'items' => [
            'places-now-recall' => $write(
                'Na náměstí vidíš, jak dvě děti právě hrají fotbal. Doplň anglický popisek: They ___ football.',
                ['are playing', 'They are playing football.', 'They’re playing football.'],
                'Mluvíš o dvou dětech a o tom, co právě dělají. Po they patří are playing.',
                ['play' => 'They play popisuje pravidelnou činnost. Tohle je popisek živé scény.',
                    'playing' => 'Playing potřebuje ještě are, protože mluvíš o více lidech.'],
            ),
        ],
    ],
];
