<?php

// Initial administrator, read only by AdminUserSeeder.
return [
    'name' => env('ADMIN_NAME', 'Administrateur'),
    'email' => env('ADMIN_EMAIL'),
    'password' => env('ADMIN_PASSWORD'),
];
