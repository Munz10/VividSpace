<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/** CodeIgniter's sessions, without the setting that PHP 8.4 warns about. */
class MY_Session extends CI_Session {

    /**
     * CodeIgniter makes session IDs longer than PHP's 32 characters. From
     * PHP 8.4 on, use PHP's own IDs, which cannot be guessed either.
     */
    protected function _configure_sid_length()
    {
        if (PHP_VERSION_ID < 80400) {
            parent::_configure_sid_length();
            return;
        }
        $characters = [4 => '[0-9a-f]', 5 => '[0-9a-v]', 6 => '[0-9a-zA-Z,-]'];
        $this->_sid_regexp = $characters[(int) ini_get('session.sid_bits_per_character')]
            . '{' . (int) ini_get('session.sid_length') . '}';
    }
}
