<?php
defined('BASEPATH') OR exit('No direct script access allowed');

if (!function_exists('asset_url')) {
    /**
     * Address of a file in assets/. It changes when the file changes, so
     * browsers never show a page with an old copy.
     */
    function asset_url($path) {
        return base_url("assets/$path") . '?v=' . (int) @filemtime(FCPATH . "assets/$path");
    }
}

if (!function_exists('short_date')) {
    /** A database date as "29 Dec 2026". */
    function short_date($datetime) {
        return date('j M Y', strtotime($datetime));
    }
}
