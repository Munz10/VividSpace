<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * XSS Protection Helper
 * 
 * Provides consistent XSS protection throughout the application
 */

if (!function_exists('esc')) {
    /**
     * Escape output for HTML context
     * 
     * @param string $string The string to escape
     * @param string $encoding Character encoding (default: UTF-8)
     * @return string Escaped string safe for HTML output
     */
    function esc($string, $encoding = 'UTF-8') {
        if ($string === null || $string === '') {
            return '';
        }
        return htmlspecialchars($string, ENT_QUOTES | ENT_HTML5, $encoding, false);
    }
}

if (!function_exists('esc_attr')) {
    /**
     * Escape output for HTML attributes
     * 
     * @param string $string The string to escape
     * @return string Escaped string safe for HTML attributes
     */
    function esc_attr($string) {
        return esc($string);
    }
}

if (!function_exists('esc_url')) {
    /**
     * Escape and validate URL using a scheme allowlist.
     *
     * Returns '' for any URL whose scheme is not http/https/mailto, or for
     * site-relative URLs that pass through unchanged. Decodes HTML entities
     * before testing so encoded "javascript:" payloads cannot slip past.
     *
     * @param string $url
     * @return string
     */
    function esc_url($url) {
        if ($url === null || $url === '') {
            return '';
        }

        $url = trim(html_entity_decode((string) $url, ENT_QUOTES | ENT_HTML5, 'UTF-8'));

        // Site-relative ("/foo", "foo/bar", "?x=1", "#frag") - no scheme to validate.
        if ($url === '' || $url[0] === '/' || $url[0] === '?' || $url[0] === '#') {
            return htmlspecialchars($url, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        }

        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
        $allowed = ['http', 'https', 'mailto'];

        if ($scheme === '' || !in_array($scheme, $allowed, true)) {
            return '';
        }

        return htmlspecialchars($url, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }
}

if (!function_exists('esc_js')) {
    /**
     * Escape output for JavaScript context
     * 
     * @param string $string The string to escape
     * @return string Escaped string safe for JavaScript
     */
    function esc_js($string) {
        // Escape backslashes and single quotes
        $string = str_replace('\\', '\\\\', $string);
        $string = str_replace("'", "\\'", $string);
        $string = str_replace('"', '\\"', $string);
        $string = str_replace("\n", '\\n', $string);
        $string = str_replace("\r", '\\r', $string);
        $string = str_replace('</', '<\/', $string); // Prevent closing script tags
        return $string;
    }
}

if (!function_exists('sanitize_input')) {
    /**
     * Tidy user text before storage.
     *
     * Only trims. HTML is stored as typed, because strip_tags() also destroys
     * ordinary text such as "I <3 this". XSS is prevented on output instead:
     * every view must escape user text with esc().
     *
     * @param string $input The text to tidy
     * @return string
     */
    function sanitize_input($input) {
        return trim((string) $input);
    }
}

if (!function_exists('clean_filename')) {
    /**
     * Sanitize filename for safe file uploads
     * 
     * @param string $filename The filename to sanitize
     * @return string Safe filename
     */
    function clean_filename($filename) {
        // Remove any path information
        $filename = basename($filename);
        
        // Remove dangerous characters
        $filename = preg_replace('/[^a-zA-Z0-9._-]/', '_', $filename);
        
        // Prevent double extensions
        $filename = preg_replace('/\.+/', '.', $filename);
        
        return $filename;
    }
}

// @name, but not the middle of an email address such as ann@example.com.
defined('MENTION_PATTERN') OR define('MENTION_PATTERN', '/(?<!\w)@([a-zA-Z0-9_]{1,50})/');

if (!function_exists('parse_mentions')) {
    /**
     * Usernames mentioned as @name in plain text, without repeats.
     *
     * @param string $text
     * @return string[]
     */
    function parse_mentions($text) {
        preg_match_all(MENTION_PATTERN, (string) $text, $found);
        return array_values(array_unique(array_map('strtolower', $found[1])));
    }
}

if (!function_exists('linkify_mentions')) {
    /**
     * Convert @username mentions in already-escaped text into profile links.
     * Input must already be htmlspecialchars-escaped; output is safe HTML.
     */
    function linkify_mentions($text) {
        $base = rtrim(site_url('profile/view'), '/') . '/';
        return preg_replace_callback(
            MENTION_PATTERN,
            function($m) use ($base) {
                $user = htmlspecialchars($m[1], ENT_QUOTES, 'UTF-8');
                return '<a href="' . $base . $user . '">@' . $user . '</a>';
            },
            $text
        );
    }
}

