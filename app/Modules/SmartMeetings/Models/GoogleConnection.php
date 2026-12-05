<?php
namespace App\Modules\SmartMeetings\Models;

use PDO;

if (!defined('APP_ENTRY')) {
    http_response_code(404);
    exit;
}

class GoogleConnection
{
    private $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function findForUser($userId)
    {
        $query = $this->db->prepare('SELECT google_sub, google_email, refresh_token_ciphertext, granted_scopes, created_at, updated_at FROM smart_meeting_google_connections WHERE user_id = ? LIMIT 1');
        $query->execute(array((int) $userId));
        return $query->fetch() ?: null;
    }

    public function saveForUser($userId, $subject, $email, $encryptedRefreshToken, $scopes)
    {
        $query = $this->db->prepare('INSERT INTO smart_meeting_google_connections (user_id, google_sub, google_email, refresh_token_ciphertext, granted_scopes, created_at, updated_at) VALUES (?, ?, ?, ?, ?, UTC_TIMESTAMP(), UTC_TIMESTAMP()) ON DUPLICATE KEY UPDATE google_sub = VALUES(google_sub), google_email = VALUES(google_email), refresh_token_ciphertext = VALUES(refresh_token_ciphertext), granted_scopes = VALUES(granted_scopes), updated_at = UTC_TIMESTAMP()');
        $query->execute(array((int) $userId, $subject, $email, $encryptedRefreshToken, $scopes));
    }

    public function deleteForUser($userId)
    {
        $query = $this->db->prepare('DELETE FROM smart_meeting_google_connections WHERE user_id = ?');
        $query->execute(array((int) $userId));
        return $query->rowCount() > 0;
    }
}
