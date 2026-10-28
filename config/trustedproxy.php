<?php

return [
    // Empty by default: local HTTP requests must not trust forwarded headers.
    'proxies' => array_values(array_filter(array_map(
        trim(...), explode(',', (string) env('TRUSTED_PROXIES', '')),
    ))),
];
