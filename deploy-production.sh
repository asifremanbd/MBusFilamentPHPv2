#!/bin/bash

# Energy Monitor Production Deployment Script for Ubuntu
# Usage: ./deploy-production.sh [--initial]

set -e

echo "🚀 Starting Energy Monitor Production Deployment on Ubuntu..."

# Configuration
APP_DIR="/var/www/energy-monitor"
BACKUP_DIR="/var/backups/energy-monitor"
PYTHON_SERVICE_DIR="/opt/energy-monitor-service"
SERVICE_NAME="energy-monitor-poller"
APP_USER="energy-monitor"
PHP_VERSION="8.1"

# Colors for output
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
NC='\033[0m' # No Color

# Functions
log_info() {
    echo -e "${GREEN}[INFO]${NC} $1"
}

log_warn() {
    echo -e "${YELLOW}[WARN]${NC} $1"
}

log_error() {
    echo -e "${RED}[ERROR]${NC} $1"
}

# Check if running as root
if [[ $EUID -eq 0 ]]; then
   log_error "This script should not be run as root for security reasons"
   exit 1
fi

# Check if initial deployment
INITIAL_DEPLOY=false
if [[ "$1" == "--initial" ]]; then
    INITIAL_DEPLOY=true
    log_info "Running initial deployment setup"
fi

# Create backup
if [ -d "$APP_DIR" ] && [ "$INITIAL_DEPLOY" = false ]; then
    log_info "Creating backup..."
    sudo mkdir -p "$BACKUP_DIR"
    sudo cp -r "$APP_DIR" "$BACKUP_DIR/backup-$(date +%Y%m%d_%H%M%S)"
fi

# Update system packages
log_info "Updating system packages..."
sudo apt update

# Verify required packages are installed
if [ "$INITIAL_DEPLOY" = true ]; then
    log_info "Verifying system requirements..."
    
    # Check if ubuntu-system-setup.sh was run
    if ! command -v composer &> /dev/null; then
        log_error "System setup incomplete. Please run ubuntu-system-setup.sh first"
        exit 1
    fi
    
    log_info "System requirements verified ✅"
fi

# Ensure application directory exists with correct permissions
sudo mkdir -p "$APP_DIR"
sudo chown -R $APP_USER:www-data "$APP_DIR"

# Deploy Laravel application
log_info "Deploying Laravel application..."

# Switch to app user for deployment
sudo -u $APP_USER bash <<EOF
cd "$APP_DIR"

