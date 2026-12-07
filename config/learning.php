<?php

return [
    'tracks' => [
        'infrastructure' => 'IT-Infrastruktur und Vernetzung',
        'security' => 'Informationssicherheit',
        'software' => 'Softwareentwicklung',
        'analytics' => 'Datenanalyse',
        'consulting' => 'IT-Beratung und Kundenlösungen',
    ],
    'exercises' => [
        'project-objective-v1' => [
            'track' => null,
            'title' => 'Ein überprüfbares Projektziel formulieren',
            'prompt' => 'Ein Unternehmen will den Aufwand für die Bearbeitung interner IT-Anfragen reduzieren. Formuliere ein messbares Projektziel und beschreibe, wie du die Zielerreichung prüfst.',
        ],
        ...require base_path('content/infrastructure-migration.php'),
        'access-review-v1' => [
            'track' => 'security',
            'title' => 'Zugriffsrechte überprüfen',
            'prompt' => 'Mehrere Teams greifen auf Kundendaten zu. Beschreibe, wie du den fachlichen Bedarf prüfst und unberechtigte Zugriffe nachvollziehbar entziehst.',
        ],
    ],
];
