<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Search extends MY_Controller {
    public function __construct() {
        parent::__construct();
        $this->load->helper('url');
        $this->load->model('User_model');
        $this->load->model('Post_model');

        // Hashtag pages stay public, like the post pages that link to them.
        if (!$this->session->userdata('logged_in') && $this->router->method !== 'hashtag') {
            if ($this->input->is_ajax_request()) {
                set_status_header(401);
                exit;
            }
            redirect('login');
        }
    }
    public function index() {
        // Optional: Load a search form view
        $this->load->view('search_form');
      }

    public function result() {
        $query = $this->input->get('query', TRUE);
        $query = is_string($query) ? trim($query) : '';

        if (strlen($query) < 1) {
            redirect('profile/feed');
            return;
        }

        $current_user_id = (int) $this->session->userdata('user_id');
        $data['users']  = $this->User_model->search_users($query, $current_user_id, 50);
        $data['posts']  = $this->Post_model->search_posts($query);
        $data['query']  = $query;

        $this->load->view('search_result', $data);
    }

    public function hashtag($tag = '', $page = 1) {
        $tags = parse_hashtags(rawurldecode($tag));
        if (!$tags) { redirect('profile/feed'); return; }

        $tag      = $tags[0];
        $per_page = 12;
        $total    = $this->Post_model->count_posts_by_hashtag($tag);
        $pages    = max(1, (int) ceil($total / $per_page));
        $page     = min(max(1, (int) $page), $pages);

        $data['tag']   = $tag;
        $data['posts'] = $this->Post_model->get_posts_by_hashtag($tag, $per_page, ($page - 1) * $per_page);
        $data['total'] = $total;
        $data['page']  = $page;
        $data['pages'] = $pages;
        $this->load->view('hashtag_posts', $data);
    }

    public function dynamicResult() {
        $query = $this->input->get('query');
        $query = is_string($query) ? trim($query) : '';
        $current_user_id = (int) $this->session->userdata('user_id');
        $data['results'] = $query === '' ? [] : $this->User_model->search_users($query, $current_user_id);
        header('Content-Type: application/json');
        echo json_encode($data);
    }
}
