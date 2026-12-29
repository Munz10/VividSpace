<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class User_model extends CI_Model {

    public function __construct() {
        parent::__construct();
        $this->load->database();
    }

    public function insert_user($userData) {
        if (isset($userData['first_name'])) {
            $userData['first_name'] = sanitize_input($userData['first_name']);
        }
        if (isset($userData['last_name'])) {
            $userData['last_name'] = sanitize_input($userData['last_name']);
        }
        if (isset($userData['email'])) {
            $userData['email'] = filter_var($userData['email'], FILTER_SANITIZE_EMAIL);
        }

        if (isset($userData['password'])) {
            $userData['password_hash'] = password_hash($userData['password'], PASSWORD_DEFAULT);
            unset($userData['password']);
        }

        $insert = $this->db->insert('users', $userData);
        if (!$insert) {
            log_message('error', 'Database insert failed: ' . $this->db->error()['message']);
            return false;
        }
        return $this->db->insert_id();
    }

    public function login($username, $password) {
        $this->db->where('username', $username);
        $query = $this->db->get('users');

        if ($query->num_rows() != 1) {
            return false;
        }

        $user_info = $query->row();
        if (!password_verify($password, $user_info->password_hash)) {
            return false;
        }

        if (password_needs_rehash($user_info->password_hash, PASSWORD_DEFAULT)) {
            $user_info->password_hash = password_hash($password, PASSWORD_DEFAULT);
            $this->db->where('id', $user_info->id)
                     ->update('users', ['password_hash' => $user_info->password_hash]);
        }

        return $user_info;
    }

    public function checkUser($username)
    {
        $result = $this->db->get_where('users', array('username' => $username));
        return $result->num_rows();
    }

    public function get_ids_by_usernames(array $usernames) {
        if (!$usernames) {
            return [];
        }
        $users = $this->db->select('id')->where_in('username', $usernames)->get('users')->result_array();
        return array_column($users, 'id');
    }

    // Pass $exclude_id to ignore that user's own row.
    public function email_exists($email, $exclude_id = 0)
    {
        $this->db->where('email', $email);
        if ($exclude_id) {
            $this->db->where('id !=', (int) $exclude_id);
        }
        return $this->db->count_all_results('users') > 0;
    }

    public function get_user_by_email($email) {
        return $this->db->select('id, username, email')->get_where('users', ['email' => $email])->row();
    }

    /** What MY_Controller needs on every page. Never pass password_hash to a view. */
    public function get_account($user_id) {
        return $this->db->select('id, username, email, email_verified, is_admin, is_suspended, password_hash')
                        ->get_where('users', ['id' => (int) $user_id])
                        ->row();
    }

    /** Kept in the session, so that changing the password ends other logins. */
    public static function password_mark($password_hash) {
        return hash('sha256', $password_hash);
    }

    public function password_matches($user_id, $password) {
        $account = $this->get_account($user_id);
        return $account && is_string($password) && password_verify($password, $account->password_hash);
    }

    public function mark_email_verified($user_id) {
        $this->db->where('id', (int) $user_id)->update('users', ['email_verified' => 1]);
    }

    /** False if the account is an admin's. */
    public function suspend($user_id) {
        $this->db->where(['id' => (int) $user_id, 'is_admin' => 0])->update('users', ['is_suspended' => 1]);
        return $this->get_account($user_id)->is_suspended == 1;
    }

    public function lift_suspension($user_id) {
        $this->db->where('id', (int) $user_id)->update('users', ['is_suspended' => 0]);
    }

    public function list_suspended() {
        return $this->db->select('id, username')->where('is_suspended', 1)->order_by('username')->get('users')->result_array();
    }

    public function get_user_by_id($user_id) {
        $this->db->select('id, username, first_name, last_name, bio, email, profile_image'); 
        $this->db->where('id', $user_id);
        $query = $this->db->get('users');
        return $query->row_array(); // Return user data as an associative array
    }

    public function search_users($query, $exclude_id = 0, $limit = 10) {
        $this->db->select('id, username, profile_image');
        $this->db->like('username', $query);
        if ($exclude_id) {
            $this->db->where('id !=', (int) $exclude_id);
        }
        $this->Block_model->hide('id');
        $this->db->order_by('username');
        $this->db->limit($limit);
        return $this->db->get('users')->result_array();
    }

    public function delete_user($user_id) {
        $user_id = (int) $user_id;

        // Look up the image files first: the rows are gone after the delete.
        $posts = $this->db->select('id, image_path')->where('user_id', $user_id)->get('posts')->result_array();
        $images = array_column($posts, 'image_path');
        $images[] = $this->get_profile_image($user_id);

        // Likes and comments are removed here because the database may refuse
        // to delete a user or post that still has them.
        $this->db->trans_start();
        if ($posts) {
            $post_ids = array_column($posts, 'id');
            $this->db->where_in('post_id', $post_ids)->delete('likes');
            $this->db->where_in('post_id', $post_ids)->delete('comments');
        }
        $this->db->where('user_id', $user_id)->delete('likes');
        $this->db->where('user_id', $user_id)->delete('comments');
        $this->db->where('id', $user_id)->delete('users');
        $deleted = $this->db->affected_rows() > 0;
        $this->db->trans_complete();

        if (!$deleted || !$this->db->trans_status()) {
            return false;
        }

        foreach ($images as $image) {
            $this->remove_image($image);
        }
        return true;
    }

    private function get_profile_image($user_id) {
        $row = $this->db->select('profile_image')->where('id', (int) $user_id)->get('users')->row();
        return $row ? $row->profile_image : null;
    }

    // Only touches files directly inside the two upload folders.
    private function remove_image($path) {
        $path = ltrim((string) $path, '/');
        if (preg_match('#^(uploads|profile_pics)/[^/\\\\]+$#', $path) && is_file(FCPATH . $path)) {
            @unlink(FCPATH . $path);
        }
    }
    
    public function dynamic_user_search($username) {
        $this->db->like('username', $username, 'after');
        $this->db->limit(10);
        return $this->db->get('users')->result();
    }

    public function get_user_by_username($username) {
        $this->db->where('username', $username);
        $query = $this->db->get('users');
        return $query->row_array();
    }
    
    public function follow($follower_id, $following_id) {
        if (!$this->is_following($follower_id, $following_id)) {
            $data = array(
                'follower_id' => $follower_id,
                'following_id' => $following_id
            );
            return $this->db->insert('user_follows', $data);
        }
        return false;
    }

    public function unfollow($follower_id, $following_id) {
        $this->db->where('follower_id', $follower_id);
        $this->db->where('following_id', $following_id);
        return $this->db->delete('user_follows');
    }

    public function is_following($follower_id, $following_id) {
        $this->db->where('follower_id', $follower_id);
        $this->db->where('following_id', $following_id);
        $query = $this->db->get('user_follows');

        return $query->num_rows() > 0;
    }  

    public function count_followers($user_id) {
        $this->db->where('following_id', $user_id);
        $this->db->from('user_follows');
        return $this->db->count_all_results();
    }
    
    public function count_following($user_id) {
        $this->db->where('follower_id', $user_id);
        $this->db->from('user_follows');
        return $this->db->count_all_results();
    }

    public function get_following_user_ids($user_id) {
        $this->db->select('following_id');
        $this->db->from('user_follows');
        $this->db->where('follower_id', $user_id);
        $query = $this->db->get();
        return array_column($query->result_array(), 'following_id');
    } 

    public function get_suggested_users($user_id, $limit = 5) {
        $exclude_ids = $this->get_following_user_ids($user_id);
        $exclude_ids[] = (int) $user_id;

        $this->db->select('id, username, first_name, last_name, profile_image');
        $this->db->from('users');
        $this->db->where_not_in('id', $exclude_ids);
        $this->Block_model->hide('id');
        $this->db->order_by('RAND()');
        $this->db->limit($limit);

        return $this->db->get()->result_array();
    }
    
    public function update_user($user_id, $userData) {
        // Tidy text fields; views escape them on output
        if (isset($userData['first_name'])) {
            $userData['first_name'] = sanitize_input($userData['first_name']);
        }
        if (isset($userData['last_name'])) {
            $userData['last_name'] = sanitize_input($userData['last_name']);
        }
        if (isset($userData['bio'])) {
            $userData['bio'] = sanitize_input($userData['bio']);
        }
        if (isset($userData['email'])) {
            $userData['email'] = filter_var($userData['email'], FILTER_SANITIZE_EMAIL);
        }
        
        $old_image = isset($userData['profile_image']) ? $this->get_profile_image($user_id) : null;

        $this->db->where('id', $user_id);
        $updated = $this->db->update('users', $userData);
        if ($updated && $old_image && $old_image !== $userData['profile_image']) {
            $this->remove_image($old_image);
        }
        return $updated;
    }

    public function update_password($user_id, $new_password) {
        $this->db->where('id', $user_id);
        $this->db->update('users', [
            'password_hash' => password_hash($new_password, PASSWORD_DEFAULT),
        ]);
        return $this->db->affected_rows() > 0;
    }
}
