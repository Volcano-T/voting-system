# Voting System - Cloud Deployment Guide

## Deployment to vms.artsoftech.cloud

This guide helps you deploy the Voting System to your cloud server.

---

## Prerequisites

1. **Server Access**
   - SSH access to vms.artsoftech.cloud
   - Server username and port
   - Root or sudo privileges

2. **Server Requirements**
   - PHP 7.4+ with MySQLi extension
   - MySQL 5.7+ or MariaDB 10.3+
   - Apache web server with mod_rewrite enabled
   - OpenSSH server

3. **Local Requirements**
   - SSH client (command line tools)
   - rsync (for deployment script)
   - Git (optional)

---

## Step 1: Prepare Server

### Connect to your server
```bash
ssh -p 22 username@vms.artsoftech.cloud
```

### Create application directory
```bash
sudo mkdir -p /var/www/voting
sudo chown $USER:$USER /var/www/voting
```

### Set up MySQL database
```bash
mysql -u root -p

# In MySQL shell:
CREATE DATABASE voting;
CREATE USER 'voting'@'localhost' IDENTIFIED BY 'Voting@12345';
GRANT ALL PRIVILEGES ON voting.* TO 'voting'@'localhost';
FLUSH PRIVILEGES;
EXIT;
```

### Import database schema (if you have one)
```bash
mysql -u voting -p voting < /path/to/voting_schema.sql
```

---

## Step 2: Deploy Application

### Option A: Using Deployment Script (Recommended)

1. **Edit deploy.sh with your server details:**
```bash
nano deploy.sh
```
Change these lines:
```bash
SERVER_USER="your_username"
SERVER_HOST="vms.artsoftech.cloud"
SERVER_PATH="/var/www/voting"
REMOTE_PORT="22"
```

2. **Make script executable:**
```bash
chmod +x deploy.sh
```

3. **Run deployment:**
```bash
./deploy.sh
```

### Option B: Manual SCP Upload

```bash
scp -r -P 22 /path/to/voting/files/* username@vms.artsoftech.cloud:/var/www/voting/
```

### Option C: Using Git

```bash
cd /var/www/voting
git clone https://your-repo-url.git .
```

---

## Step 3: Configure Application

### Create .env file on server
```bash
ssh username@vms.artsoftech.cloud
cd /var/www/voting
nano .env
```

Add these settings:
```env
DB_HOST=localhost
DB_NAME=voting
DB_USER=voting
DB_PASS=Voting@12345
APP_ENV=production
APP_DEBUG=false
TIMEZONE=UTC
```

### Update database connection (db.php)
If your production database credentials differ, edit `db.php` to use environment variables:

```php
<?php
// Use .env variables or fall back to defaults
$db_host = getenv('DB_HOST') ?: 'localhost';
$db_name = getenv('DB_NAME') ?: 'voting';
$db_user = getenv('DB_USER') ?: 'voting';
$db_pass = getenv('DB_PASS') ?: 'Voting@12345';
// ... rest of connection code
?>
```

---

## Step 4: Configure Web Server

### Update Apache Virtual Host

1. **Create/edit Apache config:**
```bash
sudo nano /etc/apache2/sites-available/voting.conf
```

2. **Add this configuration:**
```apache
<VirtualHost *:80>
    ServerName vms.artsoftech.cloud
    ServerAlias www.vms.artsoftech.cloud
    DocumentRoot /var/www/voting

    <Directory /var/www/voting>
        Options Indexes FollowSymLinks
        AllowOverride All
        Require all granted
    </Directory>

    <FilesMatch \.php$>
        SetHandler "proxy:unix:/run/php/php7.4-fpm.sock|fcgi://localhost"
    </FilesMatch>

    ErrorLog ${APACHE_LOG_DIR}/voting-error.log
    CustomLog ${APACHE_LOG_DIR}/voting-access.log combined
</VirtualHost>
```

3. **Enable site and mod_rewrite:**
```bash
sudo a2ensite voting.conf
sudo a2enmod rewrite
sudo a2enmod headers
sudo systemctl restart apache2
```

### Set Permissions
```bash
sudo chown -R www-data:www-data /var/www/voting
sudo chmod -R 755 /var/www/voting
sudo chmod -R 644 /var/www/voting/*.{php,css}
```

---

## Step 5: SSL Certificate (HTTPS)

### Using Let's Encrypt
```bash
sudo apt install certbot python3-certbot-apache
sudo certbot --apache -d vms.artsoftech.cloud
```

---

## Step 6: Verify Deployment

1. **Test database connection:**
   - Navigate to `http://vms.artsoftech.cloud`
   - Try logging in with test credentials

2. **Check error logs:**
```bash
sudo tail -f /var/apache2/logs/voting-error.log
```

3. **Test upload permissions:**
   - Ensure `/images` directory is writable:
```bash
sudo chmod 777 /var/www/voting/images
```

---

## Troubleshooting

### Database Connection Error
- Verify MySQL is running: `mysql -u voting -p`
- Check database credentials in `.env`
- Ensure user has correct privileges

### Permission Denied Errors
```bash
sudo chown -R www-data:www-data /var/www/voting
sudo chmod -R 755 /var/www/voting
```

### PHP Errors Not Showing
Edit `/var/www/voting/.htaccess`:
```apache
php_flag display_errors On
php_flag log_errors On
php_value error_log /var/log/php-errors.log
```

### Server Not Responding
- Check Apache status: `sudo systemctl status apache2`
- Verify firewall rules: `sudo ufw status`
- Check DNS resolution: `nslookup vms.artsoftech.cloud`

---

## Security Checklist

- [ ] Database user password is strong
- [ ] `.env` file is in `.gitignore`
- [ ] SSL certificate installed
- [ ] File permissions set correctly (755 for dirs, 644 for files)
- [ ] Error reporting disabled in production
- [ ] Regular backups scheduled
- [ ] Database backed up before deployment

---

## Maintenance

### View Logs
```bash
sudo tail -f /var/log/apache2/voting-error.log
sudo tail -f /var/log/apache2/voting-access.log
```

### Backup Database
```bash
mysqldump -u voting -p voting > voting_backup_$(date +%Y%m%d).sql
```

### Update Application
```bash
cd /var/www/voting
./deploy.sh
```

---

## Support

For issues, check:
1. Apache error logs
2. PHP error logs
3. MySQL connection status
4. File permissions
5. Firewall rules

