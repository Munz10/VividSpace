<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Blocks, and the rules for who is hidden from whom. MY_Controller sets who
 * is looking.
 *
 * Blocking works both ways: two people with a block between them, whoever
 * made it, do not see each other. Suspended people are hidden from everyone.
 */
class Block_model extends CI_Model {

    const SUSPENDED_IDS = '(SELECT s.id FROM users s WHERE s.is_suspended = 1)';

    private $viewer_id = 0;
    private $hidden_ids = [];

    public function set_viewer($user_id) {
        $this->viewer_id  = (int) $user_id;
        $this->hidden_ids = [];
        if ($this->viewer_id) {
            $rows = $this->db->query(
                'SELECT blocked_id AS id FROM user_blocks WHERE blocker_id = ?
                 UNION SELECT blocker_id FROM user_blocks WHERE blocked_id = ?',
                [$this->viewer_id, $this->viewer_id]
            )->result_array();
            $this->hidden_ids = array_map('intval', array_column($rows, 'id'));
        }
    }

    /** Is this user suspended, or is there a block between them and the viewer? */
    public function is_hidden($user_id) {
        return in_array((int) $user_id, $this->hidden_ids, true)
            || $this->db->query('SELECT 1 FROM users WHERE id = ? AND is_suspended = 1', [(int) $user_id])->num_rows() > 0;
    }

    /** Leave hidden people out of the query being built. */
    public function hide($user_id_column) {
        $this->db->where("$user_id_column NOT IN " . self::SUSPENDED_IDS, NULL, FALSE);
        if ($this->hidden_ids) {
            $this->db->where_not_in($user_id_column, $this->hidden_ids);
        }
    }

    /**
     * SQL condition for comments the viewer may see. The query must include
     * posts. Comments between a post's owner and someone in a block with them
     * are hidden from everyone.
     */
    public function visible_comment_sql() {
        $sql = 'comments.user_id NOT IN ' . self::SUSPENDED_IDS . '
                AND NOT EXISTS (SELECT 1 FROM user_blocks b
                WHERE (b.blocker_id = posts.user_id AND b.blocked_id = comments.user_id)
                   OR (b.blocker_id = comments.user_id AND b.blocked_id = posts.user_id))';
        if ($this->hidden_ids) {
            $sql .= ' AND comments.user_id NOT IN (' . implode(',', $this->hidden_ids) . ')';
        }
        return $sql;
    }

    /** Subquery that counts a post's visible comments. */
    public function comments_count_sql() {
        return '(SELECT COUNT(*) FROM comments WHERE comments.post_id = posts.id AND ' . $this->visible_comment_sql() . ')';
    }

    public function has_blocked($user_id) {
        return $this->db->where(['blocker_id' => $this->viewer_id, 'blocked_id' => (int) $user_id])
                        ->count_all_results('user_blocks') > 0;
    }

    /** Block someone for the viewer. Both stop following each other. */
    public function block($user_id) {
        $user_id = (int) $user_id;
        $this->db->trans_start();
        // IGNORE: a double click may already have added it.
        $this->db->query('INSERT IGNORE INTO user_blocks (blocker_id, blocked_id) VALUES (?, ?)', [$this->viewer_id, $user_id]);
        $this->db->delete('user_follows', ['follower_id' => $this->viewer_id, 'following_id' => $user_id]);
        $this->db->delete('user_follows', ['follower_id' => $user_id, 'following_id' => $this->viewer_id]);
        $this->db->trans_complete();
        return $this->db->trans_status();
    }

    public function unblock($user_id) {
        $this->db->delete('user_blocks', ['blocker_id' => $this->viewer_id, 'blocked_id' => (int) $user_id]);
    }

    /** Everyone the viewer has blocked. */
    public function list_blocked() {
        return $this->db->select('users.id, users.username, users.profile_image')
                        ->from('user_blocks')
                        ->join('users', 'users.id = user_blocks.blocked_id')
                        ->where('user_blocks.blocker_id', $this->viewer_id)
                        ->order_by('users.username')
                        ->get()
                        ->result_array();
    }
}
