<?php

return [
    // Enable only on the central application after the mobile release checks.
    'enabled' => (bool) env('FARMER_MOBILE_ENABLED', false),
    'token_hours' => 8,
    'maximum_sessions' => 3,
];
