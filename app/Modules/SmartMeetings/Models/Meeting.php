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

    public function guestsForUser($meetingId, $ownerId)
    {
        $query = $this->db->prepare('SELECT g.display_name, g.created_at FROM smart_meeting_guests g INNER JOIN smart_meeting_invites i ON i.id = g.invite_id INNER JOIN smart_meetings m ON m.id = i.meeting_id WHERE m.id = ? AND m.created_by = ? ORDER BY g.created_at DESC LIMIT 100');
        $query->execute(array((int) $meetingId, (int) $ownerId));
        return $query->fetchAll();
    }

    public function issueInviteForUser($meetingId, $ownerId)
    {
        $meetingQuery = $this->db->prepare('SELECT starts_at, duration_minutes FROM smart_meetings WHERE id = ? AND created_by = ? AND status = \'planned\' AND DATE_ADD(starts_at, INTERVAL duration_minutes MINUTE) > UTC_TIMESTAMP() LIMIT 1');
        $meetingQuery->execute(array((int) $meetingId, (int) $ownerId));
        $meeting = $meetingQuery->fetch();
        if (!$meeting) {
            return null;
        }

        $token = bin2hex(random_bytes(32));
        $expiresAt = (new \DateTimeImmutable($meeting['starts_at'], new \DateTimeZone('UTC')))
            ->modify('+' . ((int) $meeting['duration_minutes'] + 1440) . ' minutes')
            ->format('Y-m-d H:i:s');
        $query = $this->db->prepare('INSERT INTO smart_meeting_invites (meeting_id, token_hash, expires_at, created_at, revoked_at) VALUES (?, ?, ?, UTC_TIMESTAMP(), NULL) ON DUPLICATE KEY UPDATE token_hash = VALUES(token_hash), expires_at = VALUES(expires_at), created_at = UTC_TIMESTAMP(), revoked_at = NULL');
        $query->execute(array((int) $meetingId, hash('sha256', $token), $expiresAt));
        return $token;
    }

    public function findInvite($token)
    {
        if (!is_string($token) || !preg_match('/^[a-f0-9]{64}$/', $token)) {
            error_log('[SmartMeetings] invite rejected (reason=token_format).');
            return null;
        }
        $query = $this->db->prepare('SELECT i.id AS invite_id, i.token_hash, i.expires_at, i.revoked_at, (i.expires_at <= UTC_TIMESTAMP()) AS invite_expired, m.id, m.title, m.purpose, m.meeting_type, m.status, m.starts_at, m.duration_minutes FROM smart_meeting_invites i INNER JOIN smart_meetings m ON m.id = i.meeting_id WHERE i.token_hash = ? LIMIT 1');
        $query->execute(array(hash('sha256', $token)));
        $invite = $query->fetch();
        if (!$invite) {
            error_log('[SmartMeetings] invite rejected (reason=token_not_found).');
            return null;
        }
        if ($invite['revoked_at'] !== null) {
            error_log('[SmartMeetings] invite rejected (reason=revoked).');
            return null;
        }
        if ((int) $invite['invite_expired'] === 1) {
            error_log('[SmartMeetings] invite rejected (reason=expired).');
            return null;
        }
        if (!in_array($invite['status'], array('planned', 'live'), true)) {
            error_log('[SmartMeetings] invite rejected (reason=meeting_inactive).');
            return null;
        }
        return $invite;
    }

    public function registerGuest($token, $displayName, $consent)
    {
        $this->db->beginTransaction();
        try {
            $query = $this->db->prepare('SELECT i.id AS invite_id, i.token_hash, m.id, m.title, m.status FROM smart_meeting_invites i INNER JOIN smart_meetings m ON m.id = i.meeting_id WHERE i.token_hash = ? AND i.revoked_at IS NULL AND i.expires_at > UTC_TIMESTAMP() AND m.status IN (\'planned\', \'live\') LIMIT 1 FOR UPDATE');
            $query->execute(array(hash('sha256', (string) $token)));
            $meeting = $query->fetch();
            if (!$meeting) {
                $this->db->rollBack();
                return null;
            }
            $insert = $this->db->prepare('INSERT INTO smart_meeting_guests (invite_id, display_name, privacy_acknowledged, acknowledged_at, created_at) VALUES (?, ?, ?, UTC_TIMESTAMP(), UTC_TIMESTAMP())');
            $insert->execute(array((int) $meeting['invite_id'], $displayName, $consent ? 1 : 0));
            $this->db->commit();
            $meeting['token_hash'] = hash('sha256', (string) $token);
            return $meeting;
        } catch (\Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $exception;
        }
    }
}
