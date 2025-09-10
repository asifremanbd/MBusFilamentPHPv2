#!/bin/bash

# Production Monitoring Script for Energy Monitor
# Usage: ./monitor-production.sh [--continuous]

# Configuration
APP_URL="https://your-domain.com"
SERVICE_NAME="energy-monitor-poller"
LOG_FILE="/var/log/energy-monitor-monitor.log"

# Colors
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
RED='\033[0;31m'
BLUE='\033[0;34m'
NC='\033[0m'

log_info() {
    echo -e "${GREEN}[INFO]${NC} $1"
    echo "$(date '+%Y-%m-%d %H:%M:%S') [INFO] $1" >> "$LOG_FILE"
}

log_warn() {
    echo -e "${YELLOW}[WARN]${NC} $1"
    echo "$(date '+%Y-%m-%d %H:%M:%S') [WARN] $1" >> "$LOG_FILE"
}

log_error() {
    echo -e "${RED}[ERROR]${NC} $1"
    echo "$(date '+%Y-%m-%d %H:%M:%S') [ERROR] $1" >> "$LOG_FILE"
}

log_status() {
    echo -e "${BLUE}[STATUS]${NC} $1"
}

# Create log file if it doesn't exist
sudo touch "$LOG_FILE"
sudo chmod 666 "$LOG_FILE"

check_web_service() {
    log_status "Checking web service..."
    
    # Check nginx
    if systemctl is-active --quiet nginx; then
        log_info "✅ Nginx is running"
    else
        log_error "❌ Nginx is not running"
        sudo systemctl restart nginx
    fi
    
    # Check PHP-FPM
    if systemctl is-active --quiet php8.1-fpm; then
        log_info "✅ PHP-FPM is running"
    else
        log_error "❌ PHP-FPM is not running"
        sudo systemctl restart php8.1-fpm
    fi
    
    # Check application health
    if curl -s -f "$APP_URL/api/health" > /dev/null; then
        log_info "✅ Application health check passed"
    else
        log_error "❌ Application health check failed"
    fi
}

check_python_service() {
    log_status "Checking Python Modbus service..."
    
    if systemctl is-active --quiet "$SERVICE_NAME"; then
        log_info "✅ Python service is running"
        
        # Check service logs for errors
        if journalctl -u "$SERVICE_NAME" --since "5 minutes ago" | grep -i error > /dev/null; then
            log_warn "⚠️  Recent errors found in Python service logs"
        fi
    else
        log_error "❌ Python service is not running"
        sudo systemctl restart "$SERVICE_NAME"
    fi
}

check_database() {
    log_status "Checking database..."
    
    if systemctl is-active --quiet mysql; then
        log_info "✅ MySQL is running"
        
        # Check database connectivity
        if mysql -u energy_monitor_user -p"$(grep DB_PASSWORD /var/www/energy-monitor/.env | cut -d '=' -f2)" -e "SELECT 1" energy_monitor_prod > /dev/null 2>&1; then
            log_info "✅ Database connection successful"
        else
            log_error "❌ Database connection failed"
        fi
    else
        log_error "❌ MySQL is not running"
        sudo systemctl restart mysql
    fi
}

check_redis() {
    log_status "Checking Redis..."
    
    if systemctl is-active --quiet redis-server; then
        log_info "✅ Redis is running"
        
        # Test Redis connectivity
        if redis-cli ping | grep -q PONG; then
            log_info "✅ Redis connectivity test passed"
        else
            log_error "❌ Redis connectivity test failed"
        fi
    else
        log_error "❌ Redis is not running"
        sudo systemctl restart redis-server
    fi
}

check_disk_space() {
    log_status "Checking disk space..."
    
    # Check root partition
    ROOT_USAGE=$(df / | awk 'NR==2 {print $5}' | sed 's/%//')
    if [ "$ROOT_USAGE" -gt 80 ]; then
        log_warn "⚠️  Root partition is ${ROOT_USAGE}% full"
    else
        log_info "✅ Root partition usage: ${ROOT_USAGE}%"
    fi
    
    # Check log directory
    LOG_USAGE=$(df /var/log | awk 'NR==2 {print $5}' | sed 's/%//')
    if [ "$LOG_USAGE" -gt 80 ]; then
        log_warn "⚠️  Log partition is ${LOG_USAGE}% full"
    fi
}

check_memory() {
    log_status "Checking memory usage..."
    
    MEMORY_USAGE=$(free | awk 'NR==2{printf "%.0f", $3*100/$2}')
    if [ "$MEMORY_USAGE" -gt 80 ]; then
        log_warn "⚠️  Memory usage is ${MEMORY_USAGE}%"
    else
        log_info "✅ Memory usage: ${MEMORY_USAGE}%"
    fi
}

check_ssl_certificate() {
    log_status "Checking SSL certificate..."
    
    DOMAIN=$(echo "$APP_URL" | sed 's|https://||' | sed 's|/.*||')
    EXPIRY_DATE=$(echo | openssl s_client -servername "$DOMAIN" -connect "$DOMAIN:443" 2>/dev/null | openssl x509 -noout -dates | grep notAfter | cut -d= -f2)
    EXPIRY_TIMESTAMP=$(date -d "$EXPIRY_DATE" +%s)
    CURRENT_TIMESTAMP=$(date +%s)
    DAYS_UNTIL_EXPIRY=$(( (EXPIRY_TIMESTAMP - CURRENT_TIMESTAMP) / 86400 ))
    
    if [ "$DAYS_UNTIL_EXPIRY" -lt 30 ]; then
        log_warn "⚠️  SSL certificate expires in $DAYS_UNTIL_EXPIRY days"
    else
        log_info "✅ SSL certificate valid for $DAYS_UNTIL_EXPIRY days"
    fi
}

run_full_check() {
    log_info "🔍 Starting production monitoring check..."
    
    check_web_service
    check_python_service
    check_database
    check_redis
    check_disk_space
    check_memory
    check_ssl_certificate
    
    log_info "✅ Monitoring check completed"
    echo ""
}

# Main execution
if [ "$1" = "--continuous" ]; then
    log_info "Starting continuous monitoring (every 5 minutes)..."
    while true; do
        run_full_check
        sleep 300  # 5 minutes
    done
else
    run_full_check
fi