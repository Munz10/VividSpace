<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Notification_model extends CI_Model {

    public function create($user_id, $actor_id, $type, $entity_id = null)
    {
        if ((int) $user_id === (int) $actor_id || $this->Block_model->is_hidden($user_id)) {
            return;
        }

        $row = [
            'user_id'   => (int) $user_id,
            'actor_id'  => (int) $actor_id,
            'type'      => $type,
            'entity_id' => $entity_id !== null ? (int) $entity_id : null,
        ];

        // Likes and follows can be toggled, so only notify the first time.
        if (in_array($type, ['like', 'follow'], true) && $this->db->where($row)->count_all_results('notifications') > 0) {
            return;
        }

        $this->db->insert('notifications', $row);
    }

    public function list_for_user($user_id, $limit = 20)
    {
        $this->Block_model->hide('n.actor_id');
        // The database works out the age, as PHP may be set to another time zone.
        return $this->db
            ->select('n.id, n.type, n.entity_id, n.is_read, u.username AS actor_username')
            ->select('TIMESTAMPDIFF(MINUTE, n.created_at, NOW()) AS age_minutes', FALSE)
            ->from('notifications n')
            ->join('users u', 'u.id = n.actor_id')
            ->where('n.user_id', (int) $user_id)
            ->order_by('n.created_at', 'DESC')
            ->limit($limit)
            ->get()
            ->result_array();
    }

    public function unread_count($user_id)
    {
        $this->Block_model->hide('actor_id');
        return (int) $this->db
            ->where('user_id', (int) $user_id)
            ->where('is_read', 0)
            ->count_all_results('notifications');
    }

    public function mark_all_read($user_id)
    {
        $this->db
            ->where('user_id', (int) $user_id)
            ->where('is_read', 0)
            ->update('notifications', ['is_read' => 1]);
    }
}