# Copy application files from the source directory
if [ -d "/tmp/energy-monitor-deploy/energy-monitor" ]; then
    cp -r /tmp/energy-monitor-deploy/energy-monitor/* .
elif [ -d "./energy-monitor" ]; then
    cp -r ./energy-monitor/* .
else
    echo "Laravel application directory not found. Please ensure files are uploaded to the server."
    exit 1
fi
EOF

# Install PHP dependencies
log_info "Installing PHP dependencies..."
composer install --no-dev --optimize-autoloader

# Set up environment
if [ ! -f ".env" ]; then
    log_info "Setting up production environment..."
    cp .env.production .env
    log_warn "Please update .env with your production settings"
fi

# Generate application key if needed
if ! grep -q "APP_KEY=base64:" .env; then
    php artisan key:generate --force
fi

# Set correct permissions for Laravel
sudo chown -R $APP_USER:www-data "$APP_DIR"
sudo chmod -R 755 "$APP_DIR"
sudo chmod -R 775 "$APP_DIR/storage" "$APP_DIR/bootstrap/cache"
sudo find "$APP_DIR/storage" -type f -exec chmod 664 {} \;

# Cache configuration for production
log_info "Optimizing application for production..."
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan event:cache

# Run database migrations
log_info "Running database migrations..."
php artisan migrate --force

# Build frontend assets
if [ -f "package.json" ]; then
    log_info "Building frontend assets..."
    npm ci --production
    npm run build
fi

# Deploy Python service
log_info "Deploying Python Modbus service..."
sudo mkdir -p "$PYTHON_SERVICE_DIR"
sudo cp -r ./python-modbus-service/* "$PYTHON_SERVICE_DIR/"

# Set up Python virtual environment
cd "$PYTHON_SERVICE_DIR"
sudo python3 -m venv venv
sudo ./venv/bin/pip install -r requirements.txt

# Set up systemd service for Python poller
log_info "Setting up Python service..."
sudo tee /etc/systemd/system/${SERVICE_NAME}.service > /dev/null <<EOF
[Unit]
Description=Energy Monitor Modbus Poller
After=network.target mysql.service

[Service]
Type=simple
User=www-data
Group=www-data
WorkingDirectory=${PYTHON_SERVICE_DIR}
Environment=PATH=${PYTHON_SERVICE_DIR}/venv/bin
ExecStart=${PYTHON_SERVICE_DIR}/venv/bin/python scheduler.py
Restart=always
RestartSec=10

[Install]
WantedBy=multi-user.target
EOF

# Configure Nginx
if [ "$INITIAL_DEPLOY" = true ]; then
    log_info "Configuring Nginx..."
    sudo tee /etc/nginx/sites-available/energy-monitor > /dev/null <<EOF
server {
    listen 80;
    server_name your-domain.com www.your-domain.com;
    root ${APP_DIR}/public;
    index index.php index.html;

    # Increase client max body size for file uploads
    client_max_body_size 100M;

    # Security headers
    add_header X-Frame-Options "SAMEORIGIN" always;
    add_header X-Content-Type-Options "nosniff" always;
    add_header X-XSS-Protection "1; mode=block" always;
    add_header Referrer-Policy "strict-origin-when-cross-origin" always;

    # Gzip compression
    gzip on;
    gzip_vary on;
    gzip_min_length 1024;
    gzip_comp_level 6;
    gzip_types
        text/plain
        text/css
        text/xml
        text/javascript
        application/javascript
        application/xml+rss
        application/json
        image/svg+xml;

    # Main location block
    location / {
        try_files \$uri \$uri/ /index.php?\$query_string;
    }

    # PHP processing
    location ~ \.php$ {
        fastcgi_pass unix:/run/php/php${PHP_VERSION}-fpm-energy-monitor.sock;
        fastcgi_param SCRIPT_FILENAME \$realpath_root\$fastcgi_script_name;
        include fastcgi_params;
        fastcgi_hide_header X-Powered-By;
        fastcgi_read_timeout 300;
        fastcgi_buffer_size 128k;
        fastcgi_buffers 4 256k;
        fastcgi_busy_buffers_size 256k;
    }

    # Deny access to hidden files
    location ~ /\.(?!well-known).* {
        deny all;
    }

    # Cache static assets
    location ~* \.(css|js|png|jpg|jpeg|gif|ico|svg|woff|woff2|ttf|eot|webp)$ {
        expires 1y;
        add_header Cache-Control "public, immutable";
        access_log off;
    }

    # Deny access to sensitive files
    location ~* \.(env|log|htaccess)$ {
        deny all;
    }

    # API rate limiting
    location /api/ {
        limit_req zone=api burst=20 nodelay;
        try_files \$uri \$uri/ /index.php?\$query_string;
    }
}

# Rate limiting zone
limit_req_zone \$binary_remote_addr zone=api:10m rate=10r/s;
EOF

    # Test nginx configuration
    sudo nginx -t
    
    sudo ln -sf /etc/nginx/sites-available/energy-monitor /etc/nginx/sites-enabled/
    sudo rm -f /etc/nginx/sites-enabled/default
fi

# Start and enable services
log_info "Starting services..."
sudo systemctl daemon-reload
sudo systemctl enable ${SERVICE_NAME}
sudo systemctl restart ${SERVICE_NAME}
sudo systemctl restart nginx
sudo systemctl restart php8.1-fpm

# Set up log rotation
sudo tee /etc/logrotate.d/energy-monitor > /dev/null <<EOF
${APP_DIR}/storage/logs/*.log {
    daily
    missingok
    rotate 30
    compress
    delaycompress
    notifempty
    create 0644 www-data www-data
    postrotate
        systemctl reload php8.1-fpm
    endscript
}
EOF

# Set up cron jobs
log_info "Setting up scheduled tasks..."
(crontab -l 2>/dev/null; echo "0 2 * * * cd ${APP_DIR} && php artisan schedule:run >> /dev/null 2>&1") | crontab -

log_info "✅ Production deployment completed successfully!"
log_warn "Don't forget to:"
log_warn "1. Update .env with your production database and mail settings"
log_warn "2. Configure SSL certificate (Let's Encrypt recommended)"
log_warn "3. Update server_name in Nginx configuration"
log_warn "4. Test the application and Python service"

echo ""
log_info "Service status:"
sudo systemctl status ${SERVICE_NAME} --no-pager -l
sudo systemctl status nginx --no-pager -l