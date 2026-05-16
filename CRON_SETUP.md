# Cron Job Setup for Daily CRM Marketing Reports

This guide explains how to set up automated daily execution of the report generator.

## Quick Setup

1. Open your crontab editor:
```bash
crontab -e
```

2. Add this line to run reports daily at 6:00 AM:
```
0 6 * * * cd /Applications/XAMPP/xamppfiles/htdocs/Claude/daily-crm-marketing-report && php run.php >> logs/cron.log 2>&1
```

3. Save and exit (usually Ctrl+X, then Y, then Enter)

## Cron Scheduling Formats

### Run daily at 6:00 AM
```
0 6 * * * cd /Applications/XAMPP/xamppfiles/htdocs/Claude/daily-crm-marketing-report && php run.php
```

### Run daily at 2:00 PM
```
0 14 * * * cd /Applications/XAMPP/xamppfiles/htdocs/Claude/daily-crm-marketing-report && php run.php
```

### Run every 6 hours
```
0 */6 * * * cd /Applications/XAMPP/xamppfiles/htdocs/Claude/daily-crm-marketing-report && php run.php
```

### Run weekdays (Monday-Friday) at 8:00 AM
```
0 8 * * 1-5 cd /Applications/XAMPP/xamppfiles/htdocs/Claude/daily-crm-marketing-report && php run.php
```

### Run on the 1st of each month at 9:00 AM
```
0 9 1 * * cd /Applications/XAMPP/xamppfiles/htdocs/Claude/daily-crm-marketing-report && php run.php
```

## Cron Format Explanation

```
 ┌───────────── minute (0 - 59)
 │ ┌───────────── hour (0 - 23)
 │ │ ┌───────────── day of month (1 - 31)
 │ │ │ ┌───────────── month (1 - 12)
 │ │ │ │ ┌───────────── day of week (0 - 6) (0 = Sunday, 1 = Monday, ..., 6 = Saturday)
 │ │ │ │ │
 │ │ │ │ │
 * * * * * command to execute
```

### Examples:
- `0 6 * * *` - Every day at 6:00 AM
- `30 2 * * *` - Every day at 2:30 AM
- `0 */12 * * *` - Every 12 hours
- `0 8 * * 1-5` - Weekdays at 8:00 AM
- `0 9 15 * *` - 15th of each month at 9:00 AM

## Recommended Setup

For most use cases, run the report daily at 6:00 AM and log output:

```bash
crontab -e
```

Add this line:
```
0 6 * * * cd /Applications/XAMPP/xamppfiles/htdocs/Claude/daily-crm-marketing-report && php run.php >> logs/cron.log 2>&1
```

This:
- Runs at 6:00 AM every day
- Navigates to the project directory
- Executes the report generator
- Appends output to `logs/cron.log`
- Logs errors to the same file

## With Debug Logging

To run with debug logging enabled:

```
0 6 * * * cd /Applications/XAMPP/xamppfiles/htdocs/Claude/daily-crm-marketing-report && php run.php --debug >> logs/cron-debug.log 2>&1
```

## Check Cron Logs

View your cron execution logs:

```bash
# View cron system logs (macOS)
log stream --predicate 'process == "cron"' --level debug

# View your script output log
tail -f /Applications/XAMPP/xamppfiles/htdocs/Claude/daily-crm-marketing-report/logs/cron.log
```

## Verify Cron Setup

List your current cron jobs:

```bash
crontab -l
```

You should see your report job listed.

## Troubleshooting Cron

### Cron job not running

1. **Check if cron is enabled:**
   ```bash
   sudo launchctl list | grep cron
   ```

2. **Verify crontab entry:**
   ```bash
   crontab -l
   ```

3. **Check file permissions:**
   - Ensure `.env` is readable
   - Ensure `config/campaigns.txt` is readable
   - Ensure `logs/` directory is writable

4. **Check paths in cron:**
   - Use absolute paths (don't rely on `$PATH`)
   - Full path to `php`: `/usr/bin/php` or `/Applications/XAMPP/xamppfiles/bin/php`

### Find PHP location

```bash
which php
```

If XAMPP PHP, path is likely:
```bash
/Applications/XAMPP/xamppfiles/bin/php
```

Use full path in cron:
```
0 6 * * * cd /Applications/XAMPP/xamppfiles/htdocs/Claude/daily-crm-marketing-report && /Applications/XAMPP/xamppfiles/bin/php run.php
```

### Cron not executing due to security restrictions

On macOS, if cron is denied access, grant permission:

1. Go to System Preferences → Security & Privacy → Privacy
2. Find "Full Disk Access" or "Accessibility"
3. Add the cron process to allowed applications

## Email Delivery Troubleshooting

If reports are generated but not received:

1. Check application logs:
   ```bash
   tail -f /Applications/XAMPP/xamppfiles/htdocs/Claude/daily-crm-marketing-report/logs/daily-crm-marketing-report.log
   ```

2. Check email in spam folder

3. Verify SMTP settings in `.env`

4. Test email sending manually:
   ```bash
   php run.php --debug
   ```

5. Check mail server logs (if available)

## Remove Cron Job

To stop the automated reports:

```bash
crontab -e
```

Find the line with the report job and delete it, then save.

Or remove all cron jobs:

```bash
crontab -r
```

## macOS-Specific Notes

### Terminal Full Disk Access

On newer macOS versions, Terminal might need Full Disk Access for cron:

1. System Preferences → Security & Privacy → Privacy tab
2. Select "Full Disk Access" on the left
3. Click the lock icon to unlock
4. Add Terminal application

### XAMPP PHP Path

If using XAMPP, the PHP path is usually:
```
/Applications/XAMPP/xamppfiles/bin/php
```

Verify with:
```bash
/Applications/XAMPP/xamppfiles/bin/php --version
```

### Alternative: Launchd

macOS also supports `launchd` as an alternative to cron. See launchd documentation if you prefer that approach.

## Next Steps

1. Set up the cron job using the instructions above
2. Monitor execution using `logs/cron.log`
3. Verify email delivery for first few days
4. Adjust schedule if needed

## Support

For issues with cron setup:

1. Check `logs/daily-crm-marketing-report.log` for errors
2. Run manually with `--debug` flag
3. Verify all configuration in `.env`
4. Check cron system logs
