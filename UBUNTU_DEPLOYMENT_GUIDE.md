# Energy Monitor Ubuntu Production Deployment Guide

## Prerequisites

- Ubuntu 20.04 LTS or higher
- Root or sudo access
- Domain name pointing to your server (for SSL)
- At least 2GB RAM and 20GB disk space

## Step-by-Step Deployment

### 1. Prepare Your Ubuntu Server

```bash
# Update system
sudo apt update && sudo apt upgrade -y

# Install basic tools
sudo apt install -y curl wget git unzip
```

### 2. Upload Application Files

From your Windows development machine, run:

```bash
# Make upload script executable (if on WSL/Git Bash)
chmod +x upload-to-ubuntu.sh

# Upload to your server
./upload-to-ubuntu.sh YOUR_SERVER_IP ubuntu
```

Or manually upload via SCP:
```bash
scp -r energy-monitor python-modbus-service *.sh *.sql ubuntu@YOUR_SERVER_IP:/tmp/
```

### 3. Run System Setup

SSH into your Ubuntu server:

```bash
ssh ubuntu@YOUR_SERVER_IP
cd /tmp/energy-monitor-deploy  # or wherever you uploaded files

# Make scripts executable
chmod +x *.sh

# Run system setup (installs all dependencies)
sudo ./ubuntu-system-setup.sh
```

This script will install:
- PHP 8.1 with all required extensions
- Composer
- Node.js 18
- MySQL Server
- Redis
- Nginx
- Python 3 with pip
- Security tools (fail2ban, ufw)

### 4. Configure Database

```bash
# Run the database setup
sudo mysql -u root -p < production-database-setup.sql

# Update the password in the SQL file first!
```

### 5. Deploy Application

```bash
# Run initial deployment
sudo ./deploy-production.sh --initial
```

This will:
- Deploy Laravel application
- Install PHP dependencies
- Deploy Python Modbus service
- Configure Nginx
- Set up systemd services
- Optimize for production

### 6. Configure Environment

```bash
# Edit production environment file
sudo nano /var/www/energy-monitor/.env

# Update these critical settings:
APP_ENV=production
APP_DEBUG=false
APP_URL=https://your-domain.com
DB_PASSWORD=your_secure_password
MAIL_HOST=your-smtp-server.com
```

### 7. Set Up SSL Certificate

```bash
# Edit the SSL setup script with your domain
sudo nano setup-ssl.sh

# Update DOMAIN and EMAIL variables, then run:
sudo ./setup-ssl.sh
```

### 8. Start Services

```bash
# Start all services
sudo systemctl restart nginx
sudo systemctl restart php8.1-fpm
sudo systemctl restart mysql
sudo systemctl restart redis-server
sudo systemctl start energy-monitor-poller

# Enable services to start on boot
sudo systemctl enable nginx
sudo systemctl enable php8.1-fpm
sudo systemctl enable mysql
sudo systemctl enable redis-server
sudo systemctl enable energy-monitor-poller
```

### 9. Verify Deployment

```bash
# Check service status
sudo systemctl status nginx
sudo systemctl status energy-monitor-poller

# Test application
curl https://your-domain.com/api/health

# Check logs
sudo tail -f /var/log/energy-monitor/php-fpm.log
sudo journalctl -u energy-monitor-poller -f
```

### 10. Set Up Monitoring

```bash
# Run health check
./monitor-production.sh

# Set up continuous monitoring (optional)
./monitor-production.sh --continuous &
```

## Security Configuration

### Firewall Rules

```bash
# Basic firewall setup (already done by system setup)
sudo ufw status

# Restrict MySQL access (recommended)
sudo ufw delete allow 3306
sudo ufw allow from YOUR_TRUSTED_IP to any port 3306
```

### SSL Security Headers

The Nginx configuration includes security headers, but verify:

```bash
curl -I https://your-domain.com
```

Should show headers like:
- `Strict-Transport-Security`
- `X-Frame-Options`
- `X-Content-Type-Options`

## Performance Optimization

### PHP-FPM Tuning

