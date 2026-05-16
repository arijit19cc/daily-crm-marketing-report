<?php

class StickyAPIClient
{
    private $appKey;
    private $apiUser;
    private $apiPass;
    private $domain;
    private $apiExt;
    private $debugMode;
    private $logger;

    public function __construct($appKey, $domain, $apiExt, $apiUser, $apiPass, $logger, $debugMode = false)
    {
        $this->appKey = $appKey;
        $this->domain = $domain;
        $this->apiExt = $apiExt;
        $this->apiUser = $apiUser;
        $this->apiPass = $apiPass;
        $this->logger = $logger;
        $this->debugMode = $debugMode;
    }

    public function getCampaignView($campaignId)
    {
        $this->logger->debug("Fetching campaign view for campaign ID: {$campaignId}");

        $params = [
            'campaign_id' => $campaignId,
        ];

        try {
            $response = $this->callAPI('campaign_view', $params);
            return $response;
        } catch (Exception $e) {
            $this->logger->error("Failed to fetch campaign view: " . $e->getMessage());
            throw $e;
        }
    }

    public function getProspectsForCampaign($campaignId, $startDate = null, $endDate = null)
    {
        $this->logger->debug("Fetching prospects for campaign ID: {$campaignId}");

        $params = [
            'campaign_id' => $campaignId,
            'status' => 'all',
        ];

        try {
            $response = $this->callAPI('prospect_search', $params);
            $prospects = $this->parseResponse($response);
            return $this->filterByDate($prospects, $startDate, $endDate, 'created');
        } catch (Exception $e) {
            $this->logger->error("Failed to fetch prospects: " . $e->getMessage());
            throw $e;
        }
    }

    public function getCustomersForCampaign($campaignId, $startDate = null, $endDate = null)
    {
        $this->logger->debug("Fetching customers for campaign ID: {$campaignId}");

        $params = [
            'campaign_id' => $campaignId,
        ];

        try {
            $response = $this->callAPI('customer_search', $params);
            $customers = $this->parseResponse($response);
            return $this->filterByDate($customers, $startDate, $endDate, 'created');
        } catch (Exception $e) {
            $this->logger->error("Failed to fetch customers: " . $e->getMessage());
            throw $e;
        }
    }

    public function getOrdersForCampaign($campaignId, $startDate = null, $endDate = null)
    {
        $this->logger->debug("Fetching orders for campaign ID: {$campaignId}");

        $params = [
            'campaign_id' => $campaignId,
            'status' => 'all',
        ];

        try {
            $response = $this->callAPI('order_search', $params);
            $orders = $this->parseResponse($response);
            return $this->filterByDate($orders, $startDate, $endDate, 'created');
        } catch (Exception $e) {
            $this->logger->error("Failed to fetch orders: " . $e->getMessage());
            throw $e;
        }
    }

    public function getOrdersByStatus($campaignId, $status, $startDate = null, $endDate = null)
    {
        $this->logger->debug("Fetching orders with status '{$status}' for campaign ID: {$campaignId}");

        $params = [
            'campaign_id' => $campaignId,
            'status' => $status,
        ];

        try {
            $response = $this->callAPI('order_search', $params);
            $orders = $this->parseResponse($response);
            return $this->filterByDate($orders, $startDate, $endDate, 'created');
        } catch (Exception $e) {
            $this->logger->error("Failed to fetch orders by status: " . $e->getMessage());
            throw $e;
        }
    }

    public function getSubscriptionsForCampaign($campaignId, $startDate = null, $endDate = null)
    {
        $this->logger->debug("Fetching subscriptions for campaign ID: {$campaignId}");

        $params = [
            'campaign_id' => $campaignId,
            'status' => 'all',
        ];

        try {
            $response = $this->callAPI('subscription_search', $params);
            $subscriptions = $this->parseResponse($response);
            return $this->filterByDate($subscriptions, $startDate, $endDate, 'created');
        } catch (Exception $e) {
            $this->logger->error("Failed to fetch subscriptions: " . $e->getMessage());
            throw $e;
        }
    }

    public function getSubscriptionsByStatus($campaignId, $status, $startDate = null, $endDate = null)
    {
        $this->logger->debug("Fetching subscriptions with status '{$status}' for campaign ID: {$campaignId}");

        $params = [
            'campaign_id' => $campaignId,
            'status' => $status,
        ];

        try {
            $response = $this->callAPI('subscription_search', $params);
            $subscriptions = $this->parseResponse($response);
            return $this->filterByDate($subscriptions, $startDate, $endDate, 'created');
        } catch (Exception $e) {
            $this->logger->error("Failed to fetch subscriptions by status: " . $e->getMessage());
            throw $e;
        }
    }

    private function callAPI($endpoint, $params = [], $method = 'GET')
    {
        $url = 'https://' . $this->domain . $this->apiExt . $endpoint;

        if ($method === 'GET' && !empty($params)) {
            $url .= '?' . http_build_query($params);
        }

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_USERPWD, $this->apiUser . ':' . $this->apiPass);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);

        if ($method === 'POST') {
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($params));
        }

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);

        if ($curlError) {
            throw new Exception("cURL error: {$curlError}");
        }

        if ($httpCode >= 400) {
            throw new Exception("API request failed with HTTP {$httpCode}: {$response}");
        }

        if ($this->debugMode) {
            $this->logger->debug("API Response ({$endpoint}): " . substr($response, 0, 500));
        }

        return $response;
    }

    private function parseResponse($response)
    {
        $data = json_decode($response, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new Exception("Failed to parse API response: " . json_last_error_msg());
        }

        if (isset($data['result']) && is_array($data['result'])) {
            return $data['result'];
        }

        if (is_array($data)) {
            return $data;
        }

        return [];
    }

    private function filterByDate($items, $startDate = null, $endDate = null, $dateField = 'created')
    {
        if (!is_array($items)) {
            return [];
        }

        if ($startDate === null && $endDate === null) {
            return $items;
        }

        if ($startDate === null) {
            $startDate = date('Y-m-d', strtotime('-1 year'));
        }

        if ($endDate === null) {
            $endDate = date('Y-m-d');
        }

        $startTs = strtotime($startDate . ' 00:00:00');
        $endTs = strtotime($endDate . ' 23:59:59');

        $filtered = [];
        foreach ($items as $item) {
            if (!isset($item[$dateField])) {
                continue;
            }

            $itemTs = strtotime($item[$dateField]);
            if ($itemTs >= $startTs && $itemTs <= $endTs) {
                $filtered[] = $item;
            }
        }

        return $filtered;
    }
}
