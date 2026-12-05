<?php

return [
    // A database per visitor (App\Http\Middleware\IsolateVisitor). On for the public demo,
    // off in the package's tests, which look at the shared database.
    'isolate' => (bool) env('DEMO_ISOLATE', false),
];
