<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * One-time links sent by email. Only a hash of each token is stored, so the
 * database alone cannot be used to open a link.
 */
class Email_token_model extends CI_Model {

    const HOURS = ['verify' => 48, 'reset' => 1];

    /** Make a new token, replacing the user's earlier one of the same type. */
    public function create($user_id, $type) {
        $this->db->where('expires_at <', 'NOW()', FALSE)->delete('email_tokens');
        $this->db->where(['user_id' => $user_id, 'type' => $type])->delete('email_tokens');

        $token = bin2hex(random_bytes(32));
        $this->db->set(['user_id' => $user_id, 'type' => $type, 'token_hash' => hash('sha256', $token)])
                 ->set('expires_at', 'NOW() + INTERVAL ' . self::HOURS[$type] . ' HOUR', FALSE)
                 ->insert('email_tokens');
        return $token;
    }

    /** The user a token belongs to, or null if it is wrong, used or expired. */
    public function find_user($token, $type) {
        return $this->db->select('users.id, users.username, users.email')
                        ->from('email_tokens')
                        ->join('users', 'users.id = email_tokens.user_id')
                        ->where(['token_hash' => hash('sha256', (string) $token), 'type' => $type])
                        ->where('expires_at >', 'NOW()', FALSE)
                        ->get()
                        ->row();
    }

    /** Use up a token. False if another request used it first. */
    public function consume($token, $type) {
        $this->db->where(['token_hash' => hash('sha256', (string) $token), 'type' => $type])->delete('email_tokens');
        return $this->db->affected_rows() === 1;
    }

    /** Cancel links that are still open, all of them or one type. */
    public function cancel($user_id, $type = null) {
        if ($type) {
            $this->db->where('type', $type);
        }
        $this->db->where('user_id', $user_id)->delete('email_tokens');
    }
}
