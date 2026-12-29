<?php
defined('BASEPATH') OR exit('No direct script access allowed');

// On the live server only: copy this file to live.php and fill it in.
// live.php switches the site to production. Git ignores it; never commit it.
return [
    'base_url'    => 'https://www.example.com/', // use https and end with a slash
    'db_host'     => 'localhost',
    'db_name'     => '',
    'db_user'     => '', // not root
    'db_password' => '',
    // The email account that sends password and confirmation links.
    'mail' => [
        'from'       => 'hello@example.com',
        'host'       => 'smtp.example.com',
        'port'       => 587,
        'encryption' => 'tls', // 'tls' for port 587, 'ssl' for port 465
        'user'       => '',
        'password'   => '',
    ],
];
