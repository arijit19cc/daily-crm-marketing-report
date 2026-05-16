# Daily CRM Marketing Report

An automated PHP-based system that generates and emails daily reports combining data from Sticky CRM and Klaviyo.

## Features

**Sticky CRM:**
- Reads campaign IDs from a plain-text configuration file
- Queries Sticky CRM API for daily metrics:
  - Prospects created
  - Customers created
  - Orders created
  - Declines
  - Subscriptions created
  - Cancellations
  - Refunds

**Klaviyo:**
- Fetches Klaviyo Lists with profile counts
- Retrieves Klaviyo Metrics
- Queries Klaviyo Flows and their statuses

**General:**
- Formats reports as professional HTML emails with separate sections
- Sends daily via SMTP at scheduled time
- Includes comprehensive logging
- Error handling with partial report generation

## Directory Structure

```
daily-crm-marketing-report/
├── config/
│   ├── sticky-reports-config.php    # Main configuration
│   └── campaigns.txt                # List of campaign IDs
├── src/
│   ├── StickyAPIClient.php          # Sticky CRM API wrapper
│   ├── KlaviyoAPIClient.php         # Klaviyo API wrapper
│   ├── StickyReportGenerator.php    # Report generation logic
│   ├── ReportFormatter.php          # HTML email formatting
│   ├── EmailService.php             # SMTP email sending
│   └── Logging/
│       ├── Logger.php               # Logger base class
│       └── FileLogger.php           # File-based logging
├── logs/                             # Log files (auto-created)
├── data/                             # Data storage (auto-created)
├── .env                              # Environment variables
├── run.php                           # CLI entry point
├── README.md                         # This file
├── QUICKSTART.md                     # Quick start guide
└── CRON_SETUP.md                     # Cron scheduling help
```

## Installation & Setup

### 1. Configure Credentials

Edit `.env` file with your Sticky CRM, Klaviyo, and SMTP credentials:

```bash
# Sticky CRM API Configuration
STICKY_APP_KEY=your_app_key
STICKY_DOMAIN=sticky.io
STICKY_API_EXT=/api/2.0/
STICKY_API_USER=your_api_username
STICKY_API_PASS=your_api_password

# Klaviyo API Configuration (Optional)
KLAVIYO_API_KEY=your_klaviyo_private_api_key

# SMTP Configuration (Gmail example)
SMTP_HOST=smtp.gmail.com
SMTP_PORT=587
SMTP_USER=your-email@gmail.com
SMTP_PASS=your-app-password

# Email Settings
FROM_EMAIL=reports@example.com
NOTIFY_EMAIL=recipient@example.com
```

### 2. Add Campaign IDs

Edit `config/campaigns.txt` and add your campaign IDs, one per line:

```
CAMPAIGN_ID_001
CAMPAIGN_ID_002
CAMPAIGN_ID_003
```

### 3. Test the Setup

Run the script manually to test everything is working:

```bash
cd /Applications/XAMPP/xamppfiles/htdocs/Claude/daily-crm-marketing-report
php run.php --debug
```

Check the output and verify:
- ✓ Logs appear in `logs/daily-crm-marketing-report.log`
- ✓ Email is received at the configured recipient email
- ✓ Report contains Sticky CRM and Klaviyo data

## Usage

### Manual Report Generation

Generate report for today:
```bash
php run.php
```

Generate report for a specific date:
```bash
php run.php --date=2026-05-15
```

Enable debug logging:
```bash
php run.php --debug
```

Show help:
```bash
php run.php --help
```

### Automated Daily Execution

Set up a cron job to run the report daily. See [CRON_SETUP.md](CRON_SETUP.md) for instructions.

## Daily Metrics Explained

**Sticky CRM Metrics** (for each campaign, created on the report date):

| Metric | Description |
|--------|-------------|
| Prospects Created | Number of new prospect records |
| Customers Created | Number of new customer records |
| Orders Created | Number of new order records |
| Declines | Orders that were declined |
| Subscriptions Created | Number of new subscription records |
| Subscriptions Cancelled | Subscriptions that were cancelled |
| Refunds | Orders that were refunded |

**Klaviyo Data:**
- **Lists**: Displays all Klaviyo lists with profile counts (max 10)
- **Metrics**: Shows all Klaviyo metrics (max 10)
- **Flows**: Lists all Klaviyo flows with their current status (max 10)

## Email Report Format

The report is sent as an HTML email with:

- **Header**: Report date and generation timestamp
- **Sticky CRM Summary**: Total metrics across all campaigns
- **Campaign Breakdown**: Detailed Sticky CRM metrics for each campaign
- **Klaviyo Section**: Lists, Metrics, and Flows data
- **Professional Styling**: Clean, email-client-friendly format

## Logging

All operations are logged to `logs/daily-crm-marketing-report.log`. The log file includes:

- Timestamp of each operation
- Log level (DEBUG, INFO, WARNING, ERROR)
- Detailed messages about processing status

Enable debug mode to see verbose logging:
```bash
php run.php --debug
```

## Troubleshooting

### "Campaign file not found"
- Verify `config/campaigns.txt` exists
- Check file permissions (should be readable)

### "Sticky CRM API credentials not configured"
- Verify `.env` file exists and is readable
- Check that `STICKY_API_USER` and `STICKY_API_PASS` are set
- Verify credentials are correct

### "SMTP configuration incomplete"
- Check `.env` file for SMTP settings
- Verify `SMTP_HOST`, `SMTP_USER`, `SMTP_PASS` are configured
- For Gmail, use app password, not regular password

### "Failed to send email"
- Check recipient email in `.env` (`NOTIFY_EMAIL`)
- Verify SMTP credentials are correct
- Check `logs/daily-crm-marketing-report.log` for detailed error

### No email received
- Check spam/junk folder
- Verify email address in `NOTIFY_EMAIL`
- Enable debug mode and check logs: `php run.php --debug`
- Test SMTP manually using the `--debug` flag

### Klaviyo data not appearing in report
- Check if `KLAVIYO_API_KEY` is set in `.env`
- Verify the API key is valid and has proper permissions
- Check logs for Klaviyo API errors
- If Klaviyo API fails, report is still generated with Sticky CRM data only

## Security Notes

- **Never** commit `.env` file with real credentials to version control
- Store API keys and passwords securely
- Use app-specific passwords for Gmail SMTP (not your main password)
- Ensure log files don't contain sensitive information
- Regularly rotate API credentials

## API Endpoints Used

**Sticky CRM API Endpoints:**
- `campaign_view` - Get campaign details
- `prospect_search` - Query prospects by campaign
- `customer_search` - Query customers by campaign
- `order_search` - Query orders by campaign and status
- `subscription_search` - Query subscriptions by campaign and status

See [Sticky CRM API Documentation](https://developer-prod.sticky.io/) for more details.

**Klaviyo API Endpoints:**
- `/lists` - Get all lists with profile counts
- `/metrics` - Get all metrics
- `/flows` - Get all flows with status

See [Klaviyo API Documentation](https://developers.klaviyo.com/en/reference/api_overview) for more details.

## Requirements

- PHP 7.4 or higher
- cURL extension (standard in most PHP installations)
- SMTP server access (Gmail, SendGrid, etc.)
- Sticky CRM account with API access
- Klaviyo account with API access (optional)

## Support

For issues or questions:

1. Check `logs/daily-crm-marketing-report.log` for error details
2. Run with `--debug` flag for verbose output
3. Verify configuration in `.env` and `config/sticky-reports-config.php`
4. Review [CRON_SETUP.md](CRON_SETUP.md) for scheduling help

## License

Internal use only. Do not distribute without authorization.
