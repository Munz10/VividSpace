<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Post_model extends CI_Model {

    public function __construct() {
        parent::__construct();
    }

    public function get_posts_by_user_id($user_id, $limit = 12, $offset = 0) {
        $this->db->select('
            posts.*,
            users.username,
            (SELECT COUNT(*) FROM likes    WHERE likes.post_id    = posts.id) as likes_count,
            ' . $this->Block_model->comments_count_sql() . ' as comments_count
        ', FALSE);
        $this->db->from('posts');
        $this->db->join('users', 'users.id = posts.user_id');
        $this->db->where('posts.user_id', $user_id);
        $this->db->order_by('posts.created_at', 'DESC');
        $this->db->limit($limit, $offset);
        return $this->db->get()->result_array();
    }

    /** Returns the new post's id, or false. */
    public function create_post($data) {
        $this->db->trans_start();
        $this->db->insert('posts', $data);
        $post_id = $this->db->insert_id();
        $this->set_tags($post_id, $data['hashtags']);
        $this->db->trans_complete();
        return $this->db->trans_status() ? $post_id : false;
    }

    // posts.hashtags keeps the text as typed; post_tags is what hashtag pages use.
    private function set_tags($post_id, $hashtags) {
        $this->db->where('post_id', $post_id)->delete('post_tags');

        $names = array_map(function ($tag) {
            return mb_strtolower($tag, 'UTF-8');
        }, parse_hashtags($hashtags));
        if (!$names) {
            return;
        }

        foreach ($names as $name) {
            $this->db->query('INSERT IGNORE INTO tags (name) VALUES (?)', [$name]);
        }
        $tags = $this->db->select('id')->where_in('name', $names)->get('tags')->result_array();
        foreach ($tags as $tag) {
            $this->db->insert('post_tags', ['post_id' => $post_id, 'tag_id' => $tag['id']]);
        }
    }

    public function get_post_by_id($post_id) {
        $this->db->select('
            posts.*,
            users.username,
            ' . $this->Block_model->comments_count_sql() . ' as comments_count,
            (SELECT COUNT(*) FROM likes WHERE likes.post_id = posts.id) as likes_count
        ', FALSE);
        $this->db->from('posts');
        $this->db->join('users', 'users.id = posts.user_id');
        $this->db->where('posts.id', $post_id);
        $this->Block_model->hide('posts.user_id');
        $query = $this->db->get();
    
        if ($query->num_rows() === 1) {
            return $query->row_array();
        } else {
            return false;
        }
    }

    // Add a like or remove it if it already exists.
    // Returns ['is_liked' => bool, 'likes_count' => int].
    public function toggle_like($post_id, $user_id) {
        $this->db->where(['post_id' => $post_id, 'user_id' => $user_id]);
        $exists = $this->db->get('likes');

        if ($exists->num_rows() > 0) {
            $this->db->delete('likes', ['post_id' => $post_id, 'user_id' => $user_id]);
            $is_liked = false;
        } else {
            // IGNORE: a double click may already have added it.
            $this->db->query('INSERT IGNORE INTO likes (post_id, user_id) VALUES (?, ?)', [$post_id, $user_id]);
            $is_liked = true;
        }

        $this->db->where('post_id', $post_id);
        return [
            'is_liked'    => $is_liked,
            'likes_count' => $this->db->count_all_results('likes'),
        ];
    }

    public function has_liked($post_id, $user_id) {
        if (!$user_id) {
            return false;
        }
        return $this->db->where(['post_id' => $post_id, 'user_id' => $user_id])
                        ->count_all_results('likes') > 0;
    }

    // Add a new comment to a post
    public function add_comment($post_id, $user_id, $content) {
        $content = sanitize_input($content);
        
        $this->db->insert('comments', [
            'post_id' => $post_id,
            'user_id' => $user_id,
            'content' => $content
        ]);
        return $this->db->insert_id();
    }
    
    public function get_comment($comment_id) {
        return $this->db->select('comments.*, users.username')
                        ->from('comments')
                        ->join('users', 'users.id = comments.user_id')
                        ->where('comments.id', $comment_id)
                        ->get()
                        ->row_array();
    }

    /** Comments can be deleted by their writer or by the post's owner. */
    public function delete_comment($comment_id, $user_id) {
        $comment = $this->db->select('comments.user_id, posts.user_id AS post_owner_id')
                            ->from('comments')
                            ->join('posts', 'posts.id = comments.post_id')
                            ->where('comments.id', $comment_id)
                            ->get()
                            ->row();
        if (!$comment || !in_array((int) $user_id, [(int) $comment->user_id, (int) $comment->post_owner_id], true)) {
            return false;
        }

        $this->db->where('id', $comment_id)->delete('comments');
        return $this->db->affected_rows() > 0;
    }

    public function get_comments_by_post_id($post_id) {
        $this->db->select('comments.*, users.username');
        $this->db->from('comments');
        $this->db->join('users', 'users.id = comments.user_id');
        $this->db->join('posts', 'posts.id = comments.post_id');
        $this->db->where('comments.post_id', $post_id);
        $this->db->where($this->Block_model->visible_comment_sql(), NULL, FALSE);
        $this->db->order_by('comments.id');
        $query = $this->db->get();
        return $query->result_array();
    }

    public function get_posts_by_user_ids($user_ids, $limit = 12, $offset = 0) {
        if (empty($user_ids)) {
            return [];
        }
        $this->db->select('
            posts.*,
            users.username as author_username,
            (SELECT COUNT(*) FROM likes WHERE likes.post_id = posts.id) as likes_count,
            ' . $this->Block_model->comments_count_sql() . ' as comments_count
        ', FALSE);
        $this->db->from('posts');
        $this->db->join('users', 'users.id = posts.user_id');
        $this->db->where_in('posts.user_id', $user_ids);
        $this->Block_model->hide('posts.user_id');
        $this->db->order_by('posts.created_at', 'DESC');
        $this->db->limit($limit, $offset);
        return $this->db->get()->result_array();
    }
    
    public function delete_post($post_id, $user_id) {
        $owner = $this->db->select('user_id, image_path')
                          ->where('id', $post_id)
                          ->get('posts')
                          ->row_array();

        if (!$owner || (int) $owner['user_id'] !== (int) $user_id) {
            return false;
        }

        $this->db->where('post_id', $post_id)->delete('likes');
        $this->db->where('post_id', $post_id)->delete('comments');
        $this->db->where('id', $post_id)->delete('posts');

        if ($this->db->affected_rows() <= 0) {
            return false;
        }

        if (!empty($owner['image_path'])) {
            $file = FCPATH . ltrim($owner['image_path'], '/');
            if (is_file($file)) {
                @unlink($file);
            }
        }

        return true;
    }

    public function update_post($post_id, $user_id, $data) {
        $allowed = ['caption', 'hashtags'];
        $clean = array_intersect_key($data, array_flip($allowed));
        if (empty($clean)) {
            return false;
        }

        if (!$this->is_owner($post_id, $user_id)) {
            return false;
        }

        $this->db->trans_start();
        $this->db->where('id', $post_id)->update('posts', $clean);
        if (array_key_exists('hashtags', $clean)) {
            $this->set_tags($post_id, $clean['hashtags']);
        }
        $this->db->trans_complete();
        return $this->db->trans_status();
    }

    public function count_posts_by_hashtag($tag) {
        $this->Block_model->hide('posts.user_id');
        return $this->db->from('post_tags')
                        ->join('tags', 'tags.id = post_tags.tag_id')
                        ->join('posts', 'posts.id = post_tags.post_id')
                        ->where('tags.name', mb_strtolower($tag, 'UTF-8'))
                        ->count_all_results();
    }

    public function get_posts_by_hashtag($tag, $limit = 12, $offset = 0) {
        $this->db->select('
            posts.*,
            users.username as author_username,
            (SELECT COUNT(*) FROM likes    WHERE likes.post_id    = posts.id) as likes_count,
            ' . $this->Block_model->comments_count_sql() . ' as comments_count
        ', FALSE);
        $this->db->from('posts');
        $this->db->join('users', 'users.id = posts.user_id');
        $this->db->join('post_tags', 'post_tags.post_id = posts.id');
        $this->db->join('tags', 'tags.id = post_tags.tag_id');
        $this->db->where('tags.name', mb_strtolower($tag, 'UTF-8'));
        $this->db->order_by('posts.created_at', 'DESC');
        $this->Block_model->hide('posts.user_id');
        $this->db->order_by('posts.id', 'DESC'); // keeps pages stable when times match
        $this->db->limit($limit, $offset);
        return $this->db->get()->result_array();
    }

    public function search_posts($query, $limit = 12) {
        $this->db->select('
            posts.*,
            users.username as author_username,
            (SELECT COUNT(*) FROM likes    WHERE likes.post_id    = posts.id) as likes_count,
            ' . $this->Block_model->comments_count_sql() . ' as comments_count
        ', FALSE);
        $this->db->from('posts');
        $this->db->join('users', 'users.id = posts.user_id');
        $this->db->group_start();
        $this->db->like('posts.caption', $query);
        $this->db->or_like('posts.hashtags', $query);
        $this->db->group_end();
        $this->Block_model->hide('posts.user_id');
        $this->db->order_by('posts.created_at', 'DESC');
        $this->db->limit($limit);
        return $this->db->get()->result_array();
    }

    public function has_bookmarked($post_id, $user_id) {
        if (!$user_id) return false;
        return $this->db->where(['post_id' => $post_id, 'user_id' => $user_id])
                        ->count_all_results('bookmarks') > 0;
    }

    public function is_owner($post_id, $user_id) {
        return $user_id && $this->get_owner_id($post_id) === (int) $user_id;
    }

    /** 0 if there is no such post. */
    public function get_owner_id($post_id) {
        $row = $this->db->select('user_id')
                        ->where('id', $post_id)
                        ->get('posts')
                        ->row();
        return $row ? (int) $row->user_id : 0;
    }
}
