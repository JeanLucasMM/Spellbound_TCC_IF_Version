<?php

return [
    'fiveetools' => [
        'index_url' => env('FIVEETOOLS_SPELL_INDEX_URL', 'https://raw.githubusercontent.com/5etools-mirror-3/5etools-src/main/data/spells/index.json'),
        'base_url' => env('FIVEETOOLS_SPELL_BASE_URL', 'https://raw.githubusercontent.com/5etools-mirror-3/5etools-src/main/data/spells'),
        'class_index_url' => env('FIVEETOOLS_CLASS_INDEX_URL', 'https://raw.githubusercontent.com/5etools-mirror-3/5etools-src/main/data/generated/gendata-spell-source-lookup.json'),
        'timeout' => 60,
        'retries' => 3,
    ],
];
