<?php

return [
    'role' => env('SERVER_ROLE'),
    'allow_dev_patient' => env('ALLOW_DEV_PATIENT', false),
    'id' => env('SERVER_ID'),
    'peer_url' => env('PEER_SERVER_URL'),
];