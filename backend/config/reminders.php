<?php

return [
    'automation' => env('AUTOMATION_ENABLED', false),
    'push' => env('PUSH_ENABLED', false),
    'subject' => env('VAPID_SUBJECT'),
    'public' => env('VAPID_PUBLIC_KEY'),
    'private' => env('VAPID_PRIVATE_KEY'),
    'send_hour' => 8,
    'openssl_config' => env('PUSH_OPENSSL_CONF'),
];
