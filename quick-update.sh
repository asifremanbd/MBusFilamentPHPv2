#!/bin/bash

# Quick Update Script for Energy Monitor Production
# Usage: ./quick-update.sh

set -e

# Configuration
APP_DIR="/var/www/energy-monitor"
APP_USER="energy-monitor"
BACKUP_DIR="/var/backups/energy-monitor"

# Colors
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
RED='\033[0;31m'
NC='\033[0m'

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
   log_error "This script should not be run as root"
   exit 1
fi

log_info "🔄 Starting quick update for Energy Monitor..."

# Create backup
log_info "Creating backup..."
sudo mkdir -p "$BACKUP_DIR"
sudo tar -czf "$BACKUP_DIR/backup-$(date +%Y%m%d_%H%M%S).tar.gz" -C "$APP_DIR" .

# Switch to application directory
cd "$APP_DIR"

# Put application in maintenance mode
log_info "Enabling maintenance mode..."
sudo -u $APP_USER php artisan down --message="System update in progress" --retry=60

# Update dependencies
log_info "Updating PHP dependencies..."
sudo -u $APP_USER composer install --no-dev --optimize-autoloader

# Clear and cache configuration
log_info "Optimizing application..."
sudo -u $APP_USER php artisan config:clear
sudo -u $APP_USER php artisan cache:clear
sudo -u $APP_USER php artisan route:clear
sudo -u $APP_USER php artisan view:clear

# Run database migrations
log_info "Running database migrations..."
sudo -u $APP_USER php artisan migrate --force

# Cache everything for production
log_info "Caching configuration..."
sudo -u $APP_USER php artisan config:cache
sudo -u $APP_USER php artisan route:cache
sudo -u $APP_USER php artisan view:cache

# Build frontend assets if package.json exists
if [ -f "package.json" ]; then
    log_info "Building frontend assets..."
    npm ci --production
    npm run build
fi

# Restart services
log_info "Restarting services..."
sudo systemctl reload php8.1-fpm
sudo systemctl reload nginx

# Take application out of maintenance mode
log_info "Disabling maintenance mode..."
sudo -u $APP_USER php artisan up

# Restart Python service
log_info "Restarting Python Modbus service..."
sudo systemctl restart energy-monitor-poller

# Verify deployment
log_info "Verifying deployment..."
if curl -s -f "http://localhost/api/health" > /dev/null; then
    log_info "✅ Update completed successfully!"
else
    log_error "❌ Health check failed after update"
    log_warn "Check application logs and consider rolling back"
fi

log_info "Update completed at $(date)"