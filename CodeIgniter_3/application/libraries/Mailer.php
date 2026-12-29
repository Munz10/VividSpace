<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Sends the site's emails. Without mail settings (your own computer), emails
 * are saved in application/cache/emails instead, where you can open them.
 */
class Mailer {

    const MAX_PER_USER = 3;  // per 15 minutes
    const MAX_PER_IP   = 10;

    private $CI;

    public function __construct() {
        $this->CI =& get_instance();
        $this->CI->load->library('login_limiter');
        $this->CI->load->model('Email_token_model');
    }

    public function send_verification($user) {
        return $this->send_link($user, 'verify', 'Confirm your email for VividSpace',
            'Please confirm that this is your email address by opening this link within 48 hours:', 'verify/email/',
            'If you did not sign up for VividSpace, you can ignore this email.');
    }

    public function send_reset($user) {
        return $this->send_link($user, 'reset', 'Reset your VividSpace password',
            'To choose a new password, open this link within 1 hour:', 'password/reset/',
            'If you did not ask for this, you can ignore this email. Your password stays the same.');
    }

    private function send_link($user, $type, $subject, $intro, $path, $outro) {
        $limiter = $this->CI->login_limiter;
        if ($limiter->limit("mail_$type", $user->id, self::MAX_PER_USER) > 0
            || $limiter->limit('mail_ip', $this->CI->input->ip_address(), self::MAX_PER_IP) > 0) {
            return false;
        }
        $token = $this->CI->Email_token_model->create($user->id, $type);
        return $this->send($user->email, $subject,
            "Hi $user->username,\n\n$intro\n\n" . site_url($path . $token) . "\n\n$outro\n");
    }

    private function send($to, $subject, $text) {
        $settings = config_item('mail');
        if ($settings) {
            return $this->send_smtp($settings, $to, $subject, $text);
        }
        if (ENVIRONMENT === 'production') {
            log_message('error', 'Email not sent: add the mail settings to live.php.');
            return false;
        }
        $dir = APPPATH . 'cache/emails';
        is_dir($dir) || mkdir($dir, 0700, true);
        $file = $dir . '/' . (new DateTime())->format('Y-m-d_His_u') . '.txt';
        return file_put_contents($file, "To: $to\nSubject: $subject\n\n$text") !== false;
    }

    private function send_smtp($settings, $to, $subject, $text) {
        $this->CI->load->library('email');
        $email = $this->CI->email;
        $email->initialize([
            'protocol'    => 'smtp',
            'smtp_host'   => $settings['host'],
            'smtp_port'   => $settings['port'],
            'smtp_crypto' => $settings['encryption'],
            'smtp_user'   => $settings['user'],
            'smtp_pass'   => $settings['password'],
            'charset'     => 'UTF-8',
            'wordwrap'    => FALSE, // keep long links whole
            'newline'     => "\r\n",
            'crlf'        => "\r\n",
        ]);
        $email->from($settings['from'], 'VividSpace')->to($to)->subject($subject)->message($text);
        if ($email->send(FALSE)) {
            return true;
        }
        // Headers only: the text holds a private link.
        log_message('error', 'Email not sent: ' . strip_tags($email->print_debugger(['headers'])));
        return false;
    }
}
