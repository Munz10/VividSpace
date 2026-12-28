<?php
defined('BASEPATH') OR exit('No direct script access allowed');

require APPPATH . 'config/database.php';

$live = require __DIR__ . '/live.php';

$db['default'] = array_merge($db['default'], [
    'hostname'     => $live['db_host'],
    'database'     => $live['db_name'],
    'username'     => $live['db_user'],
    'password'     => $live['db_password'],
    'db_debug'     => FALSE,
    'save_queries' => FALSE,
]);
