#!/bin/bash
set -e

# Function to log messages
log() {
    echo "[$(date +'%Y-%m-%d %H:%M:%S')] $1"
}

log "Starting Energy Monitor Development Container..."

# Wait for database to be ready
log "Waiting for database connection..."
until php artisan migrate:status > /dev/null 2>&1; do
    log "Database not ready, waiting 5 seconds..."
    sleep 5
done

log "Database connection established"

# Install/update dependencies if needed
if [ ! -d "vendor" ] || [ "composer.json" -nt "vendor/autoload.php" ]; then
    log "Installing/updating Composer dependencies..."
    composer install
fi

if [ ! -d "node_modules" ] || [ "package.json" -nt "node_modules/.package-lock.json" ]; then
    log "Installing/updating NPM dependencies..."
    npm install
fi

# Run database migrations
log "Running database migrations..."
php artisan migrate

# Seed database if needed
if [ "$SEED_DATABASE" = "true" ]; then
    log "Seeding database..."
    php artisan db:seed
fi

# Clear caches for development
log "Clearing development caches..."
php artisan config:clear
php artisan route:clear
php artisan view:clear
php artisan cache:clear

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

# Start Redis if not running
if ! pgrep redis-server > /dev/null; then
    log "Starting Redis server..."
    redis-server --daemonize yes
fi

# Build assets for development
log "Building development assets..."
npm run dev &

# Start queue workers in background
log "Starting queue workers..."
php artisan queue:work --daemon &

# Start Laravel development server
log "Starting Laravel development server..."
php artisan serve --host=0.0.0.0 --port=8000