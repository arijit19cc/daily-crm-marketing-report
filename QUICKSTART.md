# Quick Start Guide - Daily CRM Marketing Report

## Step 1: Configure Your Credentials

Edit `.env` file:

```bash
nano /Applications/XAMPP/xamppfiles/htdocs/Claude/daily-crm-marketing-report/.env
```

Add your Sticky CRM API credentials:
```
STICKY_APP_KEY=your_app_key
STICKY_API_USER=your_username
STICKY_API_PASS=your_password
```

Add your Klaviyo API Key (optional):
```
KLAVIYO_API_KEY=your_klaviyo_private_api_key
```

## Step 2: Configure SMTP Email

Still in `.env`, add your email settings:

For Gmail:
```
SMTP_HOST=smtp.gmail.com
SMTP_PORT=587
SMTP_USER=your-email@gmail.com
SMTP_PASS=your-app-password
FROM_EMAIL=reports@gmail.com
NOTIFY_EMAIL=recipient@example.com
```

For other providers, use their SMTP settings.

## Step 3: Add Campaign IDs

Edit `config/campaigns.txt`:

```bash
nano /Applications/XAMPP/xamppfiles/htdocs/Claude/daily-crm-marketing-report/config/campaigns.txt
```

Add your campaign IDs (one per line):
```
CAMPAIGN_ID_001
CAMPAIGN_ID_002
CAMPAIGN_ID_003
```

## Step 4: Test the Setup

Run the script manually:

```bash
cd /Applications/XAMPP/xamppfiles/htdocs/Claude/daily-crm-marketing-report
php run.php --debug
```

You should see:
- ✓ Configuration loaded
- ✓ Campaign IDs read from file
- ✓ API calls made to Sticky CRM and Klaviyo
- ✓ Report generated
- ✓ Email sent successfully

Check the logs:
```bash
tail -f logs/daily-crm-marketing-report.log
```

## Step 5: Set Up Daily Automation

Edit your crontab:

```bash
crontab -e
```

Add this line to run daily at 6:00 AM:

```
0 6 * * * cd /Applications/XAMPP/xamppfiles/htdocs/Claude/daily-crm-marketing-report && /Applications/XAMPP/xamppfiles/bin/php run.php >> logs/cron.log 2>&1
```

Save and exit (Ctrl+X, then Y).

## Step 6: Verify Cron Setup

Check your cron jobs:
```bash
crontab -l
```

You should see your report job listed.

## Troubleshooting

### Test email sending:
```bash
php run.php
```

### Check logs:
```bash
tail -f logs/daily-crm-marketing-report.log
```

### Enable debug mode:
```bash
php run.php --debug
```

### Find PHP path (if not /Applications/XAMPP/xamppfiles/bin/php):
```bash
which php
```

## Next Steps

- Monitor the first few automated runs to verify email delivery
- Check `logs/daily-crm-marketing-report.log` regularly for any errors
- Adjust cron schedule if needed (see [CRON_SETUP.md](CRON_SETUP.md))
- Review detailed documentation in [README.md](README.md)

## Support

For full documentation, see:
- [README.md](README.md) - Complete guide
- [CRON_SETUP.md](CRON_SETUP.md) - Scheduling help
