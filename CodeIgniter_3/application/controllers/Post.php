<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Post extends MY_Controller {

  public function __construct() {
    parent::__construct();
    $this->load->model('Post_model');
    $this->load->model('Notification_model');
    $this->load->model('Bookmark_model');
    $this->load->helper('url');
    $this->load->library('session');

    $public = ['detail'];
    if (!$this->session->userdata('logged_in') && !in_array($this->router->method, $public, true)) {
      redirect('login');
    }
  }

  public function detail($post_id) {
    $data['post'] = $this->Post_model->get_post_by_id($post_id);
    if (!$data['post']) {
      show_404();
      return;
    }
    $user_id = $this->session->userdata('user_id');
    $data['is_liked']  = $this->Post_model->has_liked($post_id, $user_id);
    $data['is_saved']  = $this->Post_model->has_bookmarked($post_id, $user_id);
    $data['comments']  = $this->Post_model->get_comments_by_post_id($post_id);
    $this->load->view('post_detail', $data);
  }

  // Method to toggle a like
  public function toggle_like() {
    // Set JSON header
    header('Content-Type: application/json');
    
    // Validate CSRF token (automatic with CodeIgniter when enabled)
    $post_id = $this->input->post('post_id');
    $user_id = $this->session->userdata('user_id');
    
    // Validate input
    if (!$post_id || !$user_id) {
      echo json_encode(['status' => 'error', 'message' => 'Invalid request']);
      return;
    }
    
    $post = $this->Post_model->get_post_by_id((int) $post_id);
    if (!$post) {
      echo json_encode(['status' => 'error', 'csrf_token' => $this->security->get_csrf_hash()]);
      return;
    }

    $result = $this->Post_model->toggle_like($post['id'], $user_id);
    if ($result['is_liked']) {
      $this->Notification_model->create($post['user_id'], $user_id, 'like', $post['id']);
    }

    echo json_encode([
      'status'      => 'success',
      'is_liked'    => $result['is_liked'],
      'likes_count' => $result['likes_count'],
      'csrf_token'  => $this->security->get_csrf_hash()
    ]);
  }

  public function add_comment() {
    header('Content-Type: application/json');

    $user_id = (int) $this->session->userdata('user_id');
    $content = $this->input->post('content');
    $content = is_string($content) ? trim($content) : '';
    $post    = $this->Post_model->get_post_by_id((int) $this->input->post('post_id'));

    if (!$this->account->email_verified) {
      echo json_encode([
        'status' => 'error',
        'message' => 'Please confirm your email address before commenting.',
        'csrf_token' => $this->security->get_csrf_hash()
      ]);
      return;
    }

    if (!$post || $content === '') {
      echo json_encode([
        'status' => 'error',
        'message' => 'Invalid request or empty comment',
        'csrf_token' => $this->security->get_csrf_hash()
      ]);
      return;
    }

    $comment_id = $this->Post_model->add_comment($post['id'], $user_id, $content);
    if (!$comment_id) {
      echo json_encode([
        'status' => 'error',
        'message' => 'Unable to add comment',
        'csrf_token' => $this->security->get_csrf_hash()
      ]);
      return;
    }

    $this->Notification_model->create($post['user_id'], $user_id, 'comment', $post['id']);
    $this->_notify_mentioned($content, $post, $user_id);

    echo json_encode([
      'status' => 'success',
      'html' => $this->load->view('partials/comment', [
        'comment' => $this->Post_model->get_comment($comment_id),
        'post' => $post,
      ], TRUE),
      'csrf_token' => $this->security->get_csrf_hash()
    ]);
  }

  private function _notify_mentioned($content, $post, $user_id) {
    $this->load->model('User_model');
    // At most 10, so one comment cannot be used to alert everyone.
    $names = array_slice(parse_mentions($content), 0, 10);
    foreach ($this->User_model->get_ids_by_usernames($names) as $mentioned_id) {
      // The owner already hears about the comment; create() skips the writer.
      if ((int) $mentioned_id !== (int) $post['user_id']) {
        $this->Notification_model->create($mentioned_id, $user_id, 'mention', $post['id']);
      }
    }
  }

  public function delete_comment() {
    header('Content-Type: application/json');
    $deleted = $this->Post_model->delete_comment(
      (int) $this->input->post('comment_id'),
      (int) $this->session->userdata('user_id')
    );
    echo json_encode([
      'status' => $deleted ? 'success' : 'error',
      'csrf_token' => $this->security->get_csrf_hash()
    ]);
  }

  public function toggle_bookmark() {
    header('Content-Type: application/json');
    $post_id = (int) $this->input->post('post_id');
    $user_id = (int) $this->session->userdata('user_id');
    if (!$post_id || !$user_id) {
      echo json_encode(['status' => 'error', 'message' => 'Invalid request']);
      return;
    }
    if (!$this->Post_model->get_post_by_id($post_id)) {
      echo json_encode(['status' => 'error', 'csrf_token' => $this->security->get_csrf_hash()]);
      return;
    }
    $is_saved = $this->Bookmark_model->toggle($user_id, $post_id);
    echo json_encode([
      'status'   => 'success',
      'is_saved' => $is_saved,
      'csrf_token' => $this->security->get_csrf_hash(),
    ]);
  }

  public function modal_content($post_id) {
    header('Content-Type: application/json');
    $post = $this->Post_model->get_post_by_id($post_id);
    if (!$post) {
      echo json_encode(['status' => 'error']);
      return;
    }
    $user_id  = (int) $this->session->userdata('user_id');
    $comments = $this->Post_model->get_comments_by_post_id($post_id);
    $is_liked = $this->Post_model->has_liked($post_id, $user_id);
    $is_saved = $this->Post_model->has_bookmarked($post_id, $user_id);
    $html = $this->load->view('partials/post_card', [
      'post'     => $post,
      'comments' => $comments,
      'is_liked' => $is_liked,
      'is_saved' => $is_saved,
    ], TRUE);
    echo json_encode(['status' => 'success', 'html' => $html, 'csrf_token' => $this->security->get_csrf_hash()]);
  }

  public function edit($post_id) {
    $user_id = $this->session->userdata('user_id');
    $post = $this->Post_model->get_post_by_id($post_id);

    if (!$post || !$this->Post_model->is_owner($post_id, $user_id)) {
      show_error('You do not have permission to edit this post.', 403);
      return;
    }

    $this->load->view('post_edit', ['post' => $post]);
  }

  public function update() {
    $user_id = $this->session->userdata('user_id');
    $post_id = (int) $this->input->post('id');

    if (!$post_id || !$this->Post_model->is_owner($post_id, $user_id)) {
      show_error('You do not have permission to edit this post.', 403);
      return;
    }

    $data = [
      'caption'  => $this->input->post('caption'),
      'hashtags' => $this->input->post('hashtags'),
    ];

    if ($this->Post_model->update_post($post_id, $user_id, $data)) {
      redirect('post/detail/' . $post_id);
    } else {
      header('Content-Type: application/json');
      echo json_encode(['error' => 'Unable to update post']);
    }
  }
}