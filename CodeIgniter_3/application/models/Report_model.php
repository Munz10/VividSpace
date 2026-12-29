<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/** Reports about a post or a comment. $type is always 'post' or 'comment'. */
class Report_model extends CI_Model {

    const REASONS = [
        'spam'     => 'Spam or a scam',
        'abuse'    => 'Bullying, threats or hate',
        'nudity'   => 'Nudity or sexual content',
        'violence' => 'Violence or something dangerous',
        'other'    => 'Something else',
    ];

    /** Each person can report the same thing once; repeats are ignored. */
    public function create($reporter_id, $type, $item_id, $reason, $details) {
        return $this->db->query(
            "INSERT IGNORE INTO reports (reporter_id, {$type}_id, reason, details) VALUES (?, ?, ?, ?)",
            [(int) $reporter_id, (int) $item_id, $reason, $details === '' ? null : $details]
        );
    }

    /** Number of posts and comments waiting for a decision. */
    public function open_count() {
        return (int) $this->db->query(
            'SELECT COUNT(DISTINCT post_id) + COUNT(DISTINCT comment_id) AS total FROM reports WHERE resolved = 0'
        )->row()->total;
    }

    /** Open reports, oldest first, grouped by the post or comment they are about. */
    public function list_open($limit = 200) {
        $rows = $this->db
            ->select('r.*, reporter.username AS reporter, author.username AS author, author.id AS author_id, author.is_admin, author.is_suspended')
            ->select('p.image_path, p.caption, p.hashtags, c.content')
            ->from('reports r')
            ->join('users reporter', 'reporter.id = r.reporter_id')
            ->join('comments c', 'c.id = r.comment_id', 'left')
            ->join('posts p', 'p.id = r.post_id', 'left')
            ->join('users author', 'author.id = COALESCE(c.user_id, p.user_id)', 'inner', FALSE)
            ->where('r.resolved', 0)
            ->order_by('r.id')
            ->limit($limit)
            ->get()
            ->result_array();

        $items = [];
        foreach ($rows as $row) {
            $type = $row['comment_id'] ? 'comment' : 'post';
            $key  = $type . $row[$type . '_id'];
            if (!isset($items[$key])) {
                $items[$key] = $row + ['type' => $type, 'item_id' => $row[$type . '_id'], 'reports' => []];
            }
            $items[$key]['reports'][] = $row;
        }
        return array_values($items);
    }

    /** Close every report about a post or comment that stays online. */
    public function resolve($type, $item_id) {
        $this->db->where($type . '_id', (int) $item_id)->update('reports', ['resolved' => 1]);
    }
}
