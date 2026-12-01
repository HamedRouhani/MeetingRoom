<?php
namespace App\Services;

use App\Core\Env;
use RuntimeException;

if (!defined('APP_ENTRY')) { http_response_code(404); exit; }

class GoogleOAuthService
{
    public function authorizationUrl($state)
    {
        $this->credentials();
        $params = array(
            'client_id' => trim((string) Env::get('GOOGLE_CLIENT_ID', '')),
            'redirect_uri' => $this->callbackUrl(),
            'response_type' => 'code',
            'scope' => 'openid email profile',
            'state' => $state,
            'prompt' => 'select_account',
        );
        return 'https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query($params, '', '&', PHP_QUERY_RFC3986);
    }

    public function verifiedIdentity($code)
    {
        $credentials = $this->credentials();
        $token = $this->requestJson('https://oauth2.googleapis.com/token', array(
            'code' => $code,
            'client_id' => $credentials['id'],
            'client_secret' => $credentials['secret'],
            'redirect_uri' => $this->callbackUrl(),
            'grant_type' => 'authorization_code',
        ));
        if (empty($token['access_token']) || !is_string($token['access_token'])) {
            throw new RuntimeException('Google did not return an access token.');
        }

        $identity = $this->requestJson('https://openidconnect.googleapis.com/v1/userinfo', null, $token['access_token']);
        $isVerified = isset($identity['email_verified']) && ($identity['email_verified'] === true || $identity['email_verified'] === 'true');
        if (empty($identity['sub']) || empty($identity['email']) || !$isVerified || !filter_var($identity['email'], FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('Google account email is not verified.');
        }
        return array('subject' => (string) $identity['sub'], 'email' => strtolower((string) $identity['email']));
    }

    private function credentials()
    {
        $clientId = trim((string) Env::get('GOOGLE_CLIENT_ID', ''));
        $clientSecret = trim((string) Env::get('GOOGLE_CLIENT_SECRET', ''));
        if ($clientId === '' || $clientSecret === '') {
            throw new RuntimeException('Google OAuth is not configured.');
        }
        return array('id' => $clientId, 'secret' => $clientSecret);
    }

    private function callbackUrl()
    {
        $baseUrl = rtrim((string) Env::get('APP_URL', ''), '/');
        if (strpos($baseUrl, 'https://') !== 0) {
            throw new RuntimeException('Google OAuth requires an HTTPS application URL.');
        }
        return $baseUrl . '/auth/google/callback';
    }

    private function requestJson($url, $form = null, $accessToken = null)
    {
        $headers = array('Accept: application/json');
        $method = 'GET';
        $body = '';
        if ($accessToken !== null) {
            if (preg_match('/[\r\n]/', $accessToken)) throw new RuntimeException('Google returned an invalid access token.');
            $headers[] = 'Authorization: Bearer ' . $accessToken;
        } else {
            $method = 'POST';
            $headers[] = 'Content-Type: application/x-www-form-urlencoded';
            $body = http_build_query($form, '', '&', PHP_QUERY_RFC3986);
        }

        if (function_exists('curl_init')) {
            $curl = curl_init($url);
            curl_setopt_array($curl, array(
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_CUSTOMREQUEST => $method,
                CURLOPT_HTTPHEADER => $headers,
                CURLOPT_CONNECTTIMEOUT => 8,
                CURLOPT_TIMEOUT => 15,
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_SSL_VERIFYHOST => 2,
                CURLOPT_FOLLOWLOCATION => false,
            ));
            if ($method === 'POST') curl_setopt($curl, CURLOPT_POSTFIELDS, $body);
            $response = curl_exec($curl);
            $status = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
            curl_close($curl);
        } else {
            $context = stream_context_create(array(
                'http' => array(
                    'method' => $method,
                    'header' => implode("\r\n", $headers) . ($method === 'POST' ? "\r\nContent-Length: " . strlen($body) : ''),
                    'content' => $body,
                    'timeout' => 15,
                    'ignore_errors' => true,
                    'follow_location' => 0,
                ),
                'ssl' => array('verify_peer' => true, 'verify_peer_name' => true),
            ));
            $response = @file_get_contents($url, false, $context);
            $status = 0;
            if (isset($http_response_header[0]) && preg_match('/\s([0-9]{3})\s/', $http_response_header[0], $match)) {
                $status = (int) $match[1];
            }
        }

        $data = is_string($response) ? json_decode($response, true) : null;
        if ($status < 200 || $status >= 300 || !is_array($data) || !empty($data['error'])) {
            throw new RuntimeException('Google OAuth request failed.');
        }
        return $data;
    }
}
