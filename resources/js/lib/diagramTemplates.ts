export const diagramTemplates = {
    flowchart: {
        label: 'Ablaufdiagramm',
        source: 'flowchart TD\n    A[Anmeldung senden] --> B{Platz frei?}\n    B -->|Ja| C[Anmeldung bestätigen]\n    B -->|Nein| D[Warteliste anbieten]',
    },
    sequence: {
        label: 'Sequenzdiagramm',
        source: 'sequenceDiagram\n    actor P as Teilnehmer\n    participant A as Anmeldedienst\n    participant K as Kursverwaltung\n    P->>A: Anmeldung senden\n    A->>K: Platz reservieren\n    K-->>A: Reservierung bestätigt\n    A-->>P: Bestätigung anzeigen',
    },
    class: {
        label: 'Klassendiagramm',
        source: 'classDiagram\n    class Kurs {\n        +String titel\n    }\n    class Termin {\n        +Date beginn\n    }\n    class Anmeldung {\n        +String status\n        +bestaetigen()\n    }\n    Kurs "1" --> "0..*" Termin\n    Termin "1" --> "0..*" Anmeldung',
    },
    state: {
        label: 'Zustandsdiagramm',
        source: 'stateDiagram-v2\n    [*] --> Vorgemerkt\n    Vorgemerkt --> Bestaetigt: Platz zugeteilt\n    Vorgemerkt --> Abgelaufen: Frist endet\n    Bestaetigt --> Storniert: Teilnahme abgesagt',
    },
    er: {
        label: 'ER-Diagramm',
        source: 'erDiagram\n    KURS ||--o{ TERMIN : umfasst\n    TERMIN ||--o{ ANMELDUNG : hat\n    TEILNEHMER ||--o{ ANMELDUNG : erstellt',
    },
    gantt: {
        label: 'Gantt-Diagramm',
        source: 'gantt\n    title Pilot vorbereiten\n    dateFormat YYYY-MM-DD\n    section Vorbereitung\n    Anforderungen abstimmen :a, 2027-01-11, 2d\n    Pilot umsetzen :b, after a, 3d\n    Fachlich abnehmen :after b, 1d',
    },
} as const;

export type DiagramTemplate = keyof typeof diagramTemplates;
