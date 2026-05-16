<?php

class KlaviyoAPIClient
{
    private $apiKey;
    private $logger;
    private $debugMode;
    private $baseUrl = 'https://a.klaviyo.com/api';
    private $apiVersion = '2024-02-15';

    public function __construct($apiKey, $logger, $debugMode = false)
    {
        $this->apiKey = $apiKey;
        $this->logger = $logger;
        $this->debugMode = $debugMode;
    }

    public function getLists()
    {
        $this->logger->debug("Fetching Klaviyo lists");

        try {
            $response = $this->callAPI('/lists');
            $lists = $this->parseResponse($response);
            $this->logger->info("Retrieved " . count($lists) . " Klaviyo lists");
            return $lists;
        } catch (Exception $e) {
            $this->logger->error("Failed to fetch Klaviyo lists: " . $e->getMessage());
            throw $e;
        }
    }

    public function getListMetrics($listId)
    {
        $this->logger->debug("Fetching metrics for Klaviyo list: {$listId}");

        try {
            $response = $this->callAPI("/lists/{$listId}");
            $listData = $this->parseResponse($response);
            return $listData;
        } catch (Exception $e) {
            $this->logger->error("Failed to fetch list metrics: " . $e->getMessage());
            throw $e;
        }
    }

    public function getMetrics()
    {
        $this->logger->debug("Fetching Klaviyo metrics");

        try {
            $response = $this->callAPI('/metrics');
            $metrics = $this->parseResponse($response);
            $this->logger->info("Retrieved " . count($metrics) . " Klaviyo metrics");
            return $metrics;
        } catch (Exception $e) {
            $this->logger->error("Failed to fetch Klaviyo metrics: " . $e->getMessage());
            throw $e;
        }
    }

    public function getFlows()
    {
        $this->logger->debug("Fetching Klaviyo flows");

        try {
            $response = $this->callAPI('/flows');
            $flows = $this->parseResponse($response);
            $this->logger->info("Retrieved " . count($flows) . " Klaviyo flows");
            return $flows;
        } catch (Exception $e) {
            $this->logger->error("Failed to fetch Klaviyo flows: " . $e->getMessage());
            throw $e;
        }
    }

    public function getFlowStatus($flowId)
    {
        $this->logger->debug("Fetching status for Klaviyo flow: {$flowId}");

        try {
            $response = $this->callAPI("/flows/{$flowId}");
            $flowData = $this->parseResponse($response);
            return $flowData;
        } catch (Exception $e) {
            $this->logger->error("Failed to fetch flow status: " . $e->getMessage());
            throw $e;
        }
    }

    public function getMetricAggregates($metricId, $startDate = null, $endDate = null)
    {
        $this->logger->debug("Fetching aggregates for metric: {$metricId}");

        if ($startDate === null) {
            $startDate = date('Y-m-d', strtotime('-1 day'));
        }

        if ($endDate === null) {
            $endDate = date('Y-m-d');
        }

        $params = [
            'start_date' => $startDate,
            'end_date' => $endDate,
            'measurement' => 'count',
            'interval' => 'day',
        ];

        try {
            $response = $this->callAPI("/metric-aggregates", $params, 'GET');
            $data = $this->parseResponse($response);
            return $data;
        } catch (Exception $e) {
            $this->logger->error("Failed to fetch metric aggregates: " . $e->getMessage());
            throw $e;
        }
    }

    private function callAPI($endpoint, $params = [], $method = 'GET')
    {
        $url = $this->baseUrl . $endpoint;

        if ($method === 'GET' && !empty($params)) {
            $url .= '?' . http_build_query($params);
        }

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);

        $headers = [
            'Authorization: Klaviyo-API-Key ' . $this->apiKey,
            'Revision: ' . $this->apiVersion,
            'Content-Type: application/json',
        ];
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);

        if ($method === 'POST') {
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($params));
        }

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);

        if ($curlError) {
            throw new Exception("cURL error: {$curlError}");
        }

        if ($httpCode >= 400) {
            throw new Exception("Klaviyo API request failed with HTTP {$httpCode}: {$response}");
        }

        if ($this->debugMode) {
            $this->logger->debug("Klaviyo API Response ({$endpoint}): " . substr($response, 0, 500));
        }

        return $response;
    }

    private function parseResponse($response)
    {
        $data = json_decode($response, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new Exception("Failed to parse Klaviyo API response: " . json_last_error_msg());
        }

        if (isset($data['data']) && is_array($data['data'])) {
            return $data['data'];
        }

        if (is_array($data)) {
            return $data;
        }

        return [];
    }
}
