<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/** Suspending accounts. Admins only. */
class Suspension extends MY_Controller {

    public function __construct() {
        parent::__construct();
        $this->_require_admin();
    }

    public function index() {
        $this->load->view('suspended_accounts', ['users' => $this->User_model->list_suspended()]);
    }

    public function add() {
        $user = $this->_posted_user();
        if ($this->User_model->suspend($user['id'])) {
            $this->session->set_flashdata('success', "@{$user['username']} is suspended.");
        } else {
            $this->session->set_flashdata('error', 'Admins cannot be suspended.');
        }
        redirect('suspension');
    }

    public function remove() {
        $user = $this->_posted_user();
        $this->User_model->lift_suspension($user['id']);
        $this->session->set_flashdata('success', "@{$user['username']} can log in again.");
        redirect('suspension');
    }
}
