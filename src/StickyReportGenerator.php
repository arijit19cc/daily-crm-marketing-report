<?php

class StickyReportGenerator
{
    private $apiClient;
    private $klaviyoClient;
    private $formatter;
    private $logger;
    private $campaignFile;
    private $campaignIds = [];

    public function __construct($apiClient, $formatter, $logger, $campaignFile, $klaviyoClient = null)
    {
        $this->apiClient = $apiClient;
        $this->klaviyoClient = $klaviyoClient;
        $this->formatter = $formatter;
        $this->logger = $logger;
        $this->campaignFile = $campaignFile;

        $this->loadCampaignIds();
    }

    public function generateDailyReport($date = null)
    {
        if ($date === null) {
            $date = date('Y-m-d');
        }

        $this->logger->info("Generating daily report for date: {$date}");

        if (empty($this->campaignIds)) {
            $this->logger->warning("No campaign IDs loaded from {$this->campaignFile}");
            throw new Exception("No campaign IDs found in {$this->campaignFile}");
        }

        $allMetrics = [];
        $totalMetrics = [
            'prospects_created' => 0,
            'customers_created' => 0,
            'orders_created' => 0,
            'declines_created' => 0,
            'subscriptions_created' => 0,
            'cancels_created' => 0,
            'refunds_created' => 0,
        ];

        foreach ($this->campaignIds as $campaignId) {
            $this->logger->info("Processing campaign: {$campaignId}");

            try {
                $metrics = $this->getDailyMetrics($campaignId, $date);
                $allMetrics[] = $metrics;

                foreach ($totalMetrics as $key => &$value) {
                    $value += $metrics[$key];
                }
            } catch (Exception $e) {
                $this->logger->error("Failed to process campaign {$campaignId}: " . $e->getMessage());
                $allMetrics[] = [
                    'campaign_id' => $campaignId,
                    'campaign_name' => $campaignId,
                    'prospects_created' => 0,
                    'customers_created' => 0,
                    'orders_created' => 0,
                    'declines_created' => 0,
                    'subscriptions_created' => 0,
                    'cancels_created' => 0,
                    'refunds_created' => 0,
                    'report_date' => $date,
                    'generated_at' => date('Y-m-d H:i:s'),
                    'error' => true,
                ];
            }
        }

        $klaviyoData = [];
        if ($this->klaviyoClient !== null) {
            $this->logger->info("Fetching Klaviyo data");
            $klaviyoData = $this->getKlaviyoData($date);
        }

        $htmlReport = $this->formatter->formatHTMLReport($allMetrics, $totalMetrics, $date, $klaviyoData);

        return [
            'html' => $htmlReport,
            'metrics' => $allMetrics,
            'totals' => $totalMetrics,
            'klaviyo_data' => $klaviyoData,
            'date' => $date,
            'generated_at' => date('Y-m-d H:i:s'),
        ];
    }

    private function getDailyMetrics($campaignId, $date)
    {
        $startDate = $date;
        $endDate = $date;

        try {
            $campaignInfo = $this->apiClient->getCampaignView($campaignId);
            $campaignName = isset($campaignInfo['name']) ? $campaignInfo['name'] : $campaignId;
        } catch (Exception $e) {
            $this->logger->warning("Could not fetch campaign name for {$campaignId}, using ID as name");
            $campaignName = $campaignId;
        }

        $prospectsCount = count($this->apiClient->getProspectsForCampaign($campaignId, $startDate, $endDate));
        $customersCount = count($this->apiClient->getCustomersForCampaign($campaignId, $startDate, $endDate));
        $ordersCount = count($this->apiClient->getOrdersForCampaign($campaignId, $startDate, $endDate));
        $declinesCount = count($this->apiClient->getOrdersByStatus($campaignId, 'declined', $startDate, $endDate));
        $refundsCount = count($this->apiClient->getOrdersByStatus($campaignId, 'refunded', $startDate, $endDate));
        $subscriptionsCount = count($this->apiClient->getSubscriptionsForCampaign($campaignId, $startDate, $endDate));
        $cancelsCount = count($this->apiClient->getSubscriptionsByStatus($campaignId, 'cancelled', $startDate, $endDate));

        return [
            'campaign_id' => $campaignId,
            'campaign_name' => $campaignName,
            'prospects_created' => $prospectsCount,
            'customers_created' => $customersCount,
            'orders_created' => $ordersCount,
            'declines_created' => $declinesCount,
            'subscriptions_created' => $subscriptionsCount,
            'cancels_created' => $cancelsCount,
            'refunds_created' => $refundsCount,
            'report_date' => $date,
            'generated_at' => date('Y-m-d H:i:s'),
        ];
    }

    private function getKlaviyoData($date)
    {
        $data = [
            'lists' => [],
            'metrics' => [],
            'flows' => [],
            'error' => null,
        ];

        try {
            $this->logger->info("Fetching Klaviyo lists");
            $lists = $this->klaviyoClient->getLists();
            $data['lists'] = array_slice($lists, 0, 10);

            $this->logger->info("Fetching Klaviyo metrics");
            $metrics = $this->klaviyoClient->getMetrics();
            $data['metrics'] = array_slice($metrics, 0, 10);

            $this->logger->info("Fetching Klaviyo flows");
            $flows = $this->klaviyoClient->getFlows();
            $data['flows'] = array_slice($flows, 0, 10);
        } catch (Exception $e) {
            $this->logger->error("Failed to fetch Klaviyo data: " . $e->getMessage());
            $data['error'] = $e->getMessage();
        }

        return $data;
    }

    private function loadCampaignIds()
    {
        if (!file_exists($this->campaignFile)) {
            throw new Exception("Campaign file not found: {$this->campaignFile}");
        }

        $content = file_get_contents($this->campaignFile);
        $lines = explode("\n", $content);

        foreach ($lines as $line) {
            $line = trim($line);
            if (!empty($line)) {
                $this->campaignIds[] = $line;
            }
        }

        $this->logger->info("Loaded " . count($this->campaignIds) . " campaign IDs from {$this->campaignFile}");
    }
}
