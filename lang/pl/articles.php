<?php

return [
    'empty' => [
        'heading' => 'Nie utworzono jeszcze żadnego artykułu.',
        'description' => 'Artykuł to treść publikowana w serwisie, na przykład zapowiedź lub relacja z meczu. Dodaj pierwszy artykuł, aby rozpocząć publikowanie.',
    ],
    'status' => [
        'unpublished' => 'Nieopublikowany',
        'published' => 'Opublikowany',
    ],
    'publication_state' => [
        'unpublished' => 'Nieopublikowany',
        'scheduled' => 'Zaplanowany',
        'published' => 'Opublikowany',
        'expired' => 'Wygasły',
    ],
    'language' => [
        'all' => 'Wszystkie',
        'pl' => 'Polski',
        'en' => 'Angielski',
        'de' => 'Niemiecki',
    ],

    'read_more' => 'Czytaj więcej',
    'title' => 'Artykuły',
    'singular' => 'Artykuł',
    'create_title' => 'Dodaj artykuł',

    'tabs' => [
        'content' => 'Treść',
        'images' => 'Obrazy i odnośniki',
        'publishing' => 'Publikacja',
    ],
    'fields' => [
        'title' => 'Tytuł',
        'content' => 'Treść',
        'status' => 'Status',
        'category' => 'Kategoria',
        'featured' => 'Wyróżniony',
        'language' => 'Język',
        'publish_up' => 'Publikuj od',
        'publish_down' => 'Publikuj do',
        'publication_state' => 'Stan publikacji',
    ],
    'images' => [
        'intro' => 'Zdjęcie wprowadzenia',
        'full' => 'Zdjęcie pełnego artykułu',
        'file' => 'Zdjęcie',
        'alt' => 'Tekst alternatywny',
        'caption' => 'Podpis',
        'type_not_allowed' => 'Nieobsługiwany format pliku',
        'allowed_types' => 'Dozwolone formaty to JPG, PNG i WebP.',
    ],
    'read_more_limit' => 'Treść może zawierać najwyżej jeden separator „Czytaj więcej”.',
    'read_more_top_level' => 'Separator „Czytaj więcej” nie może znajdować się wewnątrz cytatu, listy ani tabeli. Umieść go między akapitami.',
    'publish_down_after' => 'Koniec publikacji musi być późniejszy niż jej początek.',
];
