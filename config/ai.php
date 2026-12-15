<?php

return [
    // Set AI_FORCE_FAIL=true in .env to make the classifier fail on purpose
    // (used in the demo to show that tickets are still saved when AI fails).
    'force_fail' => (bool) env('AI_FORCE_FAIL', false),
];
