<?php
// app/config/auth.php

use App\Core\Env;

Env::loadOnce(dirname(__DIR__, 2) . '/.env');

return [
    'api_token' => Env::get('API_AUTH_TOKEN', ''),
];
