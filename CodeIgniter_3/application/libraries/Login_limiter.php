<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Limits login attempts, using small locked files in application/cache.
 *
 * Every attempt is counted before the password is checked, so parallel
 * requests cannot slip past the limit. A successful login is uncounted.
 */
class Login_limiter {

    const WINDOW       = 900; // seconds
    const MAX_PER_USER = 5;   // per username + IP address
    const MAX_PER_IP   = 20;  // per IP address, across all usernames

    private $dir;

    public function __construct() {
        $path = config_item('cache_path');
        $this->dir = ($path === '' || $path === NULL) ? APPPATH . 'cache/' : rtrim($path, '/\\') . '/';
    }

    /**
     * Count an attempt. Returns 0 if it may proceed, otherwise the number
     * of seconds to wait.
     */
    public function attempt($username, $ip) {
        if (mt_rand(1, 100) === 1) {
            $this->remove_expired();
        }

        $wait = $this->hit($this->user_file($username, $ip), self::MAX_PER_USER);
        if ($wait > 0) {
            return $wait;
        }
        return $this->hit($this->ip_file($ip), self::MAX_PER_IP);
    }

    /** Count any other action, such as sending an email. Returns seconds to wait. */
    public function limit($action, $key, $max) {
        return $this->hit($this->dir . "login_{$action}_" . sha1($key), $max);
    }

    /** Call after a successful login. */
    public function succeeded($username, $ip) {
        $this->update($this->user_file($username, $ip), function () {
            return [];
        });
        // Remove only this attempt: clearing the whole list would let an
        // attacker reset the IP limit by logging in to their own account.
        $this->update($this->ip_file($ip), function ($times) {
            array_pop($times);
            return $times;
        });
    }

    private function hit($file, $max) {
        $wait = 0;
        $this->update($file, function ($times) use ($max, &$wait) {
            if (count($times) >= $max) {
                $wait = max(1, $times[0] + self::WINDOW - time());
            } else {
                $times[] = time();
            }
            return $times;
        });
        return $wait;
    }

    /** Read, change and save a list of attempt times under an exclusive lock. */
    private function update($file, callable $change) {
        $handle = @fopen($file, 'c+');
        if (!$handle || !flock($handle, LOCK_EX)) {
            log_message('error', 'Login limiter cannot write to ' . $this->dir);
            return;
        }

        $times  = json_decode((string) stream_get_contents($handle), TRUE);
        $cutoff = time() - self::WINDOW;
        $times  = array_values(array_filter(is_array($times) ? $times : [], function ($t) use ($cutoff) {
            return $t > $cutoff;
        }));

        $json = json_encode($change($times));
        rewind($handle);
        ftruncate($handle, 0);
        fwrite($handle, $json);
        fflush($handle);
        flock($handle, LOCK_UN);
        fclose($handle);
    }

    private function remove_expired() {
        foreach (glob($this->dir . 'login_*') ?: [] as $file) {
            if (@filemtime($file) < time() - self::WINDOW) {
                @unlink($file);
            }
        }
    }

    private function user_file($username, $ip) {
        return $this->dir . 'login_user_' . sha1(strtolower(trim($username)) . '|' . $ip);
    }

    private function ip_file($ip) {
        return $this->dir . 'login_ip_' . sha1($ip);
    }
}
