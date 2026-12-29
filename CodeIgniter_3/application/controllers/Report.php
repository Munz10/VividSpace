<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/** Reporting posts and comments, and the page where admins review reports. */
class Report extends MY_Controller {

    const MAX_REPORTS = 20; // per person in 15 minutes

    public function __construct() {
        parent::__construct();
        $this->load->model(['Post_model', 'Report_model']);
        if (!$this->account) {
            redirect('login');
        }
    }

    public function post($post_id = 0) {
        $post = $this->Post_model->get_post_by_id((int) $post_id);
        $this->_report('post', $post);
    }

    public function comment($comment_id = 0) {
        $comment = $this->Post_model->get_comment((int) $comment_id);
        $visible = $comment
            && !$this->Block_model->is_hidden($comment['user_id'])
            && $this->Post_model->get_post_by_id($comment['post_id']);
        $this->_report('comment', $visible ? $comment : null);
    }

    private function _report($type, $item) {
        if (!$item || (int) $item['user_id'] === (int) $this->account->id) {
            show_404();
        }
        $data = [
            'type'   => $type,
            'item'   => $item,
            'author' => ['id' => $item['user_id'], 'username' => $item['username']],
        ];

        if ($this->input->method() === 'post') {
            $reason  = $this->input->post('reason');
            $details = $this->input->post('details');
            $details = is_string($details) ? mb_substr(trim($details), 0, 500, 'UTF-8') : '';
            $data['details'] = $details;
            $this->load->library('login_limiter');

            if (!is_string($reason) || !isset(Report_model::REASONS[$reason])) {
                $data['error'] = 'Please choose a reason.';
            } elseif ($this->login_limiter->limit('report', $this->account->id, self::MAX_REPORTS) > 0) {
                $data['error'] = 'You have sent many reports. Please try again in 15 minutes.';
            } elseif (!$this->Report_model->create($this->account->id, $type, $item['id'], $reason, $details)) {
                $data['error'] = 'Your report could not be sent. Please try again.';
            } else {
                $data['sent'] = true;
            }
        }
        $this->load->view('report', $data);
    }

    // ---- Admins only ----

    public function index() {
        $this->_require_admin();
        $this->load->view('reports', ['items' => $this->Report_model->list_open()]);
    }

    public function decide() {
        $this->_require_admin();
        $type     = $this->input->post('type');
        $id       = (int) $this->input->post('id');
        $decision = $this->input->post('decision');
        // POST only: CodeIgniter does not check CSRF tokens on GET requests.
        if ($this->input->method() !== 'post' || !in_array($type, ['post', 'comment'], true)
            || !in_array($decision, ['keep', 'delete'], true)) {
            show_404();
        }

        if ($decision === 'keep') {
            $this->Report_model->resolve($type, $id);
            $this->session->set_flashdata('success', "The $type stays online.");
        } elseif ($this->_delete($type, $id)) {
            $this->session->set_flashdata('success', "The $type was deleted.");
        } else {
            $this->session->set_flashdata('error', "The $type could not be deleted. It may be gone already.");
        }
        redirect('report');
    }

    /** Its reports are deleted with it. */
    private function _delete($type, $id) {
        if ($type === 'post') {
            return $this->Post_model->delete_post($id, $this->Post_model->get_owner_id($id));
        }
        $comment = $this->Post_model->get_comment($id);
        return $comment && $this->Post_model->delete_comment($id, $comment['user_id']);
    }

    private function _require_admin() {
        if (!$this->account->is_admin) {
            show_404();
        }
    }
}
