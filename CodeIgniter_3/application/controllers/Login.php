<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Login extends MY_Controller {

    public function __construct() {
        parent::__construct();
        $this->load->helper(['url', 'form']);
        $this->load->library('session');
        $this->load->model('User_model');
        $this->load->library('login_limiter');
    }

    public function index() {
        // If already logged in, redirect
        if ($this->session->userdata('logged_in')) {
            redirect('profile/feed');
        }
        $this->load->view('login');
    }

    public function process() {
        // CSRF is automatically validated by CodeIgniter
        header('Content-Type: application/json');
        
        $username = $this->input->post('username');
        $password = $this->input->post('password');

        if (!is_string($username) || !is_string($password) || $username === '' || $password === '') {
            echo json_encode([
                'status' => 'error',
                'message' => 'Username and password are required',
                'csrf_token' => $this->security->get_csrf_hash()
            ]);
            return;
        }

        $ip = $this->input->ip_address();
        $wait = $this->login_limiter->attempt($username, $ip);
        if ($wait > 0) {
            set_status_header(429);
            header('Retry-After: ' . $wait);
            $minutes = (int) ceil($wait / 60);
            echo json_encode([
                'status' => 'error',
                'message' => 'Too many login attempts. Try again in ' . $minutes . ($minutes === 1 ? ' minute.' : ' minutes.'),
                'csrf_token' => $this->security->get_csrf_hash()
            ]);
            return;
        }

        $user_info = $this->User_model->login($username, $password);

        if ($user_info) {
            $this->login_limiter->succeeded($username, $ip);

            // Only said after the right password, so strangers cannot check.
            if ($user_info->is_suspended) {
                echo json_encode([
                    'status' => 'error',
                    'message' => 'This account is suspended.',
                    'csrf_token' => $this->security->get_csrf_hash()
                ]);
                return;
            }

            // Set session
            $this->session->sess_regenerate(TRUE);
            $this->session->set_userdata('logged_in', TRUE);
            $this->session->set_userdata('user_id', $user_info->id);
            $this->session->set_userdata('username', $user_info->username);
            $this->session->set_userdata('password_mark', User_model::password_mark($user_info->password_hash));
            
            echo json_encode([
                'status' => 'success',
                'message' => 'Login successful!',
                'redirect' => site_url('profile/feed'),
                'csrf_token' => $this->security->get_csrf_hash()
            ]);
        } else {
            echo json_encode([
                'status' => 'error',
                'message' => 'Invalid username or password',
                'csrf_token' => $this->security->get_csrf_hash()
            ]);
        }
    }

    public function logout() {
        $this->session->unset_userdata('logged_in');
        $this->session->unset_userdata('user_id');
        $this->session->unset_userdata('username');
        $this->session->sess_destroy();
        redirect('login');
    }
}
