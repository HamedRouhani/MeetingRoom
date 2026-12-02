<?php
namespace App\Modules\SmartMeetings\Models;

use PDO;

if (!defined('APP_ENTRY')) {
    http_response_code(404);
    exit;
}

class Meeting
{
    private $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function create($ownerId, $data, $agenda)
    {
        $this->db->beginTransaction();
        try {
            $code = bin2hex(random_bytes(16));
            $query = $this->db->prepare('INSERT INTO smart_meetings (meeting_code, created_by, title, purpose, meeting_type, status, starts_at, duration_minutes, timezone, created_at, updated_at) VALUES (?, ?, ?, ?, ?, \'planned\', ?, ?, ?, UTC_TIMESTAMP(), UTC_TIMESTAMP())');
            $query->execute(array(
                $code,
                (int) $ownerId,
                $data['title'],
                $data['purpose'],
                $data['meeting_type'],
                $data['starts_at_utc'],
                $data['duration_minutes'],
                'Asia/Tehran',
            ));
            $meetingId = (int) $this->db->lastInsertId();

            $agendaQuery = $this->db->prepare('INSERT INTO smart_meeting_agenda_items (meeting_id, sort_order, title, duration_minutes, created_at) VALUES (?, ?, ?, ?, UTC_TIMESTAMP())');
            foreach ($agenda as $index => $item) {
                $agendaQuery->execute(array($meetingId, $index + 1, $item['title'], $item['duration_minutes']));
            }

            $this->db->commit();
            return $meetingId;
        } catch (\Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $exception;
        }
    }

    public function allForUser($ownerId)
    {
        $query = $this->db->prepare('SELECT id, meeting_code, title, meeting_type, status, starts_at, duration_minutes, created_at FROM smart_meetings WHERE created_by = ? ORDER BY (starts_at < UTC_TIMESTAMP()) ASC, starts_at ASC, id DESC');
        $query->execute(array((int) $ownerId));
        return $query->fetchAll();
    }

    public function findForUser($meetingId, $ownerId)
    {
        $query = $this->db->prepare('SELECT id, meeting_code, title, purpose, meeting_type, status, starts_at, duration_minutes, timezone, created_at FROM smart_meetings WHERE id = ? AND created_by = ? LIMIT 1');
        $query->execute(array((int) $meetingId, (int) $ownerId));
        $meeting = $query->fetch();
        if (!$meeting) {
            return null;
        }

        $agendaQuery = $this->db->prepare('SELECT title, duration_minutes FROM smart_meeting_agenda_items WHERE meeting_id = ? ORDER BY sort_order ASC, id ASC');
        $agendaQuery->execute(array((int) $meeting['id']));
        $meeting['agenda'] = $agendaQuery->fetchAll();
        return $meeting;
    }

    public function updateAgendaForUser($meetingId, $ownerId, $agenda)
    {
        $this->db->beginTransaction();
        try {
            $meetingQuery = $this->db->prepare('SELECT id FROM smart_meetings WHERE id = ? AND created_by = ? AND status = \'planned\' FOR UPDATE');
            $meetingQuery->execute(array((int) $meetingId, (int) $ownerId));
            if (!$meetingQuery->fetchColumn()) {
                $this->db->rollBack();
                return false;
            }

            $deleteQuery = $this->db->prepare('DELETE FROM smart_meeting_agenda_items WHERE meeting_id = ?');
            $deleteQuery->execute(array((int) $meetingId));
            $insertQuery = $this->db->prepare('INSERT INTO smart_meeting_agenda_items (meeting_id, sort_order, title, duration_minutes, created_at) VALUES (?, ?, ?, ?, UTC_TIMESTAMP())');
            foreach ($agenda as $index => $item) {
                $insertQuery->execute(array((int) $meetingId, $index + 1, $item['title'], $item['duration_minutes']));
            }

            $this->db->prepare('UPDATE smart_meetings SET updated_at = UTC_TIMESTAMP() WHERE id = ? AND created_by = ?')
                ->execute(array((int) $meetingId, (int) $ownerId));
            $this->db->commit();
            return true;
        } catch (\Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $exception;
        }
    }

    public function cancelForUser($meetingId, $ownerId)
    {
        $query = $this->db->prepare('UPDATE smart_meetings SET status = \'cancelled\', updated_at = UTC_TIMESTAMP() WHERE id = ? AND created_by = ? AND status = \'planned\'');
        $query->execute(array((int) $meetingId, (int) $ownerId));
        return $query->rowCount() === 1;
    }
}
