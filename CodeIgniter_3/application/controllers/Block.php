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
}
