# OmniQuest Referral System - Setup Guide

Complete production-ready referral system with Cryptomus payment integration and automatic $OMNI-1 token minting.

## Table of Contents
1. [Requirements](#requirements)
2. [Installation](#installation)
3. [Configuration](#configuration)
4. [Database Setup](#database-setup)
5. [Web Server Configuration](#web-server-configuration)
6. [Cryptomus Integration](#cryptomus-integration)
7. [Blockchain Setup](#blockchain-setup)
8. [Cron Jobs](#cron-jobs)
9. [Testing](#testing)
10. [Production Deployment](#production-deployment)

---

## Requirements

- **PHP**: 7.4 or higher
- **Apache**: 2.4 or higher with mod_rewrite enabled
- **MySQL**: 5.7 or higher (or MariaDB 10.2+)
- **Extensions**: PDO, PDO_MySQL, JSON, cURL, OpenSSL
- **Node.js**: Optional, for frontend asset building

## Installation

### 1. Clone or Extract Files

```bash
cd /var/www/html
# Or extract files to your web root
```

### 2. Create Required Directories

```bash
mkdir -p logs
chmod 755 logs
chmod 755 api/webhooks
```

### 3. Set Permissions

```bash
# Make sure Apache can read files
chown -R www-data:www-data .
find . -type f -exec chmod 644 {} \;
find . -type d -exec chmod 755 {} \;
```

## Configuration

### 1. Create Environment File

```bash
cp .env.example .env
```

### 2. Edit `.env` File

```ini
# Database Configuration
DB_HOST=localhost
DB_PORT=3306
DB_NAME=omniquest_referral
DB_USER=your_db_user
DB_PASSWORD=your_secure_password

# Application Settings
APP_ENV=production
APP_URL=https://yourdomain.com
APP_DEBUG=false
SESSION_LIFETIME=7200

# Cryptomus Payment Gateway
CRYPTOMUS_MERCHANT_ID=your_merchant_id
CRYPTOMUS_API_KEY=your_api_key
CRYPTOMUS_PAYMENT_KEY=your_payment_key
CRYPTOMUS_WEBHOOK_SECRET=your_webhook_secret
CRYPTOMUS_API_URL=https://api.cryptomus.com/v1

# Blockchain Configuration (Base Chain)
CHAIN_ID=8453
RPC_URL=https://mainnet.base.org
CONTRACT_ADDRESS=your_contract_address
SIGNER_PRIVATE_KEY=your_signer_private_key

# OMNI-1 Token Settings
OMNI_USD_RATE=1.00
OMNI_TOKEN_ADDRESS=your_omni_token_address

# Referral System Settings
REFERRAL_COOKIE_DAYS=60
PERFORMANCE_BONUS_THRESHOLD=10
MIN_PAYOUT_USD=10.00

# Security
JWT_SECRET=generate_random_64_char_string
ENCRYPTION_KEY=generate_random_32_char_string

# Admin Settings
ADMIN_EMAIL=admin@yourdomain.com
```

### 3. Generate Secure Keys

```bash
# Generate JWT secret
php -r "echo bin2hex(random_bytes(32));"

# Generate encryption key
php -r "echo bin2hex(random_bytes(16));"
```

## Database Setup

### 1. Create Database

```bash
mysql -u root -p
```

```sql
CREATE DATABASE omniquest_referral CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'omniquest_user'@'localhost' IDENTIFIED BY 'your_secure_password';
GRANT ALL PRIVILEGES ON omniquest_referral.* TO 'omniquest_user'@'localhost';
FLUSH PRIVILEGES;
EXIT;
```

### 2. Import Schema

```bash
mysql -u omniquest_user -p omniquest_referral < database/schema.sql
```

### 3. Verify Tables

```bash
mysql -u omniquest_user -p omniquest_referral
```

```sql
SHOW TABLES;
-- Should show: users, affiliates, accounts, orders, payouts, etc.
EXIT;
```

### 4. Create Admin User

```bash
mysql -u omniquest_user -p omniquest_referral
```

```sql
INSERT INTO users (email, password_hash, name, role)
VALUES ('admin@yourdomain.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Admin', 'admin');
-- Password: 'password' (Change this immediately!)
```

## Web Server Configuration

### Apache Configuration

#### Enable Required Modules

```bash
sudo a2enmod rewrite
sudo a2enmod headers
sudo a2enmod expires
sudo systemctl restart apache2
```

#### Virtual Host Configuration

Create `/etc/apache2/sites-available/omniquest.conf`:

```apache
<VirtualHost *:80>
    ServerName yourdomain.com
    ServerAlias www.yourdomain.com

    DocumentRoot /var/www/html/omniquest-referal-system

    <Directory /var/www/html/omniquest-referal-system>
        Options -Indexes +FollowSymLinks
        AllowOverride All
        Require all granted
    </Directory>

    # Logs
    ErrorLog ${APACHE_LOG_DIR}/omniquest-error.log
    CustomLog ${APACHE_LOG_DIR}/omniquest-access.log combined
</VirtualHost>
```

Enable the site:

```bash
sudo a2ensite omniquest
sudo systemctl reload apache2
```

### SSL/HTTPS Configuration (Required for Production)

```bash
# Install Certbot
sudo apt install certbot python3-certbot-apache

# Get SSL certificate
sudo certbot --apache -d yourdomain.com -d www.yourdomain.com
```

## Cryptomus Integration

### 1. Create Cryptomus Account

1. Go to https://cryptomus.com
2. Sign up and verify your account
3. Create a merchant

### 2. Get API Credentials

1. Navigate to API Settings
2. Copy your:
   - Merchant ID
   - API Key
   - Payment Key
   - Webhook Secret

### 3. Configure Webhook

1. In Cryptomus dashboard, go to Webhooks
2. Set webhook URL: `https://yourdomain.com/api/webhooks/cryptomus.php`
3. Enable webhook notifications for payment events

### 4. Test Webhook

```bash
# Check webhook log
tail -f logs/webhook.log
```

## Blockchain Setup

### 1. Deploy Smart Contract

Deploy the ReferralManager contract to Base (Chain ID: 8453) with:
- OMNI-1 token address
- Signer address (for EIP-712 verification)

### 2. Configure Contract Address

Update `.env`:
```ini
CONTRACT_ADDRESS=0x...your_contract_address
OMNI_TOKEN_ADDRESS=0x...omni_token_address
```

### 3. Fund Signer Wallet

Ensure the signer wallet has:
- ETH for gas fees on Base
- Appropriate permissions in the smart contract

### 4. Test Minting

Use the payout processing system to test token minting.

## Cron Jobs

### 1. Add Cron Jobs

```bash
crontab -e
```

Add these lines:

```cron
# Process pending payouts every 5 minutes
*/5 * * * * /usr/bin/php /var/www/html/omniquest-referal-system/cron/process_payouts.php >> /var/www/html/omniquest-referal-system/logs/cron.log 2>&1

# Clean up expired sessions daily
0 2 * * * /usr/bin/php -r "require '/var/www/html/omniquest-referal-system/config/app.php'; (new ReferralTracking())->cleanupExpiredSessions();" >> /var/www/html/omniquest-referal-system/logs/cleanup.log 2>&1
```

### 2. Verify Cron Jobs

```bash
# Check if cron jobs are running
tail -f logs/cron.log
```

## Testing

### 1. Test Database Connection

Create `test_db.php`:

```php
<?php
require_once 'config/app.php';
try {
    $db = Database::getInstance();
    echo "Database connection successful!\n";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>
```

Run:
```bash
php test_db.php
```

### 2. Test User Registration

```bash
curl -X POST https://yourdomain.com/api/auth.php?action=register \
  -H "Content-Type: application/json" \
  -d '{"email":"test@example.com","password":"password123","name":"Test User"}'
```

### 3. Test Referral Tracking

1. Visit: `https://yourdomain.com/r/TESTCODE`
2. Check database:
   ```sql
   SELECT * FROM referral_clicks ORDER BY created_at DESC LIMIT 5;
   ```

### 4. Test Payment Flow

1. Create an order through the UI
2. Process payment through Cryptomus
3. Verify webhook receives notification
4. Check payout creation

## Production Deployment

### Security Checklist

- [ ] Set `APP_DEBUG=false` in `.env`
- [ ] Use strong database passwords
- [ ] Enable HTTPS/SSL
- [ ] Set secure `SESSION_COOKIE_SECURE=1`
- [ ] Protect `.env` file (already done in `.htaccess`)
- [ ] Set proper file permissions (644 for files, 755 for directories)
- [ ] Enable firewall (UFW/iptables)
- [ ] Configure fail2ban for brute force protection
- [ ] Set up database backups
- [ ] Monitor logs regularly

### Performance Optimization

1. **Enable PHP OpCache**

Edit `/etc/php/7.4/apache2/php.ini`:
```ini
opcache.enable=1
opcache.memory_consumption=128
opcache.max_accelerated_files=10000
opcache.revalidate_freq=2
```

2. **Enable MySQL Query Cache** (if using MySQL 5.7)

Edit `/etc/mysql/mysql.conf.d/mysqld.cnf`:
```ini
query_cache_type=1
query_cache_size=64M
```

3. **Optimize Apache**

Edit `/etc/apache2/apache2.conf`:
```apache
KeepAlive On
MaxKeepAliveRequests 100
KeepAliveTimeout 5
```

### Backup Strategy

```bash
# Daily database backup
0 3 * * * mysqldump -u omniquest_user -p'password' omniquest_referral | gzip > /backups/omniquest_$(date +\%Y\%m\%d).sql.gz

# Weekly full backup
0 4 * * 0 tar -czf /backups/omniquest_full_$(date +\%Y\%m\%d).tar.gz /var/www/html/omniquest-referal-system
```

### Monitoring

1. **Set up log rotation**

Create `/etc/logrotate.d/omniquest`:
```
/var/www/html/omniquest-referal-system/logs/*.log {
    daily
    rotate 14
    compress
    delaycompress
    notifempty
    missingok
    create 0644 www-data www-data
}
```

2. **Monitor application logs**

```bash
# Watch error logs
tail -f logs/error.log

# Watch webhook logs
tail -f logs/webhook.log

# Watch cron logs
tail -f logs/cron.log
```

## Troubleshooting

### Common Issues

1. **Database Connection Failed**
   - Check credentials in `.env`
   - Verify MySQL is running: `sudo systemctl status mysql`
   - Check user permissions

2. **Webhook Not Receiving Notifications**
   - Verify webhook URL in Cryptomus dashboard
   - Check webhook logs: `tail -f logs/webhook.log`
   - Ensure server allows incoming HTTPS connections
   - Test with curl from external server

3. **Referral Tracking Not Working**
   - Check browser console for JavaScript errors
   - Verify cookies are enabled
   - Check `referral_sessions` table for entries

4. **Payment Not Processing**
   - Check Cryptomus API credentials
   - Review logs: `tail -f logs/webhook.log`
   - Verify order status in database

5. **Token Minting Fails**
   - Verify contract address and signer key
   - Check signer wallet has ETH for gas
   - Review blockchain configuration

## Support

For issues or questions:
- Check logs in `/logs` directory
- Review error messages carefully
- Consult Cryptomus documentation: https://doc.cryptomus.com
- Check Base chain status: https://status.base.org

---

## Quick Start Commands

```bash
# After cloning/extracting files:

# 1. Setup
cp .env.example .env
nano .env  # Edit configuration

# 2. Database
mysql -u root -p < database/schema.sql

# 3. Permissions
chmod -R 755 logs
chown -R www-data:www-data .

# 4. Test
php -S localhost:8000 -t public

# 5. Access
# Open browser to: http://localhost:8000
```

---

**Your referral system is now ready for production!**
