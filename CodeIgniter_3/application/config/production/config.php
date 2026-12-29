<?php
defined('BASEPATH') OR exit('No direct script access allowed');

// Added on top of ../config.php when the site runs in production.
if (!is_file(__DIR__ . '/live.php')) {
    error_log('VividSpace: copy application/config/production/live.example.php to live.php and fill it in.');
    http_response_code(503);
    exit('This site is not set up yet.');
}
$live = require __DIR__ . '/live.php';

$config['base_url']       = $live['base_url'];
$config['cookie_secure']  = stripos($live['base_url'], 'https://') === 0;
$config['log_threshold']  = 1; // errors only
$config['sess_save_path'] = APPPATH . 'cache/sessions'; // not the server's shared temp folder
$config['mail']           = isset($live['mail']) ? $live['mail'] : NULL;
