<?php

return [
    'enabled' => (bool) env('CAPTCHA_ENABLED', false),
    'site_key' => env('CAPTCHA_SITE_KEY'),
    'secret_key' => env('CAPTCHA_SECRET_KEY'),
];
