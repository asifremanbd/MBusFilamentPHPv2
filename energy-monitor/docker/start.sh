#!/bin/bash
set -e

# Function to log messages
log() {
    echo "[$(date +'%Y-%m-%d %H:%M:%S')] $1"
}

log "Starting Energy Monitor Production Container..."

# Wait for database to be ready
log "Waiting for database connection..."
until php artisan migrate:status > /dev/null 2>&1; do
    log "Database not ready, waiting 5 seconds..."
    sleep 5
done

log "Database connection established"

# Run database migrations
log "Running database migrations..."
php artisan migrate --force

# Clear and cache configurations
log "Optimizing application..."
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan event:cache

# Create storage symlink if it doesn't exist
if [ ! -L "/var/www/html/public/storage" ]; then
    log "Creating storage symlink..."
    php artisan storage:link
fi

# Set proper permissions
log "Setting file permissions..."
chown -R www-data:www-data /var/www/html/storage
chown -R www-data:www-data /var/www/html/bootstrap/cache
chmod -R 775 /var/www/html/storage
chmod -R 775 /var/www/html/bootstrap/cache

# Create log directories
mkdir -p /var/log/supervisor
mkdir -p /var/log/nginx
mkdir -p /var/log/php

# Set log permissions
chown -R www-data:www-data /var/log/php
touch /var/log/nginx/access.log /var/log/nginx/error.log
chown www-data:www-data /var/log/nginx/access.log /var/log/nginx/error.log

# Start Redis if not running
if ! pgrep redis-server > /dev/null; then
    log "Starting Redis server..."
    redis-server --daemonize yes
fi

# Test Redis connection
log "Testing Redis connection..."
redis-cli ping

# Clear any existing caches
log "Clearing application caches..."
php artisan cache:clear
php artisan config:clear

# Warm up the application
log "Warming up application..."
php artisan config:cache
php artisan route:cache
php artisan view:cache

# Run database optimizations
log "Optimizing database..."
php artisan db:optimize --quiet || true

# Start queue workers in background
log "Starting queue workers..."
php artisan queue:restart

# Health check
log "Performing health check..."
php artisan health:check || log "Health check failed, but continuing..."

log "Application startup completed successfully"
log "Starting Supervisor to manage services..."

# Start supervisor
exec /usr/bin/supervisord -c /etc/supervisor/conf.d/supervisord.conf