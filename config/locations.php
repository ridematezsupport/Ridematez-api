<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Dataset Version
    |--------------------------------------------------------------------------
    | Bump this number (e.g. 1 -> 2) whenever you re-import an updated
    | india_locations.csv so mobile apps know to refresh their local cache.
    */
    'version' => (int) env('LOCATIONS_VERSION', 1),
];
