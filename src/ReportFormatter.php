<?php

class ReportFormatter
{
    private $cssTemplate;
    private $htmlTemplate;

    public function __construct()
    {
        $this->cssTemplate = $this->getDefaultCSS();
        $this->htmlTemplate = $this->getDefaultTemplate();
    }

    public function formatHTMLReport($metrics, $totalMetrics, $date, $klaviyoData = [])
    {
        $summaryRows = $this->generateSummaryRows($totalMetrics);
        $campaignRows = $this->generateCampaignRows($metrics);
        $klaviyoSection = $this->generateKlaviyoSection($klaviyoData);

        $html = str_replace('{INLINE_CSS}', $this->cssTemplate, $this->htmlTemplate);
        $html = str_replace('{DATE}', date('F j, Y', strtotime($date)), $html);
        $html = str_replace('{TIMESTAMP}', date('Y-m-d H:i:s'), $html);
        $html = str_replace('{SUMMARY_ROWS}', $summaryRows, $html);
        $html = str_replace('{CAMPAIGN_ROWS}', $campaignRows, $html);
        $html = str_replace('{KLAVIYO_SECTION}', $klaviyoSection, $html);

        return $html;
    }

    public function getSubjectLine($date)
    {
        $formattedDate = date('F j, Y', strtotime($date));
        return "Daily Report: Sticky CRM & Klaviyo - {$formattedDate}";
    }

    private function generateSummaryRows($totals)
    {
        $rows = '';
        $labels = [
            'prospects_created' => 'Prospects Created',
            'customers_created' => 'Customers Created',
            'orders_created' => 'Orders Created',
            'declines_created' => 'Declines',
            'subscriptions_created' => 'Subscriptions Created',
            'cancels_created' => 'Subscriptions Cancelled',
            'refunds_created' => 'Refunds',
        ];

        foreach ($labels as $key => $label) {
            $value = isset($totals[$key]) ? $totals[$key] : 0;
            $rows .= "<tr>\n";
            $rows .= "  <td>{$label}</td>\n";
            $rows .= "  <td class='number'>{$value}</td>\n";
            $rows .= "</tr>\n";
        }

        return $rows;
    }

    private function generateCampaignRows($campaigns)
    {
        $rows = '';

        foreach ($campaigns as $campaign) {
            $campaignId = htmlspecialchars($campaign['campaign_id']);
            $campaignName = htmlspecialchars($campaign['campaign_name']);
            $prospects = $campaign['prospects_created'];
            $customers = $campaign['customers_created'];
            $orders = $campaign['orders_created'];
            $declines = $campaign['declines_created'];
            $subscriptions = $campaign['subscriptions_created'];
            $cancels = $campaign['cancels_created'];
            $refunds = $campaign['refunds_created'];

            $errorClass = isset($campaign['error']) && $campaign['error'] ? ' class="error"' : '';

            $rows .= "<tr{$errorClass}>\n";
            $rows .= "  <td>{$campaignId}</td>\n";
            $rows .= "  <td>{$campaignName}</td>\n";
            $rows .= "  <td class='number'>{$prospects}</td>\n";
            $rows .= "  <td class='number'>{$customers}</td>\n";
            $rows .= "  <td class='number'>{$orders}</td>\n";
            $rows .= "  <td class='number'>{$declines}</td>\n";
            $rows .= "  <td class='number'>{$subscriptions}</td>\n";
            $rows .= "  <td class='number'>{$cancels}</td>\n";
            $rows .= "  <td class='number'>{$refunds}</td>\n";
            $rows .= "</tr>\n";
        }

        return $rows;
    }

    private function generateKlaviyoSection($klaviyoData)
    {
        if (empty($klaviyoData) || (isset($klaviyoData['error']) && $klaviyoData['error'])) {
            return '<div class="klaviyo-section"><p style="color: #c62828;">Klaviyo data unavailable</p></div>';
        }

        $html = '<div class="klaviyo-section">';

        $html .= '<h2>Klaviyo Lists</h2>';
        if (!empty($klaviyoData['lists'])) {
            $html .= '<table class="klaviyo-table">';
            $html .= '<thead><tr><th>List Name</th><th>List ID</th><th>Profile Count</th></tr></thead>';
            $html .= '<tbody>';
            foreach ($klaviyoData['lists'] as $list) {
                $name = htmlspecialchars($list['attributes']['name'] ?? 'N/A');
                $id = htmlspecialchars($list['id'] ?? 'N/A');
                $count = htmlspecialchars($list['attributes']['profile_count'] ?? '0');
                $html .= "<tr><td>{$name}</td><td>{$id}</td><td class='number'>{$count}</td></tr>";
            }
            $html .= '</tbody></table>';
        } else {
            $html .= '<p>No lists found</p>';
        }

        $html .= '<h2>Klaviyo Metrics</h2>';
        if (!empty($klaviyoData['metrics'])) {
            $html .= '<table class="klaviyo-table">';
            $html .= '<thead><tr><th>Metric Name</th><th>Metric ID</th><th>Description</th></tr></thead>';
            $html .= '<tbody>';
            foreach ($klaviyoData['metrics'] as $metric) {
                $name = htmlspecialchars($metric['attributes']['name'] ?? 'N/A');
                $id = htmlspecialchars($metric['id'] ?? 'N/A');
                $desc = htmlspecialchars(substr($metric['attributes']['description'] ?? 'N/A', 0, 50));
                $html .= "<tr><td>{$name}</td><td>{$id}</td><td>{$desc}</td></tr>";
            }
            $html .= '</tbody></table>';
        } else {
            $html .= '<p>No metrics found</p>';
        }

        $html .= '<h2>Klaviyo Flows</h2>';
        if (!empty($klaviyoData['flows'])) {
            $html .= '<table class="klaviyo-table">';
            $html .= '<thead><tr><th>Flow Name</th><th>Flow ID</th><th>Status</th></tr></thead>';
            $html .= '<tbody>';
            foreach ($klaviyoData['flows'] as $flow) {
                $name = htmlspecialchars($flow['attributes']['name'] ?? 'N/A');
                $id = htmlspecialchars($flow['id'] ?? 'N/A');
                $status = htmlspecialchars($flow['attributes']['status'] ?? 'N/A');
                $statusClass = strtolower($status) === 'active' ? 'status-active' : 'status-inactive';
                $html .= "<tr><td>{$name}</td><td>{$id}</td><td class='{$statusClass}'>{$status}</td></tr>";
            }
            $html .= '</tbody></table>';
        } else {
            $html .= '<p>No flows found</p>';
        }

        $html .= '</div>';
        return $html;
    }

