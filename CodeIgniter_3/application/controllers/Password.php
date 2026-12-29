<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/** Forgot password: ask for a link by email, then choose a new password. */
class Password extends MY_Controller {

    public function __construct() {
        parent::__construct();
        $this->load->model(['User_model', 'Email_token_model']);
        $this->load->library(['mailer', 'login_limiter']);
    }

    public function forgot() {
        if ($this->input->method() !== 'post') {
            $this->load->view('account/forgot');
            return;
        }

        $email = $this->input->post('email');
        $user = is_string($email) && trim($email) !== '' ? $this->User_model->get_user_by_email(trim($email)) : null;
        if ($user) {
            $this->mailer->send_reset($user);
        }
        // The same answer either way, so this page does not reveal who has an account.
        $this->load->view('account/message', [
            'title' => 'Check your email',
            'text'  => 'If that address has an account, we have sent it a link to choose a new password. The link works for 1 hour.',
        ]);
    }

    public function reset($token = '') {
        header('Referrer-Policy: no-referrer'); // the address holds the token
        $user = $this->Email_token_model->find_user($token, 'reset');
        if (!$user) {
            $this->_show_expired();
            return;
        }

        $error = '';
        if ($this->input->method() === 'post') {
            $this->form_validation->set_rules('new_password', 'New password', 'required|min_length[8]');
            $this->form_validation->set_rules('confirm_password', 'Repeat password', 'required|matches[new_password]');
            if ($this->form_validation->run()) {
                $this->_save($user, $token);
                return;
            }
            $error = strip_tags(validation_errors());
        }
        $this->load->view('account/reset', ['token' => $token, 'username' => $user->username, 'error' => $error]);
    }

    private function _save($user, $token) {
        if (!$this->Email_token_model->consume($token, 'reset')) {
            $this->_show_expired();
            return;
        }
        $this->User_model->update_password($user->id, $this->input->post('new_password'));
        $this->User_model->mark_email_verified($user->id); // the link proved it
        $this->Email_token_model->cancel($user->id);
        $this->login_limiter->succeeded($user->username, $this->input->ip_address());

        $this->session->set_flashdata('success', 'Your password is changed. You can log in now.');
        $this->session->unset_userdata(['logged_in', 'user_id', 'username', 'password_mark']);
        redirect('login');
    }

    private function _show_expired() {
        $this->load->view('account/message', [
            'title' => 'This link no longer works',
            'text'  => 'It may have expired or been used already.',
            'link'  => ['password/forgot', 'Get a new link'],
        ]);
    }
}
