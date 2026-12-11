<?php

declare(strict_types=1);

namespace professionalweb\IntegrationHub\SendData\Services;

use Exception;
use professionalweb\IntegrationHub\SendData\Interfaces\SendDataService;
use function is_array;

/**
 * Service to send data to url
 * @package professionalweb\IntegrationHub\SendData\Services
 */
class SendData implements SendDataService
{

    /**
     * Send data
     *
     * @return mixed
     * @throws Exception
     */
    public function sendData(string $method, string $url, array $data = [], bool $isJson = false, array $headers = [])
    {
        return $this->sendRequest($url, $method, $data, $isJson, $headers);
    }

    /**
     * Send request
     *
     * @return string|array
     * @throws Exception
     */
    protected function sendRequest(string $url, string $method = 'GET', array $params = [], bool $isJson = false, array $headers = [])
    {
        $method = mb_strtolower($method);
        if ($method === 'get') {
            $url .= strpos($url, '?') ? '&' : '?';
            $url .= http_build_query($params);
        }

        $curl = curl_init($url);
        curl_setopt($curl, CURLOPT_USERAGENT, 'ProfessionalWeb.IntegratioHub/PHP');
        if ($method === 'post') {
            curl_setopt($curl, CURLOPT_POST, 1);
            curl_setopt($curl, CURLOPT_POSTFIELDS, $isJson ? json_encode($params) : http_build_query($params));
        } elseif ($method !== 'get') {
            curl_setopt($curl, CURLOPT_CUSTOMREQUEST, strtoupper($method));
            curl_setopt($curl, CURLOPT_POSTFIELDS, json_encode($params));
        }
        $headersToSend = [];
        if ($isJson) {
            $headersToSend = ['Content-Type:application/json'];
        }
        foreach ($headers as $key => $val) {
            $headersToSend[] = $key . ':' . (is_array($val) ? reset($val) : $val);
        }
        curl_setopt($curl, CURLOPT_HTTPHEADER, $headersToSend);
        curl_setopt($curl, CURLOPT_RETURNTRANSFER, 1);

        curl_setopt($curl, CURLOPT_CONNECTTIMEOUT, 5);
        curl_setopt($curl, CURLOPT_TIMEOUT, 15);
        $body = curl_exec($curl);
        if ($body === false) {
            throw new Exception('HTTP transport failed (cURL ' . curl_errno($curl) . ').');
        }
        $code = curl_getinfo($curl, CURLINFO_HTTP_CODE);
        if ($code < 200 || $code >= 300) {
            throw new Exception('HTTP request returned status ' . $code . '.', $code);
        }
        if (($contentType = curl_getinfo($curl, CURLINFO_CONTENT_TYPE)) !== null && strpos($contentType, 'json') !== false) {
            return json_decode($body, true);
        }

        return $body;
    }
}