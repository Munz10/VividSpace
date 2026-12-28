<?php
/** A minimal browser: keeps cookies, sends CSRF tokens, notices PHP errors. */
class Browser {

    public $status;
    public $body;
    public $location;

    private $base;
    private $curl;

    public function __construct($base) {
        $this->base = $base;
        $this->curl = curl_init();
        curl_setopt_array($this->curl, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_COOKIEFILE     => '', // keep cookies in memory
            CURLOPT_TIMEOUT        => 15,
        ]);
    }

    public function get($path) {
        curl_setopt($this->curl, CURLOPT_HTTPGET, true);
        return $this->send($path);
    }

    /** POST with the current CSRF token. Values may be CURLFile uploads. */
    public function post($path, array $fields = []) {
        if ($this->token() === '') {
            $this->get('login'); // any page sets the CSRF cookie
        }
        return $this->postWithoutToken($path, $fields + ['csrf_test_name' => $this->token()]);
    }

    public function postWithoutToken($path, array $fields) {
        curl_setopt($this->curl, CURLOPT_POST, true);
        curl_setopt($this->curl, CURLOPT_POSTFIELDS, $fields);
        return $this->send($path);
    }

    public function json() {
        $data = json_decode($this->body, true);
        check(is_array($data), 'expected JSON, got: ' . substr($this->body, 0, 200));
        return $data;
    }

    private function token() {
        foreach (curl_getinfo($this->curl, CURLINFO_COOKIELIST) as $line) {
            $parts = explode("\t", $line);
            if ($parts[5] === 'csrf_cookie_name') {
                return $parts[6];
            }
        }
        return '';
    }

    private function send($path) {
        curl_setopt($this->curl, CURLOPT_URL, $this->base . ($path === '' ? '' : 'index.php/' . $path));
        $body = curl_exec($this->curl);
        check($body !== false, "request to '$path' failed: " . curl_error($this->curl));

        $this->body     = $body;
        $this->status   = curl_getinfo($this->curl, CURLINFO_RESPONSE_CODE);
        $this->location = (string) curl_getinfo($this->curl, CURLINFO_REDIRECT_URL);

        foreach (['A PHP Error was encountered', 'A Database Error Occurred', 'An uncaught Exception', 'Fatal error'] as $error) {
            check(strpos($body, $error) === false, "'$path' shows \"$error\": "
                . substr(preg_replace('/\s+/', ' ', strip_tags(strstr($body, $error) ?: '')), 0, 250));
        }
        return $this;
    }
}