    private function getDefaultCSS()
    {
        return <<<CSS
body {
    font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
    line-height: 1.6;
    color: #333;
    max-width: 1000px;
    margin: 0 auto;
    padding: 20px;
    background-color: #f5f5f5;
}

.container {
    background-color: white;
    padding: 30px;
    border-radius: 8px;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
}

h1 {
    color: #2c3e50;
    margin-bottom: 10px;
    font-size: 28px;
    border-bottom: 3px solid #3498db;
    padding-bottom: 10px;
}

h2 {
    color: #34495e;
    margin-top: 30px;
    margin-bottom: 15px;
    font-size: 20px;
}

p {
    color: #7f8c8d;
    margin: 5px 0;
    font-size: 14px;
}

table {
    width: 100%;
    border-collapse: collapse;
    margin-bottom: 20px;
}

th {
    background-color: #3498db;
    color: white;
    padding: 12px;
    text-align: left;
    font-weight: 600;
    font-size: 13px;
}

td {
    padding: 12px;
    border-bottom: 1px solid #ecf0f1;
    font-size: 14px;
}

tr:nth-child(even) {
    background-color: #f9f9f9;
}

tr:hover {
    background-color: #f0f0f0;
}

tr.error {
    background-color: #ffebee;
}

tr.error td {
    color: #c62828;
}

td.number {
    text-align: right;
    font-weight: 500;
    color: #27ae60;
}

.summary-table td:first-child {
    font-weight: 600;
    color: #2c3e50;
}

footer {
    margin-top: 30px;
    padding-top: 20px;
    border-top: 1px solid #ecf0f1;
    color: #7f8c8d;
    font-size: 12px;
    text-align: center;
}

.klaviyo-section {
    margin-top: 40px;
}

.klaviyo-table {
    width: 100%;
    border-collapse: collapse;
    margin-bottom: 20px;
}

.klaviyo-table th {
    background-color: #9c27b0;
    color: white;
    padding: 12px;
    text-align: left;
    font-weight: 600;
    font-size: 13px;
}

.klaviyo-table td {
    padding: 12px;
    border-bottom: 1px solid #ecf0f1;
    font-size: 14px;
}

.klaviyo-table tr:nth-child(even) {
    background-color: #f9f9f9;
}

.status-active {
    color: #27ae60;
    font-weight: 600;
}

.status-inactive {
    color: #e74c3c;
    font-weight: 600;
}
CSS;
    }

    private function getDefaultTemplate()
    {
        return <<<HTML
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sticky CRM Daily Report</title>
    <style>
        {INLINE_CSS}
    </style>
</head>
<body>
    <div class="container">
        <h1>Sticky CRM Daily Report</h1>
        <p><strong>Report Date:</strong> {DATE}</p>
        <p><strong>Generated:</strong> {TIMESTAMP}</p>

        <h2>Summary (All Campaigns)</h2>
        <table class="summary-table">
            <thead>
                <tr>
                    <th>Metric</th>
                    <th>Count</th>
                </tr>
            </thead>
            <tbody>
                {SUMMARY_ROWS}
            </tbody>
        </table>

        <h2>Campaign Breakdown</h2>
        <table class="campaign-table">
            <thead>
                <tr>
                    <th>Campaign ID</th>
                    <th>Campaign Name</th>
                    <th>Prospects</th>
                    <th>Customers</th>
                    <th>Orders</th>
                    <th>Declines</th>
                    <th>Subscriptions</th>
                    <th>Cancels</th>
                    <th>Refunds</th>
                </tr>
            </thead>
            <tbody>
                {CAMPAIGN_ROWS}
            </tbody>
        </table>

        {KLAVIYO_SECTION}

        <footer>
            <p>Report generated by Sticky CRM & Klaviyo Automated Report System</p>
        </footer>
    </div>
</body>
</html>
HTML;
    }
}
