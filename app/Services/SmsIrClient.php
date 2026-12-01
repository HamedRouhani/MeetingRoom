<?php
namespace App\Services;

use App\Core\Env;
use DomainException;
use RuntimeException;

if (!defined('APP_ENTRY')) {
    http_response_code(404);
    exit;
}

class SmsIrClient
{
    private $apiKey;
    private $endpoint;
    private $templateId;
    private $parameterName;

    public function __construct()
    {
        if (strtolower((string) Env::get('SMSIR_MODE', 'sandbox')) !== 'sandbox') {
            throw new DomainException('در این نسخه فقط محیط Sandbox فعال است.');
        }

        $apiKey = trim((string) Env::get('SMSIR_SANDBOX_API_KEY', ''));
        $templateId = trim((string) Env::get('SMSIR_VERIFY_TEMPLATE_ID', ''));
        $parameterName = trim((string) Env::get('SMSIR_VERIFY_PARAMETER', 'CODE'));
        $baseUrl = rtrim((string) Env::get('SMSIR_API_URL', 'https://api.sms.ir'), '/');

        if ($apiKey === '') {
            throw new DomainException('کلید Sandbox در تنظیمات سرور وارد نشده است.');
        }
        if ($templateId === '' || !ctype_digit($templateId) || (int) $templateId < 1) {
            throw new DomainException('شناسه قالب تایید در تنظیمات سرور معتبر نیست.');
        }
        if ($parameterName === '' || !preg_match('/^[A-Za-z0-9_]{1,40}$/', $parameterName)) {
            throw new DomainException('نام پارامتر قالب تایید در تنظیمات سرور معتبر نیست.');
        }
        if ($baseUrl !== 'https://api.sms.ir') {
            throw new DomainException('نشانی API محیط Sandbox معتبر نیست.');
        }

        $this->apiKey = $apiKey;
        $this->endpoint = $baseUrl . '/v1/send/verify';
        $this->templateId = (int) $templateId;
        $this->parameterName = $parameterName;
    }

    public function sendVerificationCode($mobile, $code)
    {
        $payload = json_encode(array(
            'mobile' => $mobile,
            'templateId' => $this->templateId,
            'parameters' => array(array('name' => $this->parameterName, 'value' => $code)),
        ), JSON_UNESCAPED_UNICODE);

        if ($payload === false) {
            throw new RuntimeException('Could not encode the SMS request.');
        }

        list($status, $body) = $this->post($payload);
        $response = json_decode($body, true);
        if ($status < 200 || $status >= 300) {
            $apiStatus = $this->responseStatus($response);
            $errorFields = $this->responseErrorFields($response);
            $this->logFailure('http_status=' . $status . '; api_status=' . $apiStatus . '; error_fields=' . $errorFields);
            throw new RuntimeException('SMS.ir returned an unsuccessful HTTP status.');
        }

        if (!is_array($response) || !isset($response['status']) || (int) $response['status'] !== 1) {
            $apiStatus = $this->responseStatus($response);
            $this->logFailure('response_rejected; http_status=' . $status . '; api_status=' . $apiStatus);
            throw new RuntimeException('SMS.ir did not accept the verification request.');
        }

        return true;
    }

    private function post($payload)
    {
        $headers = array(
            'Content-Type: application/json',
            'Accept: application/json',
            'x-api-key: ' . $this->apiKey,
        );

        if (function_exists('curl_init')) {
            $curl = curl_init($this->endpoint);
            if ($curl === false) {
                $this->logFailure('curl_initialization_failed');
                throw new RuntimeException('Could not initialize the SMS request.');
            }
            curl_setopt_array($curl, array(
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => $payload,
                CURLOPT_HTTPHEADER => $headers,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_CONNECTTIMEOUT => 5,
                CURLOPT_TIMEOUT => 15,
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_SSL_VERIFYHOST => 2,
            ));
            $body = curl_exec($curl);
            $status = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
            $curlError = curl_errno($curl);
            $failed = $body === false;
            curl_close($curl);
            if ($failed) {
                $this->logFailure('curl_transport_failed; errno=' . (int) $curlError);
                throw new RuntimeException('Could not connect to SMS.ir.');
            }
            return array($status, $body);
        }

        if (!ini_get('allow_url_fopen')) {
            $this->logFailure('https_transport_unavailable');
            throw new RuntimeException('The host needs PHP cURL or allow_url_fopen for HTTPS requests.');
        }

        $context = stream_context_create(array(
            'http' => array(
                'method' => 'POST',
                'header' => implode("\r\n", $headers),
                'content' => $payload,
                'timeout' => 15,
                'ignore_errors' => true,
            ),
            'ssl' => array('verify_peer' => true, 'verify_peer_name' => true),
        ));

        $body = @file_get_contents($this->endpoint, false, $context);
        if ($body === false) {
            $this->logFailure('stream_transport_failed');
            throw new RuntimeException('Could not connect to SMS.ir.');
        }

        $status = 0;
        if (isset($http_response_header[0]) && preg_match('/\s([0-9]{3})\s/', $http_response_header[0], $match)) {
            $status = (int) $match[1];
        }
        return array($status, $body);
    }

    private function logFailure($diagnostic)
    {
        error_log('[SMS.ir OTP] ' . $diagnostic);
    }

    private function responseStatus($response)
    {
        if (!is_array($response) || !isset($response['status']) || !is_scalar($response['status'])) {
            return 'unavailable';
        }

        return preg_replace('/[^0-9-]/', '', (string) $response['status']);
    }

    private function responseErrorFields($response)
    {
        if (!is_array($response) || !isset($response['errors']) || !is_array($response['errors'])) {
            return 'unavailable';
        }

        $fields = array();
        foreach (array_keys($response['errors']) as $field) {
            if (is_string($field) && preg_match('/^[A-Za-z0-9_.-]{1,40}$/', $field)) {
                $fields[] = $field;
            }
        }

        return $fields ? implode(',', array_slice($fields, 0, 10)) : 'unavailable';
    }
}
