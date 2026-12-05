<?php
namespace App\Modules\SmartMeetings\Services;

use App\Core\Env;
use RuntimeException;

if (!defined('APP_ENTRY')) {
    http_response_code(404);
    exit;
}

class GoogleMeetService
{
    const MEET_SCOPE = 'https://www.googleapis.com/auth/meetings.space.created';

    public function authorizationUrl($state)
    {
        $this->encryptionKey();
        if (!function_exists('openssl_encrypt') || !function_exists('openssl_decrypt')) {
            throw new RuntimeException('OpenSSL is required for Google token storage.');
        }
        $credentials = $this->credentials();
        $params = array(
            'client_id' => $credentials['id'],
            'redirect_uri' => $this->callbackUrl(),
            'response_type' => 'code',
            'scope' => 'openid email profile ' . self::MEET_SCOPE,
            'state' => $state,
            'access_type' => 'offline',
            'include_granted_scopes' => 'true',
            'prompt' => 'consent select_account',
        );
        return 'https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query($params, '', '&', PHP_QUERY_RFC3986);
    }

    public function exchangeAuthorizationCode($code)
    {
        $credentials = $this->credentials();
        $tokens = $this->requestJson('https://oauth2.googleapis.com/token', 'POST', array(
            'code' => $code,
            'client_id' => $credentials['id'],
            'client_secret' => $credentials['secret'],
            'redirect_uri' => $this->callbackUrl(),
            'grant_type' => 'authorization_code',
        ), null, 'authorization_code');
        if (empty($tokens['access_token']) || !is_string($tokens['access_token'])) {
            throw new RuntimeException('Google did not return an access token.');
        }
        $identity = $this->requestJson('https://openidconnect.googleapis.com/v1/userinfo', 'GET', null, $tokens['access_token'], 'userinfo');
        $verified = isset($identity['email_verified']) && ($identity['email_verified'] === true || $identity['email_verified'] === 'true');
        if (empty($identity['sub']) || empty($identity['email']) || !$verified || !filter_var($identity['email'], FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('Google Meet connection identity is missing or unverified.');
        }
        $tokens['identity'] = array('subject' => (string) $identity['sub'], 'email' => strtolower((string) $identity['email']));
        $tokens['scope_list'] = isset($tokens['scope'])
            ? preg_split('/\s+/', trim((string) $tokens['scope']))
            : array('openid', 'email', 'profile', self::MEET_SCOPE);
        return $tokens;
    }

    public function createSpace($refreshToken)
    {
        $tokens = $this->requestJson('https://oauth2.googleapis.com/token', 'POST', array(
            'client_id' => $this->credentials()['id'],
            'client_secret' => $this->credentials()['secret'],
            'refresh_token' => $refreshToken,
            'grant_type' => 'refresh_token',
        ), null, 'refresh_token');
        if (empty($tokens['access_token']) || !is_string($tokens['access_token'])) {
            throw new RuntimeException('Google did not return an access token for Meet.');
        }

        $space = $this->requestJson('https://meet.googleapis.com/v2/spaces', 'POST', (object) array(), $tokens['access_token'], 'create_space');
        $name = isset($space['name']) ? (string) $space['name'] : '';
        $uri = isset($space['meetingUri']) ? (string) $space['meetingUri'] : '';
        if (!preg_match('#^spaces/[A-Za-z0-9_-]{5,128}$#', $name) || !$this->isGoogleMeetUrl($uri)) {
            error_log('[Google Meet] stage=create_space; reason=invalid_response_shape');
            throw new RuntimeException('Google Meet returned an invalid meeting space.');
        }
        return array('name' => $name, 'url' => $uri);
    }

    public function encryptToken($token, $userId)
    {
        $userId = (int) $userId;
        if ($userId < 1) throw new RuntimeException('Invalid Google token owner.');
        $key = $this->encryptionKey();
        if (!function_exists('openssl_encrypt')) {
            throw new RuntimeException('OpenSSL is required to encrypt Google tokens.');
        }
        $iv = random_bytes(12);
        $tag = '';
        $encrypted = openssl_encrypt($token, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag, 'smart-meetings-google-v1:user:' . $userId, 16);
        if (!is_string($encrypted) || strlen($tag) !== 16) {
            throw new RuntimeException('Google token encryption failed.');
        }
        return base64_encode($iv . $tag . $encrypted);
    }

    public function decryptToken($ciphertext, $userId)
    {
        $userId = (int) $userId;
        if ($userId < 1) throw new RuntimeException('Invalid Google token owner.');
        $key = $this->encryptionKey();
        if (!function_exists('openssl_decrypt')) {
            throw new RuntimeException('OpenSSL is required to decrypt Google tokens.');
        }
        $raw = base64_decode((string) $ciphertext, true);
        if (!is_string($raw) || strlen($raw) < 29) {
            throw new RuntimeException('Stored Google token is malformed.');
        }
        $plain = openssl_decrypt(substr($raw, 28), 'aes-256-gcm', $key, OPENSSL_RAW_DATA, substr($raw, 0, 12), substr($raw, 12, 16), 'smart-meetings-google-v1:user:' . $userId);
        if (!is_string($plain) || $plain === '') {
            throw new RuntimeException('Stored Google token could not be decrypted.');
        }
        return $plain;
    }

    public function revokeRefreshToken($refreshToken)
    {
        $body = http_build_query(array('token' => $refreshToken), '', '&', PHP_QUERY_RFC3986);
        $headers = array('Content-Type: application/x-www-form-urlencoded');
        if (function_exists('curl_init')) {
            $curl = curl_init('https://oauth2.googleapis.com/revoke');
            curl_setopt_array($curl, array(
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => $body,
                CURLOPT_HTTPHEADER => $headers,
                CURLOPT_CONNECTTIMEOUT => 8,
                CURLOPT_TIMEOUT => 15,
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_SSL_VERIFYHOST => 2,
                CURLOPT_FOLLOWLOCATION => false,
            ));
            $response = curl_exec($curl);
            $status = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
            $curlError = $response === false ? curl_errno($curl) : 0;
            curl_close($curl);
            if ($response === false) error_log('[Google Meet] stage=revoke; transport=curl; curl_errno=' . $curlError);
        } else {
            unset($http_response_header);
            $context = stream_context_create(array(
                'http' => array('method' => 'POST', 'header' => implode("\r\n", $headers) . "\r\nContent-Length: " . strlen($body), 'content' => $body, 'timeout' => 15, 'ignore_errors' => true, 'follow_location' => 0),
                'ssl' => array('verify_peer' => true, 'verify_peer_name' => true),
            ));
            $response = @file_get_contents('https://oauth2.googleapis.com/revoke', false, $context);
            $status = 0;
            if (isset($http_response_header[0]) && preg_match('/\s([0-9]{3})\s/', $http_response_header[0], $match)) $status = (int) $match[1];
        }
        if ($status !== 200) {
            error_log('[Google Meet] stage=revoke; http_status=' . $status);
            throw new RuntimeException('Google token revocation failed.');
        }
    }

    private function encryptionKey()
    {
        $encoded = trim((string) Env::get('GOOGLE_TOKEN_ENCRYPTION_KEY', ''));
        $key = base64_decode($encoded, true);
        if (!is_string($key) || strlen($key) !== 32) {
            throw new RuntimeException('GOOGLE_TOKEN_ENCRYPTION_KEY must be a base64-encoded 32-byte key.');
        }
        return $key;
    }

    private function credentials()
    {
        $id = trim((string) Env::get('GOOGLE_CLIENT_ID', ''));
        $secret = trim((string) Env::get('GOOGLE_CLIENT_SECRET', ''));
        if ($id === '' || $secret === '') {
            throw new RuntimeException('Google OAuth credentials are missing.');
        }
        return array('id' => $id, 'secret' => $secret);
    }

    private function callbackUrl()
    {
        $baseUrl = rtrim((string) Env::get('APP_URL', ''), '/');
        if (strpos($baseUrl, 'https://') !== 0) {
            throw new RuntimeException('Google Meet OAuth requires an HTTPS application URL.');
        }
        return $baseUrl . '/smart-meetings/google/callback';
    }

    private function isGoogleMeetUrl($url)
    {
        $parts = parse_url($url);
        return is_array($parts) && isset($parts['scheme'], $parts['host'], $parts['path'])
            && strtolower($parts['scheme']) === 'https'
            && strtolower($parts['host']) === 'meet.google.com'
            && !isset($parts['user']) && !isset($parts['pass']) && !isset($parts['port'])
            && preg_match('#^/[A-Za-z0-9]{3}-[A-Za-z0-9]{4}-[A-Za-z0-9]{3}$#', $parts['path']) === 1;
    }

    private function requestJson($url, $method, $body = null, $accessToken = null, $stage = null)
    {
        if ($stage === null) {
            $stage = strpos($url, 'oauth2.googleapis.com/token') !== false ? 'token' : (strpos($url, 'userinfo') !== false ? 'userinfo' : 'create_space');
        }
        $headers = array('Accept: application/json');
        if ($accessToken !== null) {
            if (preg_match('/[\r\n]/', $accessToken)) throw new RuntimeException('Invalid Google access token.');
            $headers[] = 'Authorization: Bearer ' . $accessToken;
        }
        if ($body !== null) {
            if ($stage === 'token') {
                $headers[] = 'Content-Type: application/x-www-form-urlencoded';
                $body = http_build_query($body, '', '&', PHP_QUERY_RFC3986);
            } else {
                $headers[] = 'Content-Type: application/json';
                $body = json_encode($body);
            }
        }

        $contentType = '';
        if (function_exists('curl_init')) {
            $curl = curl_init($url);
            curl_setopt_array($curl, array(
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_CUSTOMREQUEST => $method,
                CURLOPT_HTTPHEADER => $headers,
                CURLOPT_CONNECTTIMEOUT => 8,
                CURLOPT_TIMEOUT => 20,
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_SSL_VERIFYHOST => 2,
                CURLOPT_FOLLOWLOCATION => false,
            ));
            if ($body !== null) curl_setopt($curl, CURLOPT_POSTFIELDS, $body);
            $response = curl_exec($curl);
            $status = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
            $contentType = (string) curl_getinfo($curl, CURLINFO_CONTENT_TYPE);
            $curlError = $response === false ? curl_errno($curl) : 0;
            curl_close($curl);
            if ($response === false) error_log('[Google Meet] stage=' . $stage . '; transport=curl; curl_errno=' . $curlError);
        } else {
            $context = stream_context_create(array(
                'http' => array(
                    'method' => $method,
                    'header' => implode("\r\n", $headers) . ($body !== null ? "\r\nContent-Length: " . strlen($body) : ''),
                    'content' => $body === null ? '' : $body,
                    'timeout' => 20,
                    'ignore_errors' => true,
                    'follow_location' => 0,
                ),
                'ssl' => array('verify_peer' => true, 'verify_peer_name' => true),
            ));
            $response = @file_get_contents($url, false, $context);
            $status = 0;
            if (isset($http_response_header[0]) && preg_match('/\s([0-9]{3})\s/', $http_response_header[0], $match)) $status = (int) $match[1];
            $contentType = '';
            if (isset($http_response_header) && is_array($http_response_header)) {
                foreach ($http_response_header as $responseHeader) {
                    if (stripos($responseHeader, 'Content-Type:') === 0) {
                        $contentType = trim(substr($responseHeader, strlen('Content-Type:')));
                        break;
                    }
                }
            }
            if (!is_string($response) && $status === 0) error_log('[Google Meet] stage=' . $stage . '; transport=stream; http_status=0');
        }

        $data = is_string($response) ? json_decode($response, true) : null;
        if ($status < 200 || $status >= 300 || !is_array($data) || !empty($data['error'])) {
            $apiError = isset($data['error']) ? $data['error'] : null;
            $apiStatus = is_array($apiError) && isset($apiError['status']) && is_string($apiError['status']) ? $apiError['status'] : 'unavailable';
            $apiCode = is_array($apiError) && isset($apiError['code']) && is_numeric($apiError['code']) ? (string) (int) $apiError['code'] : 'unavailable';
            $apiReason = 'unavailable';
            if (is_array($apiError) && isset($apiError['details']) && is_array($apiError['details'])) {
                foreach ($apiError['details'] as $detail) {
                    if (is_array($detail) && isset($detail['reason']) && is_string($detail['reason']) && preg_match('/^[A-Za-z0-9_.-]{1,80}$/', $detail['reason'])) {
                        $apiReason = $detail['reason'];
                        break;
                    }
                }
            }
            if (!preg_match('/^[A-Za-z0-9_.-]{1,80}$/', $apiStatus)) $apiStatus = 'unavailable';
            $apiMessage = is_array($apiError) && isset($apiError['message']) && is_string($apiError['message']) ? $apiError['message'] : '';
            $apiMessage = preg_replace('/[\x00-\x1F\x7F]+/', ' ', $apiMessage);
            $apiMessage = trim(substr($apiMessage, 0, 240));
            $contentType = preg_replace('/[^A-Za-z0-9.+\/-].*$/', '', trim((string) $contentType));
            if ($contentType === '') $contentType = 'unavailable';
            error_log('[Google Meet] stage=' . $stage . '; http_status=' . $status . '; content_type=' . $contentType . '; api_code=' . $apiCode . '; api_status=' . $apiStatus . '; api_reason=' . $apiReason . ($apiMessage !== '' ? '; api_message=' . $apiMessage : ''));
            throw new RuntimeException('Google Meet request failed during ' . $stage . ' (HTTP ' . $status . ').');
        }
        return $data;
    }
}
