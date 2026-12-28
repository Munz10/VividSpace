<?php
defined('BASEPATH') OR exit('No direct script access allowed');

if (!function_exists('parse_hashtags')) {
    /**
     * Split typed hashtags ("#Sky, #sea") into names without the #.
     * Repeats are dropped, ignoring upper and lower case.
     * db/tags_and_unique_rules.sql splits old posts by the same rules.
     *
     * @param string $text
     * @return string[]
     */
    function parse_hashtags($text) {
        $tags = [];
        foreach (preg_split('/[\s,#]+/u', (string) $text, -1, PREG_SPLIT_NO_EMPTY) ?: [] as $tag) {
            $tag = mb_substr($tag, 0, 100, 'UTF-8');
            $key = mb_strtolower($tag, 'UTF-8');
            if (!isset($tags['#' . $key])) {
                $tags['#' . $key] = $tag;
            }
        }
        return array_values($tags);
    }
}
