# Email Logs Directory

This directory contains email sending logs for the B Contact Form plugin.

## Log Files

- **Format**: `email-YYYY-MM-DD.log`
- **Location**: `/wp-content/plugins/b-contact-form/logs/`
- **Rotation**: Daily (one file per day)

## Log Entry Format

Each log entry contains:
```
[YYYY-MM-DD HH:MM:SS] Form: Form Name (ID: X) | Recipient: email@example.com | Subject: Email Subject | Status: SUCCESS/FAILED | Data: {"field":"value"}
```

## Example Log Entry

```
[2024-01-15 14:30:25] Form: Contact Form (ID: 1) | Recipient: admin@example.com | Subject: New Contact | Status: SUCCESS | Data: {"your-name":"John Doe","your-email":"john@example.com","your-message":"Hello World"}
```

## Automatic Cleanup

- **Schedule**: Weekly (via WP Cron)
- **Retention**: 30 days (configurable)
- **Method**: `BCF_Email_Manager::clean_old_logs()`

## Security

- **Access**: Blocked via `.htaccess`
- **Direct Access**: Prevented by `index.php`
- **Permissions**: Server-side access only

## Functions

### `BCF_Email_Manager::write_email_log()`
Writes email sending results to daily log files.

### `BCF_Email_Manager::clean_old_logs($days)`
Removes log files older than specified days.

### `BCF_Email_Manager::get_log_files()`
Returns array of available log files with metadata.

## Configuration

Logging is enabled when:
- `WP_DEBUG` is set to `true`
- Email sending occurs via `BCF_Email_Manager::send_notification()`

## File Structure

```
logs/
├── .htaccess           # Access protection
├── index.php           # Silence is golden
├── README.md           # This file
├── email-2024-01-15.log
├── email-2024-01-16.log
└── ...
```