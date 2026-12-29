<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/** Confirming an email address. */
class Verify extends MY_Controller {

    public function __construct() {
        parent::__construct();
        $this->load->model(['User_model', 'Email_token_model']);
        if (!$this->account && $this->router->method !== 'email') {
            redirect('login');
        }
    }

    public function index() {
        if ($this->account->email_verified) {
            redirect('profile/feed');
        }
        $this->load->view('account/verify', ['email' => $this->account->email]);
    }

    public function resend() {
        if ($this->input->method() !== 'post' || $this->account->email_verified) {
            redirect('verify');
        }
        $this->load->library('mailer');
        if ($this->mailer->send_verification($this->account)) {
            $this->session->set_flashdata('success', 'We have sent you a new link.');
        } else {
            $this->session->set_flashdata('error', 'We could not send the email. Please try again in 15 minutes.');
        }
        redirect('verify');
    }

    public function email($token = '') {
        header('Referrer-Policy: no-referrer'); // the address holds the token
        $user = $this->Email_token_model->find_user($token, 'verify');
        if ($user && $this->Email_token_model->consume($token, 'verify')) {
            $this->User_model->mark_email_verified($user->id);
            $this->load->view('account/message', [
                'title' => 'Email confirmed',
                'text'  => 'Thank you. You can now post and comment.',
                'link'  => ['profile/feed', 'Continue'],
            ]);
            return;
        }
        $this->load->view('account/message', [
            'title' => 'This link no longer works',
            'text'  => 'It may have expired or been used already. Log in to check, or to get a new link.',
            'link'  => ['verify', 'Continue'],
        ]);
    }
}
