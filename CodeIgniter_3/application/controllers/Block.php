<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/** Blocking other people. */
class Block extends MY_Controller {

    public function __construct() {
        parent::__construct();
        if (!$this->account) {
            redirect('login');
        }
    }

    public function index() {
        $this->load->view('blocked_accounts', ['users' => $this->Block_model->list_blocked()]);
    }

    public function add() {
        $user = $this->_posted_user();
        if ((int) $user['id'] === (int) $this->account->id) {
            show_error('You cannot block yourself.', 400);
        }
        $this->Block_model->block($user['id']);
        redirect('profile/view/' . rawurlencode($user['username']));
    }

    public function remove() {
        $user = $this->_posted_user();
        $this->Block_model->unblock($user['id']);
        redirect('block');
    }

    private function _posted_user() {
        // POST only: CodeIgniter does not check CSRF tokens on GET requests.
        $user = $this->input->method() === 'post'
            ? $this->User_model->get_user_by_id((int) $this->input->post('user_id'))
            : null;
        if (!$user) {
            show_404();
        }
        return $user;
    }
}
