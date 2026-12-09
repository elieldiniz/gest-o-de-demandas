<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Importação do Jira
    |--------------------------------------------------------------------------
    |
    | max_kb: tamanho máximo do CSV aceito (padrão 5 MB).
    | tmp_ttl_minutes: tempo de vida do arquivo temporário entre a prévia e a
    | confirmação da importação.
    |
    */

    'import' => [
        'max_kb' => (int) env('IMPORT_MAX_KB', 5120),
        'tmp_ttl_minutes' => (int) env('IMPORT_TMP_TTL_MINUTES', 60),
    ],

    'per_page' => 10,

];
