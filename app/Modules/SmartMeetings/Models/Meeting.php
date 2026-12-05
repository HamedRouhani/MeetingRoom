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
        $query = $this->db->prepare('SELECT id, meeting_code, title, purpose, meeting_type, status, starts_at, duration_minutes, timezone, google_meet_url, google_meet_space_name, created_at FROM smart_meetings WHERE id = ? AND created_by = ? LIMIT 1');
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

    public function startForUser($meetingId, $ownerId)
    {
        $query = $this->db->prepare('UPDATE smart_meetings SET status = \'live\', updated_at = UTC_TIMESTAMP() WHERE id = ? AND created_by = ? AND status = \'planned\' AND google_meet_url IS NOT NULL');
        $query->execute(array((int) $meetingId, (int) $ownerId));
        return $query->rowCount() === 1;
    }

    public function completeForUser($meetingId, $ownerId)
    {
        $query = $this->db->prepare('UPDATE smart_meetings SET status = \'completed\', updated_at = UTC_TIMESTAMP() WHERE id = ? AND created_by = ? AND status = \'live\'');
        $query->execute(array((int) $meetingId, (int) $ownerId));
        return $query->rowCount() === 1;
    }

    public function deleteForUser($meetingId, $ownerId)
    {
        $this->db->beginTransaction();
        try {
            $meetingQuery = $this->db->prepare('SELECT id, status FROM smart_meetings WHERE id = ? AND created_by = ? LIMIT 1 FOR UPDATE');
            $meetingQuery->execute(array((int) $meetingId, (int) $ownerId));
            $meeting = $meetingQuery->fetch();
            if (!$meeting || $meeting['status'] === 'live') {
                $this->db->rollBack();
                return false;
            }

            $deleteQuery = $this->db->prepare('DELETE FROM smart_meetings WHERE id = ? AND created_by = ?');
            $deleteQuery->execute(array((int) $meetingId, (int) $ownerId));
            if ($deleteQuery->rowCount() !== 1) {
                $this->db->rollBack();
                return false;
            }

            $this->db->commit();
            return true;
        } catch (\Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $exception;
        }
    }

    public function guestsForUser($meetingId, $ownerId)
    {
        $query = $this->db->prepare('SELECT g.display_name, g.created_at FROM smart_meeting_guests g INNER JOIN smart_meeting_invites i ON i.id = g.invite_id INNER JOIN smart_meetings m ON m.id = i.meeting_id WHERE m.id = ? AND m.created_by = ? ORDER BY g.created_at DESC LIMIT 100');
        $query->execute(array((int) $meetingId, (int) $ownerId));
        return $query->fetchAll();
    }

    public function saveGoogleMeetUrlForUser($meetingId, $ownerId, $url)
    {
        $meeting = $this->findForUser($meetingId, $ownerId);
        if (!$meeting || $meeting['status'] === 'cancelled') return false;
        $query = $this->db->prepare('UPDATE smart_meetings SET google_meet_url = ?, google_meet_space_name = NULL, updated_at = UTC_TIMESTAMP() WHERE id = ? AND created_by = ?');
        $query->execute(array($url, (int) $meetingId, (int) $ownerId));
        return true;
    }

    public function saveGoogleMeetSpaceForUser($meetingId, $ownerId, $spaceName, $url)
    {
        $meeting = $this->findForUser($meetingId, $ownerId);
        if (!$meeting || $meeting['status'] !== 'planned' || !empty($meeting['google_meet_url'])) return false;
        $query = $this->db->prepare('UPDATE smart_meetings SET google_meet_url = ?, google_meet_space_name = ?, updated_at = UTC_TIMESTAMP() WHERE id = ? AND created_by = ? AND status = \'planned\' AND google_meet_url IS NULL');
        $query->execute(array($url, $spaceName, (int) $meetingId, (int) $ownerId));
        return $query->rowCount() === 1;
    }

    public function outcomeForUser($meetingId, $ownerId)
    {
        $ownerQuery = $this->db->prepare('SELECT id FROM smart_meetings WHERE id = ? AND created_by = ? LIMIT 1');
        $ownerQuery->execute(array((int) $meetingId, (int) $ownerId));
        if (!$ownerQuery->fetchColumn()) return null;
        $outcomeQuery = $this->db->prepare('SELECT summary FROM smart_meeting_outcomes WHERE meeting_id = ? LIMIT 1');
        $outcomeQuery->execute(array((int) $meetingId));
        $outcome = $outcomeQuery->fetch();
        $decisionQuery = $this->db->prepare('SELECT id, decision, created_at FROM smart_meeting_decisions WHERE meeting_id = ? ORDER BY id ASC');
        $decisionQuery->execute(array((int) $meetingId));
        $actionQuery = $this->db->prepare('SELECT id, title, owner_name, status, created_at, updated_at FROM smart_meeting_actions WHERE meeting_id = ? ORDER BY id ASC');
        $actionQuery->execute(array((int) $meetingId));
        return array('summary' => $outcome ? (string) $outcome['summary'] : '', 'decisions' => $decisionQuery->fetchAll(), 'actions' => $actionQuery->fetchAll());
    }

    public function addOutcomeItemsForUser($meetingId, $ownerId, $summary, $decisions, $actions)
    {
        $this->db->beginTransaction();
        try {
            $meetingQuery = $this->db->prepare('SELECT id FROM smart_meetings WHERE id = ? AND created_by = ? AND status <> \'cancelled\' LIMIT 1 FOR UPDATE');
            $meetingQuery->execute(array((int) $meetingId, (int) $ownerId));
            if (!$meetingQuery->fetchColumn()) {
                $this->db->rollBack();
                return false;
            }
            if ($summary !== null) {
                $outcomeQuery = $this->db->prepare('INSERT INTO smart_meeting_outcomes (meeting_id, summary, created_at, updated_at) VALUES (?, ?, UTC_TIMESTAMP(), UTC_TIMESTAMP()) ON DUPLICATE KEY UPDATE summary = VALUES(summary), updated_at = UTC_TIMESTAMP()');
                $outcomeQuery->execute(array((int) $meetingId, $summary));
            }
            $decisionInsert = $this->db->prepare('INSERT IGNORE INTO smart_meeting_decisions (meeting_id, decision, dedup_hash, created_at) VALUES (?, ?, ?, UTC_TIMESTAMP())');
            foreach ($decisions as $decision) $decisionInsert->execute(array((int) $meetingId, $decision, hash('sha256', $decision)));
            $actionInsert = $this->db->prepare('INSERT IGNORE INTO smart_meeting_actions (meeting_id, title, owner_name, dedup_hash, status, created_at, updated_at) VALUES (?, ?, ?, ?, \'open\', UTC_TIMESTAMP(), UTC_TIMESTAMP())');
            foreach ($actions as $action) {
                $dedupHash = hash('sha256', $action['title'] . "\0" . $action['owner_name']);
                $actionInsert->execute(array((int) $meetingId, $action['title'], $action['owner_name'], $dedupHash));
            }
            $this->db->commit();
            return true;
        } catch (\Throwable $exception) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $exception;
        }
    }

    public function setActionStatusForUser($actionId, $ownerId, $status)
    {
        $query = $this->db->prepare('UPDATE smart_meeting_actions a INNER JOIN smart_meetings m ON m.id = a.meeting_id SET a.status = ?, a.updated_at = UTC_TIMESTAMP() WHERE a.id = ? AND m.created_by = ? AND m.status <> \'cancelled\'');
        $query->execute(array($status, (int) $actionId, (int) $ownerId));
        $check = $this->db->prepare('SELECT a.id FROM smart_meeting_actions a INNER JOIN smart_meetings m ON m.id = a.meeting_id WHERE a.id = ? AND m.created_by = ? AND m.status <> \'cancelled\' LIMIT 1');
        $check->execute(array((int) $actionId, (int) $ownerId));
        return (bool) $check->fetchColumn();
    }

    public function openActionsForUser($ownerId, $limit = 12)
    {
        $limit = max(1, min(30, (int) $limit));
        $query = $this->db->prepare('SELECT a.id, a.title, a.owner_name, m.id AS meeting_id, m.title AS meeting_title FROM smart_meeting_actions a INNER JOIN smart_meetings m ON m.id = a.meeting_id WHERE m.created_by = ? AND a.status = \'open\' AND m.status <> \'cancelled\' ORDER BY m.starts_at DESC, a.id DESC LIMIT ' . $limit);
        $query->execute(array((int) $ownerId));
        return $query->fetchAll();
    }

    public function issueInviteForUser($meetingId, $ownerId)
    {
        $meetingQuery = $this->db->prepare('SELECT starts_at, duration_minutes, status, google_meet_url FROM smart_meetings WHERE id = ? AND created_by = ? AND ((status = \'planned\' AND DATE_ADD(starts_at, INTERVAL duration_minutes MINUTE) > UTC_TIMESTAMP()) OR (status = \'live\' AND google_meet_url IS NOT NULL AND google_meet_url <> \'\')) LIMIT 1');
        $meetingQuery->execute(array((int) $meetingId, (int) $ownerId));
        $meeting = $meetingQuery->fetch();
        if (!$meeting) {
            return null;
        }

        $token = bin2hex(random_bytes(32));
        $expiryBase = $meeting['status'] === 'live'
            ? new \DateTimeImmutable('now', new \DateTimeZone('UTC'))
            : new \DateTimeImmutable($meeting['starts_at'], new \DateTimeZone('UTC'));
        $expiresAt = $expiryBase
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
        $query = $this->db->prepare('SELECT i.id AS invite_id, i.token_hash, i.expires_at, i.revoked_at, (i.expires_at <= UTC_TIMESTAMP()) AS invite_expired, m.id, m.title, m.purpose, m.meeting_type, m.status, m.starts_at, m.duration_minutes, m.google_meet_url FROM smart_meeting_invites i INNER JOIN smart_meetings m ON m.id = i.meeting_id WHERE i.token_hash = ? LIMIT 1');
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