```bash
# Edit PHP-FPM pool configuration
sudo nano /etc/php/8.1/fpm/pool.d/energy-monitor.conf

# Adjust based on your server resources:
pm.max_children = 50        # For 2GB RAM
pm.start_servers = 5
pm.min_spare_servers = 5
pm.max_spare_servers = 35
```

### MySQL Optimization

```bash
# Check MySQL configuration
sudo nano /etc/mysql/mysql.conf.d/mysqld.cnf

# Key settings for production:
innodb_buffer_pool_size = 1G    # 50-70% of available RAM
max_connections = 200
slow_query_log = 1
```

### Redis Configuration

```bash
# Edit Redis config
sudo nano /etc/redis/redis.conf

# Key settings:
maxmemory 256mb
maxmemory-policy allkeys-lru
```

## Backup Strategy

### Database Backups

```bash
# Create backup script
sudo tee /usr/local/bin/backup-energy-monitor.sh > /dev/null <<'EOF'
#!/bin/bash
BACKUP_DIR="/var/backups/energy-monitor"
DATE=$(date +%Y%m%d_%H%M%S)
mysqldump -u energy_monitor_user -p energy_monitor_prod > $BACKUP_DIR/db_backup_$DATE.sql
find $BACKUP_DIR -name "db_backup_*.sql" -mtime +7 -delete
EOF

sudo chmod +x /usr/local/bin/backup-energy-monitor.sh

# Add to crontab
echo "0 2 * * * /usr/local/bin/backup-energy-monitor.sh" | sudo crontab -
```

### File Backups

```bash
# Backup application files
sudo tar -czf /var/backups/energy-monitor/app_backup_$(date +%Y%m%d).tar.gz /var/www/energy-monitor
```

## Troubleshooting

### Common Issues

1. **Permission Errors**
   ```bash
   sudo chown -R energy-monitor:www-data /var/www/energy-monitor
   sudo chmod -R 775 /var/www/energy-monitor/storage
   ```

2. **PHP-FPM Socket Errors**
   ```bash
   sudo systemctl restart php8.1-fpm
   sudo nginx -t && sudo systemctl reload nginx
   ```

3. **Database Connection Issues**
   ```bash
   # Test database connection
   mysql -u energy_monitor_user -p energy_monitor_prod -e "SELECT 1"
   ```

4. **Python Service Issues**
   ```bash
   # Check Python service logs
   sudo journalctl -u energy-monitor-poller -n 50
   
   # Restart service
   sudo systemctl restart energy-monitor-poller
   ```

### Log Locations

- Application logs: `/var/www/energy-monitor/storage/logs/`
- PHP-FPM logs: `/var/log/energy-monitor/php-fpm.log`
- Nginx logs: `/var/log/nginx/`
- Python service logs: `sudo journalctl -u energy-monitor-poller`
- System logs: `/var/log/syslog`

## Maintenance

### Regular Tasks

```bash
# Update system packages (monthly)
sudo apt update && sudo apt upgrade -y

# Clear Laravel caches (after updates)
cd /var/www/energy-monitor
sudo -u energy-monitor php artisan cache:clear
sudo -u energy-monitor php artisan config:cache

# Check disk space
df -h

# Check service status
sudo systemctl status nginx php8.1-fpm mysql redis-server energy-monitor-poller
```

### Performance Monitoring

```bash
# Check system resources
htop

# Check MySQL performance
sudo mysql -u root -p -e "SHOW PROCESSLIST;"

# Check slow queries
sudo tail -f /var/log/mysql/slow.log
```

## Production Checklist

- [ ] System setup completed
- [ ] Application deployed
- [ ] Database configured with secure password
- [ ] SSL certificate installed
- [ ] Firewall configured
- [ ] Services running and enabled
- [ ] Backups configured
- [ ] Monitoring set up
- [ ] Performance optimized
- [ ] Security headers verified
- [ ] Domain DNS configured
- [ ] Email notifications working
- [ ] Python Modbus service polling devices
- [ ] Health check endpoint responding

## Support

For issues or questions:
1. Check the logs first
2. Run the monitoring script: `./monitor-production.sh`
3. Verify all services are running
4. Check firewall and network connectivity