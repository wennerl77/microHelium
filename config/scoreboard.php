<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Tempo padrão de congelamento do placar (em minutos antes do fim)
    |--------------------------------------------------------------------------
    |
    | Valor padrão aplicado a novas competições e como fallback quando
    | `freeze_time` não estiver definido. Um valor explícito `0` no contest
    | ou na sede continua significando "sem congelamento".
    |
    */
    'default_freeze_minutes' => max(0, (int) env('SCOREBOARD_FREEZE_MINUTES', 60)),
];
