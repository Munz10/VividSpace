<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class MY_Controller extends CI_Controller {

    /** The logged-in user (id, username, email, email_verified), or null. */
    protected $account = null;

    public function __construct()
    {
        parent::__construct();
        $this->load->model('User_model');
        $this->_load_account();
        $this->load->vars([
            'notif_unread_count' => $this->_unread_count(),
            'email_unverified'   => $this->account && !$this->account->email_verified,
        ]);
    }

    private function _load_account()
    {
        if (!$this->session->userdata('logged_in')) {
            return;
        }
        $account = $this->User_model->get_account($this->session->userdata('user_id'));
        // A deleted account, or a password changed since this login, ends the session.
        if (!$account || !hash_equals(User_model::password_mark($account->password_hash), (string) $this->session->userdata('password_mark'))) {
            $this->session->unset_userdata(['logged_in', 'user_id', 'username', 'password_mark']);
            return;
        }
        unset($account->password_hash);
        $this->account = $account;
    }

    private function _unread_count()
    {
        if (!$this->account) {
            return 0;
        }
        $this->load->model('Notification_model');
        return $this->Notification_model->unread_count($this->account->id);
    }
}
