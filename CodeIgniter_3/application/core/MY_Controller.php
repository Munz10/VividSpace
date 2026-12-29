<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class MY_Controller extends CI_Controller {

    /** The logged-in user (id, username, email, email_verified, is_admin), or null. */
    protected $account = null;

    public function __construct()
    {
        parent::__construct();
        $this->load->model(['User_model', 'Block_model']);
        $this->_load_account();
        $this->Block_model->set_viewer($this->account ? $this->account->id : 0);
        $this->load->vars([
            'notif_unread_count' => $this->_unread_count(),
            'email_unverified'   => $this->account && !$this->account->email_verified,
            'open_report_count'  => $this->_open_report_count(),
        ]);
    }

    private function _load_account()
    {
        if (!$this->session->userdata('logged_in')) {
            return;
        }
        $account = $this->User_model->get_account($this->session->userdata('user_id'));
        // A deleted or suspended account, or a password changed since this login, ends the session.
        if (!$account || $account->is_suspended || !hash_equals(User_model::password_mark($account->password_hash), (string) $this->session->userdata('password_mark'))) {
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

    protected function _require_admin()
    {
        if (!$this->account) {
            redirect('login');
        }
        if (!$this->account->is_admin) {
            show_404();
        }
    }

    /** The user named by a posted user_id. */
    protected function _posted_user()
    {
        // POST only: CodeIgniter does not check CSRF tokens on GET requests.
        $user = $this->input->method() === 'post'
            ? $this->User_model->get_user_by_id((int) $this->input->post('user_id'))
            : null;
        if (!$user) {
            show_404();
        }
        return $user;
    }

    /** Null for everyone except admins. */
    private function _open_report_count()
    {
        if (!$this->account || !$this->account->is_admin) {
            return null;
        }
        $this->load->model('Report_model');
        return $this->Report_model->open_count();
    }
}
